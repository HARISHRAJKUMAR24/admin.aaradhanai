<?php
require_once __DIR__ . '/config/autoload.php';
requireAdminLogin();
// CHANGED: allow both Super Admin and Staff
$admin = getAuthenticatedUser();
if (!isSuperAdmin() && !canAccessPage('edit-astro-domain')) {
    http_response_code(403);
    exit('Access denied');
}
if (session_status() !== PHP_SESSION_ACTIVE) session_start();
$_SESSION['astro_csrf'] ??= bin2hex(random_bytes(32));
$_SESSION['domain_delete_csrf'] ??= bin2hex(random_bytes(32));
$id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);
if (!$id || $id < 1) {
    http_response_code(400);
    exit('Invalid domain ID. Use astro-domain-edit.php?id=1');
}
// Keep our own copy: included files (sidebar/topbar) may reuse the name $id.
$domainId = (int)$id;
$stmt = $db->prepare('SELECT id,name,slug,short_description,description,main_image,additional_images,mrp,actual_price,is_free,duration_months,duration_days,customer_duration,customer_duration_unit,terms_conditions,publish_from,publish_to,languages,form_config,design_config,ai_config,topics_config,system_prompt,report_time_config,status,publish_status, (ai_api_key_encrypted IS NOT NULL AND ai_api_key_encrypted <> \'\') AS has_key FROM astro_domains WHERE id = ? AND trash_status = 0');
$stmt->execute([$id]);
$row = $stmt->fetch(PDO::FETCH_ASSOC);
if (!$row) {
    http_response_code(404);
    exit('Astro Domain not found.');
}
try {
    $initial = ['general' => array_intersect_key($row, array_flip(['name', 'slug', 'short_description', 'description', 'mrp', 'actual_price', 'status', 'publish_status', 'duration_months', 'duration_days', 'customer_duration', 'customer_duration_unit', 'terms_conditions'])), 'system_prompt' => $row['system_prompt']];
    foreach (['publish_from', 'publish_to'] as $dk) {
        $initial['general'][$dk] = $row[$dk] ? date('Y-m-d\TH:i', strtotime($row[$dk])) : '';
    }
    foreach (['languages', 'form_config', 'design_config', 'ai_config', 'topics_config'] as $k) $initial[$k] = json_decode($row[$k], true, 512, JSON_THROW_ON_ERROR);
    $rt = $row['report_time_config'] ? json_decode($row['report_time_config'], true) : null;
    $initial['report_time_config'] = is_array($rt) ? $rt : [['type' => 'instant']];
    $initial['general']['languages'] = $initial['languages'];
    $initial['general']['is_free'] = (int)$row['is_free'];
    $initial['additional'] = [];
    $savedExtras = json_decode($row['additional_images'] ?: '[]', true, 512, JSON_THROW_ON_ERROR);
    foreach ((is_array($savedExtras) ? $savedExtras : []) as $extraPath) {
        if (is_string($extraPath) && preg_match('~^uploads/astro-domains/[0-9-]+/[a-f0-9]+/extra-[a-z0-9]+\.(png|jpg|jpeg|webp)$~D', $extraPath)) {
            $initial['additional'][] = ['path' => $extraPath, 'url' => rtrim(ADMIN_URL, '/') . '/' . $extraPath];
        }
    }
    $initial['image'] = preg_match('~^uploads/astro-domains/[0-9-]+/[a-f0-9]+/main\.(png|jpg|jpeg|webp)$~D', $row['main_image'] ?? '') ? rtrim(ADMIN_URL, '/') . '/' . $row['main_image'] : '';
    $initialJson = json_encode($initial, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_THROW_ON_ERROR);
} catch (Throwable $e) {
    http_response_code(500);
    exit('Saved domain configuration is invalid.');
}
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <?php include __DIR__ . '/includes/header.php'; ?>
    <title><?= getPageTitle('Edit Astro Domain') ?></title>
    <style>
        html,
        body {
            overflow: hidden;
            overscroll-behavior: none
        }

        .ad-tab.active {
            background: #b45309;
            color: white
        }

        .ad-panel[hidden] {
            display: none
        }

        .ad-input {
            width: 100%;
            border: 1px solid #d6d3d1;
            border-radius: 10px;
            padding: 10px 12px;
            background: #fcfbf9;
            font-size: 14px;
            color: #292524
        }

        .ad-input:focus {
            outline: 2px solid #f59e0b;
            outline-offset: 1px
        }

        .ad-label {
            display: block;
            font-size: 12px;
            font-weight: 700;
            margin-bottom: 6px;
            color: #44403c
        }

        .ad-btn {
            border: 1px solid #e7e5e4;
            border-radius: 8px;
            padding: 8px 12px;
            font-size: 12px;
            font-weight: 600;
            background: white;
            cursor: pointer
        }

        .ad-btn:hover {
            background: #fffbeb
        }

        .ad-card {
            background: white;
            border: 1px solid #e7e5e4;
            border-radius: 16px;
            padding: 20px
        }

        .ad-selected {
            outline: 2px solid #b45309;
            outline-offset: 3px
        }

        .ad-preview input,
        .ad-preview select,
        .ad-preview textarea {
            min-width: 0;
            max-width: 100%
        }

        .ad-preview button {
            cursor: pointer
        }

        .ad-preview label {
            display: block
        }

        .ad-preview * {
            box-sizing: border-box
        }

        .ad-builder-grid {
            display: grid;
            grid-template-columns: minmax(0, 1fr);
            gap: 16px;
            align-items: start
        }

        .ad-field-grid {
            display: grid;
            grid-template-columns: repeat(2, minmax(0, 1fr));
            gap: 12px
        }

        .ad-field-grid .ad-wide {
            grid-column: 1/-1
        }

        .ad-field-card summary {
            cursor: pointer
        }

        .ad-sticky-preview {
            align-self: start
        }

        @media(min-width:1100px) {
            .ad-builder-grid {
                grid-template-columns: minmax(0, 1fr) minmax(0, 1fr)
            }

            .ad-sticky-preview {
                position: sticky;
                top: 0;
                max-height: calc(100vh - 110px);
                overflow: auto
            }
        }

        @media(max-width:480px) {
            .ad-field-grid {
                grid-template-columns: 1fr
            }
        }
    </style>
