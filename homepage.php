<!DOCTYPE html>
<?php
session_start();
if (!isset($_SESSION["email"])) {
    header("Location: signin.php");
    exit();
}

require_once "config.php";
$email = $_SESSION["email"];
$stmt = mysqli_prepare($conn, "SELECT fname, lname FROM studentUsers WHERE email = ? LIMIT 1");
if ($stmt) {
    mysqli_stmt_bind_param($stmt, "s", $email);
    mysqli_stmt_execute($stmt);
    mysqli_stmt_bind_result($stmt, $fname, $lname);
    if (mysqli_stmt_fetch($stmt)) {
        $username = htmlspecialchars($fname . ' ' . $lname);
    } else {
        $username = htmlspecialchars($email); // fallback
    }
    mysqli_stmt_close($stmt);
} else {
    $username = htmlspecialchars($email); // fallback
}
?>
<html lang="en">
<head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0" />
    <title>Student Dashboard | PUP SMB Risk Portal</title>
    <link rel="stylesheet" href="main.css" />
</head>

<body class="dashboard-body">

<!-- SIDEBAR -->
<aside class="sidebar" id="sidebar">
    <div class="sidebar-header">
        <img src="img/logo.png" alt="Logo" class="sidebar-logo">
        <h2>PUP SMB</h2>
        <button class="close-btn" id="closeSidebar">&times;</button>
    </div>

    <ul class="sidebar-menu">
        <li id="openReportModal" class="primary-action">Create Report</li>
        <li id="dashboardBtn" class="active">Dashboard</li>
        <li id="announcementsBtn">Announcements</li>
        <li id="requirementsBtn">Requirements</li>
        <li class="logout" id="logoutBtn">Logout</li>
    </ul>
</aside>

<!-- MAIN CONTENT -->
<main class="main-content">

    <!-- TOP BAR -->
    <header class="topbar">
        <button class="menu-btn" id="menuToggle">☰</button>
        <h1>Welcome, <?php echo $username; ?></h1>
        <img src="img/profile.png" alt="Profile" class="profile-icon">
    </header>

    <!-- CREATE REPORT MODAL -->
    <div class="modal-bg" id="reportModal">
        <form class="modal" id="reportForm">

            <h2>Create Report</h2>

            <p class="anon-note">
                Reminder: All reports are <strong>100% anonymous</strong> for your safety.
            </p>

            <label>Report Title <span class="required">*</span></label>
            <input type="text" name="title" id="reportTitle" placeholder="Enter report title" required>

            <label>Category <span class="required">*</span></label>
            <select name="category" id="reportCategory" required>
                <option value="">Select a category</option>
                <option value="Bullying">Bullying</option>
                <option value="Theft">Theft</option>
                <option value="Harassment">Harassment</option>
                <option value="Vandalism">Vandalism</option>
                <option value="Assault">Assault</option>
                <option value="Drug Abuse">Drug Abuse</option>
                <option value="Sexual Harassment">Sexual Harassment</option>
                <option value="Cyberbullying">Cyberbullying</option>
                <option value="Discrimination">Discrimination</option>
                <option value="Other">Other</option>
            </select>

            <!-- URGENCY LEVEL -->
            <label>Urgency Level <span class="required">*</span></label>
            <div class="urgency-group">
                <input type="radio" name="urgency" id="notUrgent" value="Not Urgent" required>
                <label for="notUrgent" class="urgency-btn not-urgent">
                    🟢 Not Urgent
                </label>

                <input type="radio" name="urgency" id="urgent" value="Urgent" required>
                <label for="urgent" class="urgency-btn urgent">
                    🔴 Urgent
                </label>
            </div>

            <label>Details <span class="required">*</span></label>
            <textarea name="description" id="reportDescription" placeholder="Describe the incident..." required></textarea>

            <label>Attach Photo (Optional)</label>
            <input type="file" name="photo" id="reportPhoto" accept="image/*">

            <div class="modal-actions">
                <button type="button" id="closeReportModal" class="cancel-btn">Cancel</button>
                <button type="submit" class="submit-btn">Submit Report</button>
            </div>

        </form>
    </div>

    <!-- DASHBOARD SECTION -->
    <section id="dashboardSection">

        <section class="dashboard-hero">
            <h2>📊 Safety Analytics Dashboard</h2>
            <p>Overview of campus safety reports and student engagement.</p>
        </section>

        <section class="stats analytics">
            <div class="stat-card analytic-card">
                <h3>12</h3>
                <p>Total Reports Submitted</p>
                <span class="trend up">▲ +3 this month</span>
            </div>

            <div class="stat-card analytic-card">
                <h3>8</h3>
                <p>Resolved Reports</p>
                <span class="trend down">▼ 2 pending</span>
            </div>

            <div class="stat-card analytic-card">
                <h3>Low</h3>
                <p>Campus Risk Level</p>
                <span class="status safe">● Safe</span>
            </div>
        </section>

    </section>

    <!-- ANNOUNCEMENTS SECTION -->
<section id="announcementsSection" style="display: none;">

    <!-- STUDENT HANDBOOK -->
    <section class="handbook">
        <h2>PUP Student Handbook</h2>
        <p>Official reference for student rights, responsibilities, and campus policies.</p>

        <iframe 
            src="https://www.pup.edu.ph/studentservices/files/thepupstudenthandbook2014.pdf"
            width="100%"
            height="500px"
            style="border: 1px solid #ccc; border-radius: 8px;">
        </iframe>

        <!-- Links below iframe -->
        <div style="margin-top: 10px; display: flex; gap: 10px; flex-wrap: wrap;">
            <!-- Website Link -->
            <a 
                href="https://www.pup.edu.ph/studentservices/files/thepupstudenthandbook2014.pdf" 
                target="_blank" 
                style="text-decoration: underline; color: #007bff;">
                🌐 View Online
            </a>

            <!-- Download Button -->
            <a 
                href="https://www.pup.edu.ph/studentservices/files/thepupstudenthandbook2014.pdf" 
                download 
                class="primary-btn">
                ⬇ Download
            </a>
        </div>
    </section>

    <!-- ANNOUNCEMENTS -->
    <div class="analytics-panel" id="studentAnnouncementsContainer">
        <!-- Announcements will be populated dynamically -->
    </div>

</section>



    <!-- REQUIREMENTS SECTION -->
<section id="requirementsSection" style="display: none;">
    <h2 class="section-title">📄 Report Requirements (PUPSMB)</h2>

    <p class="anon-note">
        <strong>Important:</strong> All incident reports submitted to the PUP
        Santa Maria Campus must comply with the official documentation requirements.
    </p>

    <div class="analytics-panel">
        <h3>📌 Required Information</h3>
        <ul class="engagement-list">
            <li>✔ Incident title or brief description</li>
            <li>✔ Date filed</li>
            <li>✔ Detailed description of the incident</li>
            <li>✔ Program and section of the concerned student</li>
            <li>✔ Nature of the concern or complaint</li>
            <li>✔ Action taken by the office</li>
            <li>✔ Result or resolution</li>
            <li>✔ Confirmation and signature of the concerned student</li>
        </ul>
    </div>

    <div class="analytics-panel">
        <h3>📥 Official Incident Report Template</h3>
        <p>
            Download the official PUPSMB Incident Report Form below.
            This template must be used for all formal incident documentation.
        </p>

        <a
            href="incident-report-form.html"
            download="PUPSMB-Incident-Report-Form.html"
            class="primary-btn"
        >
            ⬇ Download Incident Report Template
        </a>
    </div>
</section>


</main>

<script src="home.js"></script>
</body>
</html>
