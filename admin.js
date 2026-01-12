/**
 * PUPSMB Admin Portal - Unified Logic (CLEAN)
 * Pages: Dashboard, Reports, Announcements, Requirements, Settings
 */

// ================= DATA SOURCE =================
let reports = [];

// Load announcements from localStorage or use defaults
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

console.log("Initial announcements loaded:", announcements);

// ================= NAVIGATION & SIDEBAR =================
const navLinks = document.querySelectorAll(".admin-nav a[data-page]");
const pages = document.querySelectorAll(".admin-page");
const pageTitle = document.getElementById("adminPageTitle");
const menuBtn = document.getElementById("menuBtn");
const adminSidebar = document.querySelector(".admin-sidebar");

navLinks.forEach(link => {
    link.addEventListener("click", e => {
        if (link.classList.contains("logout")) return;

        e.preventDefault();

        navLinks.forEach(nav => nav.classList.remove("active"));
        link.classList.add("active");

        pages.forEach(page => page.classList.add("hidden"));

        const targetId = link.dataset.page + "Page";
        const targetPage = document.getElementById(targetId);

        if (targetPage) {
            targetPage.classList.remove("hidden");
            pageTitle.textContent = link.textContent;
        } else {
            console.error("Page not found:", targetId);
        }

        if (link.dataset.page === "reports") {
            fetchReports();
        }

        if (link.dataset.page === "announcements") {
            // Attach form listener when announcements page is shown
            console.log("Navigating to announcements page");
            // Use setTimeout to ensure the page is fully visible
            setTimeout(() => {
                attachAnnouncementFormListener();
                populateAdminAnnouncements();
            }, 50);
        }

        adminSidebar.classList.remove("active");
    });
});

if (menuBtn) {
    menuBtn.addEventListener("click", () => {
        adminSidebar.classList.toggle("active");
    });
}

const adminCloseSidebar = document.getElementById("adminCloseSidebar");
if (adminCloseSidebar) {
    adminCloseSidebar.addEventListener("click", () => {
        adminSidebar.classList.remove("active");
    });
}

// ================= MODAL (REPORT VIEW) =================
function injectModalHTML() {
    if (document.getElementById("reportModal")) return;

    const modalHTML = `
    <div id="reportModal" class="modal-overlay" style="display:none; position:fixed; inset:0; background:rgba(0,0,0,0.6); z-index:9999; justify-content:center; align-items:center;">
        <div style="background:#fff; width:90%; max-width:500px; border-radius:8px; overflow:hidden;">
            <div style="background:#800000; color:#fff; padding:15px; display:flex; justify-content:space-between;">
                <h3>Report Details</h3>
                <span id="closeModal" style="cursor:pointer;font-size:20px;">&times;</span>
            </div>
            <div style="padding:20px;">
                <p><strong>Category:</strong> <span id="detCategory"></span></p>
                <p><strong>Date:</strong> <span id="detDate"></span></p>
                <p><strong>Status:</strong> <span id="detStatus"></span></p>
                <hr>
                <p id="detDesc" style="background:#f4f4f4;padding:10px;border-radius:4px;"></p>
            </div>
            <div style="padding:15px;text-align:right;">
                <button id="closeModalBtn" class="primary-btn">Close</button>
            </div>
        </div>
    </div>
    `;

    document.body.insertAdjacentHTML("beforeend", modalHTML);

    document.getElementById("closeModal").onclick = closeModal;
    document.getElementById("closeModalBtn").onclick = closeModal;
}

function viewReport(id) {
    const report = reports.find(r => r.id === id);
    if (!report) return;

    document.getElementById("detCategory").textContent = report.category || "N/A";
    document.getElementById("detDate").textContent = report.date || "N/A";
    document.getElementById("detStatus").textContent = report.status || "Pending";
    document.getElementById("detDesc").textContent = report.description || "No description";

    document.getElementById("reportModal").style.display = "flex";
}

function closeModal() {
    document.getElementById("reportModal").style.display = "none";
}

