<?php
$host = "localhost";
$user = "root";   // MySQL username
$pass = "";       // MySQL password, usually blank on XAMPP
$db   = "pup_portal"; // <- updated database name

$conn = mysqli_connect($host, $user, $pass, $db);

if (!$conn) {
    die("Database connection failed: " . mysqli_connect_error());
}
?>