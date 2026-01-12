<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0" />
    <title>Sign In | PUP SMB Risk Portal</title>
    <link rel="stylesheet" href="main.css" />
</head>
<body class="auth-body">

    <div class="auth-container">

        <!-- HEADER -->
        <div class="auth-header">
            <img src="img/logo.png" alt="Logo" class="auth-logo"> <!-- Replaceable -->
            <h1>PUP SMB Risk Portal</h1>
            <p>Secure Access — Sign In or Create Your Account</p>
        </div>

        <!-- ROLE TABS -->
        <div class="role-tabs">
            <button id="studentTab" class="role-tab active">Student</button>
            <button id="adminTab" class="role-tab">Admin</button>
        </div>

        <!-- FORM TABS -->
        <div class="auth-tabs">
            <button id="signinTab" class="auth-tab active">Sign In</button>
            <button id="signupTab" class="auth-tab">Sign Up</button>
        </div>

        <!-- SIGN IN FORM -->
<form id="signinForm" class="auth-form">

    <label>Email / Student ID</label>
    <input type="text" id="signinEmail" placeholder="student@university.edu or Student ID" required>

    <label>Password</label>
    <input type="password" id="signinPassword" placeholder="Enter your password (must be 12+ characters)" required>

    <a class="forgot-link">Forgot Password?</a>

    <button type="submit" id="loginBtn" class="auth-btn">Sign In</button>
</form>


        <!-- SIGN UP FORM -->
        <form id="signupForm" class="auth-form hidden" action="studentRegister.php" method="POST">
          <label>First Name</label>
         <input type="text" name="fname" id="fname" placeholder="Your First name" required>

        <label>Last Name</label>
     <input type="text" name="lname" id="lName" placeholder="Your Last name" required>

          <label>Middle Name</label>
         <input type="text" name="mname" id="mName" placeholder="Your Middle name" required>

        <label>Email</label>
    <input type="email" name="email" id="email" placeholder="student@university.edu or Student ID" required>

          <label>Password</label>
    <input type="password" name="password" id="password" placeholder="Create password (must be 12+ characters)" required>

    <label>Confirm Password</label>
    <input type="password" name="confirm" id="confirm" placeholder="Re-enter password" required>

    <button type="submit" class="auth-btn">Create Account</button>

        </form>

    </div>

    <script src="signin.js?v=<?php echo filemtime(__DIR__ . DIRECTORY_SEPARATOR . 'signin.js'); ?>"></script>

</body>
</html>
