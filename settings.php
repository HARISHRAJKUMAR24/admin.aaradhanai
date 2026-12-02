<?php
require_once __DIR__ . '/config/autoload.php';
requireAdminLogin();

$admin = getAuthenticatedAdmin();

$stmt = $db->query("SELECT * FROM `admin_settings` WHERE `id` = 1 LIMIT 1");
$settings = $stmt->fetch(PDO::FETCH_ASSOC) ?: [];

$faviconPath = !empty($settings['favicon_image']) ? ADMIN_URL . '/' . ltrim($settings['favicon_image'], '/') . '?v=' . time() : '';
$logoPath    = !empty($settings['logo_image'])    ? ADMIN_URL . '/' . ltrim($settings['logo_image'], '/')    . '?v=' . time() : '';
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <!-- Header Call all links in that Header -->
    <?php include_once './includes/header.php'; ?>
<title><?= getPageTitle('Settings') ?></title>
    <style>

        /* Tabs & Panels */
        .st-tab.active {
            background-color: #b45309;
            color: #ffffff;
            box-shadow: 0 4px 12px rgba(180, 83, 9, 0.22);
        }

        .st-panel {
            display: none;
        }

        .st-panel.active {
            display: block;
        }

        /* GST Status States */
        .gst-input {
            text-transform: uppercase;
            letter-spacing: 1.5px;
            font-weight: 700;
        }

        .gst-input.is-valid {
            border-color: #15803d !important;
            background-color: #f0fdf4 !important;
        }

        .gst-input.is-invalid {
            border-color: #dc2626 !important;
            background-color: #fef2f2 !important;
        }

        .gst-input.is-required-empty {
            border-color: #d97706 !important;
            background-color: #fffbeb !important;
        }

        /* Tax Smooth Accordion */
        .tax-fields-wrap {
            overflow: hidden;
            max-height: 0;
            opacity: 0;
            transition: max-height 0.3s ease, opacity 0.2s ease;
        }

        .tax-fields-wrap.is-open {
            max-height: 850px;
            opacity: 1;
        }

        /* Modals */
        .mm-modal-overlay {
            opacity: 0;
            visibility: hidden;
            transition: opacity 0.18s ease, visibility 0.18s ease;
        }

        .mm-modal-overlay.show {
            opacity: 1;
            visibility: visible;
        }

        .btn-spinner {
            width: 14px;
            height: 14px;
            border: 2px solid rgba(255, 255, 255, 0.4);
            border-top-color: #fff;
            border-radius: 50%;
            animation: spin 0.7s linear infinite;
            display: inline-block;
        }

        @keyframes spin {
            to {
                transform: rotate(360deg);
            }
        }
    </style>
</head>

