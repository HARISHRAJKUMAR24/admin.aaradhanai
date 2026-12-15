<?php

require_once __DIR__ . '/config/autoload.php';

requireAdminLogin();

$user = getAuthenticatedUser();

// Start session for Website Builder CSRF

if (session_status() !== PHP_SESSION_ACTIVE) {
    session_start();
}

// Generate security token

$_SESSION['website_csrf'] ??= bin2hex(random_bytes(32));

header('Cache-Control: no-store');

$url = rtrim(ADMIN_URL, '/');

// Read only public branding fields, independently of the builder data feed.
$wbBrand = [];
try {
    $wbBrand = $db->query("SELECT site_name, logo_image FROM admin_settings WHERE id = 1 LIMIT 1")
        ->fetch(PDO::FETCH_ASSOC) ?: [];
} catch (Throwable $e) {
    error_log('Website builder branding unavailable.');
}


$escape = static fn($value) => htmlspecialchars(
    (string) $value,
    ENT_QUOTES | ENT_SUBSTITUTE,
    'UTF-8'
);

$version = static function (string $file): int {
    $time = @filemtime(__DIR__ . '/' . $file);
    return $time ?: time();
};

?>


<!DOCTYPE html>
<html lang="en">

<head>

    <?php include __DIR__ . '/includes/header.php'; ?>

    <title><?= getPageTitle('Website Builder') ?></title>

    <style>
        /* 100dvh keeps the bottom tab bar visible on mobile browsers */
        html,
        body {
            height: 100vh;
            height: 100dvh;
            overscroll-behavior: none;
        }
    </style>

    <link rel="stylesheet"
        href="<?= $escape($url) ?>/css/website-builder.css?v=<?= $version('css/website-builder.css') ?>">

</head>

