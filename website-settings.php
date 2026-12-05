<?php

require_once __DIR__ . '/config/autoload.php';

requireAdminLogin();

$admin = getAuthenticatedAdmin();

if (session_status() !== PHP_SESSION_ACTIVE) {
    session_start();
}

$_SESSION['website_csrf'] ??= bin2hex(random_bytes(32));

header('Cache-Control: no-store');

$url = rtrim(ADMIN_URL, '/');

$escape = static fn($value) => htmlspecialchars(
    (string) $value,
    ENT_QUOTES,
    'UTF-8'
);

?>
<!DOCTYPE html>
<html lang="en">

<head>

    <?php include __DIR__ . '/includes/header.php'; ?>

    <title><?= getPageTitle('Website Builder') ?></title>

    <link rel="stylesheet"
        href="<?= $escape($url) ?>/css/website-builder.css">

</head>

<body class="h-screen overflow-hidden flex bg-[#f6f4f0] text-[#1f242d]">

    <div id="sidebarOverlay"
        class="fixed inset-0 bg-black/50 z-30 hidden lg:hidden">
    </div>

    <?php include __DIR__ . '/includes/sidebar.php'; ?>

    <div class="flex-1 min-w-0 flex flex-col overflow-hidden">

        <?php include __DIR__ . '/includes/topbar.php'; ?>

        <main
            id="wb"
            class="wb-app"
            data-csrf="<?= $escape($_SESSION['website_csrf']) ?>"
            data-endpoint="<?= $escape($url) ?>/ajax/website-builder.php"
            data-image-endpoint="<?= $escape($url) ?>/ajax/website-image.php">

            <!-- Toolbar -->

            <header class="wb-toolbar">

                <div>
                    <h1 class="text-xl font-semibold">
                        Website Builder
                    </h1>

                    <p id="wbStatus"
                        class="text-xs text-gray-500 mt-1"
                        role="status">
                        Loading...
                    </p>
                </div>

                <div class="wb-toolbar-actions">

                    <button id="wbUndo" class="wb-btn">
                        Undo
                    </button>

                    <button id="wbRedo" class="wb-btn">
                        Redo
                    </button>

                    <button id="wbImport" class="wb-btn">
                        Import JSON
                    </button>

                    <button id="wbSave" class="wb-btn wb-primary">
                        Save section
                    </button>

                </div>

            </header>

            <div class="wb-workspace">

                <!-- LEFT SIDE EDITOR -->

                <aside class="wb-sidebar">

                    <div class="wb-panel">

                        <div class="flex items-center justify-between mb-4">

                            <h2 class="font-semibold text-sm">
                                My sections
                            </h2>

                            <span id="wbCount"
                                class="text-xs text-gray-400">
                                0 sections
                            </span>

                        </div>

                        <button
                            id="wbAdd"
                            class="wb-btn wb-primary w-full">

                            + Add section

                        </button>

                        <div id="wbLayers" class="mt-4 space-y-2"></div>

                    </div>

                    <div class="wb-panel">

                        <h2 id="wbEditorTitle"
                            class="font-semibold text-sm mb-4">
                            Section editor
                        </h2>

                        <div class="wb-tabs">

                            <button data-tab="content" class="active">
                                Content
                            </button>

                            <button data-tab="design">
                                Design
                            </button>

                            <button data-tab="advanced">
                                Advanced
                            </button>

                        </div>

                        <div id="wbProperties"></div>

                    </div>

                </aside>

                <!-- RIGHT SIDE PREVIEW -->

                <section class="wb-preview">

                    <div class="wb-preview-toolbar">

                        <span class="flex items-center gap-2 text-sm font-medium">

                            <span class="wb-live-dot"></span>

                            Live preview

                        </span>

                        <div class="wb-devices">

                            <button data-width="100%" class="active">
                                Desktop
                            </button>

                            <button data-width="768px">
                                Tablet
                            </button>

                            <button data-width="375px">
                                Mobile
                            </button>

                        </div>

                    </div>

                    <div class="wb-stage">

                        <iframe
                            id="wbFrame"
                            title="Website preview"
                            sandbox=""
                            referrerpolicy="no-referrer">
                        </iframe>

                    </div>

                </section>

            </div>

            <!-- SECTION LIBRARY -->

            <dialog id="wbLibrary" class="wb-dialog">

                <div class="wb-dialog-header">

                    <div>
                        <h2 class="font-semibold text-lg">
                            Add a section
                        </h2>

                        <p class="text-sm text-gray-500">
                            Choose what you want to build.
                        </p>
                    </div>

                    <button data-close="wbLibrary" class="wb-close">
                        &times;
                    </button>

                </div>

                <div id="wbLibraryGrid" class="wb-library-grid"></div>

            </dialog>

            <!-- JSON IMPORT -->

            <dialog id="wbImportDialog" class="wb-dialog">

                <div class="wb-dialog-header">

                    <div>
                        <h2 class="font-semibold text-lg">
                            Import section
                        </h2>

                        <p class="text-sm text-gray-500">
                            Paste JSON to create a new section.
                        </p>
                    </div>

                    <button data-close="wbImportDialog" class="wb-close">
                        &times;
                    </button>

                </div>

                <div class="p-5">

                    <textarea
                        id="wbImportText"
                        class="wb-input font-mono"
                        rows="16"
                        spellcheck="false"
                        placeholder="Paste section JSON here..."></textarea>

                    <p id="wbImportError"
                        class="text-sm text-red-600 mt-2"></p>

                    <div class="flex justify-end gap-2 mt-4">

                        <button
                            data-close="wbImportDialog"
                            class="wb-btn">
                            Cancel
                        </button>

                        <button
                            id="wbImportConfirm"
                            class="wb-btn wb-primary">
                            Import section
                        </button>

                    </div>

                </div>

            </dialog>

        </main>

    </div>

    <script src="<?= $escape($url) ?>/javascripts/main.js"></script>

    <script
        src="<?= $escape($url) ?>/javascripts/website-builder.js"
        defer>
    </script>

</body>

</html>