// ================= DASHBOARD =================
function updateDashboardStats() {
    const total = reports.length;
    const resolved = reports.filter(r => r.status === "Resolved").length;
    const review = reports.filter(r => r.status === "Under Review").length;
    const pending = reports.filter(r => r.status === "Pending").length;
    const safeTotal = total || 1;

    document.getElementById("totalReports").textContent = total;
    document.getElementById("resolvedReports").textContent = resolved;
    document.getElementById("pendingTrend").textContent = `▼ ${pending} pending`;

    setBar("resolvedBar", resolved, safeTotal);
    setBar("reviewBar", review, safeTotal);
    setBar("pendingBar", pending, safeTotal);
}

function setBar(id, value, total) {
    const percent = Math.round((value / total) * 100);
    const bar = document.getElementById(id);
    if (bar) {
        bar.style.width = percent + "%";
        bar.textContent = percent + "%";
    }
}

// ================= REPORTS TABLE =================
function populateReports() {
    const table = document.getElementById("allReportsTable");
    if (!table) return;

    table.innerHTML = `
        <tr>
            <th>Category</th>
            <th>Date</th>
            <th>Status</th>
            <th></th>
        </tr>
    `;

    if (reports.length === 0) {
        table.innerHTML += `<tr><td colspan="4" style="text-align:center;">No reports found</td></tr>`;
        return;
    }

    reports.forEach(r => {
        table.innerHTML += `
            <tr>
                <td>${r.category}</td>
                <td>${r.date}</td>
                <td>${r.status}</td>
                <td><button class="view-btn" onclick="viewReport(${r.id})">View</button></td>
            </tr>
        `;
    });
}

// ================= ANNOUNCEMENTS =================
function populateAnnouncements() {
    const list = document.getElementById("announcementList");
    if (!list) return;

    list.innerHTML = "";
    announcements.forEach(a => {
        list.innerHTML += `<div class="analytics-panel"><h4>${a.title}</h4><p>${a.content}</p></div>`;
    });
}

// Attach announcement form listener
function attachAnnouncementFormListener() {
    const announcementForm = document.getElementById("announcementForm");
    console.log("Looking for announcement form:", announcementForm);
    console.log("Current page visibility - announcementsPage:", document.getElementById("announcementsPage")?.classList.contains("hidden"));
    
    if (!announcementForm) {
        console.log("Announcement form not found!");
        return;
    }
    
    if (announcementForm.hasListener) {
        console.log("Form already has listener");
        return;
    }
    
    console.log("Attaching form listener");
    announcementForm.hasListener = true; // Mark as having listener
    announcementForm.addEventListener("submit", handleAnnouncementSubmit);
}

function handleAnnouncementSubmit(e) {
    console.log("Form submitted!");
    console.log("Event target:", e.target);
    console.log("Event type:", e.type);
    
    e.preventDefault();
    e.stopPropagation();
    
    const formData = new FormData(e.target);
    const title = formData.get("title");
    const content = formData.get("content");
    const tag = formData.get("tag") || "General";
    
    console.log("Form data extracted:", { title, content, tag });
    
    // Basic validation
    if (!title || !content) {
        console.log("Validation failed - missing title or content");
        alert("Please fill in both title and content fields.");
        return;
    }
    
    console.log("Validation passed, creating announcement");
    
    // Add new announcement to the array
    const newAnnouncement = {
        title: title.trim(),
        content: content.trim(),
        tag: tag.trim(),
        date: new Date().toLocaleDateString()
    };
    
    console.log("New announcement object:", newAnnouncement);
    
    announcements.unshift(newAnnouncement);
    console.log("Added to announcements array:", announcements);
    
    // Save to localStorage
    try {
        localStorage.setItem('announcements', JSON.stringify(announcements));
        console.log("Saved to localStorage successfully");
    } catch (error) {
        console.error("Error saving to localStorage:", error);
    }
    
    // Clear the form
    e.target.reset();
    console.log("Form reset");
    
    // Update the admin announcements list
    populateAdminAnnouncements();
    console.log("Admin announcements updated");
    
    // Update student announcements too (if on the same domain)
    if (typeof populateStudentAnnouncements === 'function') {
        populateStudentAnnouncements();
        console.log("Student announcements updated");
    }
    
    // Show success message
    alert("Announcement created successfully!");
    console.log("Success message shown");
}