<body class="h-screen overflow-hidden flex bg-[#f6f4f0] text-[#1f242d]">

    <div id="sidebarOverlay"
        class="fixed inset-0 bg-black/50 z-30 hidden lg:hidden">
    </div>

    <?php include __DIR__ . '/includes/sidebar.php'; ?>

    <div class="flex-1 min-w-0 flex flex-col overflow-hidden">

        <?php include __DIR__ . '/includes/topbar.php'; ?>

        <!-- The AJAX URLs live in website-builder.js. Only the CSRF token is passed here. -->
        <main
            id="wb"
            class="wb-app flex-1 min-h-0"
            data-pane="list"
            data-csrf="<?= $escape($_SESSION['website_csrf']) ?>"
             data-brand-name="<?= $escape($wbBrand['site_name'] ?? '') ?>"
             data-brand-logo="<?= $escape($wbBrand['logo_image'] ?? '') ?>">

            <!-- ============ TOOLBAR ============ -->

            <header class="wb-toolbar">

                <div class="wb-toolbar-title">
                    <h1>Website Builder</h1>
                    <p id="wbStatus" role="status" aria-live="polite">Loading...</p>
                </div>

                <div class="wb-toolbar-actions">

                    <button id="wbUndo" type="button" class="wb-btn wb-icon"
                        title="Undo" aria-label="Undo">
                        <svg viewBox="0 0 24 24" width="16" height="16" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                            <path d="M3 7v6h6" />
                            <path d="M21 17a9 9 0 00-15-6.7L3 13" />
                        </svg>
                    </button>

                    <button id="wbRedo" type="button" class="wb-btn wb-icon"
                        title="Redo" aria-label="Redo">
                        <svg viewBox="0 0 24 24" width="16" height="16" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                            <path d="M21 7v6h-6" />
                            <path d="M3 17a9 9 0 0115-6.7L21 13" />
                        </svg>
                    </button>

                    <button id="wbImport" type="button" class="wb-btn">
                        Import
                    </button>

                    <button id="wbSaveAll" type="button" class="wb-btn">
                        Save all<span id="wbSaveAllCount"></span>
                    </button>

                    <button id="wbSave" type="button" class="wb-btn wb-primary">
                        Save section
                    </button>

                </div>

            </header>

            <!-- ============ WORKSPACE ============ -->

            <div class="wb-workspace">

                <!-- LEFT: sections list + editor (each scrolls on its own) -->

                <aside class="wb-sidebar">

                    <section class="wb-panel wb-list" aria-label="Sections">

                        <div class="wb-panel-head">

                            <h2>My sections</h2>

                            <span id="wbCount" class="wb-muted">0 sections</span>

                        </div>

                        <div class="wb-list-body">

                            <button id="wbAdd" type="button" class="wb-btn wb-add">
                                + Add section
                            </button>

                            <div id="wbLayers" class="wb-layers"></div>

                        </div>

                    </section>

                    <section class="wb-panel wb-editor" aria-label="Section editor">

                        <div class="wb-panel-head">
                            <h2 id="wbEditorTitle">Section editor</h2>
                        </div>

                        <div class="wb-tabs" role="tablist">
                            <button type="button" data-tab="content" class="active" role="tab">Content</button>
                            <button type="button" data-tab="design" role="tab">Design</button>
                            <button type="button" data-tab="advanced" role="tab">Advanced</button>
                        </div>

                        <div id="wbProperties" class="wb-properties"></div>

                        <div id="wbActions" class="wb-actions-bar"></div>

                    </section>

                </aside>

                <!-- RIGHT: live preview (always visible on desktop) -->

                <section class="wb-panel wb-preview" aria-label="Live preview">

                    <div class="wb-preview-bar">

                        <span class="wb-live">
                            <span class="wb-live-dot"></span>
                            Live preview
                        </span>

                        <div class="wb-devices" role="group" aria-label="Preview size">
                            <button type="button" data-width="100%" class="active">Desktop</button>
                            <button type="button" data-width="768px">Tablet</button>
                            <button type="button" data-width="375px">Mobile</button>
                        </div>

                    </div>

                    <div class="wb-stage">

                        <iframe
                            id="wbFrame"
                            title="Website preview"
                            sandbox="allow-scripts"
                            referrerpolicy="no-referrer">
                        </iframe>

                    </div>

                </section>

            </div>

            <!-- ============ MOBILE TAB BAR ============ -->

            <nav class="wb-nav" aria-label="Builder panels">
                <button type="button" data-pane="list" data-keep class="active">Sections</button>
                <button type="button" data-pane="edit" data-keep>Editor</button>
                <button type="button" data-pane="preview" data-keep>Preview</button>
            </nav>

            <!-- ============ TEMPLATE LIBRARY ============ -->

            <dialog id="wbLibrary" class="wb-dialog">

                <div class="wb-dialog-head">

                    <div>
                        <h2>Add a section</h2>
                        <p class="wb-muted">Pick a ready-made layout. Every section is separate.</p>
                    </div>

                    <button type="button" data-close="wbLibrary" data-keep
                        class="wb-close" aria-label="Close">&times;</button>

                </div>

                <div id="wbLibraryGrid" class="wb-library"></div>

            </dialog>

            <!-- ============ JSON IMPORT ============ -->

            <dialog id="wbImportDialog" class="wb-dialog wb-dialog-sm">

                <div class="wb-dialog-head">

                    <div>
                        <h2>Import section JSON</h2>
                        <p class="wb-muted">One section, a list, or {"sections": [...]}.</p>
                    </div>

                    <button type="button" data-close="wbImportDialog" data-keep
                        class="wb-close" aria-label="Close">&times;</button>

                </div>

                <div class="wb-dialog-body">

                    <label class="wb-field">
                        <span class="wb-label">Choose a .json file (optional)</span>
                        <input id="wbImportFile" type="file" accept="application/json,.json" class="wb-input">
                    </label>

                    <label class="wb-field">
                        <span class="wb-label">Or paste JSON</span>
                        <textarea id="wbImportText" class="wb-input wb-mono" rows="12"
                            spellcheck="false"
                            placeholder='{ "type": "hero", "title": "My hero", ... }'></textarea>
                    </label>

                    <p class="wb-note">
                        Imported sections are cleaned the same way the server cleans them.
                        Scripts and PHP are not executed. Use {{site_name}}, {{site_logo}} and {{explore_button}} for live branding. Images are never imported.
                    </p>

                    <p id="wbImportError" class="wb-error" role="alert"></p>

                    <div class="wb-dialog-foot">

                        <button type="button" data-close="wbImportDialog" data-keep class="wb-btn">
                            Cancel
                        </button>

                        <button id="wbImportConfirm" type="button" class="wb-btn wb-primary">
                            Import
                        </button>

                    </div>

                </div>

            </dialog>

        </main>

    </div>

    <script src="<?= $escape($url) ?>/javascripts/main.js"></script>

    <script src="<?= $escape($url) ?>/javascripts/website-builder.js?v=<?= $version('javascripts/website-builder.js') ?>"></script>

</body>

</html>