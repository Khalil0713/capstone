let selectedRole = "student"; // default
const LOG_ENDPOINT = "http://127.0.0.1:7242/ingest/e4985ed8-f5b1-4103-9a24-b01b62ab29fd";
const LOG_SESSION = "debug-session";
const LOG_RUN = "run1";

// #region agent log
fetch(LOG_ENDPOINT, {
    method: "POST",
    headers: { "Content-Type": "application/json" },
    body: JSON.stringify({
        sessionId: LOG_SESSION,
        runId: LOG_RUN,
        hypothesisId: "Z",
        location: "signin.js:init",
        message: "page_load",
        data: { href: window.location.href, protocol: window.location.protocol },
        timestamp: Date.now(),
    }),
}).catch(() => {});
// #endregion

// ROLE TABS
const studentTab = document.getElementById("studentTab");
const adminTab = document.getElementById("adminTab");

// AUTH TABS & FORMS
const signinTab = document.getElementById("signinTab");
const signupTab = document.getElementById("signupTab");
const signinForm = document.getElementById("signinForm");
const signupForm = document.getElementById("signupForm");
const adminSignupForm = document.getElementById("adminSignupForm");

// ===== ROLE TAB EVENTS =====
studentTab.addEventListener("click", () => {
    selectedRole = "student";
    studentTab.classList.add("active");
    adminTab.classList.remove("active");

    signupTab.style.display = "inline-block";
    signinTab.classList.add("active");
    signupTab.classList.remove("active");
    signinForm.classList.remove("hidden");
    signupForm.classList.add("hidden");
    adminSignupForm.classList.add("hidden");
});

adminTab.addEventListener("click", () => {
    selectedRole = "admin";
    adminTab.classList.add("active");
    studentTab.classList.remove("active");

    signupTab.style.display = "inline-block";
    signinTab.classList.add("active");
    signupTab.classList.remove("active");
    signinForm.classList.remove("hidden");
    signupForm.classList.add("hidden");
    adminSignupForm.classList.add("hidden");
});

// ===== AUTH TAB SWITCHING (Student Only) =====
signinTab.addEventListener("click", () => {
    signinTab.classList.add("active");
    signupTab.classList.remove("active");
    signinForm.classList.remove("hidden");
    signupForm.classList.add("hidden");
    adminSignupForm.classList.add("hidden");
});

signupTab.addEventListener("click", () => {
    if (selectedRole === "student") {
        signupTab.classList.add("active");
        signinTab.classList.remove("active");
        signupForm.classList.remove("hidden");
        signinForm.classList.add("hidden");
        adminSignupForm.classList.add("hidden");
    } else if (selectedRole === "admin") {
        signupTab.classList.add("active");
        signinTab.classList.remove("active");
        adminSignupForm.classList.remove("hidden");
        signinForm.classList.add("hidden");
        signupForm.classList.add("hidden");
    }
});

