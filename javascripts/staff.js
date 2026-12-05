
(function () {
    "use strict";

    /* ---------- SIDEBAR ---------- */

    const sidebar = document.getElementById("sidebar");
    const overlay = document.getElementById("sidebarOverlay");
    const openBtn = document.getElementById("openSidebarBtn");
    const closeBtn = document.getElementById("closeSidebarBtn");

    openBtn?.addEventListener("click", () => {
        sidebar?.classList.remove("-translate-x-full");
        overlay?.classList.remove("hidden");
    });

    closeBtn?.addEventListener("click", closeSidebar);
    overlay?.addEventListener("click", closeSidebar);

    function closeSidebar() {
        sidebar?.classList.add("-translate-x-full");
        overlay?.classList.add("hidden");
    }

    /* ---------- TOPBAR DROPDOWN ---------- */

    const dropdownWrapper = document.getElementById("adminDropdownWrapper");
    const dropdownBtn = document.getElementById("adminDropdownBtn");
    const dropdownMenu = document.getElementById("adminDropdownMenu");
    const dropdownChevron = document.getElementById("adminDropdownChevron");

    function toggleDropdown(forceState) {
        if (!dropdownMenu || !dropdownBtn) return;

        const isOpen = typeof forceState === "boolean"
            ? forceState
            : dropdownMenu.classList.contains("hidden");

        dropdownMenu.classList.toggle("hidden", !isOpen);
        dropdownBtn.setAttribute("aria-expanded", isOpen ? "true" : "false");
        dropdownChevron?.classList.toggle("rotate-180", isOpen);
    }

    dropdownBtn?.addEventListener("click", (e) => {
        e.stopPropagation();
        toggleDropdown();
    });

    document.addEventListener("click", (e) => {
        if (dropdownWrapper && !dropdownWrapper.contains(e.target)) {
            toggleDropdown(false);
        }
    });

    /* ---------- LIVE SEARCH ---------- */

    const searchInput = document.getElementById("staffSearch");

    searchInput?.addEventListener("input", () => {
        const query = searchInput.value.trim().toLowerCase();

        document.querySelectorAll(".staff-row, .staff-card").forEach((item) => {
            const text = (item.dataset.search || "").toLowerCase();

            item.style.display = text.includes(query) ? "" : "none";
        });
    });

    /* ---------- STAFF FORM DOM ---------- */

    const form = document.getElementById("staffForm");

    if (!form) return;

    const staffModal = document.getElementById("staffModalOverlay");
    const staffModalTitle = document.getElementById("staffModalTitle");

    const staffIdInput = document.getElementById("staff_id");
    const nameInput = document.getElementById("staff_name");
    const roleInput = document.getElementById("staff_role");
    const emailInput = document.getElementById("staff_email");
    const mobileInput = document.getElementById("staff_mobile");
    const pwdInput = document.getElementById("staff_password");
    const statusInput = document.getElementById("staff_status");
    const csrfInput = document.getElementById("csrf_token");

    const pwdReqStar = document.getElementById("pwdReqStar");
    const pwdEditHint = document.getElementById("pwdEditHint");

    const saveBtn = document.getElementById("saveStaffBtn");
    const saveBtnText = document.getElementById("saveStaffBtnText");

    const togglePwdBtn = document.getElementById("toggleStaffPwd");

    let isSaving = false;
    let isProcessing = false;

    /* ---------- LOADING STATE ---------- */

    function setLoading(loading) {
        isSaving = loading;

        saveBtn.disabled = loading;

        saveBtnText.innerHTML = loading
            ? '<span class="btn-spinner"></span> Saving...'
            : "Save Staff Account";
    }

    /* ---------- COMMON MESSAGE MODAL ---------- */

    const msgModal = document.getElementById("msgModalOverlay");
    const msgTitle = document.getElementById("msgModalTitle");
    const msgText = document.getElementById("msgModalText");
    const msgOkBtn = document.getElementById("msgModalOk");

    let reloadOnClose = false;

    function showMsg(title, message, reload = false) {
        msgTitle.textContent = title;
        msgText.textContent = message;

        reloadOnClose = reload;

        msgModal.classList.add("show");
        msgModal.setAttribute("aria-hidden", "false");
    }

    function closeMsg() {
        msgModal.classList.remove("show");
        msgModal.setAttribute("aria-hidden", "true");

        if (reloadOnClose) {
            window.location.reload();
        }
    }

    msgOkBtn?.addEventListener("click", closeMsg);

    /* ---------- COMMON AJAX REQUEST ---------- */

    async function sendStaffRequest(fd) {

        const response = await fetch("ajax/staff-save.php", {
            method: "POST",
            body: fd,
            credentials: "same-origin",
            cache: "no-store",
            headers: {
                "Accept": "application/json"
            }
        });

        let data;

        try {
            data = await response.json();
        } catch (e) {

            if (response.status === 404) {
                throw new Error(
                    "Missing file: ajax/staff-save.php"
                );
            }

            throw new Error("Unexpected server response.");
        }

        if (!response.ok || !data.success) {
            throw new Error(
                data.message || "Unable to complete the request."
            );
        }

        return data;
    }

    /* ---------- PASSWORD VALIDATION ---------- */

    const pwdStrengthBox = document.getElementById("pwdStrengthBox");
    const pwdStrengthLabel = document.getElementById("pwdStrengthLabel");
    const pwdStrengthBar = document.getElementById("pwdStrengthBar");

    function checkPassword(password) {

        const bytes = new TextEncoder().encode(password).length;

        const rules = {
            len: bytes >= 8 && bytes <= 72,
            upper: /[A-Z]/.test(password),
            lower: /[a-z]/.test(password),
            num: /[0-9]/.test(password),
            sym: /[^A-Za-z0-9]/.test(password)
        };

        const score = Object.values(rules).filter(Boolean).length;

        return {
            rules,
            score,
            valid: score === 5 && !password.includes("\0")
        };
    }

    function renderPasswordStrength() {

        const password = pwdInput.value;
        const isEdit = Number(staffIdInput.value) > 0;

        if (isEdit && password === "") {
            pwdStrengthBox?.classList.add("hidden");
            return;
        }

        pwdStrengthBox?.classList.remove("hidden");

        const { rules, score } = checkPassword(password);

        const labels = {
            len: "8–72 bytes",
            upper: "1 Uppercase letter (A–Z)",
            lower: "1 Lowercase letter (a–z)",
            num: "1 Number (0–9)",
            sym: "1 Special symbol (!@#$%^&*)"
        };

        Object.entries(rules).forEach(([key, passed]) => {

            const item = document.getElementById("rule-" + key);

            if (!item) return;

            item.className = passed
                ? "text-emerald-700 font-semibold flex items-center gap-1.5"
                : "text-stone-400 flex items-center gap-1.5";

            item.textContent =
                (passed ? "✓ " : "○ ") + labels[key];
        });

        const strengthLabels = [
            "Enter password",
            "Very Weak",
            "Weak",
            "Fair",
            "Good (Almost)",
            "Strong"
        ];

        const barColor = score === 5
            ? "bg-emerald-600"
            : score >= 3
                ? "bg-amber-500"
                : "bg-red-500";

        const textColor = score === 5
            ? "text-emerald-700"
            : score >= 3
                ? "text-amber-700"
                : score === 0
                    ? "text-stone-500"
                    : "text-red-600";

        if (pwdStrengthBar) {
            pwdStrengthBar.style.width = (score * 20) + "%";

            pwdStrengthBar.className =
                "h-full transition-all duration-200 " + barColor;
        }

        if (pwdStrengthLabel) {
            pwdStrengthLabel.textContent = strengthLabels[score];
            pwdStrengthLabel.className = textColor;
        }
    }

    pwdInput?.addEventListener("input", renderPasswordStrength);
    pwdInput?.addEventListener("focus", renderPasswordStrength);

    /* ---------- SHOW / HIDE PASSWORD ---------- */

    togglePwdBtn?.addEventListener("click", () => {

        const isPassword = pwdInput.type === "password";

        pwdInput.type = isPassword ? "text" : "password";

        togglePwdBtn.textContent = isPassword ? "Hide" : "Show";
    });

    /* ---------- GET ALLOWED PAGES ---------- */

    function getAllowedPages(data) {

        let pages = data?.allowed_pages || [];

        if (typeof pages === "string") {
            try {
                pages = JSON.parse(pages);
            } catch (e) {
                pages = [];
            }
        }

        return Array.isArray(pages) ? pages : [];
    }

    /* ---------- ADD / EDIT STAFF MODAL ---------- */

    function openStaffModal(data = null) {

        if (isSaving || isProcessing) return;

        form.reset();

        pwdInput.value = "";
        pwdInput.type = "password";

        if (togglePwdBtn) {
            togglePwdBtn.textContent = "Show";
        }

        const allowedPages = getAllowedPages(data);

        form.querySelectorAll(".page-perm-cb").forEach((cb) => {
            cb.checked = allowedPages.includes(cb.value);
        });

        if (data) {

            staffModalTitle.textContent = "Edit Staff Account";

            staffIdInput.value = data.id;
            nameInput.value = data.name || "";
            roleInput.value = data.role_label || "";
            emailInput.value = data.email || "";
            mobileInput.value = data.mobile || "";

            statusInput.checked = Number(data.status) === 1;

            pwdInput.required = false;

            pwdReqStar?.classList.add("hidden");
            pwdEditHint?.classList.remove("hidden");
            pwdStrengthBox?.classList.add("hidden");

        } else {

            staffModalTitle.textContent = "Add New Staff Account";

            staffIdInput.value = "0";

            statusInput.checked = true;
            pwdInput.required = true;

            pwdReqStar?.classList.remove("hidden");
            pwdEditHint?.classList.add("hidden");

            renderPasswordStrength();
        }

        staffModal.classList.add("show");
        staffModal.setAttribute("aria-hidden", "false");
    }

    function closeStaffModal() {

        if (isSaving) return;

        staffModal.classList.remove("show");
        staffModal.setAttribute("aria-hidden", "true");

        pwdInput.value = "";
    }

    document.getElementById("openAddStaffBtn")
        ?.addEventListener("click", () => openStaffModal());

    document.getElementById("closeStaffModalBtn")
        ?.addEventListener("click", closeStaffModal);

    document.getElementById("cancelStaffModalBtn")
        ?.addEventListener("click", closeStaffModal);

    /* ---------- EDIT STAFF ---------- */

    document.querySelectorAll(".edit-staff-btn").forEach((btn) => {

        btn.addEventListener("click", () => {

            try {
                openStaffModal(JSON.parse(btn.dataset.staff));
            } catch (e) {
                showMsg("Error", "Unable to load staff details.");
            }
        });
    });

    /* ---------- SELECT / CLEAR ALL PAGES ---------- */

    document.getElementById("selectAllPagesBtn")
        ?.addEventListener("click", () => {

            form.querySelectorAll(".page-perm-cb").forEach((cb) => {
                cb.checked = true;
            });
        });

    document.getElementById("clearAllPagesBtn")
        ?.addEventListener("click", () => {

            form.querySelectorAll(".page-perm-cb").forEach((cb) => {
                cb.checked = false;
            });
        });

    /* ---------- SAVE STAFF ---------- */

    form.addEventListener("submit", async (e) => {

        e.preventDefault();

        if (isSaving || isProcessing) return;

        const isNew = Number(staffIdInput.value) === 0;

        const name = nameInput.value.trim();
        const role = roleInput.value.trim();
        const email = emailInput.value.trim().toLowerCase();
        const mobile = mobileInput.value.trim();
        const password = pwdInput.value;

        const selectedPages = [
            ...form.querySelectorAll(".page-perm-cb:checked")
        ];

        if (!name) {
            return showMsg(
                "Validation Error",
                "Staff name is required."
            );
        }

        if (!role) {
            return showMsg(
                "Validation Error",
                "Role / Designation is required."
            );
        }

        if (!email || !emailInput.validity.valid) {
            return showMsg(
                "Validation Error",
                "Please enter a valid email address."
            );
        }

        if (mobile && !/^[0-9+\-\s()]{6,25}$/.test(mobile)) {
            return showMsg(
                "Validation Error",
                "Please enter a valid mobile number."
            );
        }

        if (isNew || password !== "") {

            if (!checkPassword(password).valid) {

                renderPasswordStrength();

                return showMsg(
                    "Weak Password",
                    "Password must contain 8–72 bytes, uppercase, lowercase, number and special symbol."
                );
            }
        }

        if (selectedPages.length === 0) {
            return showMsg(
                "Page Access Required",
                "Select at least one page permission."
            );
        }

        /* Prepare FormData like Settings page */

        const fd = new FormData(form);

        fd.set("action", "save");
        fd.set("staff_id", staffIdInput.value);
        fd.set("csrf_token", csrfInput.value);
        fd.set("name", name);
        fd.set("role_label", role);
        fd.set("email", email);
        fd.set("mobile", mobile);
        fd.set("password", password);
        fd.set("status", statusInput.checked ? "1" : "0");

        /* Send selected page permissions */

        fd.delete("allowed_pages[]");

        selectedPages.forEach((cb) => {
            fd.append("allowed_pages[]", cb.value);
        });

        setLoading(true);

        try {

            const data = await sendStaffRequest(fd);

            setLoading(false);

            closeStaffModal();

            showMsg(
                "Success",
                data.message || "Staff account saved successfully.",
                true
            );

        } catch (error) {

            showMsg(
                "Unable to Save",
                error.message || "Unable to connect to server."
            );

        } finally {

            setLoading(false);
        }
    });

    /* ---------- CONFIRM ACTION MODAL ---------- */

    const confirmModal = document.getElementById("confirmModalOverlay");
    const confirmTitle = document.getElementById("confirmModalTitle");
    const confirmText = document.getElementById("confirmModalText");
    const confirmYesBtn = document.getElementById("confirmModalYes");
    const confirmCancelBtn = document.getElementById("confirmModalCancel");

    let pendingAction = null;

    function openConfirm(action, id, name) {

        if (isSaving || isProcessing) return;

        pendingAction = {
            action: action,
            staff_id: id
        };

        const isDelete = action === "delete";

        confirmTitle.textContent = isDelete
            ? "Delete Staff Account?"
            : "Force Logout Staff?";

        confirmText.textContent = isDelete
            ? `Permanently delete ${name}? They will lose all access immediately.`
            : `This will revoke ${name}'s active session.`;

        confirmYesBtn.className = isDelete
            ? "flex-1 py-2.5 rounded-xl bg-red-600 hover:bg-red-700 text-white text-xs font-bold cursor-pointer disabled:opacity-60"
            : "flex-1 py-2.5 rounded-xl bg-amber-600 hover:bg-amber-700 text-white text-xs font-bold cursor-pointer disabled:opacity-60";

        confirmModal.classList.add("show");
        confirmModal.setAttribute("aria-hidden", "false");
    }

    function closeConfirm() {

        if (isProcessing) return;

        pendingAction = null;

        confirmModal.classList.remove("show");
        confirmModal.setAttribute("aria-hidden", "true");
    }

    confirmCancelBtn?.addEventListener("click", closeConfirm);

    /* ---------- DELETE STAFF ---------- */

    document.querySelectorAll(".delete-staff-btn").forEach((btn) => {

        btn.addEventListener("click", () => {

            openConfirm(
                "delete",
                btn.dataset.id,
                btn.dataset.name
            );
        });
    });

    /* ---------- FORCE LOGOUT ---------- */

    document.querySelectorAll(".kick-staff-btn").forEach((btn) => {

        btn.addEventListener("click", () => {

            openConfirm(
                "logout",
                btn.dataset.id,
                btn.dataset.name
            );
        });
    });

    /* ---------- EXECUTE STAFF ACTION ---------- */

    confirmYesBtn?.addEventListener("click", async () => {

        if (!pendingAction || isProcessing || isSaving) return;

        const fd = new FormData();

        fd.set("action", pendingAction.action);
        fd.set("staff_id", pendingAction.staff_id);
        fd.set("csrf_token", csrfInput.value);

        isProcessing = true;

        confirmYesBtn.disabled = true;
        confirmCancelBtn.disabled = true;

        confirmYesBtn.innerHTML =
            '<span class="btn-spinner"></span> Processing...';

        try {

            const data = await sendStaffRequest(fd);

            isProcessing = false;

            closeConfirm();

            showMsg(
                "Success",
                data.message || "Action completed successfully.",
                true
            );

        } catch (error) {

            isProcessing = false;

            closeConfirm();

            showMsg(
                "Action Failed",
                error.message || "Unable to connect to server."
            );

        } finally {

            isProcessing = false;

            confirmYesBtn.disabled = false;
            confirmCancelBtn.disabled = false;
            confirmYesBtn.textContent = "Confirm";
        }
    });

    /* ---------- VIEW ALLOWED PAGES ---------- */

    const pagesDialog = document.getElementById("pagesDialog");
    const pagesList = document.getElementById("pagesList");
    const pagesSubtitle = document.getElementById("pagesSubtitle");

    document.querySelectorAll(".view-pages-btn").forEach((btn) => {

        btn.addEventListener("click", () => {

            try {

                const data = JSON.parse(btn.dataset.staff);

                const template = btn.parentElement.querySelector(
                    ".assigned-pages"
                );

                if (!pagesDialog || !pagesList || !template) return;

                const pages = getAllowedPages(data);

                pagesSubtitle.textContent =
                    `${data.name} · ${pages.length} assigned pages`;

                pagesList.replaceChildren(
                    template.content.cloneNode(true)
                );

                pagesDialog.showModal();

            } catch (e) {

                showMsg(
                    "Error",
                    "Unable to display assigned pages."
                );
            }
        });
    });

    document.getElementById("closePagesDialog")
        ?.addEventListener("click", () => pagesDialog?.close());

    document.getElementById("donePagesDialog")
        ?.addEventListener("click", () => pagesDialog?.close());

    pagesDialog?.addEventListener("click", (e) => {

        if (e.target === pagesDialog) {
            pagesDialog.close();
        }
    });

    /* ---------- ESCAPE KEY ---------- */

    document.addEventListener("keydown", (e) => {

        if (e.key !== "Escape") return;

        toggleDropdown(false);

        if (msgModal.classList.contains("show")) {
            closeMsg();
            return;
        }

        if (confirmModal.classList.contains("show")) {
            closeConfirm();
            return;
        }

        if (staffModal.classList.contains("show")) {
            closeStaffModal();
        }
    });

})();
