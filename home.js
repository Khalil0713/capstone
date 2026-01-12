document.addEventListener("DOMContentLoaded", () => {

    // Announcements data (shared with admin via localStorage)
    let announcements = JSON.parse(localStorage.getItem('announcements')) || [
        {
            title: "Welcome Freshmen!",
            content: "We are excited to welcome our new students this semester. Orientation starts Monday.",
            tag: "Welcome",
            date: "Jan 9, 2026"
        },
        {
            title: "Campus Safety Drill",
            content: "A safety drill will be conducted on Jan 10, 2026. Participation is mandatory for all.",
            tag: "Alert",
            date: "Jan 8, 2026"
        }
    ];

    // Function to populate student announcements
    function populateStudentAnnouncements() {
        // Reload from localStorage in case admin updated them
        announcements = JSON.parse(localStorage.getItem('announcements')) || announcements;
        
        const container = document.getElementById("studentAnnouncementsContainer");
        if (!container) return;

        let html = "<h2>📢 Campus Announcements</h2>";
        announcements.forEach(a => {
            html += `
                <div class="announcement-card">
                    <span class="announcement-tag ${a.tag.toLowerCase()}">${a.tag}</span>
                    <h3>${a.title}</h3>
                    <p>${a.content}</p>
                    <small>Posted on ${a.date}</small>
                </div>
            `;
        });
        container.innerHTML = html;
    }

    // Initialize announcements on page load
    populateStudentAnnouncements();

    // Sidebar toggle (mobile)
    const menuToggle = document.getElementById("menuToggle");
    const closeSidebar = document.getElementById("closeSidebar");
    const sidebar = document.getElementById("sidebar");

    if (menuToggle && sidebar) {
        menuToggle.addEventListener("click", () => {
            sidebar.classList.toggle("open");
        });
    }

    if (closeSidebar && sidebar) {
        closeSidebar.addEventListener("click", () => {
            sidebar.classList.remove("open");
        });
    }

    // Modal controls
    const openReportModal = document.getElementById("openReportModal");
    const closeReportModal = document.getElementById("closeReportModal");
    const reportModal = document.getElementById("reportModal");

    if (openReportModal) {
        openReportModal.addEventListener("click", () => {
            reportModal.style.display = "flex";
        });
    }

    if (closeReportModal) {
        closeReportModal.addEventListener("click", () => {
            reportModal.style.display = "none";
        });
    }

    // Logout
    const logoutBtn = document.getElementById("logoutBtn");
    if (logoutBtn) {
        logoutBtn.addEventListener("click", () => {
            window.location.href = "signin.html";
        });
    }

    // Section toggling
    const dashboardBtn = document.getElementById("dashboardBtn");
    const announcementsBtn = document.getElementById("announcementsBtn");
    const requirementsBtn = document.getElementById("requirementsBtn");

    const dashboardSection = document.getElementById("dashboardSection");
    const announcementsSection = document.getElementById("announcementsSection");
    const requirementsSection = document.getElementById("requirementsSection");

    const allSections = [dashboardSection, announcementsSection, requirementsSection];
    const allBtns = [dashboardBtn, announcementsBtn, requirementsBtn];

    function showSection(sectionToShow, btnToActivate) {
        allSections.forEach(sec => sec.style.display = "none");
        sectionToShow.style.display = "block";

        allBtns.forEach(btn => btn.classList.remove("active"));
        btnToActivate.classList.add("active");
    }

    if (dashboardBtn && announcementsBtn && requirementsBtn) {
        dashboardBtn.addEventListener("click", () => showSection(dashboardSection, dashboardBtn));
        announcementsBtn.addEventListener("click", () => showSection(announcementsSection, announcementsBtn));
        requirementsBtn.addEventListener("click", () => showSection(requirementsSection, requirementsBtn));
    }

    // Form validation and submission
    const reportForm = document.getElementById("reportForm");

    if (reportForm) {
        reportForm.addEventListener("submit", async (e) => {
            e.preventDefault();

            const requiredFields = reportForm.querySelectorAll("[required]");
            let valid = true;

            requiredFields.forEach(field => {
                if (!field.value.trim()) {
                    field.style.border = "2px solid red";
                    valid = false;
                } else {
                    field.style.border = "";
                }
            });

            if (!valid) {
                alert("Please complete all required fields.");
                return;
            }

            // Prepare form data
            const formData = new FormData(reportForm);

            try {
                const response = await fetch("saveReport.php", {
                    method: "POST",
                    body: formData
                });

                const responseText = await response.text();
                let result = {};
                try {
                    result = JSON.parse(responseText);
                } catch {
                    throw new Error("Invalid JSON response");
                }

                if (result.success) {
                    alert("Report submitted successfully!");
                    reportForm.reset();
                    reportModal.style.display = "none";
                } else {
                    alert("Error: " + (result.message || "Failed to submit report"));
                }
            } catch (error) {
                console.error("Error:", error);
                alert("Network error. Please try again.");
            }
        });
    }

});
