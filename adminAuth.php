<?php
session_start();
require_once "config.php";

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    // Make sure the adminUsers table exists
    $createTableSql = "CREATE TABLE IF NOT EXISTS adminUsers (
        id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
        fname VARCHAR(100) NOT NULL,
        lname VARCHAR(100) NOT NULL,
        email VARCHAR(255) NOT NULL UNIQUE,
        password VARCHAR(255) NOT NULL,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4";

    if (!mysqli_query($conn, $createTableSql)) {
        echo "Database error: " . mysqli_error($conn);
        exit();
    }

    // Ensure password column is long enough for bcrypt hashes
    $colRes = mysqli_query($conn, "SHOW COLUMNS FROM adminUsers LIKE 'password'");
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
            if (!mysqli_query($conn, "ALTER TABLE adminUsers MODIFY password VARCHAR(255) NOT NULL")) {
                echo "Database error: " . mysqli_error($conn);
                exit();
            }
        }
    }

    $action = isset($_POST["action"]) ? $_POST["action"] : "login";

    if ($action === "login") {
        $email = isset($_POST["email"]) ? trim($_POST["email"]) : "";
        $password = isset($_POST["password"]) ? $_POST["password"] : "";

        if ($email === "" || $password === "") {
            echo "Login failed";
            exit();
        }

        $stmt = mysqli_prepare($conn, "SELECT id, password, fname, lname FROM adminUsers WHERE email = ? LIMIT 1");
        if (!$stmt) {
            echo "Database error: " . mysqli_error($conn);
            exit();
        }
        mysqli_stmt_bind_param($stmt, "s", $email);
        mysqli_stmt_execute($stmt);
        mysqli_stmt_bind_result($stmt, $userId, $hash, $fname, $lname);
        if (!mysqli_stmt_fetch($stmt)) {
            mysqli_stmt_close($stmt);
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
            // Legacy fallback: md5 hashes
            $ok = (md5($password) === (string)$hash) || ($password === (string)$hash);
            $usedLegacy = $ok;
        }

        if ($ok) {
            $_SESSION["admin_id"] = $userId;
            $_SESSION["admin_email"] = $email;
            $_SESSION["admin_name"] = trim($fname . " " . $lname);

            // If user logged in via legacy hash/plaintext, upgrade to bcrypt automatically
            if ($usedLegacy) {
                $newHash = password_hash($password, PASSWORD_DEFAULT);
                $u = mysqli_prepare($conn, "UPDATE adminUsers SET password = ? WHERE id = ?");
                if ($u) {
                    mysqli_stmt_bind_param($u, "si", $newHash, $userId);
                    mysqli_stmt_execute($u);
                    mysqli_stmt_close($u);
                }
            }

            echo "success";
            exit();
        }

        echo "wrongpass";
        exit();
    }

    if ($action === "register") {
        // Collect and sanitize POST data
        $fname = isset($_POST["fname"]) ? trim($_POST["fname"]) : "";
        $lname = isset($_POST["lname"]) ? trim($_POST["lname"]) : "";
        $email = isset($_POST["email"]) ? trim($_POST["email"]) : "";
        $password = isset($_POST["password"]) ? $_POST["password"] : "";
        $confirm = isset($_POST["confirm"]) ? $_POST["confirm"] : "";

        // Required fields
        if ($fname === "" || $lname === "" || $email === "" || $password === "" || $confirm === "") {
            echo "All fields are required";
            exit();
        }

        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            echo "Invalid email";
            exit();
        }

        // Confirm password match
        if ($password !== $confirm) {
            echo "Passwords do not match";
            exit();
        }

        // Check if email already exists
        $stmt = mysqli_prepare($conn, "SELECT 1 FROM adminUsers WHERE email = ? LIMIT 1");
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

        // Insert new admin user
        $hashed = password_hash($password, PASSWORD_DEFAULT);
        $stmt = mysqli_prepare(
            $conn,
            "INSERT INTO adminUsers (fname, lname, email, password) VALUES (?, ?, ?, ?)"
        );
        if (!$stmt) {
            echo "Database error: " . mysqli_error($conn);
            exit();
        }
        mysqli_stmt_bind_param($stmt, "ssss", $fname, $lname, $email, $hashed);
        $ok = mysqli_stmt_execute($stmt);
        if ($ok) {
            echo "registered";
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
