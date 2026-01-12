<?php
session_start();
require_once "config.php";

// #region agent log
$logFile = __DIR__ . DIRECTORY_SEPARATOR . ".cursor" . DIRECTORY_SEPARATOR . "debug.log";
$logDir = dirname($logFile);
if (!is_dir($logDir)) @mkdir($logDir, 0777, true);
file_put_contents($logFile, json_encode(["sessionId" => "debug-session", "runId" => "run1", "hypothesisId" => "A", "location" => "saveReport.php:entry", "message" => "saveReport_entry", "data" => ["method" => $_SERVER["REQUEST_METHOD"] ?? "N/A", "hasSession" => isset($_SESSION["user_id"]), "userId" => $_SESSION["user_id"] ?? null], "timestamp" => round(microtime(true) * 1000)]) . PHP_EOL, FILE_APPEND);
// #endregion

// Check if student is logged in
if (!isset($_SESSION["user_id"]) || !isset($_SESSION["email"])) {
    file_put_contents($logFile, json_encode(["sessionId" => "debug-session", "runId" => "run1", "hypothesisId" => "E", "location" => "saveReport.php:session_check", "message" => "session_failed", "data" => ["hasUserId" => isset($_SESSION["user_id"]), "hasEmail" => isset($_SESSION["email"])], "timestamp" => round(microtime(true) * 1000)]) . PHP_EOL, FILE_APPEND);
    echo json_encode(["success" => false, "message" => "Please login first"]);
    exit();
}

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    // #region agent log
    file_put_contents($logFile, json_encode(["sessionId" => "debug-session", "runId" => "run1", "hypothesisId" => "A", "location" => "saveReport.php:post_start", "message" => "post_received", "data" => ["postKeys" => array_keys($_POST)], "timestamp" => round(microtime(true) * 1000)]) . PHP_EOL, FILE_APPEND);
    // #endregion
    
    // Check if reports table exists - if not, create it
    $tableCheck = mysqli_query($conn, "SHOW TABLES LIKE 'reports'");
    $tableExists = mysqli_num_rows($tableCheck) > 0;
    
    // #region agent log
    file_put_contents($logFile, json_encode(["sessionId" => "debug-session", "runId" => "run1", "hypothesisId" => "B", "location" => "saveReport.php:table_check", "message" => "table_check", "data" => ["tableExists" => $tableExists], "timestamp" => round(microtime(true) * 1000)]) . PHP_EOL, FILE_APPEND);
    // #endregion
    
    if (!$tableExists) {
        // Only create if table doesn't exist
        $createTableSql = "CREATE TABLE reports (
            id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
            student_id INT UNSIGNED NULL,
            reportTitle VARCHAR(255) NOT NULL,
            category VARCHAR(100) NOT NULL,
            urgencyLevel VARCHAR(1) NOT NULL,
            description TEXT NOT NULL,
            photo VARCHAR(500) DEFAULT '',
            timeStamp INT NOT NULL,
            status VARCHAR(20) DEFAULT 'Pending',
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4";
        $createResult = mysqli_query($conn, $createTableSql);
        
        // #region agent log
        file_put_contents($logFile, json_encode(["sessionId" => "debug-session", "runId" => "run1", "hypothesisId" => "B", "location" => "saveReport.php:create_table", "message" => "create_table_result", "data" => ["success" => $createResult, "error" => $createResult ? null : mysqli_error($conn)], "timestamp" => round(microtime(true) * 1000)]) . PHP_EOL, FILE_APPEND);
        // #endregion
    }
    
    // Add missing columns to existing table (safe to run multiple times)
    // Check and add status column
    $statusCheck = mysqli_query($conn, "SHOW COLUMNS FROM reports LIKE 'status'");
    if (mysqli_num_rows($statusCheck) == 0) {
        $alterStatus = mysqli_query($conn, "ALTER TABLE reports ADD COLUMN status VARCHAR(20) DEFAULT 'Pending'");
        
        // #region agent log
        file_put_contents($logFile, json_encode(["sessionId" => "debug-session", "runId" => "run1", "hypothesisId" => "C", "location" => "saveReport.php:alter_status", "message" => "alter_status_result", "data" => ["success" => $alterStatus, "error" => $alterStatus ? null : mysqli_error($conn)], "timestamp" => round(microtime(true) * 1000)]) . PHP_EOL, FILE_APPEND);
        // #endregion
    }
    
    // Check and add student_id column (optional, for tracking but anonymous)
    $studentIdCheck = mysqli_query($conn, "SHOW COLUMNS FROM reports LIKE 'student_id'");
    if (mysqli_num_rows($studentIdCheck) == 0) {
        $alterStudentId = mysqli_query($conn, "ALTER TABLE reports ADD COLUMN student_id INT UNSIGNED NULL");
        
        // #region agent log
        file_put_contents($logFile, json_encode(["sessionId" => "debug-session", "runId" => "run1", "hypothesisId" => "D", "location" => "saveReport.php:alter_student_id", "message" => "alter_student_id_result", "data" => ["success" => $alterStudentId, "error" => $alterStudentId ? null : mysqli_error($conn)], "timestamp" => round(microtime(true) * 1000)]) . PHP_EOL, FILE_APPEND);
        // #endregion
    }

    // Get form data
    $reportTitle = isset($_POST["title"]) ? trim($_POST["title"]) : "";
    $category = isset($_POST["category"]) ? trim($_POST["category"]) : "";
    $urgency = isset($_POST["urgency"]) ? trim($_POST["urgency"]) : "";
    $description = isset($_POST["description"]) ? trim($_POST["description"]) : "";
    $photoPath = null;

    // Validate required fields
    if ($reportTitle === "" || $category === "" || $urgency === "" || $description === "") {
        echo json_encode(["success" => false, "message" => "All required fields must be filled"]);
        exit();
    }

    // Convert urgency to single character (urgencyLevel is VARCHAR(1))
    // "Not Urgent" = '1', "Urgent" = '2'
    $urgencyLevel = ($urgency === "Urgent") ? "2" : "1";

    // Handle file upload if photo is provided (optional)
    if (isset($_FILES["photo"]) && $_FILES["photo"]["error"] === UPLOAD_ERR_OK && $_FILES["photo"]["size"] > 0) {
        $uploadDir = "uploads/reports/";
        if (!is_dir($uploadDir)) {
            mkdir($uploadDir, 0777, true);
        }

        $fileExtension = pathinfo($_FILES["photo"]["name"], PATHINFO_EXTENSION);
        $allowedExtensions = ["jpg", "jpeg", "png", "gif", "webp"];
        
        if (in_array(strtolower($fileExtension), $allowedExtensions)) {
            $fileName = uniqid("report_", true) . "." . $fileExtension;
            $filePath = $uploadDir . $fileName;
            
            if (move_uploaded_file($_FILES["photo"]["tmp_name"], $filePath)) {
                $photoPath = $filePath;
            }
        }
    }
    
    // If no photo uploaded, set to empty string (photo is optional)
    if ($photoPath === null) {
        $photoPath = "";
    }

    // Get current Unix timestamp
    $timeStamp = time();
    
    // Get student ID from session (optional, for tracking but anonymous)
    $studentId = isset($_SESSION["user_id"]) ? (int)$_SESSION["user_id"] : null;

    // Check if student_id column exists to decide which INSERT to use
    $studentIdCheck = mysqli_query($conn, "SHOW COLUMNS FROM reports LIKE 'student_id'");
    $hasStudentId = mysqli_num_rows($studentIdCheck) > 0;

    // #region agent log
    file_put_contents($logFile, json_encode(["sessionId" => "debug-session", "runId" => "run1", "hypothesisId" => "A", "location" => "saveReport.php:before_insert", "message" => "before_insert", "data" => ["hasStudentId" => $hasStudentId, "studentId" => $studentId, "title" => substr($reportTitle, 0, 20), "category" => $category, "urgency" => $urgencyLevel, "timeStamp" => $timeStamp], "timestamp" => round(microtime(true) * 1000)]) . PHP_EOL, FILE_APPEND);
    // #endregion

    // Insert report into database
    // Use different INSERT depending on whether student_id column exists
    if ($hasStudentId) {
        $stmt = mysqli_prepare(
            $conn,
            "INSERT INTO reports (student_id, reportTitle, category, urgencyLevel, description, photo, timeStamp) VALUES (?, ?, ?, ?, ?, ?, ?)"
        );
        if ($stmt) {
            mysqli_stmt_bind_param($stmt, "isssssi", $studentId, $reportTitle, $category, $urgencyLevel, $description, $photoPath, $timeStamp);
        }
    } else {
        // Old table structure without student_id
        $stmt = mysqli_prepare(
            $conn,
            "INSERT INTO reports (reportTitle, category, urgencyLevel, description, photo, timeStamp) VALUES (?, ?, ?, ?, ?, ?)"
        );
        if ($stmt) {
            mysqli_stmt_bind_param($stmt, "sssssi", $reportTitle, $category, $urgencyLevel, $description, $photoPath, $timeStamp);
        }
    }

    if (!$stmt) {
        // #region agent log
        file_put_contents($logFile, json_encode(["sessionId" => "debug-session", "runId" => "run1", "hypothesisId" => "F", "location" => "saveReport.php:prepare_failed", "message" => "prepare_failed", "data" => ["error" => mysqli_error($conn)], "timestamp" => round(microtime(true) * 1000)]) . PHP_EOL, FILE_APPEND);
        // #endregion
        echo json_encode(["success" => false, "message" => "Database error: " . mysqli_error($conn)]);
        exit();
    }
    
    $result = mysqli_stmt_execute($stmt);
    $stmtError = mysqli_stmt_error($stmt);
    
    // #region agent log
    file_put_contents($logFile, json_encode(["sessionId" => "debug-session", "runId" => "run1", "hypothesisId" => "F", "location" => "saveReport.php:execute_result", "message" => "execute_result", "data" => ["success" => $result, "error" => $stmtError, "errno" => mysqli_stmt_errno($stmt)], "timestamp" => round(microtime(true) * 1000)]) . PHP_EOL, FILE_APPEND);
    // #endregion

    if ($result) {
        // #region agent log
        file_put_contents($logFile, json_encode(["sessionId" => "debug-session", "runId" => "run1", "hypothesisId" => "A", "location" => "saveReport.php:success", "message" => "insert_success", "data" => ["insertId" => mysqli_insert_id($conn)], "timestamp" => round(microtime(true) * 1000)]) . PHP_EOL, FILE_APPEND);
        // #endregion
        echo json_encode(["success" => true, "message" => "Report submitted successfully"]);
    } else {
        // #region agent log
        file_put_contents($logFile, json_encode(["sessionId" => "debug-session", "runId" => "run1", "hypothesisId" => "F", "location" => "saveReport.php:execute_failed", "message" => "execute_failed", "data" => ["error" => $stmtError], "timestamp" => round(microtime(true) * 1000)]) . PHP_EOL, FILE_APPEND);
        // #endregion
        echo json_encode(["success" => false, "message" => "Failed to submit report: " . $stmtError]);
    }

    mysqli_stmt_close($stmt);
    exit();
}

echo json_encode(["success" => false, "message" => "Invalid request method"]);
?>