</head>

<body class="h-screen overflow-hidden flex bg-[#f6f4f0] text-[#1f242d]">
    <div id="sidebarOverlay" class="fixed inset-0 bg-black/50 z-30 hidden lg:hidden"></div>
    <?php include __DIR__ . '/includes/sidebar.php'; ?>
    <div class="flex-1 h-screen flex flex-col min-w-0 overflow-hidden">
        <?php include __DIR__ . '/includes/topbar.php'; ?>
        <main class="flex-1 overflow-y-auto p-4 sm:p-7">
            <div class="max-w-[1500px] mx-auto space-y-5 pb-10">
                <div class="flex flex-wrap items-center justify-between gap-3">
                    <h1 class="text-2xl font-bold text-stone-900">Edit Astro Domain</h1>
                    <div class="flex flex-wrap items-center gap-2">
                        <a class="ad-btn" href="<?= htmlspecialchars(adminUrl('astro-domains'), ENT_QUOTES, 'UTF-8') ?>">Back</a>
                        <?php if (isSuperAdmin()): ?>

                            <form method="post" action="<?= htmlspecialchars(adminUrl('astro-domains'), ENT_QUOTES, 'UTF-8') ?>" onsubmit="return confirm('Move this domain to Trash? Unsaved changes will not be saved.');">
                                <input type="hidden" name="csrf" value="<?= htmlspecialchars($_SESSION['domain_delete_csrf'], ENT_QUOTES, 'UTF-8') ?>">
                                <input type="hidden" name="action" value="delete_domain">
                                <input type="hidden" name="domain_id" value="<?= $domainId ?>">
                                <button type="submit" class="px-3 py-2 rounded-lg bg-red-700 hover:bg-red-800 text-white text-xs font-semibold">Move to Trash</button>
                            </form>
                        <?php endif; ?>
                    </div>
                </div>
                <div class="flex flex-wrap gap-1 bg-white border border-stone-200 rounded-2xl p-2" id="adTabs">
                    <?php foreach (['general' => 'General', 'form' => 'Form Builder', 'ai' => 'AI Configuration', 'topics' => 'Topics', 'prompt' => 'System Prompt', 'report' => 'Report Time'] as $key => $label): ?>
                        <button type="button" class="ad-tab px-4 py-2.5 rounded-xl text-xs font-bold <?= $key === 'general' ? 'active' : '' ?>" data-tab="<?= $key ?>"><?= $label ?></button><?php endforeach; ?>
                </div>
                <form id="astroForm" enctype="multipart/form-data" class="space-y-5" novalidate data-endpoint="<?= htmlspecialchars(rtrim(ADMIN_URL, '/') . '/ajax/edit-astro-domain.php', ENT_QUOTES) ?>">
                    <input type="hidden" name="id" value="<?= $domainId ?>"><input type="hidden" name="remove_image" value="0"><input type="hidden" name="csrf" value="<?= htmlspecialchars($_SESSION['astro_csrf'], ENT_QUOTES) ?>">
                    <section class="ad-panel ad-card" data-panel="general">
                        <h2 class="font-bold mb-5">General Information</h2>
                        <div class="grid md:grid-cols-2 gap-5">
                            <label><span class="ad-label">Domain Name *</span><input class="ad-input" name="name" required maxlength="150" placeholder="Enter domain name"></label>
                            <label><span class="ad-label">Unique Slug *</span><input class="ad-input" name="slug" required maxlength="150" placeholder="domain-name"></label>
                            <label class="md:col-span-2"><span class="ad-label">Short Description</span><input class="ad-input" name="short_description" maxlength="255"></label>
                            <label class="md:col-span-2"><span class="ad-label">Description</span><textarea class="ad-input" name="description" rows="4"></textarea></label>
                            <div class="md:col-span-2"><span class="ad-label">Available Languages</span>
                                <div class="flex gap-2 mb-2"><button type="button" id="allLang" class="ad-btn">Select all</button><button type="button" id="clearLang" class="ad-btn">Clear</button></div>
                                <div class="grid grid-cols-2 sm:grid-cols-4 gap-2"><label class="border rounded-lg p-2 text-sm"><input type="checkbox" name="languages[]" value="en" checked> English</label><label class="border rounded-lg p-2 text-sm"><input type="checkbox" name="languages[]" value="ta" checked> Tamil</label><label class="border rounded-lg p-2 text-sm"><input type="checkbox" name="languages[]" value="hi" checked> Hindi</label><label class="border rounded-lg p-2 text-sm"><input type="checkbox" name="languages[]" value="te"> Telugu</label><label class="border rounded-lg p-2 text-sm"><input type="checkbox" name="languages[]" value="ml"> Malayalam</label><label class="border rounded-lg p-2 text-sm"><input type="checkbox" name="languages[]" value="kn"> Kannada</label><label class="border rounded-lg p-2 text-sm"><input type="checkbox" name="languages[]" value="bn"> Bengali</label><label class="border rounded-lg p-2 text-sm"><input type="checkbox" name="languages[]" value="mr"> Marathi</label><label class="border rounded-lg p-2 text-sm"><input type="checkbox" name="languages[]" value="gu"> Gujarati</label><label class="border rounded-lg p-2 text-sm"><input type="checkbox" name="languages[]" value="pa"> Punjabi</label><label class="border rounded-lg p-2 text-sm"><input type="checkbox" name="languages[]" value="or"> Odia</label><label class="border rounded-lg p-2 text-sm"><input type="checkbox" name="languages[]" value="as"> Assamese</label><label class="border rounded-lg p-2 text-sm"><input type="checkbox" name="languages[]" value="ur"> Urdu</label><label class="border rounded-lg p-2 text-sm"><input type="checkbox" name="languages[]" value="sa"> Sanskrit</label><label class="border rounded-lg p-2 text-sm"><input type="checkbox" name="languages[]" value="kok"> Konkani</label><label class="border rounded-lg p-2 text-sm"><input type="checkbox" name="languages[]" value="mai"> Maithili</label><label class="border rounded-lg p-2 text-sm"><input type="checkbox" name="languages[]" value="ne"> Nepali</label><label class="border rounded-lg p-2 text-sm"><input type="checkbox" name="languages[]" value="sd"> Sindhi</label><label class="border rounded-lg p-2 text-sm"><input type="checkbox" name="languages[]" value="doi"> Dogri</label><label class="border rounded-lg p-2 text-sm"><input type="checkbox" name="languages[]" value="ks"> Kashmiri</label><label class="border rounded-lg p-2 text-sm"><input type="checkbox" name="languages[]" value="mni"> Manipuri</label><label class="border rounded-lg p-2 text-sm"><input type="checkbox" name="languages[]" value="brx"> Bodo</label><label class="border rounded-lg p-2 text-sm"><input type="checkbox" name="languages[]" value="sat"> Santali</label></div>
                            </div><input type="hidden" name="language" value="ta"><input type="hidden" name="sort_order" value="0">
                            <label><span class="ad-label">Status</span><select class="ad-input" name="status">
                                    <option value="1">Active</option>
                                    <option value="0">Inactive</option>
                                </select></label>
                            <label><span class="ad-label">Publication</span><select class="ad-input" name="publish_status">
                                    <option value="draft">Draft</option>
                                    <option value="published">Published</option>
                                    <option value="scheduled">Scheduled</option>
                                </select></label>
                            <div id="scheduleBox" class="md:col-span-2 rounded-xl border border-amber-200 bg-amber-50 p-4" hidden>
                                <span class="text-sm font-bold text-stone-800">Publish Schedule</span>
                                <div class="grid sm:grid-cols-2 gap-4 mt-3">
                                    <label><span class="ad-label">Publish From *</span><input class="ad-input" type="datetime-local" name="publish_from" id="publishFrom"></label>
                                    <label><span class="ad-label">Publish To *</span><input class="ad-input" type="datetime-local" name="publish_to" id="publishTo"></label>
                                </div>
                                <p class="text-xs text-stone-500 mt-3">Before the From time customers see "Coming soon". After the To time it shows "Ended".</p>
                            </div>
                            <div class="md:col-span-2 rounded-xl border border-stone-200 bg-stone-50 p-4">
                                <span class="text-sm font-bold text-stone-800">Customer Time Duration</span>
                                <label class="flex items-center gap-2 text-sm font-semibold text-stone-700 cursor-pointer mt-3"><input type="checkbox" id="durationUnlimited" class="w-4 h-4 accent-amber-700" checked> No time limit</label>
                                <div id="durationRow" class="grid sm:grid-cols-2 gap-4 mt-3">
                                    <label><span class="ad-label">Duration Count *</span><input class="ad-input" type="number" id="durationValue" min="1" max="9999" step="1" value="1"></label>
                                    <label><span class="ad-label">Duration Type *</span><select class="ad-input" id="durationUnit">
                                            <option value="days">Days</option>
                                            <option value="months">Months</option><option value="years">Years</option><option value="mixed" hidden>Existing months + days</option>
                                        </select></label>
                                </div>
                                <input type="hidden" name="duration_months" value="0"><input type="hidden" name="customer_duration" value=""><input type="hidden" name="customer_duration_unit" value=""><input type="hidden" name="duration_days" value="0">
                                <p id="durationHint" class="text-xs text-stone-500 mt-3"></p>
                            </div>
                            <label class="md:col-span-2"><span class="ad-label">Terms &amp; Conditions</span><textarea class="ad-input" name="terms_conditions" rows="6" maxlength="20000" placeholder="Enter terms and conditions shown to the customer"></textarea></label>
                            <div class="md:col-span-2 rounded-xl border border-stone-200 bg-stone-50 p-4">
                                <div class="flex flex-wrap items-center justify-between gap-2 mb-3">
                                    <span class="text-sm font-bold text-stone-800">Pricing</span>
                                    <label class="flex items-center gap-2 text-sm font-semibold text-stone-700 cursor-pointer"><input type="checkbox" id="isFree" name="is_free" value="1" class="w-4 h-4 accent-amber-700"> This domain is Free</label>
                                </div>
                                <div class="grid sm:grid-cols-2 gap-4">
                                    <label><span class="ad-label">MRP (₹) <span class="font-normal text-stone-500">- optional</span></span><input class="ad-input" type="number" name="mrp" id="mrp" min="0" max="99999999.99" step="0.01" inputmode="decimal" placeholder="e.g. 999"></label>
                                    <label><span class="ad-label">Actual Price (₹) *</span><input class="ad-input" type="number" name="actual_price" id="actualPrice" min="0" max="99999999.99" step="0.01" inputmode="decimal" placeholder="Selling price, 0 for free"></label>
                                </div>
                                <p id="priceHint" class="text-xs text-stone-500 mt-3">Actual price is required. Type 0 or tick "Free" for a free domain. MRP is optional and is shown as the struck-through price.</p>
                            </div>
                            <div class="md:col-span-2"><span class="ad-label">Main Image (PNG, JPEG, WEBP; 3 MB)</span>
                                <div id="imageZone" class="border-2 border-dashed rounded-xl p-5 text-center relative overflow-hidden"><label for="mainImage" class="relative block cursor-pointer py-6 rounded-xl bg-stone-50 overflow-hidden"><strong class="block text-amber-800">Upload main image</strong><span class="text-xs text-stone-500">Browse or drag and drop · up to 3 MB</span><input type="file" name="main_image" id="mainImage" accept="image/png,image/jpeg,image/webp" class="absolute inset-0 w-full h-full opacity-0 cursor-pointer" tabindex="-1"></label><img id="imagePreview" hidden class="max-h-48 mx-auto mt-3 rounded-xl" alt="Main image preview"><button type="button" id="removeImage" class="ad-btn mt-3">Remove image</button></div>
                            </div>
                            <div class="md:col-span-2"><span class="ad-label">Additional Images (PNG, JPEG, WEBP; up to 5 images, 3 MB each)</span>
                                <div id="extraZone" class="border-2 border-dashed rounded-xl p-5 text-center relative overflow-hidden">
                                    <label class="relative block cursor-pointer py-6 rounded-xl bg-stone-50 overflow-hidden"><strong class="block text-amber-800">Upload additional images</strong><span class="text-xs text-stone-500">Select multiple · browse or drag and drop</span><input type="file" id="extraImages" accept="image/png,image/jpeg,image/webp" multiple class="absolute inset-0 w-full h-full opacity-0 cursor-pointer" tabindex="-1"></label>
                                    <p id="extraCount" class="text-xs text-stone-500 mt-3">0 / 5 images</p>
                                    <div id="extraPreview" class="grid grid-cols-2 sm:grid-cols-5 gap-3 mt-3"></div>
                                </div>
                            </div>
                        </div>
                    </section>
                    <section class="ad-panel" data-panel="form" hidden>
                        <div class="ad-builder-grid">
                            <div class="min-w-0 space-y-4">
                                <div class="ad-card">
                                    <h2 class="font-bold">Form Fields</h2>
                                    <p class="text-sm text-stone-500 mt-1">Add inputs and edit their settings directly below.</p>
                                    <div class="flex gap-2 mt-4"><select id="componentType" class="ad-input" aria-label="Field type"></select><button type="button" id="addField" class="ad-btn whitespace-nowrap">+ Add Field</button></div>
                                    <div class="flex gap-2 mt-3"><button type="button" id="undo" class="ad-btn">Undo</button><button type="button" id="redo" class="ad-btn">Redo</button></div>
                                </div>
                                <div id="layers" class="space-y-4"></div>
                                <details class="ad-card">
                                    <summary class="font-bold cursor-pointer">Form appearance & button</summary>
                                    <div id="designControls" class="grid grid-cols-2 gap-3 mt-4"></div>
                                </details>
                            </div>
                            <div class="ad-card ad-sticky-preview min-w-0">
                                <div class="flex flex-wrap justify-between items-center gap-2 mb-5">
                                    <h2 class="font-bold">Live Preview</h2>
                                    <div id="devices" class="flex gap-1"><button type="button" class="ad-btn" data-device="desktop">Desktop</button><button type="button" class="ad-btn" data-device="tablet">Tablet</button><button type="button" class="ad-btn" data-device="mobile">Mobile</button></div>
                                </div>
                                <div id="preview" class="ad-preview mx-auto border rounded-xl p-4"></div>
                            </div>
                        </div>
                    </section>

                    <section class="ad-panel ad-card" data-panel="ai" hidden>
                        <h2 class="font-bold mb-4">AI Configuration</h2>
                        <p class="text-sm text-stone-500 mb-4">Enter your provider name, API Base URL, model ID and API key. Saved values are preserved; no provider defaults are applied.</p>
                        <div id="aiControls" class="grid md:grid-cols-2 gap-4"></div><label class="block mt-4"><span class="ad-label">API Key</span><input class="ad-input" type="password" name="ai_api_key" autocomplete="new-password" maxlength="4096"></label>
                        <p class="text-xs text-stone-500 mt-3"><?= $row['has_key'] ? 'API key saved. Leave blank to keep it. Enter a new key when switching API services.' : 'No API key saved. Enter a key to enable AI testing.' ?></p>
                    </section>
                    <section class="ad-panel ad-card" data-panel="prompt" hidden>
                        <h2 class="font-bold mb-4">AI System Prompt</h2>
                        <p class="text-sm text-stone-500 mb-4">Write guidance once. Customer data, calculated chart facts, selected topic and language are supplied automatically.</p>
                        <div id="promptControls" class="space-y-4"></div>
                        <div id="variables" class="flex flex-wrap gap-2 mt-4"></div>
                    </section>
                    <section class="ad-panel ad-card" data-panel="topics" hidden>
                        <h2 class="font-bold mb-4">Prediction Topics</h2>
                        <div class="flex gap-2"><input id="topicInput" class="ad-input" placeholder="Type any topic and press Enter"><button type="button" id="addTopic" class="ad-btn">Add</button></div>
                        <div id="topics" class="space-y-3 mt-4"></div>
                    </section>
                    <section class="ad-panel ad-card" data-panel="report" hidden>
                        <h2 class="font-bold mb-4">Customer Report Time</h2>
                        <p class="text-sm text-stone-500 mb-4">Choose when the customer receives the report. Select exactly one default delivery time. Instant is used if no default has been saved. Click Edit text to add a description to any option. Add extra delay options below.</p>
                        <div id="reportTags" class="grid grid-cols-1 md:grid-cols-2 gap-3 mb-5"></div>
                        <div class="flex flex-wrap items-end gap-2 max-w-md">
                            <label class="flex-1 min-w-[120px]"><span class="ad-label">Time</span>
                                <input id="reportValue" type="number" class="ad-input" min="1" max="72" step="1" inputmode="numeric" placeholder="e.g. 30">
                            </label>
                            <label><span class="ad-label">Unit</span>
                                <select id="reportUnit" class="ad-input">
                                    <option value="min">Min</option>
                                    <option value="hrs">Hrs</option>
                                </select>
                            </label>
                            <label class="w-full"><span class="ad-label">Description (optional)</span><textarea id="reportText" class="ad-input" rows="2" maxlength="250" placeholder="Enter customer-facing description"></textarea></label>
                            <button type="button" id="addReportTime" class="ad-btn">+ Add</button>
                        </div>
                        <p class="text-xs text-stone-500 mt-3">Minutes: 1–59. Hours: 1–72.</p>
                    </section>


                    <div class="ad-card flex flex-wrap items-center gap-3"><a class="ad-btn" target="blank" href="<?= htmlspecialchars(rtrim(ADMIN_URL, '/') . '/astro-domain-test.php?id=' . $domainId, ENT_QUOTES) ?>">Test Saved Domain</a><button type="button" id="exportConfig" class="ad-btn">Export JSON</button><label class="ad-btn">Import JSON<input type="file" id="importConfig" accept="application/json,.json" hidden></label><span id="saveStatus" role="status" class="text-xs text-stone-600"></span><button type="submit" id="saveBtn" class="ml-auto bg-amber-700 hover:bg-amber-800 text-white rounded-xl px-6 py-3 text-sm font-bold disabled:opacity-50">Update Astro Domain</button></div>
                </form>
            </div>
        </main>
    </div>
    <dialog id="adDialog" class="rounded-2xl p-6 w-[90%] max-w-sm shadow-xl backdrop:bg-black/50">
        <h3 id="dialogTitle" class="font-bold text-lg"></h3>
        <p id="dialogMessage" class="text-sm mt-3 whitespace-pre-wrap"></p><button type="button" id="dialogClose" class="ad-btn mt-5 w-full">Done</button>
    </dialog>
    <script type="application/json" id="initialDomain">
        <?= $initialJson ?>
    </script>
    <script src="<?= htmlspecialchars(rtrim(ADMIN_URL, '/') . '/javascripts/edit-astro-domain.js?v=' . (filemtime(__DIR__ . '/javascripts/edit-astro-domain.js') ?: 1), ENT_QUOTES) ?>" defer></script>
</body>

</html>
