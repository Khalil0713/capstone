<?php
session_start();
require_once "config.php";

// Check if admin is logged in
if (!isset($_SESSION["admin_id"]) || !isset($_SESSION["admin_email"])) {
    echo json_encode(["success" => false, "message" => "Unauthorized"]);
    exit();
}

// Check if reports table exists
$tableCheck = mysqli_query($conn, "SHOW TABLES LIKE 'reports'");
if (mysqli_num_rows($tableCheck) == 0) {
    echo json_encode([
        "success" => true, 
        "reports" => [],
        "message" => "Reports table does not exist yet."
    ]);
    exit();
}

// Add missing columns to existing table if needed
// Check and add status column
$statusCheck = mysqli_query($conn, "SHOW COLUMNS FROM reports LIKE 'status'");
if (mysqli_num_rows($statusCheck) == 0) {
    mysqli_query($conn, "ALTER TABLE reports ADD COLUMN status VARCHAR(20) DEFAULT 'Pending'");
}

// Check what type timeStamp column is (could be INT or TIMESTAMP)
$timeStampCheck = mysqli_query($conn, "SHOW COLUMNS FROM reports LIKE 'timeStamp'");
$timeStampType = "";
if ($timeStampCheck && mysqli_num_rows($timeStampCheck) > 0) {
    $col = mysqli_fetch_assoc($timeStampCheck);
    $timeStampType = strtolower($col['Type']);
}

// Fetch all reports from database
// NOTE: student_id is NOT selected - reports remain anonymous to admins
// Check if status and created_at columns exist before selecting them
$statusCheck = mysqli_query($conn, "SHOW COLUMNS FROM reports LIKE 'status'");
$hasStatus = mysqli_num_rows($statusCheck) > 0;

$createdAtCheck = mysqli_query($conn, "SHOW COLUMNS FROM reports LIKE 'created_at'");
$hasCreatedAt = mysqli_num_rows($createdAtCheck) > 0;

if ($hasStatus && $hasCreatedAt) {
    $query = "SELECT r.id, r.reportTitle, r.category, r.urgencyLevel, r.description, r.photo, r.timeStamp, r.created_at, COALESCE(r.status, 'Pending') as status 
              FROM reports r 
              ORDER BY r.timeStamp DESC, r.created_at DESC";
} else if ($hasStatus) {
    $query = "SELECT r.id, r.reportTitle, r.category, r.urgencyLevel, r.description, r.photo, r.timeStamp, COALESCE(r.status, 'Pending') as status 
              FROM reports r 
              ORDER BY r.timeStamp DESC";
} else if ($hasCreatedAt) {
    $query = "SELECT r.id, r.reportTitle, r.category, r.urgencyLevel, r.description, r.photo, r.timeStamp, r.created_at 
              FROM reports r 
              ORDER BY r.timeStamp DESC, r.created_at DESC";
} else {
    $query = "SELECT r.id, r.reportTitle, r.category, r.urgencyLevel, r.description, r.photo, r.timeStamp 
              FROM reports r 
              ORDER BY r.timeStamp DESC";
}

$result = mysqli_query($conn, $query);

if (!$result) {
    $error = mysqli_error($conn);
    error_log("getReports.php Error: " . $error . " | Query: " . $query);
    echo json_encode([
        "success" => false, 
        "message" => "Database error: " . $error,
        "query" => $query,
        "debug" => "Check database connection and table structure"
    ]);
    exit();
}

$reports = [];
$rowCount = 0;
while ($row = mysqli_fetch_assoc($result)) {
    $rowCount++;
    
    // Handle timeStamp conversion (could be INT Unix timestamp or TIMESTAMP)
    $timeStamp = $row["timeStamp"];
    $date = "N/A";
    
    // Try timeStamp first
    if (is_numeric($timeStamp) && $timeStamp > 0) {
        // Unix timestamp (INT)
        $date = date("M j, Y", $timeStamp);
    } else if ($timeStamp && $timeStamp !== "0000-00-00 00:00:00" && strtotime($timeStamp) !== false) {
        // TIMESTAMP type
        $parsed = strtotime($timeStamp);
        if ($parsed !== false && $parsed > 0) {
            $date = date("M j, Y", $parsed);
        }
    }
    
    // If timeStamp is invalid, try created_at as fallback
    if ($date === "N/A" && isset($row["created_at"]) && $row["created_at"]) {
        $createdAt = $row["created_at"];
        if ($createdAt !== "0000-00-00 00:00:00" && strtotime($createdAt) !== false) {
            $parsed = strtotime($createdAt);
            if ($parsed !== false && $parsed > 0) {
                $date = date("M j, Y", $parsed);
            }
        }
    }
    
    // Convert urgencyLevel back to readable format
    $urgency = ($row["urgencyLevel"] == "2") ? "Urgent" : "Not Urgent";
    
    $reports[] = [
        "id" => (int)$row["id"],
        "title" => $row["reportTitle"],
        "category" => $row["category"],
        "urgency" => $urgency,
        "description" => $row["description"],
        "date" => $date,
        "status" => isset($row["status"]) && $row["status"] !== "" ? $row["status"] : "Pending",
        "photo_path" => isset($row["photo"]) && $row["photo"] ? $row["photo"] : ""
    ];
}

// Log for debugging
error_log("getReports.php: Found " . $rowCount . " reports");

echo json_encode([
    "success" => true, 
    "reports" => $reports,
    "count" => $rowCount,
    "debug_info" => [
        "table_exists" => true,
        "rows_found" => $rowCount
    ]
]);
?>