// ===== SIGN-IN FORM VALIDATION & REDIRECT =====
signinForm.addEventListener("submit", async (e) => {
    e.preventDefault();
    const emailInput = document.getElementById("signinEmail");
    const passwordInput = document.getElementById("signinPassword");

    clearFieldError(emailInput);
    clearFieldError(passwordInput);

    const identifier = emailInput.value.trim();
    const password = passwordInput.value.trim();

    // Validation differs for admin vs student
    if (selectedRole === "admin") {
        // Admin validation - email only
        const emailRegex = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
        if (!emailRegex.test(identifier)) {
            showFieldError(emailInput, "Please enter a valid email address.");
            return;
        }
    } else {
        // Student validation - email or student ID
        const eduRegex = /^[a-zA-Z0-9._%+-]+@([a-zA-Z0-9.-]+\.)?edu(\.ph)?$/;
        const studentIdRegex = /^[A-Za-z0-9_-]{4,50}$/;
        const isEmail = eduRegex.test(identifier);
        const isStudentId = studentIdRegex.test(identifier);

        if (!(isEmail || isStudentId)) {
            showFieldError(emailInput, "Use your institutional email or valid student ID.");
            return;
        }
    }

    if (password.length < 8) {
        showFieldError(passwordInput, "Password must be at least 8 characters.");
        return;
    }

    const payload = new FormData();
    payload.append("action", "login");
    payload.append("email", identifier);
    payload.append("password", password);

   
    fetch(LOG_ENDPOINT, {
        method: "POST",
        headers: { "Content-Type": "application/json" },
        body: JSON.stringify({
            sessionId: LOG_SESSION,
            runId: LOG_RUN,
            hypothesisId: "A",
            location: "signin.js:signin_submit",
            message: "login_submit",
            data: { role: selectedRole, identifierLen: identifier.length },
            timestamp: Date.now(),
        }),
    }).catch(() => {});
    // #endregion

    try {
        // Use different endpoint based on role
        const endpoint = selectedRole === "admin" ? "adminAuth.php" : "studentRegister.php";
        const res = await fetch(endpoint, { method: "POST", body: payload });
        const text = await res.text();

       
        fetch(LOG_ENDPOINT, {
            method: "POST",
            headers: { "Content-Type": "application/json" },
            body: JSON.stringify({
                sessionId: LOG_SESSION,
                runId: LOG_RUN,
                hypothesisId: "A",
                location: "signin.js:signin_response",
                message: "login_response",
                data: { status: res.status, body: text.slice(0, 120), role: selectedRole },
                timestamp: Date.now(),
            }),
        }).catch(() => {});
        // #endregion

        if (text.trim() === "success") {
            // Redirect based on role
            if (selectedRole === "admin") {
                window.location.href = "admin.php";
            } else {
                window.location.href = "homepage.php";
            }
        } else {
            // Better error messages
            let errorMsg = text || "Login failed";
            if (text.trim() === "noemail") {
                errorMsg = "Email not found";
            } else if (text.trim() === "wrongpass") {
                errorMsg = "Incorrect password";
            }
            showFieldError(emailInput, errorMsg);
        }
    } catch (err) {
        
        fetch(LOG_ENDPOINT, {
            method: "POST",
            headers: { "Content-Type": "application/json" },
            body: JSON.stringify({
                sessionId: LOG_SESSION,
                runId: LOG_RUN,
                hypothesisId: "A",
                location: "signin.js:signin_fetch_catch",
                message: "login_fetch_failed",
                data: { error: String(err) },
                timestamp: Date.now(),
            }),
        }).catch(() => {});
    
        showFieldError(emailInput, "Network error");
    }
});