// Populate admin announcements list
function populateAdminAnnouncements() {
    const list = document.getElementById("adminAnnouncementsList");
    if (!list) return;

    list.innerHTML = "";
    announcements.forEach((a, index) => {
        list.innerHTML += `
            <div class="announcement-card">
                <span class="announcement-tag ${a.tag.toLowerCase()}">${a.tag}</span>
                <h3>${a.title}</h3>
                <p>${a.content}</p>
                <small>Posted on ${a.date}</small>
                <button class="edit-btn" onclick="editAnnouncement(${index})">Edit</button>
                <button class="delete-btn" onclick="deleteAnnouncement(${index})">Delete</button>
            </div>
        `;
    });
}

// Edit announcement
function editAnnouncement(index) {
    const announcement = announcements[index];
    // For now, just show an alert. Could be enhanced with a modal
    alert(`Edit functionality for: ${announcement.title}\n\nThis feature can be enhanced with a modal dialog.`);
}

// Delete announcement
function deleteAnnouncement(index) {
    if (confirm("Are you sure you want to delete this announcement?")) {
        announcements.splice(index, 1);
        localStorage.setItem('announcements', JSON.stringify(announcements));
        populateAdminAnnouncements();
    }
}

// ================= FETCH REPORTS =================
async function fetchReports() {
    try {
        const res = await fetch("getReports.php");
        const data = await res.json();

        if (data.success) {
            reports = data.reports || [];
        } else {
            reports = [];
        }

        updateDashboardStats();
        populateReports();
    } catch (err) {
        console.error("Fetch error:", err);
        reports = [];
        updateDashboardStats();
        populateReports();
    }
}

// ================= INIT =================
document.addEventListener("DOMContentLoaded", () => {
    injectModalHTML();
    fetchReports();
    populateAnnouncements();
    populateAdminAnnouncements();
    
    // Check for announcement form periodically (in case it's loaded dynamically)
    const checkFormInterval = setInterval(() => {
        const form = document.getElementById("announcementForm");
        if (form && !form.hasListener) {
            console.log("Found announcement form during periodic check");
            attachAnnouncementFormListener();
            clearInterval(checkFormInterval);
        }
    }, 500);
    
    // Clear interval after 10 seconds
    setTimeout(() => clearInterval(checkFormInterval), 10000);
});



// ===== EDITABLE REQUIREMENTS (ADMIN ONLY) =====
const defaultRequirements = [
    "Incident title or brief description",
    "Date filed",
    "Detailed description of the incident",
    "Program and section of the student",
    "Nature of the concern or complaint",
    "Action taken by the office",
    "Result or resolution",
    "Confirmation and signature of the student"
];

function loadRequirements() {
    const list = document.getElementById("requirementsList");
    if (!list) return;

    const saved = JSON.parse(localStorage.getItem("adminRequirements")) || defaultRequirements;
    list.innerHTML = "";

    saved.forEach(text => addRequirementItem(text));
}

function addRequirementItem(text = "New requirement") {
    const list = document.getElementById("requirementsList");
    const li = document.createElement("li");

    li.innerHTML = `
        <span contenteditable="true">${text}</span>
        <button class="remove-btn">✖</button>
    `;

    li.querySelector(".remove-btn").onclick = () => li.remove();
    list.appendChild(li);
}

function saveRequirements() {
    const items = document.querySelectorAll("#requirementsList span");
    const data = Array.from(items).map(i => i.innerText.trim()).filter(Boolean);

    localStorage.setItem("adminRequirements", JSON.stringify(data));
    alert("Requirements saved successfully ✔");
}

// Events
document.addEventListener("DOMContentLoaded", () => {
    loadRequirements();

    const addBtn = document.getElementById("addRequirementBtn");
    const saveBtn = document.getElementById("saveRequirementsBtn");

    if (addBtn) addBtn.onclick = () => addRequirementItem();
    if (saveBtn) saveBtn.onclick = saveRequirements;
});
