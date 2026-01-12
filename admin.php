<?php
session_start();

// Check if admin is logged in
if (!isset($_SESSION["admin_id"]) || !isset($_SESSION["admin_email"])) {
    header("Location: signin.html");
    exit();
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0" />
    <title>PUPSMB Admin Portal</title>
    <link rel="stylesheet" href="main.css" />
    <link rel="stylesheet" href="admin.css" />
</head>

<body class="admin-body">

<!-- Sidebar -->
<aside class="admin-sidebar">
    <div class="admin-logo">
        <h2>PUPSMB Admin</h2>
    </div>

    <nav class="admin-nav">
        <a href="#" class="active" data-page="dashboard">Dashboard</a>
        <a href="#" data-page="reports">Manage Reports</a>
        <a href="#" data-page="announcements">Announcements</a>
        <a href="#" data-page="requirements">Requirements</a>
        <a href="#" data-page="settings">Settings</a>
        <a href="logout.php" class="logout">Logout</a>
    </nav>
</aside>

<!-- Main Content -->
<main class="admin-main">

<!-- Header -->
<header class="admin-header">
    <button class="mobile-menu-btn" id="menuBtn">☰</button>
    <h1 id="adminPageTitle">Dashboard</h1>
</header>

<!-- PAGE: Dashboard -->
<section class="admin-page" id="dashboardPage">
    <section class="dashboard-hero">
        <h2>📊 Safety Analytics Dashboard</h2>
        <p>Overview of campus safety reports and student engagement.</p>
    </section>

    <section class="stats analytics">
        <div class="stat-card analytic-card">
            <h3 id="totalReports">0</h3>
            <p>Total Reports Submitted</p>
            <span class="trend up" id="reportsTrend">▲ +0 this month</span>
        </div>

        <div class="stat-card analytic-card">
            <h3 id="resolvedReports">0</h3>
            <p>Resolved Reports</p>
            <span class="trend down" id="pendingTrend">▼ 0 pending</span>
        </div>

        <div class="stat-card analytic-card">
            <h3 id="riskLevel">Low</h3>
            <p>Campus Risk Level</p>
            <span class="status safe" id="riskStatus">● Safe</span>
        </div>
    </section>
</section>

<!-- PAGE: Reports -->
<section class="admin-page hidden" id="reportsPage">
    <p class="anon-note"><strong>Anonymous Notice:</strong> All reports are anonymous.</p>
    <h2 class="section-title">All Reports</h2>
    <table class="admin-table" id="allReportsTable">
        <tr>
            <th>Category</th>
            <th>Date</th>
            <th>Status</th>
            <th></th>
        </tr>
    </table>
</section>

<!-- PAGE: Announcements -->
<section class="admin-page hidden" id="announcementsPage">
    <h2 class="section-title">📢 Campus Announcements</h2>

    <p class="anon-note">
        <strong>Important:</strong> Manage announcements here. Students will see them automatically.
    </p>

    <!-- Form to create a new announcement -->
    <form id="announcementForm">
        <label>Title *</label>
        <input type="text" name="title" placeholder="Enter announcement title" required>

        <label>Content *</label>
        <textarea name="content" placeholder="Write the announcement..." required></textarea>

        <label>Tag (Optional)</label>
        <input type="text" name="tag" placeholder="Ex: Welcome, Alert">

        <button type="submit" class="primary-btn">Add Announcement</button>
    </form>

    <!-- List of existing announcements -->
    <div id="adminAnnouncementsList">
        <!-- Dynamically filled with JS -->
    </div>
</section>

<!-- ✅ PAGE: Requirements -->
<section class="admin-page hidden" id="requirementsPage">
    <h2 class="section-title">📄 Report Requirements (Admin Editable)</h2>

    <p class="anon-note">
        <strong>Admin Notice:</strong> You may edit the official report requirements below.
        Changes are saved automatically for this device.
    </p>

    <div class="analytics-panel">
        <h3>📌 Requirement Information</h3>

        <ul class="engagement-list editable-list" id="requirementsList">
            <!-- Editable items will load here -->
        </ul>

        <button class="primary-btn" id="addRequirementBtn">➕ Add Requirement</button>
        <button class="primary-btn" id="saveRequirementsBtn">💾 Save Changes</button>
    </div>

    <div class="analytics-panel">
        <h3>📥 Official Incident Report Template</h3>
        <a href="incident-report-form.html" download="PUPSMB-Incident-Report-Form.html" class="primary-btn">
            ⬇ Download Incident Report Template
        </a>
    </div>
</section>


<!-- PAGE: Settings -->
<section class="admin-page hidden" id="settingsPage">
    <h2 class="section-title">Settings</h2>
</section>

</main>

<script src="admin.js"></script>
</body>
</html>
