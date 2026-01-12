<?php
session_start();
if (!isset($_SESSION["email"])) {
    header("Location: signin.php");
    exit();
}
header("Location: homepage.php");
exit();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0" />
    <title>Student Dashboard | PUP SMB Risk Portal</title>
    <link rel="stylesheet" href="main.css" />
</head>
<body class="auth-body">
    <div class="auth-container">
        <div class="auth-header">
            <img src="img/logo.png" alt="Logo" class="auth-logo">
            <h1>Student Dashboard</h1>
            <p>Welcome, <strong><?php echo htmlspecialchars($_SESSION["email"]); ?></strong></p>
        </div>

        <div class="auth-form" style="gap:12px;">
            <a class="auth-btn" href="homepage.php">Go to Homepage</a>
            <a class="auth-btn" href="logout.php" style="background:#6b7280;">Logout</a>
        </div>
    </div>
</body>
</html>