// ===== SIGN-UP FORM VALIDATION =====
signupForm.addEventListener("submit", async (e) => {
    e.preventDefault();

    const emailInput = signupForm.querySelector('input[type="email"]');
    const passwordInput = signupForm.querySelectorAll('input[type="password"]')[0];
    const confirmInput = signupForm.querySelectorAll('input[type="password"]')[1];

    clearFieldError(emailInput);
    clearFieldError(passwordInput);
    clearFieldError(confirmInput);

    const email = emailInput.value.trim();
    const password = passwordInput.value.trim();
    const confirmPassword = confirmInput.value.trim();

    const eduRegex = /^[a-zA-Z0-9._%+-]+@([a-zA-Z0-9.-]+\.)?edu(\.ph)?$/;
    if (!eduRegex.test(email)) {
        showFieldError(emailInput, "Please use your institutional email (.edu or .pup.edu.ph).");
        return;
    }

    if (password.length < 12) {
        showFieldError(passwordInput, "Password must be at least 12 characters.");
        return;
    }

    if (password !== confirmPassword) {
        showFieldError(confirmInput, "Passwords do not match.");
        return;
    }

    const formData = new FormData(signupForm);

   
    fetch(LOG_ENDPOINT, {
        method: "POST",
        headers: { "Content-Type": "application/json" },
        body: JSON.stringify({
            sessionId: LOG_SESSION,
            runId: LOG_RUN,
            hypothesisId: "B",
            location: "signin.js:signup_submit",
            message: "register_submit",
            data: { emailDomainOk: eduRegex.test(email), pwdLen: password.length },
            timestamp: Date.now(),
        }),
    }).catch(() => {});
   

    try {
        const res = await fetch("studentRegister.php", { method: "POST", body: formData });
        const text = await res.text();

       
        fetch(LOG_ENDPOINT, {
            method: "POST",
            headers: { "Content-Type": "application/json" },
            body: JSON.stringify({
                sessionId: LOG_SESSION,
                runId: LOG_RUN,
                hypothesisId: "B",
                location: "signin.js:signup_response",
                message: "register_response",
                data: { status: res.status, body: text.slice(0, 120) },
                timestamp: Date.now(),
            }),
        }).catch(() => {});
       

        if (text.trim() === "registered") {
            alert("Account created successfully!");
            signupForm.reset();
            signupTab.click();
        } else {
            showFieldError(emailInput, text || "Sign up failed");
        }
    } catch (err) {
        
        fetch(LOG_ENDPOINT, {
            method: "POST",
            headers: { "Content-Type": "application/json" },
            body: JSON.stringify({
                sessionId: LOG_SESSION,
                runId: LOG_RUN,
                hypothesisId: "B",
                location: "signin.js:signup_fetch_catch",
                message: "register_fetch_failed",
                data: { error: String(err) },
                timestamp: Date.now(),
            }),
        }).catch(() => {});
        
        showFieldError(emailInput, "Network error");
    }
});

// ===== ADMIN SIGN-UP FORM VALIDATION =====
adminSignupForm.addEventListener("submit", async (e) => {
    e.preventDefault();

    const emailInput = adminSignupForm.querySelector('input[type="email"]');
    const passwordInput = adminSignupForm.querySelectorAll('input[type="password"]')[0];
    const confirmInput = adminSignupForm.querySelectorAll('input[type="password"]')[1];

    clearFieldError(emailInput);
    clearFieldError(passwordInput);
    clearFieldError(confirmInput);

    const email = emailInput.value.trim();
    const password = passwordInput.value.trim();
    const confirmPassword = confirmInput.value.trim();

    // Basic email validation
    const emailRegex = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
    if (!emailRegex.test(email)) {
        showFieldError(emailInput, "Please enter a valid email address.");
        return;
    }

    if (password.length < 12) {
        showFieldError(passwordInput, "Password must be at least 12 characters.");
        return;
    }

    if (password !== confirmPassword) {
        showFieldError(confirmInput, "Passwords do not match.");
        return;
    }

    const formData = new FormData(adminSignupForm);

    try {
        const res = await fetch("adminAuth.php", { method: "POST", body: formData });
        const text = await res.text();

        if (text.trim() === "registered") {
            alert("Admin account created successfully!");
            adminSignupForm.reset();
            signinTab.click();
        } else {
            showFieldError(emailInput, text || "Sign up failed");
        }
    } catch (err) {
        showFieldError(emailInput, "Network error");
    }
});

// ===== FIELD ERROR HANDLING =====
function showFieldError(input, message) {
    const errorDiv = document.createElement("div");
    errorDiv.className = "field-error";
    errorDiv.textContent = message;
    errorDiv.style.color = "red";
    errorDiv.style.fontSize = "0.9rem";
    errorDiv.style.marginTop = "2px";

    input.parentNode.insertBefore(errorDiv, input.nextSibling);

    // Highlight input border red
    input.style.borderColor = "red";
}

function clearFieldError(input) {
    const next = input.nextSibling;
    if (next && next.classList && next.classList.contains("field-error")) {
        next.remove();
    }

    // Reset input border
    input.style.borderColor = "";
}
