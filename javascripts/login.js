$(document).ready(function () {
    // Set footer year dynamically
    const yearEl = document.getElementById("currentYear");
    if (yearEl) {
        yearEl.textContent = new Date().getFullYear();
    }

    // Generate subtle rising golden sparks on the left animation panel
    (function createDivineSparks() {
        const container = document.getElementById("sparkContainer");
        if (!container) return;
        const sparkCount = 18;

        for (let i = 0; i < sparkCount; i++) {
            const spark = document.createElement("span");
            spark.className = "spark";
            const size = Math.random() * 4 + 2;
            spark.style.width = `${size}px`;
            spark.style.height = `${size}px`;
            spark.style.left = `${15 + Math.random() * 70}%`;
            spark.style.top = `${45 + Math.random() * 45}%`;
            spark.style.setProperty("--dur", `${5 + Math.random() * 6}s`);
            spark.style.setProperty("--delay", `${Math.random() * 5}s`);
            container.appendChild(spark);
        }
    })();

    // Password Visibility Toggle
    $("#togglePasswordBtn").on("click", function () {
        const passwordInput = $("#adminPassword");
        const isPassword = passwordInput.attr("type") === "password";
        passwordInput.attr("type", isPassword ? "text" : "password");
        $("#eyeOpenIcon").toggleClass("hidden", isPassword);
        $("#eyeClosedIcon").toggleClass("hidden", !isPassword);
    });

    // Helper function to display clean inline status banners
    function showStatus(type, title, message) {
        const statusBox = $("#statusBox");
        const statusIcon = $("#statusIcon");
        const statusTitle = $("#statusTitle");
        const statusMessage = $("#statusMessage");

        statusBox.attr(
            "class",
            "mb-5 rounded-xl px-4 py-3 text-xs sm:text-sm border transition-all duration-300"
        );

        if (type === "error") {
            statusBox.addClass("bg-red-950/70 border-red-500/50 text-red-200");
            statusIcon.html(
                `<svg class="w-4 h-4 text-red-400" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M12 8v4m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>`
            );
        } else if (type === "success") {
            statusBox.addClass("bg-emerald-950/70 border-emerald-500/50 text-emerald-200");
            statusIcon.html(
                `<svg class="w-4 h-4 text-emerald-400" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>`
            );
        } else {
            statusBox.addClass("bg-amber-950/70 border-amber-500/50 text-amber-200");
            statusIcon.html(
                `<svg class="w-4 h-4 text-amber-400" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>`
            );
        }

        statusTitle.text(title);
        statusMessage.text(message);
        statusBox.removeClass("hidden");
    }

    // AJAX Login Submission
    $("#adminLoginForm").on("submit", function (event) {
        event.preventDefault();

        const email = $("#adminEmail").val().trim();
        const password = $("#adminPassword").val();

        if (!email) {
            showStatus("error", "Email / ID Required", "Please enter your AARADHANAI admin email or ID.");
            $("#adminEmail").focus();
            return;
        }

        if (!password || password.length < 4) {
            showStatus("error", "Password Required", "Please enter your admin password.");
            $("#adminPassword").focus();
            return;
        }

        const submitBtn = $("#submitBtn");
        const submitBtnText = $("#submitBtnText");
        const submitSpinner = $("#submitSpinner");

        // Set Loading State
        submitBtn.prop("disabled", true);
        submitBtnText.text("Verifying...");
        submitSpinner.removeClass("hidden");

        let formData = new FormData(this);

        $.ajax({
            url: "ajax/login.php",
            data: formData,
            type: "POST",
            contentType: false,
            processData: false,
            success: function (data) {
                let response = typeof data === "string" ? JSON.parse(data) : data;

                if (response.success) {
                    showStatus("success", "Welcome Back", response.message);
                    setTimeout(function () {
                        window.location.href = response.redirect || "index.php";
                    }, 700);
                } else {
                    showStatus("error", "Authentication Failed", response.message);
                    submitBtn.prop("disabled", false);
                    submitBtnText.text("Sign In to Portal");
                    submitSpinner.addClass("hidden");
                }
            },
            error: function () {
                showStatus("error", "Server Error", "Unable to connect to the server. Please try again.");
                submitBtn.prop("disabled", false);
                submitBtnText.text("Sign In to Portal");
                submitSpinner.addClass("hidden");
            },
        });
    });
});