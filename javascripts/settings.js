(function () {
    "use strict";

    /* ---------- SIDEBAR & TOP-RIGHT DROPDOWN ---------- */
    const sidebar = document.getElementById("sidebar");
    const overlay = document.getElementById("sidebarOverlay");
    const openBtn = document.getElementById("openSidebarBtn");
    const closeBtn = document.getElementById("closeSidebarBtn");

    if (openBtn && sidebar && overlay) {
        openBtn.addEventListener("click", () => {
            sidebar.classList.remove("-translate-x-full");
            overlay.classList.remove("hidden");
        });
    }
    if (closeBtn && sidebar && overlay) {
        closeBtn.addEventListener("click", () => {
            sidebar.classList.add("-translate-x-full");
            overlay.classList.add("hidden");
        });
    }
    if (overlay && sidebar) {
        overlay.addEventListener("click", () => {
            sidebar.classList.add("-translate-x-full");
            overlay.classList.add("hidden");
        });
    }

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
        if (dropdownChevron) dropdownChevron.classList.toggle("rotate-180", isOpen);
    }

    if (dropdownBtn) {
        dropdownBtn.addEventListener("click", (e) => {
            e.stopPropagation();
            toggleDropdown();
        });
    }
    document.addEventListener("click", (e) => {
        if (dropdownWrapper && !dropdownWrapper.contains(e.target)) {
            toggleDropdown(false);
        }
    });

    /* ---------- SETTINGS FORM DOM ---------- */
    const form = document.getElementById("settingsForm");
    if (!form) return;

    const saveBtn = document.getElementById("saveBtn");
    const saveBtnText = document.getElementById("saveBtnText");

    const removeFaviconFlag = document.getElementById("remove_favicon");
    const removeLogoFlag = document.getElementById("remove_logo");

    /* Branding DOM */
    const faviconInput = document.getElementById("favicon_image");
    const faviconZone = document.getElementById("faviconZone");
    const faviconPreview = document.getElementById("faviconPreview");
    const faviconWrap = document.getElementById("faviconWrap");
    const faviconPlaceholder = document.getElementById("faviconPlaceholder");
    const faviconReplaceBtn = document.getElementById("faviconReplaceBtn");
    const faviconRemoveBtn = document.getElementById("faviconRemoveBtn");
    const faviconNewNote = document.getElementById("faviconNewNote");
    const faviconRemovedNote = document.getElementById("faviconRemovedNote");

    const logoInput = document.getElementById("logo_image");
    const logoZone = document.getElementById("logoZone");
    const logoPreview = document.getElementById("logoPreview");
    const logoWrap = document.getElementById("logoWrap");
    const logoPlaceholder = document.getElementById("logoPlaceholder");
    const logoReplaceBtn = document.getElementById("logoReplaceBtn");
    const logoRemoveBtn = document.getElementById("logoRemoveBtn");
    const logoNewNote = document.getElementById("logoNewNote");
    const logoRemovedNote = document.getElementById("logoRemovedNote");

    /* Confirm Modals */
    const confirmFaviconOverlay = document.getElementById("confirmFaviconOverlay");
    const confirmFaviconCancel = document.getElementById("confirmFaviconCancel");
    const confirmFaviconRemove = document.getElementById("confirmFaviconRemove");

    const confirmLogoOverlay = document.getElementById("confirmLogoOverlay");
    const confirmLogoCancel = document.getElementById("confirmLogoCancel");
    const confirmLogoRemove = document.getElementById("confirmLogoRemove");

    /* Payment & Tax DOM */
    const keySecretInput = document.getElementById("razorpay_key_secret");
    const toggleSecret = document.getElementById("toggleSecret");
    const eyeIconOpen = document.getElementById("eyeIconOpen");
    const eyeIconClosed = document.getElementById("eyeIconClosed");

    const taxStatusInput = document.getElementById("tax_status");
    const taxToggleRow = document.getElementById("taxToggleRow");
    const taxToggleIcon = document.getElementById("taxToggleIcon");
    const taxToggleTitle = document.getElementById("taxToggleTitle");
    const taxToggleDesc = document.getElementById("taxToggleDesc");
    const taxFieldsWrap = document.getElementById("taxFieldsWrap");
    const taxTypeExclusive = document.getElementById("tax_type_exclusive");
    const taxTypeInclusive = document.getElementById("tax_type_inclusive");
    const taxRateInput = document.getElementById("tax_rate");
    const gstNumberInput = document.getElementById("gst_number");
    const gstHelp = document.getElementById("gstHelp");
    const gstBadge = document.getElementById("gstBadge");
    const gstRequiredMark = document.getElementById("gstRequiredMark");
    const gstOptionalTag = document.getElementById("gstOptionalTag");

    /* Alert Modals */
    const errorOverlay = document.getElementById("errorOverlay");
    const errorTitle = document.getElementById("errorTitle");
    const errorText = document.getElementById("errorText");
    const errorOkBtn = document.getElementById("errorOkBtn");
    const successOverlay = document.getElementById("successOverlay");
    const successText = document.getElementById("successText");
    const successOkBtn = document.getElementById("successOkBtn");

    function setLoading(isLoading) {
        if (!saveBtn || !saveBtnText) return;
        saveBtn.disabled = isLoading;
        saveBtnText.innerHTML = isLoading
            ? '<span class="btn-spinner"></span> Saving...'
            : "Save All Settings";
    }

    function showError(message, title) {
        if (errorTitle) errorTitle.textContent = title || "Validation Error";
        if (errorText) errorText.textContent = message || "Something went wrong.";
        if (errorOverlay) {
            errorOverlay.classList.add("show");
            errorOverlay.setAttribute("aria-hidden", "false");
        }
    }

    function closeError() {
        errorOverlay?.classList.remove("show");
        errorOverlay?.setAttribute("aria-hidden", "true");
    }

    function closeSuccess() {
        successOverlay?.classList.remove("show");
        successOverlay?.setAttribute("aria-hidden", "true");
    }

    errorOkBtn?.addEventListener("click", closeError);
    successOkBtn?.addEventListener("click", () => {
        closeSuccess();
        window.location.reload();
    });

    errorOverlay?.addEventListener("click", (e) => { if (e.target === errorOverlay) closeError(); });
    successOverlay?.addEventListener("click", (e) => {
        if (e.target === successOverlay) {
            closeSuccess();
            window.location.reload();
        }
    });

    document.addEventListener("keydown", (e) => {
        if (e.key === "Escape") {
            toggleDropdown(false);
            closeError();
            closeSuccess();
        }
    });

    /* ---------- TABS (PERSISTS ACTIVE TAB) ---------- */
    function activateTab(tabName) {
        if (!["general","branding","payment","tax","seo","social"].includes(tabName)) return;
        const tabBtn = document.querySelector('.st-tab[data-tab="' + tabName + '"]');
        const panel = document.getElementById("panel-" + tabName);
        if (!tabBtn || !panel) return;
        document.querySelectorAll(".st-tab").forEach((t) => t.classList.remove("active"));
        document.querySelectorAll(".st-panel").forEach((p) => p.classList.remove("active"));
        tabBtn.classList.add("active");
        panel.classList.add("active");
        try { localStorage.setItem("settingsActiveTab", tabName); } catch (e) { }
    }

    document.querySelectorAll(".st-tab").forEach((tab) => {
        tab.addEventListener("click", function () {
            activateTab(this.dataset.tab);
        });
    });

    /* ---------- IMAGE PREVIEW HELPERS ---------- */
    function validateImageFile(file, label) {
        if (!file) return false;
        const okType = file.type.startsWith("image/") || /\.(ico|svg)$/i.test(file.name);
        if (!okType) {
            showError(label + ": Please choose a valid image file.", "Invalid File");
            return false;
        }
        if (file.size > 3 * 1024 * 1024) {
            showError(label + ": File size must be under 3 MB.", "File Too Large");
            return false;
        }
        return true;
    }

    function showPreview(wrap, placeholder, img, src) {
        img.src = src;
        wrap.style.display = "block";
        placeholder.style.display = "none";
    }

    function hidePreview(wrap, placeholder, img) {
        img.src = "";
        wrap.style.display = "none";
        placeholder.style.display = "block";
    }

    /* Logo Events */
    logoReplaceBtn?.addEventListener("click", (e) => {
        e.preventDefault();
        e.stopPropagation();
        logoInput?.click();
    });

    logoInput?.addEventListener("change", () => {
        const file = logoInput.files[0];
        if (!file) return;
        if (!validateImageFile(file, "Site Logo")) {
            logoInput.value = "";
            return;
        }
        const reader = new FileReader();
        reader.onload = (ev) => {
            showPreview(logoWrap, logoPlaceholder, logoPreview, ev.target.result);
            if (removeLogoFlag) removeLogoFlag.value = "0";
            logoRemovedNote?.classList.add("hidden");
            logoNewNote?.classList.remove("hidden");
        };
        reader.readAsDataURL(file);
    });

    logoRemoveBtn?.addEventListener("click", (e) => {
        e.preventDefault();
        e.stopPropagation();
        confirmLogoOverlay?.classList.add("show");
    });

    confirmLogoCancel?.addEventListener("click", () => confirmLogoOverlay?.classList.remove("show"));
    confirmLogoRemove?.addEventListener("click", () => {
        if (removeLogoFlag) removeLogoFlag.value = "1";
        if (logoInput) logoInput.value = "";
        hidePreview(logoWrap, logoPlaceholder, logoPreview);
        logoNewNote?.classList.add("hidden");
        logoRemovedNote?.classList.remove("hidden");
        confirmLogoOverlay?.classList.remove("show");
    });

    /* Favicon Events */
    faviconReplaceBtn?.addEventListener("click", (e) => {
        e.preventDefault();
        e.stopPropagation();
        faviconInput?.click();
    });

    faviconInput?.addEventListener("change", () => {
        const file = faviconInput.files[0];
        if (!file) return;
        if (!validateImageFile(file, "Favicon")) {
            faviconInput.value = "";
            return;
        }
        const reader = new FileReader();
        reader.onload = (ev) => {
            showPreview(faviconWrap, faviconPlaceholder, faviconPreview, ev.target.result);
            if (removeFaviconFlag) removeFaviconFlag.value = "0";
            faviconRemovedNote?.classList.add("hidden");
            faviconNewNote?.classList.remove("hidden");
        };
        reader.readAsDataURL(file);
    });

    faviconRemoveBtn?.addEventListener("click", (e) => {
        e.preventDefault();
        e.stopPropagation();
        confirmFaviconOverlay?.classList.add("show");
    });

    confirmFaviconCancel?.addEventListener("click", () => confirmFaviconOverlay?.classList.remove("show"));
    confirmFaviconRemove?.addEventListener("click", () => {
        if (removeFaviconFlag) removeFaviconFlag.value = "1";
        if (faviconInput) faviconInput.value = "";
        hidePreview(faviconWrap, faviconPlaceholder, faviconPreview);
        faviconNewNote?.classList.add("hidden");
        faviconRemovedNote?.classList.remove("hidden");
        confirmFaviconOverlay?.classList.remove("show");
    });

    /* Drag highlight */
    [logoZone, faviconZone].forEach((zone) => {
        if (!zone) return;
        ["dragenter", "dragover"].forEach((ev) => {
            zone.addEventListener(ev, (e) => {
                e.preventDefault();
                zone.classList.add("border-amber-500", "bg-amber-50/40");
            });
        });
        ["dragleave", "drop"].forEach((ev) => {
            zone.addEventListener(ev, (e) => {
                e.preventDefault();
                zone.classList.remove("border-amber-500", "bg-amber-50/40");
            });
        });
    });

    /* ---------- SHOW/HIDE RAZORPAY SECRET ---------- */
    toggleSecret?.addEventListener("click", () => {
        if (!keySecretInput) return;
        const isPwd = keySecretInput.type === "password";
        keySecretInput.type = isPwd ? "text" : "password";
        eyeIconOpen?.classList.toggle("hidden", isPwd);
        eyeIconClosed?.classList.toggle("hidden", !isPwd);
    });

    /* ---------- GST VALIDATION ---------- */
    function validateGST(gst) {
        gst = (gst || "").toUpperCase().trim();
        if (gst === "") return { valid: true, empty: true, message: "" };
        if (gst.length !== 15) {
            return { valid: false, message: "GSTIN must be 15 characters (currently " + gst.length + ")." };
        }
        const re = /^[0-9]{2}[A-Z]{5}[0-9]{4}[A-Z]{1}[1-9A-Z]{1}Z[0-9A-Z]{1}$/;
        if (!re.test(gst)) {
            return { valid: false, message: "Invalid GSTIN format. Example: 33AAAAA0000A1Z5" };
        }
        const state = parseInt(gst.substring(0, 2), 10);
        if (isNaN(state) || state < 1 || state > 37) {
            return { valid: false, message: "Invalid state code (01–37)." };
        }
        return { valid: true, empty: false, message: "" };
    }

    function paintGstHint(result) {
        if (!gstHelp || !gstNumberInput) return;
        const taxEnabled = taxStatusInput ? taxStatusInput.checked : false;

        gstNumberInput.classList.remove("is-valid", "is-invalid", "is-required-empty");
        if (gstBadge) gstBadge.classList.add("hidden");

        if (result.empty) {
            if (taxEnabled) {
                gstHelp.innerHTML = "GSTIN is required when Tax is enabled.";
                gstHelp.className = "text-[11px] text-amber-700 font-medium mt-1";
                gstNumberInput.classList.add("is-required-empty");
                if (gstBadge) {
                    gstBadge.textContent = "REQUIRED";
                    gstBadge.className = "text-[10px] font-bold px-2 py-0.5 rounded-md bg-amber-100 text-amber-800";
                }
            } else {
                gstHelp.innerHTML = '15-character GSTIN. Example: <strong>33AAAAA0000A1Z5</strong>';
                gstHelp.className = "text-[11px] text-stone-400 mt-1";
            }
            return;
        }

        if (result.valid) {
            gstHelp.innerHTML = "Valid 15-character GSTIN verified.";
            gstHelp.className = "text-[11px] text-emerald-700 font-medium mt-1";
            gstNumberInput.classList.add("is-valid");
            if (gstBadge) {
                gstBadge.textContent = "VALID";
                gstBadge.className = "text-[10px] font-bold px-2 py-0.5 rounded-md bg-emerald-100 text-emerald-800";
            }
            return;
        }

        gstHelp.innerHTML = result.message;
        gstHelp.className = "text-[11px] text-red-600 font-medium mt-1";
        gstNumberInput.classList.add("is-invalid");
        if (gstBadge) {
            gstBadge.textContent = "INVALID";
            gstBadge.className = "text-[10px] font-bold px-2 py-0.5 rounded-md bg-red-100 text-red-700";
        }
    }

    gstNumberInput?.addEventListener("input", function () {
        const cleaned = this.value.toUpperCase().replace(/[^0-9A-Z]/g, "").slice(0, 15);
        if (cleaned !== this.value) this.value = cleaned;
        paintGstHint(validateGST(this.value));
    });

    /* ---------- TAX TOGGLE ---------- */
    function applyTaxUIState() {
        if (!taxStatusInput) return;
        const enabled = taxStatusInput.checked;

        if (taxToggleRow) {
            taxToggleRow.classList.toggle("bg-emerald-50/60", enabled);
            taxToggleRow.classList.toggle("border-emerald-200", enabled);
        }
        if (taxToggleIcon) {
            taxToggleIcon.classList.toggle("bg-emerald-100", enabled);
            taxToggleIcon.classList.toggle("text-emerald-700", enabled);
        }
        if (taxToggleTitle) taxToggleTitle.textContent = enabled ? "Tax Enabled" : "Tax Disabled";
        if (taxToggleDesc) {
            taxToggleDesc.classList.add("hidden");
        }

        taxFieldsWrap?.classList.toggle("is-open", enabled);

        if (gstRequiredMark) gstRequiredMark.style.display = enabled ? "inline" : "none";
        if (gstOptionalTag) gstOptionalTag.style.display = enabled ? "none" : "inline";

        if (!enabled && taxRateInput) {
            taxRateInput.value = "0";
        }

        if (gstNumberInput) paintGstHint(validateGST(gstNumberInput.value));
    }

    taxStatusInput?.addEventListener("change", applyTaxUIState);

    /* ---------- FORM SUBMIT ---------- */
    form.addEventListener("submit", function (e) {
        e.preventDefault();

        const siteName = document.getElementById("site_name").value.trim();
        const mobile = document.getElementById("mobile_number").value.trim();
        const email = document.getElementById("email_address").value.trim();
        const keyId = document.getElementById("razorpay_key_id").value.trim();
        const keySecret = keySecretInput ? keySecretInput.value.trim() : "";
        const upiId = document.getElementById("upi_id").value.trim();
        const gstNumber = gstNumberInput ? gstNumberInput.value.trim().toUpperCase() : "";

        if (!siteName) {
            activateTab("general");
            return showError("Site name is required.", "General Settings");
        }
        if (mobile && !/^[0-9+\-\s()]{6,20}$/.test(mobile)) {
            activateTab("general");
            return showError("Please enter a valid mobile number.", "General Settings");
        }
        if (email && !/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(email)) {
            activateTab("general");
            return showError("Please enter a valid email address.", "General Settings");
        }

        const whatsapp = document.getElementById("whatsapp_number").value.trim();
        if (whatsapp && !/^\+[1-9][0-9]{7,14}$/.test(whatsapp.replace(/[ ()-]/g, ""))) {
            activateTab("general");
            return showError("Enter WhatsApp number with country code, e.g. +91 98765 43210.", "General Settings");
        }
        const socialHosts = {"instagram_url": ["instagram.com"], "facebook_url": ["facebook.com", "fb.com"], "youtube_url": ["youtube.com", "youtu.be"], "twitter_url": ["x.com", "twitter.com"]};
        for (const [key, hosts] of Object.entries(socialHosts)) {
            const value = document.getElementById(key).value.trim();
            if (!value) continue;
            try {
                const url = new URL(value);
                if (value.length > 500 || /[\s\\<>]/.test(value) || url.protocol !== "https:" || url.username || url.password || url.port || !hosts.some(h => url.hostname === h || url.hostname.endsWith("." + h))) throw new Error();
            } catch (_) {
                activateTab("social");
                return showError("Enter a valid HTTPS link for " + key.replace("_url", "") + ".", "Social Media");
            }
        }

        if (!keyId) {
            activateTab("payment");
            return showError("Razorpay Key ID is required.", "Payment Settings");
        }
        if (!/^rzp_/i.test(keyId)) {
            activateTab("payment");
            return showError('Razorpay Key ID must start with "rzp_".', "Payment Settings");
        }
        if (!keySecret || keySecret.length < 10) {
            activateTab("payment");
            return showError("Valid Razorpay Key Secret is required.", "Payment Settings");
        }
        if (upiId !== "" && !/^[a-zA-Z0-9._-]{2,}@[a-zA-Z]{2,}$/.test(upiId)) {
            activateTab("payment");
            return showError("Please enter a valid UPI ID (e.g., aaradhanai@okicici).", "Payment Settings");
        }

        const taxEnabled = taxStatusInput ? taxStatusInput.checked : false;
        let taxType = "exclusive";
        let taxRate = "0";

        if (taxEnabled) {
            if (taxTypeInclusive?.checked) taxType = "inclusive";
            else if (taxTypeExclusive?.checked) taxType = "exclusive";
            else {
                activateTab("tax");
                return showError("Please choose Exclusive or Inclusive tax type.", "Tax & GST");
            }

            const rateNum = parseFloat(taxRateInput.value.trim());
            if (isNaN(rateNum) || rateNum < 0 || rateNum > 100) {
                activateTab("tax");
                return showError("GST Rate must be between 0 and 100.", "Tax & GST");
            }
            taxRate = String(rateNum);

            if (!gstNumber) {
                activateTab("tax");
                paintGstHint({ valid: true, empty: true, message: "" });
                return showError("GST Number is required when Tax is enabled.", "Tax & GST");
            }
        }

        if (gstNumber !== "") {
            const gstRes = validateGST(gstNumber);
            if (!gstRes.valid) {
                activateTab("tax");
                paintGstHint(gstRes);
                return showError(gstRes.message, "Tax & GST");
            }
        }

        for (const key of ["meta_title", "meta_description", "meta_keywords"]) {
            const field = document.getElementById(key);
            if (/[<>]/.test(field.value) || field.value.length > field.maxLength) {
                activateTab("seo");
                return showError("SEO fields must contain plain text within the character limit.", "SEO Settings");
            }
        }
        const activeTab = document.querySelector(".st-tab.active");
        if (activeTab?.dataset.tab) {
            try { localStorage.setItem("settingsActiveTab", activeTab.dataset.tab); } catch (err) { }
        }

        setLoading(true);

        const fd = new FormData(form);
        fd.set("tax_status", taxEnabled ? "1" : "0");
        fd.set("tax_type", taxType);
        fd.set("tax_rate", taxRate);
        fd.set("gst_number", gstNumber);

        fetch("ajax/settings-save.php", {
            method: "POST",
            body: fd,
            credentials: "same-origin"
        })
            .then((r) => r.json().catch(() => ({ success: false, message: "Unexpected server response." })))
            .then((data) => {
                setLoading(false);
                if (!data.success) {
                    showError(data.message || "Failed to save settings.", "Save Failed");
                    return;
                }
                if (successText) successText.textContent = data.message || "Settings saved successfully.";
                successOverlay?.classList.add("show");
                successOverlay?.setAttribute("aria-hidden", "false");
            })
            .catch(() => {
                setLoading(false);
                showError("Unable to connect to server.", "Network Error");
            });
    });

    function updateSeoPreview() {
        for (const key of ["meta_title", "meta_description", "meta_keywords"]) {
            const field = document.getElementById(key);
            document.getElementById(key + "_count").textContent = field.value.length + " / " + field.maxLength;
        }
        document.getElementById("seoPreviewTitle").textContent = document.getElementById("meta_title").value || document.getElementById("site_name").value;
        document.getElementById("seoPreviewDescription").textContent = document.getElementById("meta_description").value || "No description configured.";
    }
    for (const key of ["meta_title", "meta_description", "meta_keywords", "site_name"]) document.getElementById(key).addEventListener("input", updateSeoPreview);
    updateSeoPreview();
    /* ---------- INIT ---------- */
    applyTaxUIState();
    if (gstNumberInput) paintGstHint(validateGST(gstNumberInput.value));

    try {
        const savedTab = localStorage.getItem("settingsActiveTab");
        if (savedTab) {
            activateTab(savedTab);
        }
    } catch (e) { }
})();