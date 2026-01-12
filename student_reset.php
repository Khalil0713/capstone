<?php
require_once "config.php";

$msg = "";
$error = "";

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $email = isset($_POST["email"]) ? trim($_POST["email"]) : "";
    $password = isset($_POST["password"]) ? (string)$_POST["password"] : "";
    $confirm = isset($_POST["confirm"]) ? (string)$_POST["confirm"] : "";

    if ($email === "" || $password === "" || $confirm === "") {
        $error = "All fields are required.";
    } else if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = "Invalid email.";
    } else if ($password !== $confirm) {
        $error = "Passwords do not match.";
    } else {
        // Find user
        $stmt = mysqli_prepare($conn, "SELECT id FROM studentUsers WHERE email = ? LIMIT 1");
        if (!$stmt) {
            $error = "Database error: " . mysqli_error($conn);
        } else {
            mysqli_stmt_bind_param($stmt, "s", $email);
            mysqli_stmt_execute($stmt);
            mysqli_stmt_bind_result($stmt, $userId);
            if (!mysqli_stmt_fetch($stmt)) {
                $error = "Email not found.";
                mysqli_stmt_close($stmt);
            } else {
                mysqli_stmt_close($stmt);

                $newHash = password_hash($password, PASSWORD_DEFAULT);
                $u = mysqli_prepare($conn, "UPDATE studentUsers SET password = ? WHERE id = ?");
                if (!$u) {
                    $error = "Database error: " . mysqli_error($conn);
                } else {
                    mysqli_stmt_bind_param($u, "si", $newHash, $userId);
                    $ok = mysqli_stmt_execute($u);
                    mysqli_stmt_close($u);

                    if ($ok) {
                        $msg = "Password reset successful. You can now sign in.";
                    } else {
                        $error = "Database error: " . mysqli_error($conn);
                    }
                }
            }
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0" />
    <title>Reset Password | PUP SMB Risk Portal</title>
    <link rel="stylesheet" href="main.css" />
</head>
<body class="auth-body">
    <div class="auth-container">
        <div class="auth-header">
            <img src="img/logo.png" alt="Logo" class="auth-logo">
            <h1>Reset Password</h1>
            <p>Set a new password for your student account.</p>
        </div>

        <?php if ($msg !== ""): ?>
            <div style="background:#f0fdf4;border:1px solid rgba(22,163,74,0.25);color:#166534;padding:10px 12px;border-radius:10px;text-align:left;margin-top:8px;">
                <?php echo htmlspecialchars($msg); ?>
            </div>
            <div style="margin-top:10px;">
                <a class="auth-btn" href="student_signin.php">Back to Sign In</a>
            </div>
        <?php else: ?>
            <?php if ($error !== ""): ?>
                <div style="background:#fff5f5;border:1px solid rgba(220,38,38,0.25);color:#991b1b;padding:10px 12px;border-radius:10px;text-align:left;margin-top:8px;">
                    <?php echo htmlspecialchars($error); ?>
                </div>
            <?php endif; ?>

            <form class="auth-form" method="POST" action="">
                <label>Email</label>
                <input type="email" name="email" placeholder="student@university.edu" required />

                <label>New Password</label>
                <input type="password" name="password" placeholder="Enter new password" required />

                <label>Confirm New Password</label>
                <input type="password" name="confirm" placeholder="Re-enter new password" required />

                <button type="submit" class="auth-btn">Reset Password</button>
                <a class="forgot-link" href="student_signin.php">Back to Sign In</a>
            </form>
        <?php endif; ?>
    </div>
</body>
</html>

