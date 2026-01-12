<?php
// Test script to check reports table and data
require_once "config.php";

echo "<h2>Database Connection Test</h2>";
echo "Database: pup_portal<br>";
echo "Connection: " . ($conn ? "✓ Connected" : "✗ Failed") . "<br><br>";

// Check if reports table exists
$tableCheck = mysqli_query($conn, "SHOW TABLES LIKE 'reports'");
if (mysqli_num_rows($tableCheck) == 0) {
    echo "✗ Reports table does NOT exist<br>";
    echo "<br>Creating reports table...<br>";
    
    $createTableSql = "CREATE TABLE IF NOT EXISTS reports (
        id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
        reportTitle VARCHAR(255) NOT NULL,
        category VARCHAR(100) NOT NULL,
        urgencyLevel VARCHAR(1) NOT NULL,
        description TEXT NOT NULL,
        photo VARCHAR(500) DEFAULT '',
        timeStamp INT NOT NULL,
        status VARCHAR(20) DEFAULT 'Pending',
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4";
    
    if (mysqli_query($conn, $createTableSql)) {
        echo "✓ Reports table created successfully!<br>";
    } else {
        echo "✗ Error creating table: " . mysqli_error($conn) . "<br>";
    }
} else {
    echo "✓ Reports table exists<br>";
    
    // Check table structure
    echo "<br><h3>Table Structure:</h3>";
    $columns = mysqli_query($conn, "SHOW COLUMNS FROM reports");
    echo "<table border='1' cellpadding='5'>";
    echo "<tr><th>Field</th><th>Type</th><th>Null</th><th>Key</th><th>Default</th></tr>";
    while ($col = mysqli_fetch_assoc($columns)) {
        echo "<tr>";
        echo "<td>" . $col['Field'] . "</td>";
        echo "<td>" . $col['Type'] . "</td>";
        echo "<td>" . $col['Null'] . "</td>";
        echo "<td>" . $col['Key'] . "</td>";
        echo "<td>" . ($col['Default'] ?? 'NULL') . "</td>";
        echo "</tr>";
    }
    echo "</table>";
    
    // Check report count
    $countResult = mysqli_query($conn, "SELECT COUNT(*) as total FROM reports");
    $countRow = mysqli_fetch_assoc($countResult);
    $totalReports = $countRow['total'];
    
    echo "<br><h3>Reports Data:</h3>";
    echo "Total Reports: <strong>" . $totalReports . "</strong><br><br>";
    
    if ($totalReports > 0) {
        echo "<h4>Recent Reports:</h4>";
        $reports = mysqli_query($conn, "SELECT id, reportTitle, category, urgencyLevel, status, timeStamp FROM reports ORDER BY timeStamp DESC LIMIT 10");
        echo "<table border='1' cellpadding='5'>";
        echo "<tr><th>ID</th><th>Title</th><th>Category</th><th>Urgency</th><th>Status</th><th>Date</th></tr>";
        while ($report = mysqli_fetch_assoc($reports)) {
            $date = date("M j, Y", $report["timeStamp"]);
            $urgency = ($report["urgencyLevel"] == "2") ? "Urgent" : "Not Urgent";
            echo "<tr>";
            echo "<td>" . $report['id'] . "</td>";
            echo "<td>" . htmlspecialchars($report['reportTitle']) . "</td>";
            echo "<td>" . htmlspecialchars($report['category']) . "</td>";
            echo "<td>" . $urgency . "</td>";
            echo "<td>" . ($report['status'] ?? 'Pending') . "</td>";
            echo "<td>" . $date . "</td>";
            echo "</tr>";
        }
        echo "</table>";
    } else {
        echo "⚠ No reports found in the database. Submit a test report as a student user first.<br>";
    }
}

mysqli_close($conn);
?>