<body class="h-screen overflow-hidden flex bg-[#f6f4f0] text-[#1f242d] selection:bg-amber-200 selection:text-amber-950">

    <!-- Mobile Sidebar Backdrop -->
    <div id="sidebarOverlay" class="fixed inset-0 bg-black/50 z-30 hidden lg:hidden"></div>

    <!-- =====================================================================
       LEFT SIDEBAR NAVIGATION (Fixed Height, Independent Vertical Scroll)
  ====================================================================== -->
    <?php include_once './includes/sidebar.php'; ?>

    <!-- =====================================================================
       RIGHT SIDE: INDEPENDENTLY SCROLLABLE MAIN CONTENT AREA
  ====================================================================== -->
    <div class="flex-1 h-screen flex flex-col min-w-0 overflow-hidden">

        <!-- Top Header Bar (Fixed at top of Right Pane) -->
        <?php include_once './includes/topbar.php'; ?>

        <!-- Scrollable Main Content -->
        <main class="flex-1 overflow-y-auto custom-scroll p-4 sm:p-8">
            <div class="max-w-5xl w-full mx-auto space-y-6 pb-10">

                <!-- Page Header -->
                <div>
                    <h1 class="font-temple text-2xl sm:text-[28px] font-bold text-stone-900">
                        Website &amp; Astro Settings
                    </h1>

                </div>

                <!-- Navigation Tabs: 1. General | 2. Branding | 3. Payment | 4. Tax & GST -->
                <div class="flex flex-wrap gap-1.5 bg-[#fcfbf9] border border-stone-200/90 rounded-2xl p-1.5 shadow-xs">
                    <button type="button" class="st-tab active inline-flex items-center gap-2 px-4 py-2.5 rounded-xl text-xs font-bold text-stone-600 hover:text-stone-900 transition cursor-pointer" data-tab="general">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M12 6V4m0 2a2 2 0 100 4m0-4a2 2 0 110 4m-6 8a2 2 0 100-4m0 4a2 2 0 110-4m0 4v2m0-6V4m6 6v10m6-2a2 2 0 100-4m0 4a2 2 0 110-4m0 4v2m0-6V4" />
                        </svg>
                        <span>General</span>
                    </button>

                    <button type="button" class="st-tab inline-flex items-center gap-2 px-4 py-2.5 rounded-xl text-xs font-bold text-stone-600 hover:text-stone-900 transition cursor-pointer" data-tab="branding">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M4 16l4.586-4.586a2 2 0 012.828 0L16 16m-2-2l1.586-1.586a2 2 0 012.828 0L20 14m-6-6h.01M6 20h12a2 2 0 002-2V6a2 2 0 00-2-2H6a2 2 0 00-2 2v12a2 2 0 002 2z" />
                        </svg>
                        <span>Branding</span>
                    </button>

                    <button type="button" class="st-tab inline-flex items-center gap-2 px-4 py-2.5 rounded-xl text-xs font-bold text-stone-600 hover:text-stone-900 transition cursor-pointer" data-tab="payment">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M3 10h18M7 15h1m4 0h1m-7 4h12a3 3 0 003-3V8a3 3 0 00-3-3H6a3 3 0 00-3 3v8a3 3 0 003 3z" />
                        </svg>
                        <span>Payment</span>
                    </button>

                    <button type="button" class="st-tab inline-flex items-center gap-2 px-4 py-2.5 rounded-xl text-xs font-bold text-stone-600 hover:text-stone-900 transition cursor-pointer" data-tab="tax">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M9 14l6-6m-5.5.5h.01m4.99 5h.01M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16l3.5-2 3.5 2 3.5-2 3.5 2z" />
                        </svg>
                        <span>Tax &amp; GST</span>
                    </button>
                </div>

                <!-- UNIFIED FORM -->
                <form id="settingsForm" enctype="multipart/form-data" novalidate class="space-y-6">
                    <input type="hidden" id="remove_favicon" name="remove_favicon" value="0">
                    <input type="hidden" id="remove_logo" name="remove_logo" value="0">

                    <!-- ============================================================
                         TAB 1: GENERAL
                    ============================================================ -->
                    <div class="st-panel active" id="panel-general">
                        <div class="bg-white border border-stone-200/90 rounded-2xl p-6 sm:p-7 shadow-xs">
                            <div class="flex items-center gap-3.5 pb-5 mb-6 border-b border-stone-100">
                                <div class="w-11 h-11 rounded-xl bg-amber-50 border border-amber-200/80 text-amber-700 flex items-center justify-center shrink-0">
                                    <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5m-9 0H3m2 0h5M9 7h1m-1 4h1m4-4h1m-1 4h1m-5 10v-5a1 1 0 011-1h2a1 1 0 011 1v5m-4 0h4" />
                                    </svg>
                                </div>
                                <div>
                                    <h3 class="text-base font-bold text-stone-900">Site &amp; Temple Contact Info</h3>
                                    <p class="text-xs text-stone-500 mt-0.5">Primary portal name, devotional announcement, contact details, and currency.</p>
                                </div>
                            </div>

                            <div class="grid grid-cols-1 md:grid-cols-2 gap-5">
                                <div class="md:col-span-2">
                                    <label for="site_name" class="block text-xs font-bold text-stone-700 mb-1.5">
                                        Site Name <span class="text-red-600">*</span>
                                    </label>
                                    <input type="text" name="site_name" id="site_name"
                                        value="<?php echo htmlspecialchars($settings['site_name'] ?? 'AARADHANAI'); ?>"
                                        maxlength="150" required
                                        placeholder="AARADHANAI"
                                        class="w-full h-11 rounded-xl border border-stone-200 bg-[#fcfbf9] px-3.5 text-sm text-stone-900 focus:border-amber-500 focus:bg-white focus:outline-none focus:ring-2 focus:ring-amber-500/20">
                                </div>

                                <div class="md:col-span-2">
                                    <label for="header_top_content" class="block text-xs font-bold text-stone-700 mb-1.5">
                                        Header Top Devotional Announcement
                                    </label>
                                    <input type="text" name="header_top_content" id="header_top_content"
                                        value="<?php echo htmlspecialchars($settings['header_top_content'] ?? ''); ?>"
                                        maxlength="255"
                                        placeholder="Eg: ॐ சரவணபவ • Free Jathagam Consultation on Krithigai Days!"
                                        class="w-full h-11 rounded-xl border border-stone-200 bg-[#fcfbf9] px-3.5 text-sm text-stone-900 focus:border-amber-500 focus:bg-white focus:outline-none focus:ring-2 focus:ring-amber-500/20">
                                    
                                </div>

                                <div>
                                    <label for="mobile_number" class="block text-xs font-bold text-stone-700 mb-1.5">
                                        Mobile Number
                                    </label>
                                    <input type="tel" name="mobile_number" id="mobile_number"
                                        value="<?php echo htmlspecialchars($settings['mobile_number'] ?? ''); ?>"
                                        maxlength="30"
                                        placeholder="+91 98765 43210"
                                        class="w-full h-11 rounded-xl border border-stone-200 bg-[#fcfbf9] px-3.5 text-sm text-stone-900 focus:border-amber-500 focus:bg-white focus:outline-none focus:ring-2 focus:ring-amber-500/20">
                                </div>

                                <div>
                                    <label for="email_address" class="block text-xs font-bold text-stone-700 mb-1.5">
                                        Email Address
                                    </label>
                                    <input type="email" name="email_address" id="email_address"
                                        value="<?php echo htmlspecialchars($settings['email_address'] ?? ''); ?>"
                                        maxlength="190"
                                        placeholder="support@aaradhanai.in"
                                        class="w-full h-11 rounded-xl border border-stone-200 bg-[#fcfbf9] px-3.5 text-sm text-stone-900 focus:border-amber-500 focus:bg-white focus:outline-none focus:ring-2 focus:ring-amber-500/20">
                                </div>

                                <div class="md:col-span-2">
                                    <label for="address" class="block text-xs font-bold text-stone-700 mb-1.5">
                                        Office / Temple Address
                                    </label>
                                    <textarea name="address" id="address" rows="3"
                                        placeholder="Enter full astro center / temple office address"
                                        class="w-full rounded-xl border border-stone-200 bg-[#fcfbf9] p-3.5 text-sm text-stone-900 focus:border-amber-500 focus:bg-white focus:outline-none focus:ring-2 focus:ring-amber-500/20"><?php echo htmlspecialchars($settings['address'] ?? ''); ?></textarea>
                                </div>

                                <div>
                                    <label for="currency" class="block text-xs font-bold text-stone-700 mb-1.5">
                                        Currency Symbol
                                    </label>
                                    <input type="text" name="currency" id="currency"
                                        value="<?php echo htmlspecialchars($settings['currency'] ?? '₹'); ?>"
                                        maxlength="10"
                                        placeholder="₹"
                                        class="w-full h-11 rounded-xl border border-stone-200 bg-[#fcfbf9] px-3.5 text-sm text-stone-900 focus:border-amber-500 focus:bg-white focus:outline-none focus:ring-2 focus:ring-amber-500/20">
                                </div>

                                <div>
                                    <label for="currency_code" class="block text-xs font-bold text-stone-700 mb-1.5">
                                        Currency Code
                                    </label>
                                    <input type="text" name="currency_code" id="currency_code"
                                        value="<?php echo htmlspecialchars($settings['currency_code'] ?? 'INR'); ?>"
                                        maxlength="10"
                                        placeholder="INR"
                                        class="w-full h-11 rounded-xl border border-stone-200 bg-[#fcfbf9] px-3.5 text-sm text-stone-900 uppercase focus:border-amber-500 focus:bg-white focus:outline-none focus:ring-2 focus:ring-amber-500/20">
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- ============================================================
                         TAB 2: BRANDING (Site Logo & Favicon)
                    ============================================================ -->
                    <div class="st-panel" id="panel-branding">
                        <div class="bg-white border border-stone-200/90 rounded-2xl p-6 sm:p-7 shadow-xs">
                            <div class="flex items-center gap-3.5 pb-5 mb-6 border-b border-stone-100">
                                <div class="w-11 h-11 rounded-xl bg-amber-50 border border-amber-200/80 text-amber-700 flex items-center justify-center shrink-0">
                                    <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M4 16l4.586-4.586a2 2 0 012.828 0L16 16m-2-2l1.586-1.586a2 2 0 012.828 0L20 14m-6-6h.01M6 20h12a2 2 0 002-2V6a2 2 0 00-2-2H6a2 2 0 00-2 2v12a2 2 0 002 2z" />
                                    </svg>
                                </div>
                                <div>
                                    <h3 class="text-base font-bold text-stone-900">Site Logo &amp; Favicon</h3>
                                    
                                </div>
                            </div>

                            <div class="grid grid-cols-1 md:grid-cols-2 gap-6">

                                <!-- SITE LOGO -->
                                <div class="rounded-2xl border border-stone-200/80 bg-[#fcfbf9] p-5">
                                    <h4 class="text-xs font-bold uppercase tracking-wider text-stone-800">Site Logo</h4>
                                    <p class="text-[11px] text-stone-500 mt-0.5 mb-3.5">PNG, SVG, JPG or WEBP — max 3 MB</p>

                                    <div id="logoZone" class="relative border-2 border-dashed border-stone-300 hover:border-amber-500 rounded-xl p-5 text-center bg-white cursor-pointer min-h-[180px] flex flex-col items-center justify-center transition">
                                        <input type="file" id="logo_image" name="logo_image"
                                            accept=".png,.svg,.jpg,.jpeg,.webp,image/png,image/svg+xml,image/jpeg,image/webp"
                                            class="absolute inset-0 opacity-0 cursor-pointer">

                                        <div id="logoWrap" class="relative z-10" style="<?php echo $logoPath ? '' : 'display:none;'; ?>">
                                            <img src="<?php echo htmlspecialchars($logoPath); ?>" alt="Site Logo" id="logoPreview"
                                                class="max-h-32 max-w-full mx-auto rounded-lg border border-stone-200 p-2 bg-stone-50 object-contain">
                                            <div class="flex items-center justify-center gap-2 mt-3">
                                                <button type="button" id="logoReplaceBtn" class="px-3 py-1.5 rounded-lg bg-amber-50 border border-amber-200 text-amber-900 text-[11px] font-semibold hover:bg-amber-100 cursor-pointer">
                                                    Replace
                                                </button>
                                                <button type="button" id="logoRemoveBtn" class="px-3 py-1.5 rounded-lg bg-red-50 border border-red-200 text-red-700 text-[11px] font-semibold hover:bg-red-100 cursor-pointer">
                                                    Remove
                                                </button>
                                            </div>
                                        </div>

                                        <div id="logoPlaceholder" style="<?php echo $logoPath ? 'display:none;' : ''; ?>">
                                            <svg class="w-9 h-9 text-stone-300 mx-auto mb-2" fill="none" stroke="currentColor" stroke-width="1.6" viewBox="0 0 24 24">
                                                <path stroke-linecap="round" stroke-linejoin="round" d="M4 16l4.586-4.586a2 2 0 012.828 0L16 16m-2-2l1.586-1.586a2 2 0 012.828 0L20 14m-6-6h.01M6 20h12a2 2 0 002-2V6a2 2 0 00-2-2H6a2 2 0 00-2 2v12a2 2 0 002 2z" />
                                            </svg>
                                            <p class="text-xs font-bold text-stone-700">Click or drag Site Logo here</p>
                                            <p class="text-[11px] text-stone-400 mt-0.5">Recommended transparent PNG / SVG</p>
                                        </div>
                                    </div>

                                    <p id="logoNewNote" class="hidden mt-2.5 text-[11px] text-amber-800 bg-amber-50 border border-amber-200 rounded-lg px-3 py-1.5">
                                        New logo selected. Click <strong>Save All Settings</strong> to apply.
                                    </p>
                                    <p id="logoRemovedNote" class="hidden mt-2.5 text-[11px] text-red-700 bg-red-50 border border-red-200 rounded-lg px-3 py-1.5">
                                        Logo marked for removal. Click <strong>Save All Settings</strong> to confirm.
                                    </p>
                                </div>

                                <!-- FAVICON -->
                                <div class="rounded-2xl border border-stone-200/80 bg-[#fcfbf9] p-5">
                                    <h4 class="text-xs font-bold uppercase tracking-wider text-stone-800">Browser Favicon</h4>
                                    <p class="text-[11px] text-stone-500 mt-0.5 mb-3.5">Square 32×32 or 64×64 (ICO, PNG, SVG) — max 3 MB</p>

                                    <div id="faviconZone" class="relative border-2 border-dashed border-stone-300 hover:border-amber-500 rounded-xl p-5 text-center bg-white cursor-pointer min-h-[180px] flex flex-col items-center justify-center transition">
                                        <input type="file" id="favicon_image" name="favicon_image"
                                            accept=".ico,.png,.svg,image/x-icon,image/png,image/svg+xml,image/jpeg,image/webp"
                                            class="absolute inset-0 opacity-0 cursor-pointer">

                                        <div id="faviconWrap" class="relative z-10" style="<?php echo $faviconPath ? '' : 'display:none;'; ?>">
                                            <img src="<?php echo htmlspecialchars($faviconPath); ?>" alt="Favicon" id="faviconPreview"
                                                class="w-16 h-16 mx-auto rounded-xl border border-stone-200 p-2 bg-stone-50 object-contain">
                                            <div class="flex items-center justify-center gap-2 mt-3">
                                                <button type="button" id="faviconReplaceBtn" class="px-3 py-1.5 rounded-lg bg-amber-50 border border-amber-200 text-amber-900 text-[11px] font-semibold hover:bg-amber-100 cursor-pointer">
                                                    Replace
                                                </button>
                                                <button type="button" id="faviconRemoveBtn" class="px-3 py-1.5 rounded-lg bg-red-50 border border-red-200 text-red-700 text-[11px] font-semibold hover:bg-red-100 cursor-pointer">
                                                    Remove
                                                </button>
                                            </div>
                                        </div>

                                        <div id="faviconPlaceholder" style="<?php echo $faviconPath ? 'display:none;' : ''; ?>">
                                            <svg class="w-9 h-9 text-stone-300 mx-auto mb-2" fill="none" stroke="currentColor" stroke-width="1.6" viewBox="0 0 24 24">
                                                <path stroke-linecap="round" stroke-linejoin="round" d="M11.049 2.927c.3-.921 1.603-.921 1.902 0l1.519 4.674a1 1 0 00.95.69h4.915c.969 0 1.371 1.24.588 1.81l-3.976 2.888a1 1 0 00-.363 1.118l1.518 4.674c.3.922-.755 1.688-1.538 1.118l-3.976-2.888a1 1 0 00-1.176 0l-3.976 2.888c-.783.57-1.838-.197-1.538-1.118l1.518-4.674a1 1 0 00-.363-1.118l-3.976-2.888c-.784-.57-.38-1.81.588-1.81h4.914a1 1 0 00.951-.69l1.519-4.674z" />
                                            </svg>
                                            <p class="text-xs font-bold text-stone-700">Click or drag Favicon here</p>
                                            <p class="text-[11px] text-stone-400 mt-0.5">ICO, PNG, or SVG icon</p>
                                        </div>
                                    </div>

                                    <p id="faviconNewNote" class="hidden mt-2.5 text-[11px] text-amber-800 bg-amber-50 border border-amber-200 rounded-lg px-3 py-1.5">
                                        New favicon selected. Click <strong>Save All Settings</strong> to apply.
                                    </p>
                                    <p id="faviconRemovedNote" class="hidden mt-2.5 text-[11px] text-red-700 bg-red-50 border border-red-200 rounded-lg px-3 py-1.5">
                                        Favicon marked for removal. Click <strong>Save All Settings</strong> to confirm.
                                    </p>
                                </div>

                            </div>
                        </div>
                    </div>

                    <!-- ============================================================
                         TAB 3: PAYMENT (Razorpay & Optional UPI)
                    ============================================================ -->
                    <div class="st-panel" id="panel-payment">
                        <div class="bg-white border border-stone-200/90 rounded-2xl p-6 sm:p-7 shadow-xs">
                            <div class="flex items-center gap-3.5 pb-5 mb-6 border-b border-stone-100">
                                <div class="w-11 h-11 rounded-xl bg-amber-50 border border-amber-200/80 text-amber-700 flex items-center justify-center shrink-0">
                                    <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M3 10h18M7 15h1m4 0h1m-7 4h12a3 3 0 003-3V8a3 3 0 00-3-3H6a3 3 0 00-3 3v8a3 3 0 003 3z" />
                                    </svg>
                                </div>
                                <div>
                                    <h3 class="text-base font-bold text-stone-900">Payment Gateway (Razorpay &amp; UPI)</h3>
                                  
                                </div>
                            </div>

                            <div class="grid grid-cols-1 md:grid-cols-2 gap-5">
                                <div>
                                    <label for="razorpay_key_id" class="block text-xs font-bold text-stone-700 mb-1.5">
                                        Razorpay Key ID <span class="text-red-600">*</span>
                                    </label>
                                    <input type="text" name="razorpay_key_id" id="razorpay_key_id"
                                        value="<?php echo htmlspecialchars($settings['razorpay_key_id'] ?? ''); ?>"
                                        placeholder="rzp_live_xxxxxxxxxxxxx"
                                        maxlength="255" autocomplete="off" spellcheck="false"
                                        class="w-full h-11 rounded-xl border border-stone-200 bg-[#fcfbf9] px-3.5 text-sm text-stone-900 font-mono focus:border-amber-500 focus:bg-white focus:outline-none focus:ring-2 focus:ring-amber-500/20">
                                   
                                </div>

                                <div>
                                    <label for="razorpay_key_secret" class="block text-xs font-bold text-stone-700 mb-1.5">
                                        Razorpay Key Secret <span class="text-red-600">*</span>
                                    </label>
                                    <div class="relative">
                                        <input type="password" name="razorpay_key_secret" id="razorpay_key_secret"
                                            value="<?php echo htmlspecialchars($settings['razorpay_key_secret'] ?? ''); ?>"
                                            placeholder="Enter Razorpay Key Secret"
                                            maxlength="255" autocomplete="new-password" spellcheck="false"
                                            class="w-full h-11 rounded-xl border border-stone-200 bg-[#fcfbf9] pl-3.5 pr-11 text-sm text-stone-900 font-mono focus:border-amber-500 focus:bg-white focus:outline-none focus:ring-2 focus:ring-amber-500/20">
                                        <button type="button" id="toggleSecret" aria-label="Show secret"
                                            class="absolute right-3 top-1/2 -translate-y-1/2 text-stone-400 hover:text-stone-700 p-1 cursor-pointer">
                                            <svg id="eyeIconOpen" class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                                <path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z" />
                                                <path stroke-linecap="round" stroke-linejoin="round" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z" />
                                            </svg>
                                            <svg id="eyeIconClosed" class="w-4 h-4 hidden" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                                <path stroke-linecap="round" stroke-linejoin="round" d="M13.875 18.825A10.05 10.05 0 0112 19c-4.478 0-8.268-2.943-9.543-7a9.97 9.97 0 011.563-3.029m5.858.908a3 3 0 114.243 4.243M9.878 9.878l4.242 4.242M9.88 9.88l-3.29-3.29m7.532 7.532l3.29 3.29M3 3l3.59 3.59m0 0A9.953 9.953 0 0112 5c4.478 0 8.268 2.943 9.543 7a10.025 10.025 0 01-4.132 5.411m0 0L21 21" />
                                            </svg>
                                        </button>
                                    </div>
                                    
                                </div>

                                <div class="md:col-span-2">
                                    <label for="upi_id" class="block text-xs font-bold text-stone-700 mb-1.5">
                                        Direct UPI ID (VPA) <span class="text-stone-400 font-normal">(optional)</span>
                                    </label>
                                    <input type="text" name="upi_id" id="upi_id"
                                        value="<?php echo htmlspecialchars($settings['upi_id'] ?? ''); ?>"
                                        placeholder="aaradhanai@okhdfcbank"
                                        maxlength="255" autocomplete="off" spellcheck="false"
                                        class="w-full h-11 rounded-xl border border-stone-200 bg-[#fcfbf9] px-3.5 text-sm text-stone-900 focus:border-amber-500 focus:bg-white focus:outline-none focus:ring-2 focus:ring-amber-500/20">
                                   
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- ============================================================
                         TAB 4: TAX & GST
                    ============================================================ -->
                    <div class="st-panel" id="panel-tax">
                        <div class="bg-white border border-stone-200/90 rounded-2xl p-6 sm:p-7 shadow-xs">
                            <div class="flex items-center gap-3.5 pb-5 mb-6 border-b border-stone-100">
                                <div class="w-11 h-11 rounded-xl bg-amber-50 border border-amber-200/80 text-amber-700 flex items-center justify-center shrink-0">
                                    <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M9 14l6-6m-5.5.5h.01m4.99 5h.01M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16l3.5-2 3.5 2 3.5-2 3.5 2z" />
                                    </svg>
                                </div>
                                <div>
                                    <h3 class="text-base font-bold text-stone-900">Tax &amp; GST Compliance</h3>
                                 
                                </div>
                            </div>

                            <div id="taxToggleRow" class="flex items-center justify-between gap-4 p-4 rounded-xl border border-stone-200 bg-[#fcfbf9] mb-5 transition">
                                <div class="flex items-center gap-3">
                                    <div id="taxToggleIcon" class="w-10 h-10 rounded-xl bg-stone-200/70 text-stone-600 flex items-center justify-center shrink-0">
                                        <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z" />
                                        </svg>
                                    </div>
                                    <div>
                                        <h4 id="taxToggleTitle" class="text-sm font-bold text-stone-900">Tax Disabled</h4>
                                        <p id="taxToggleDesc" class="text-xs text-stone-500 mt-0.5">Tax will not be applied to consultation or yantra orders.</p>
                                    </div>
                                </div>

                                <label class="relative inline-flex items-center cursor-pointer shrink-0">
                                    <input type="checkbox" id="tax_status" name="tax_status" value="1" class="sr-only peer"
                                        <?php echo (int)($settings['tax_status'] ?? 0) === 1 ? 'checked' : ''; ?>>
                                    <div class="w-11 h-6 bg-stone-300 peer-focus:outline-none rounded-full peer peer-checked:after:translate-x-full peer-checked:after:border-white after:content-[''] after:absolute after:top-[2px] after:left-[2px] after:bg-white after:border-stone-300 after:border after:rounded-full after:h-5 after:w-5 after:transition-all peer-checked:bg-emerald-600"></div>
                                </label>
                            </div>

                            <div class="tax-fields-wrap" id="taxFieldsWrap">
                                <div class="space-y-5 pt-2">
                                    <div>
                                        <label class="block text-xs font-bold text-stone-700 mb-2">
                                            Tax Calculation Type <span class="text-red-600">*</span>
                                        </label>
                                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3.5">
                                            <label class="cursor-pointer">
                                                <input type="radio" id="tax_type_exclusive" name="tax_type" value="exclusive" class="sr-only peer"
                                                    <?php echo ($settings['tax_type'] ?? 'exclusive') === 'exclusive' ? 'checked' : ''; ?>>
                                                <div class="p-4 rounded-xl border border-stone-200 bg-[#fcfbf9] peer-checked:border-amber-600 peer-checked:bg-amber-50/50 transition">
                                                    <p class="text-xs font-bold text-stone-900">Exclusive GST</p>
                                                   
                                                </div>
                                            </label>

                                            <label class="cursor-pointer">
                                                <input type="radio" id="tax_type_inclusive" name="tax_type" value="inclusive" class="sr-only peer"
                                                    <?php echo ($settings['tax_type'] ?? '') === 'inclusive' ? 'checked' : ''; ?>>
                                                <div class="p-4 rounded-xl border border-stone-200 bg-[#fcfbf9] peer-checked:border-amber-600 peer-checked:bg-amber-50/50 transition">
                                                    <p class="text-xs font-bold text-stone-900">Inclusive GST</p>
                                                </div>
                                            </label>
                                        </div>
                                    </div>

                                    <div class="grid grid-cols-1 md:grid-cols-2 gap-5">
                                        <div>
                                            <label for="tax_rate" class="block text-xs font-bold text-stone-700 mb-1.5">
                                                GST Rate (%) <span class="text-red-600">*</span>
                                            </label>
                                            <input type="number" name="tax_rate" id="tax_rate"
                                                value="<?php echo htmlspecialchars($settings['tax_rate'] ?? '0'); ?>"
                                                placeholder="18" min="0" max="100" step="0.01" inputmode="decimal"
                                                class="w-full h-11 rounded-xl border border-stone-200 bg-[#fcfbf9] px-3.5 text-sm text-stone-900 focus:border-amber-500 focus:bg-white focus:outline-none focus:ring-2 focus:ring-amber-500/20">
                                            <p class="text-[11px] text-stone-400 mt-1">Enter a percentage between <strong>0</strong> and <strong>100</strong> (e.g., 5, 12, 18).</p>
                                        </div>

                                        <div>
                                            <label for="gst_number" class="flex items-center gap-1.5 text-xs font-bold text-stone-700 mb-1.5">
                                                <span>GSTIN Number</span>
                                                <span class="text-red-600" id="gstRequiredMark" style="display:none;">*</span>
                                                <span class="text-stone-400 font-normal" id="gstOptionalTag">(optional)</span>
                                                <span id="gstBadge" class="hidden text-[10px] font-bold px-2 py-0.5 rounded-md"></span>
                                            </label>
                                            <input type="text" name="gst_number" id="gst_number"
                                                value="<?php echo htmlspecialchars($settings['gst_number'] ?? ''); ?>"
                                                placeholder="33AAAAA0000A1Z5"
                                                maxlength="15" autocomplete="off" spellcheck="false"
                                                class="gst-input w-full h-11 rounded-xl border border-stone-200 bg-[#fcfbf9] px-3.5 text-sm text-stone-900 focus:border-amber-500 focus:bg-white focus:outline-none">
                                            <p class="text-[11px] text-stone-400 mt-1" id="gstHelp">
                                                15-character GSTIN. Example: <strong>33AAAAA0000A1Z5</strong> (Tamil Nadu state code: 33)
                                            </p>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- SAVE ACTION BAR -->
                    <div class="bg-white border border-stone-200/90 rounded-2xl px-6 py-4 flex items-center justify-between gap-4 shadow-xs">
                        <p class="text-xs text-stone-500 hidden sm:block">
                            Changes across all tabs will be saved together.
                        </p>
                        <button type="submit" id="saveBtn" class="ml-auto w-full sm:w-auto inline-flex items-center justify-center gap-2 px-6 py-2.5 rounded-xl bg-amber-600 hover:bg-amber-700 text-white text-xs font-bold uppercase tracking-wider transition cursor-pointer disabled:opacity-60">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7" />
                            </svg>
                            <span id="saveBtnText">Save All Settings</span>
                        </button>
                    </div>
                </form>

            </div>
        </main>
    </div>

    <!-- CONFIRM REMOVE FAVICON MODAL -->
    <div id="confirmFaviconOverlay" class="mm-modal-overlay fixed inset-0 bg-black/50 z-50 flex items-center justify-center p-4" aria-hidden="true">
        <div class="bg-white rounded-2xl max-w-sm w-full p-6 text-center shadow-xl">
            <div class="w-12 h-12 rounded-full bg-red-100 text-red-600 flex items-center justify-center mx-auto mb-3">
                <svg class="w-6 h-6" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16" />
                </svg>
            </div>
            <h3 class="text-base font-bold text-stone-900">Remove Favicon?</h3>
            <p class="text-xs text-stone-500 mt-1 mb-5">This will delete the current favicon when you click Save All Settings.</p>
            <div class="flex gap-2.5">
                <button type="button" id="confirmFaviconCancel" class="flex-1 py-2.5 rounded-xl border border-stone-200 text-xs font-bold text-stone-700 hover:bg-stone-50 cursor-pointer">Cancel</button>
                <button type="button" id="confirmFaviconRemove" class="flex-1 py-2.5 rounded-xl bg-red-600 hover:bg-red-700 text-white text-xs font-bold cursor-pointer">Remove</button>
            </div>
        </div>
    </div>

    <!-- CONFIRM REMOVE LOGO MODAL -->
    <div id="confirmLogoOverlay" class="mm-modal-overlay fixed inset-0 bg-black/50 z-50 flex items-center justify-center p-4" aria-hidden="true">
        <div class="bg-white rounded-2xl max-w-sm w-full p-6 text-center shadow-xl">
            <div class="w-12 h-12 rounded-full bg-red-100 text-red-600 flex items-center justify-center mx-auto mb-3">
                <svg class="w-6 h-6" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16" />
                </svg>
            </div>
            <h3 class="text-base font-bold text-stone-900">Remove Site Logo?</h3>
            <p class="text-xs text-stone-500 mt-1 mb-5">This will delete the current site logo when you click Save All Settings.</p>
            <div class="flex gap-2.5">
                <button type="button" id="confirmLogoCancel" class="flex-1 py-2.5 rounded-xl border border-stone-200 text-xs font-bold text-stone-700 hover:bg-stone-50 cursor-pointer">Cancel</button>
                <button type="button" id="confirmLogoRemove" class="flex-1 py-2.5 rounded-xl bg-red-600 hover:bg-red-700 text-white text-xs font-bold cursor-pointer">Remove</button>
            </div>
        </div>
    </div>

    <!-- ERROR MODAL -->
    <div id="errorOverlay" class="mm-modal-overlay fixed inset-0 bg-black/50 z-50 flex items-center justify-center p-4" aria-hidden="true">
        <div class="bg-white rounded-2xl max-w-sm w-full p-6 text-center shadow-xl">
            <div class="w-12 h-12 rounded-full bg-red-100 text-red-600 flex items-center justify-center mx-auto mb-3">
                <svg class="w-6 h-6" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z" />
                </svg>
            </div>
            <h3 id="errorTitle" class="text-base font-bold text-stone-900">Validation Error</h3>
            <p id="errorText" class="text-xs text-stone-500 mt-1 mb-5">Please check your input.</p>
            <button type="button" id="errorOkBtn" class="w-full py-2.5 rounded-xl bg-amber-600 hover:bg-amber-700 text-white text-xs font-bold cursor-pointer">Got it</button>
        </div>
    </div>

    <!-- SUCCESS MODAL -->
    <div id="successOverlay" class="mm-modal-overlay fixed inset-0 bg-black/50 z-50 flex items-center justify-center p-4" aria-hidden="true">
        <div class="bg-white rounded-2xl max-w-sm w-full p-6 text-center shadow-xl">
            <div class="w-12 h-12 rounded-full bg-emerald-100 text-emerald-600 flex items-center justify-center mx-auto mb-3">
                <svg class="w-6 h-6" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7" />
                </svg>
            </div>
            <h3 class="text-base font-bold text-stone-900">Settings Saved!</h3>
            <p id="successText" class="text-xs text-stone-500 mt-1 mb-5">All AARADHANAI settings have been updated successfully.</p>
            <button type="button" id="successOkBtn" class="w-full py-2.5 rounded-xl bg-amber-600 hover:bg-amber-700 text-white text-xs font-bold cursor-pointer">Done</button>
        </div>
    </div>

    <script src="<?= ADMIN_URL ?>/javascripts/settings.js"></script>
</body>

</html>