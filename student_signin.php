<?php
ob_start();
session_start();
require_once "config.php";

// Already signed in
if (isset($_SESSION["email"])) {
    header("Location: homepage.php");
    exit();
}

$error = "";

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $email = isset($_POST["email"]) ? trim($_POST["email"]) : "";
    $password = isset($_POST["password"]) ? (string)$_POST["password"] : "";

    if ($email === "" || $password === "") {
        $error = "Please enter your email and password.";
    } else {
        $stmt = mysqli_prepare($conn, "SELECT id, password FROM studentUsers WHERE email = ? LIMIT 1");
        if (!$stmt) {
            $error = "Database error: " . mysqli_error($conn);
        } else {
            mysqli_stmt_bind_param($stmt, "s", $email);
            mysqli_stmt_execute($stmt);
            mysqli_stmt_bind_result($stmt, $userId, $hash);

            if (!mysqli_stmt_fetch($stmt)) {
                $error = "Email not found.";
                mysqli_stmt_close($stmt);
            } else {
                mysqli_stmt_close($stmt);

                $ok = false;
                $usedLegacy = false;

                $hashStr = is_string($hash) ? $hash : "";
                $looksBcrypt = ($hashStr !== "" && strpos($hashStr, '$') === 0);

                // Detect common truncation issue (bcrypt hashes are ~60 chars)
                if ($looksBcrypt && strlen($hashStr) < 55) {
                    $error = "Your saved password looks corrupted (database column too short before). Please reset your password.";
                } else {
                    if ($looksBcrypt) {
                        $ok = password_verify($password, $hashStr);
                    } else {
                        // Legacy fallback: md5 or plaintext
                        $ok = (md5($password) === $hashStr) || ($password === $hashStr);
                        $usedLegacy = $ok;
                    }

                    if ($ok) {
                        $_SESSION["user_id"] = (int)$userId;
                        $_SESSION["email"] = $email;

                        // Upgrade legacy hashes to bcrypt
                        if ($usedLegacy) {
                            $newHash = password_hash($password, PASSWORD_DEFAULT);
                            $u = mysqli_prepare($conn, "UPDATE studentUsers SET password = ? WHERE id = ?");
                            if ($u) {
                                mysqli_stmt_bind_param($u, "si", $newHash, $userId);
                                mysqli_stmt_execute($u);
                                mysqli_stmt_close($u);
                            }
                        }

                        header("Location: homepage.php");
                        exit();
                    }

                    $error = "Incorrect password.";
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
    <title>Student Sign In | PUP SMB Risk Portal</title>
    <link rel="stylesheet" href="main.css" />
</head>
<body class="auth-body">
    <div class="auth-container">
        <div class="auth-header">
            <img src="img/logo.png" alt="Logo" class="auth-logo">
            <h1>Student Sign In</h1>
            <p>Enter your student account credentials.</p>
        </div>

        <?php if ($error !== ""): ?>
            <div style="background:#fff5f5;border:1px solid rgba(220,38,38,0.25);color:#991b1b;padding:10px 12px;border-radius:10px;text-align:left;margin-top:8px;">
                <?php echo htmlspecialchars($error); ?>
            </div>
        <?php endif; ?>

        <form class="auth-form" method="POST" action="">
            <label>Email</label>
            <input type="email" name="email" placeholder="student@university.edu" required />

            <label>Password</label>
            <input type="password" name="password" placeholder="Enter your password" required />

            <a class="forgot-link" href="student_reset.php">Forgot Password?</a>

            <button type="submit" class="auth-btn">Sign In</button>
        </form>
    </div>
</body>
</html>

