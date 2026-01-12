<?php
include "config.php";

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    // #region agent log helper
    function agent_log($hypothesisId, $location, $message, $data = []) {
        $logDir = __DIR__ . DIRECTORY_SEPARATOR . ".cursor";
        if (!is_dir($logDir)) {
            @mkdir($logDir, 0777, true);
        }
        $logPath = $logDir . DIRECTORY_SEPARATOR . "debug.log";
        $payload = [
            "sessionId" => "debug-session",
            "runId" => "run1",
            "hypothesisId" => $hypothesisId,
            "location" => $location,
            "message" => $message,
            "data" => $data,
            "timestamp" => round(microtime(true) * 1000),
        ];
        $line = json_encode($payload) . PHP_EOL;
        @file_put_contents($logPath, $line, FILE_APPEND);
    }
    // #endregion

    agent_log("A", "studentRegister.php:POST", "entry", ["hasAction" => isset($_POST["action"])]);

    // Make sure the expected table exists (helps on fresh XAMPP installs / new DB dumps)
    $createTableSql = "CREATE TABLE IF NOT EXISTS studentUsers (
        id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
        fname VARCHAR(100) NOT NULL,
        lname VARCHAR(100) NOT NULL,
        mname VARCHAR(100) NOT NULL,
        email VARCHAR(255) NOT NULL UNIQUE,
        password VARCHAR(255) NOT NULL,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4";

    if (!mysqli_query($conn, $createTableSql)) {
        agent_log("C", "studentRegister.php:createTable", "failed", ["error" => mysqli_error($conn)]);
        echo "Database error: " . mysqli_error($conn);
        exit();
    }

    // If the table existed before, it may have a short password column (bcrypt hash gets truncated),
    // which makes login always return "wrongpass" even for correct passwords.
    // This is safe to run: it only alters when needed.
    $colRes = mysqli_query($conn, "SHOW COLUMNS FROM studentUsers LIKE 'password'");
    if ($colRes && mysqli_num_rows($colRes) === 1) {
        $col = mysqli_fetch_assoc($colRes);
        $type = strtolower($col["Type"] ?? "");
        $needsAlter = false;

        if (preg_match('/varchar\((\d+)\)/', $type, $m)) {
            $len = (int)$m[1];
            if ($len < 100) {
                $needsAlter = true;
            }
        } else if ($type !== "" && strpos($type, "text") === false) {
            $needsAlter = true;
        }

        if ($needsAlter) {
            if (!mysqli_query($conn, "ALTER TABLE studentUsers MODIFY password VARCHAR(255) NOT NULL")) {
                agent_log("C", "studentRegister.php:alterPassword", "failed", ["error" => mysqli_error($conn)]);
                echo "Database error: " . mysqli_error($conn);
                exit();
            }
        }
    }

    $action = isset($_POST["action"]) ? $_POST["action"] : "register";
    agent_log("A", "studentRegister.php:action", "action_detected", ["action" => $action]);

    if ($action === "register") {
        // Collect and sanitize POST data
        $fname = isset($_POST["fname"]) ? trim($_POST["fname"]) : "";
        $lname = isset($_POST["lname"]) ? trim($_POST["lname"]) : "";
        $mname = isset($_POST["mname"]) ? trim($_POST["mname"]) : "";
        $email = isset($_POST["email"]) ? trim($_POST["email"]) : "";
        $password = isset($_POST["password"]) ? $_POST["password"] : "";
        $confirm = isset($_POST["confirm"]) ? $_POST["confirm"] : "";

        // Required fields
        if ($fname === "" || $lname === "" || $mname === "" || $email === "" || $password === "" || $confirm === "") {
            echo "All fields are required";
            exit();
        }

        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            agent_log("B", "studentRegister.php:register", "invalid_email", ["emailLen" => strlen($email)]);
            echo "Invalid email";
            exit();
        }

        // Confirm password match
        if ($password !== $confirm) {
            agent_log("B", "studentRegister.php:register", "password_mismatch", []);
            echo "Passwords do not match";
            exit();
        }

        // Check if email already exists in studentUsers (prepared)
        $stmt = mysqli_prepare($conn, "SELECT 1 FROM studentUsers WHERE email = ? LIMIT 1");
        if (!$stmt) {
            echo "Database error: " . mysqli_error($conn);
            exit();
        }
        mysqli_stmt_bind_param($stmt, "s", $email);
        mysqli_stmt_execute($stmt);
        mysqli_stmt_store_result($stmt);
        if (mysqli_stmt_num_rows($stmt) > 0) {
            mysqli_stmt_close($stmt);
            echo "Email already exists";
            exit();
        }
        mysqli_stmt_close($stmt);

        // Insert new user
        $hashed = password_hash($password, PASSWORD_DEFAULT);
        $stmt = mysqli_prepare(
            $conn,
            "INSERT INTO studentUsers (fname, lname, mname, email, password) VALUES (?, ?, ?, ?, ?)"
        );
        if (!$stmt) {
            echo "Database error: " . mysqli_error($conn);
            exit();
        }
        mysqli_stmt_bind_param($stmt, "sssss", $fname, $lname, $mname, $email, $hashed);
        $ok = mysqli_stmt_execute($stmt);
        if ($ok) {
            agent_log("B", "studentRegister.php:register", "registered", ["emailLen" => strlen($email)]);
            echo "registered";
        } else {
            agent_log("B", "studentRegister.php:register", "insert_failed", ["error" => mysqli_stmt_error($stmt)]);
            echo "Database error: " . mysqli_stmt_error($stmt);
        }
        mysqli_stmt_close($stmt);
        exit();
    }

    if ($action === "login") {
        $email = isset($_POST["email"]) ? trim($_POST["email"]) : "";
        $password = isset($_POST["password"]) ? $_POST["password"] : "";

        if ($email === "" || $password === "") {
            agent_log("A", "studentRegister.php:login", "missing_fields", ["emailLen" => strlen($email)]);
            echo "Login failed";
            exit();
        }

        $stmt = mysqli_prepare($conn, "SELECT id, password FROM studentUsers WHERE email = ? LIMIT 1");
        if (!$stmt) {
            echo "Database error: " . mysqli_error($conn);
            exit();
        }
        mysqli_stmt_bind_param($stmt, "s", $email);
        mysqli_stmt_execute($stmt);
        mysqli_stmt_bind_result($stmt, $userId, $hash);
        if (!mysqli_stmt_fetch($stmt)) {
            mysqli_stmt_close($stmt);
            agent_log("A", "studentRegister.php:login", "no_email", ["email" => $email]);
            echo "noemail";
            exit();
        }
        mysqli_stmt_close($stmt);

        $ok = false;
        $usedLegacy = false;
        // Preferred: bcrypt/argon hashes from password_hash()
        if (is_string($hash) && $hash !== "" && strpos($hash, '$') === 0) {
            $ok = password_verify($password, $hash);
        } else {
            // Legacy fallback: md5 hashes (common in older XAMPP tutorials)
            $ok = (md5($password) === (string)$hash) || ($password === (string)$hash);
            $usedLegacy = $ok;
        }

        if ($ok) {
            session_start();
            $_SESSION["user_id"] = $userId;
            $_SESSION["email"] = $email;

            // If user logged in via legacy hash/plaintext, upgrade to bcrypt automatically
            if ($usedLegacy) {
                $newHash = password_hash($password, PASSWORD_DEFAULT);
                $u = mysqli_prepare($conn, "UPDATE studentUsers SET password = ? WHERE id = ?");
                if ($u) {
                    mysqli_stmt_bind_param($u, "si", $newHash, $userId);
                    mysqli_stmt_execute($u);
                    mysqli_stmt_close($u);
                }
            }

            agent_log("A", "studentRegister.php:login", "login_success", ["emailLen" => strlen($email), "usedLegacy" => $usedLegacy]);
            echo "success";
            exit();
        }

        agent_log("A", "studentRegister.php:login", "wrong_password", ["emailLen" => strlen($email), "hasHashPrefix" => strpos((string)$hash, '$') === 0]);
        echo "wrongpass";
        exit();
    }

    if ($action === "reset_password") {
        $email = isset($_POST["email"]) ? trim($_POST["email"]) : "";
        $password = isset($_POST["password"]) ? $_POST["password"] : "";
        $confirm = isset($_POST["confirm"]) ? $_POST["confirm"] : "";

        if ($email === "" || $password === "" || $confirm === "") {
            echo "All fields are required";
            exit();
        }

        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            echo "Invalid email";
            exit();
        }

        if ($password !== $confirm) {
            echo "Passwords do not match";
            exit();
        }

        // Ensure user exists
        $stmt = mysqli_prepare($conn, "SELECT id FROM studentUsers WHERE email = ? LIMIT 1");
        if (!$stmt) {
            echo "Database error: " . mysqli_error($conn);
            exit();
        }
        mysqli_stmt_bind_param($stmt, "s", $email);
        mysqli_stmt_execute($stmt);
        mysqli_stmt_bind_result($stmt, $userId);
        if (!mysqli_stmt_fetch($stmt)) {
            mysqli_stmt_close($stmt);
            echo "noemail";
            exit();
        }
        mysqli_stmt_close($stmt);

        $newHash = password_hash($password, PASSWORD_DEFAULT);
        $stmt = mysqli_prepare($conn, "UPDATE studentUsers SET password = ? WHERE id = ?");
        if (!$stmt) {
            echo "Database error: " . mysqli_error($conn);
            exit();
        }
        mysqli_stmt_bind_param($stmt, "si", $newHash, $userId);
        $ok = mysqli_stmt_execute($stmt);
        if ($ok) {
            echo "reset_ok";
        } else {
            echo "Database error: " . mysqli_stmt_error($stmt);
        }
        mysqli_stmt_close($stmt);
        exit();
    }

    echo "Invalid action";
    exit();
}
?>