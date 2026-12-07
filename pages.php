<?php
require_once __DIR__ . '/config/autoload.php';
requireAdminLogin();

if (!isSuperAdmin() && !canAccessPage('pages')) {
    http_response_code(403);
    exit('Access Denied.');
}

$admin = getAuthenticatedUser();

if (session_status() !== PHP_SESSION_ACTIVE) {
    session_start();
}
$_SESSION['pages_csrf'] ??= bin2hex(random_bytes(32));
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <?php include __DIR__ . '/includes/header.php'; ?>
    <title><?= getPageTitle('Pages & Content') ?></title>
    <style>
        html,
        body {
            overflow: hidden;
            overscroll-behavior: none;
        }

        .pg-input {
            width: 100%;
            border: 1px solid #d6d3d1;
            border-radius: 10px;
            padding: 10px 12px;
            background: #fcfbf9;
            font-size: 14px;
            color: #292524;
        }

        .pg-input:focus {
            outline: 2px solid #f59e0b;
            outline-offset: 1px;
        }

        .pg-label {
            display: block;
            font-size: 12px;
            font-weight: 700;
            margin-bottom: 6px;
            color: #44403c;
        }

        .pg-btn {
            border: 1px solid #e7e5e4;
            border-radius: 8px;
            padding: 8px 12px;
            font-size: 12px;
            font-weight: 600;
            background: #ffffff;
            color: #292524;
            cursor: pointer;
        }

        .pg-btn:hover {
            background: #fffbeb;
        }

        .pg-card {
            background: #ffffff;
            border: 1px solid #e7e5e4;
            border-radius: 16px;
            padding: 20px;
        }

        /* Word-like Rich Text Editor */
        .word-shell {
            border: 1px solid #d6d3d1;
            border-radius: 12px;
            overflow: hidden;
            background: #ffffff;
        }

        .word-toolbar {
            display: flex;
            flex-wrap: wrap;
            align-items: center;
            gap: 4px;
            padding: 8px 10px;
            background: #f5f5f4;
            border-bottom: 1px solid #e7e5e4;
        }

        .word-tool {
            min-width: 30px;
            height: 30px;
            padding: 0 8px;
            border: 1px solid transparent;
            border-radius: 6px;
            background: transparent;
            color: #292524;
            font-size: 12px;
            font-weight: 700;
            cursor: pointer;
            display: inline-flex;
            align-items: center;
            justify-content: center;
        }

        .word-tool:hover {
            background: #e7e5e4;
        }

        .word-tool.is-active {
            background: #fef3c7;
            border-color: #f59e0b;
            color: #92400e;
        }

        .word-sep {
            width: 1px;
            height: 20px;
            background: #d6d3d1;
            margin: 0 4px;
        }

        .word-select {
            height: 30px;
            border: 1px solid #d6d3d1;
            border-radius: 6px;
            background: #ffffff;
            padding: 0 8px;
            font-size: 12px;
            font-weight: 600;
            color: #292524;
            cursor: pointer;
        }

        .word-canvas-wrap {
            background: #edeae4;
            padding: 16px;
            max-height: 380px;
            overflow-y: auto;
        }

        .word-paper {
            background: #ffffff;
            min-height: 260px;
            max-width: 780px;
            margin: 0 auto;
            padding: 24px 28px;
            border-radius: 6px;
            box-shadow: 0 2px 10px rgba(0, 0, 0, 0.06);
            outline: none;
            font-size: 15px;
            line-height: 1.7;
            color: #1c1917;
        }

        .word-paper:empty::before {
            content: attr(data-placeholder);
            color: #a8a29e;
            pointer-events: none;
        }

        .word-paper h1 {
            font-size: 1.65rem;
            font-weight: 800;
            margin: 0.6em 0 0.35em;
        }

        .word-paper h2 {
            font-size: 1.35rem;
            font-weight: 700;
            margin: 0.55em 0 0.3em;
        }

        .word-paper h3 {
            font-size: 1.12rem;
            font-weight: 700;
            margin: 0.5em 0 0.25em;
        }

        .word-paper p {
            margin: 0.45em 0;
        }

        .word-paper ul {
            list-style: disc;
            padding-left: 1.5rem;
            margin: 0.5em 0;
        }

        .word-paper ol {
            list-style: decimal;
            padding-left: 1.5rem;
            margin: 0.5em 0;
        }

        .word-paper a {
            color: #b45309;
            text-decoration: underline;
        }

        .word-paper blockquote {
            border-left: 3px solid #f59e0b;
            padding-left: 12px;
            color: #57534e;
            margin: 0.6em 0;
        }

        .word-footer {
            display: flex;
            align-items: center;
            justify-content: space-between;
            padding: 6px 12px;
            background: #fafaf9;
            border-top: 1px solid #e7e5e4;
            font-size: 11px;
            color: #78716c;
        }

        dialog.pg-modal::backdrop {
            background: rgba(0, 0, 0, 0.55);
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
                    <div>
                        <h1 class="text-2xl font-bold text-stone-900">Pages & Content</h1>
                        <p class="text-sm text-stone-500 mt-0.5">Create and edit custom website pages (About, Terms, Privacy, FAQ, etc.) with rich Word-style formatting.</p>
                    </div>
                    <button type="button" id="openAddPageBtn" class="bg-amber-700 hover:bg-amber-800 text-white rounded-xl px-5 py-2.5 text-sm font-bold cursor-pointer">
                        + Add Page
                    </button>
                </div>

                <!-- Summary Stats -->
                <div class="grid grid-cols-2 lg:grid-cols-4 gap-4">
                    <div class="pg-card">
                        <div class="text-xs font-semibold text-stone-500">Total Pages</div>
                        <div id="statTotal" class="text-2xl font-bold text-stone-900 mt-1">0</div>
                    </div>
                    <div class="pg-card">
                        <div class="text-xs font-semibold text-stone-500">Published</div>
                        <div id="statPublished" class="text-2xl font-bold text-emerald-700 mt-1">0</div>
                    </div>
                    <div class="pg-card">
                        <div class="text-xs font-semibold text-stone-500">Drafts</div>
                        <div id="statDraft" class="text-2xl font-bold text-amber-700 mt-1">0</div>
                    </div>
                    <div class="pg-card">
                        <div class="text-xs font-semibold text-stone-500">In Navigation</div>
                        <div id="statNav" class="text-2xl font-bold text-stone-700 mt-1">0</div>
                    </div>
                </div>

                <!-- List & Filters -->
                <div class="pg-card space-y-4">
                    <div class="flex flex-wrap items-center gap-3">
                        <input type="search" id="searchInput" class="pg-input max-w-xs" placeholder="Search page title or slug...">
                        <select id="statusFilter" class="pg-input max-w-[180px]">
                            <option value="">All Status</option>
                            <option value="published">Published</option>
                            <option value="draft">Draft</option>
                        </select>
                        <select id="menuFilter" class="pg-input max-w-[200px]">
                            <option value="">All Menu Locations</option>
                            <option value="header">Header Menu</option>
                            <option value="footer">Footer Menu</option>
                        </select>
                        <span id="pageStatus" role="status" class="text-xs text-stone-500 ml-auto"></span>
                    </div>

                    <div class="overflow-x-auto">
                        <table class="w-full text-left border-collapse text-sm">
                            <thead>
                                <tr class="border-b border-stone-200 text-xs uppercase text-stone-500 bg-stone-50">
                                    <th class="py-3 px-3">Page Title</th>
                                    <th class="py-3 px-3">Slug / URL</th>
                                    <th class="py-3 px-3">Navigation</th>
                                    <th class="py-3 px-3">Order</th>
                                    <th class="py-3 px-3">Updated</th>
                                    <th class="py-3 px-3">Status</th>
                                    <th class="py-3 px-3 text-right">Actions</th>
                                </tr>
                            </thead>
                            <tbody id="pagesTableBody" class="divide-y divide-stone-100">
                                <tr>
                                    <td colspan="7" class="py-8 text-center text-stone-500">Loading pages...</td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </main>
    </div>

    <!-- Add / Edit Page Modal -->
    <dialog id="pageModal" class="pg-modal rounded-2xl p-0 w-[96%] max-w-4xl shadow-2xl border border-stone-200 overflow-hidden m-auto">
        <form id="pageForm" class="bg-white" novalidate>
            <input type="hidden" name="csrf" value="<?= htmlspecialchars($_SESSION['pages_csrf'], ENT_QUOTES, 'UTF-8') ?>">
            <input type="hidden" name="action" id="formAction" value="create">
            <input type="hidden" name="id" id="pageId" value="">
            <input type="hidden" name="content_html" id="contentHtmlInput" value="">

            <div class="flex items-center justify-between px-6 py-4 border-b border-stone-200 bg-stone-50">
                <h2 id="modalTitle" class="text-lg font-bold text-stone-900">Add New Page</h2>
                <button type="button" id="closeModalBtn" class="pg-btn" aria-label="Close popup">✕</button>
            </div>

            <div class="p-6 max-h-[78vh] overflow-y-auto space-y-4">
                <div class="grid sm:grid-cols-2 gap-4">
                    <label>
                        <span class="pg-label">Page Title *</span>
                        <input type="text" name="title" id="pageTitle" class="pg-input" maxlength="200" required placeholder="e.g. About Aaradhanai">
                    </label>
                    <label>
                        <span class="pg-label">Page Slug (URL) *</span>
                        <div class="flex gap-2">
                            <input type="text" name="slug" id="pageSlug" class="pg-input font-mono" maxlength="200" required placeholder="e.g. about-aaradhanai">
                            <button type="button" id="autoSlugBtn" class="pg-btn whitespace-nowrap">Auto Slug</button>
                        </div>
                    </label>
                </div>

                <!-- Word-Style Content Editor -->
                <div>
                    <span class="pg-label">Page Content *</span>
                    <div class="word-shell">
                        <div class="word-toolbar" id="wordToolbar" role="toolbar" aria-label="Text formatting toolbar">
                            <select id="blockFormatSelect" class="word-select" title="Text Style">
                                <option value="P">Normal Text</option>
                                <option value="H1">Heading 1</option>
                                <option value="H2">Heading 2</option>
                                <option value="H3">Heading 3</option>
                                <option value="BLOCKQUOTE">Quote</option>
                            </select>

                            <span class="word-sep"></span>

                            <button type="button" class="word-tool" data-cmd="bold" title="Bold (Ctrl+B)"><b>B</b></button>
                            <button type="button" class="word-tool" data-cmd="italic" title="Italic (Ctrl+I)"><i>I</i></button>
                            <button type="button" class="word-tool" data-cmd="underline" title="Underline (Ctrl+U)"><u>U</u></button>
                            <button type="button" class="word-tool" data-cmd="strikeThrough" title="Strikethrough"><s>S</s></button>

                            <span class="word-sep"></span>

                            <label class="inline-flex items-center gap-1 text-[11px] font-semibold text-stone-600 px-1" title="Text Color">
                                <span>A</span>
                                <input type="color" id="foreColorPicker" value="#1c1917" class="w-5 h-5 border-0 bg-transparent cursor-pointer p-0">
                            </label>

                            <span class="word-sep"></span>

                            <button type="button" class="word-tool" data-cmd="insertUnorderedList" title="Bullet List">• List</button>
                            <button type="button" class="word-tool" data-cmd="insertOrderedList" title="Numbered List">1. List</button>

                            <span class="word-sep"></span>

                            <button type="button" class="word-tool" data-cmd="justifyLeft" title="Align Left">Left</button>
                            <button type="button" class="word-tool" data-cmd="justifyCenter" title="Align Center">Center</button>
                            <button type="button" class="word-tool" data-cmd="justifyRight" title="Align Right">Right</button>

                            <span class="word-sep"></span>

                            <button type="button" class="word-tool" id="insertLinkBtn" title="Insert Link">Link</button>
                            <button type="button" class="word-tool" data-cmd="unlink" title="Remove Link">Unlink</button>
                            <button type="button" class="word-tool" data-cmd="removeFormat" title="Clear Formatting">Clear</button>

                            <span class="word-sep"></span>

                            <button type="button" class="word-tool" data-cmd="undo" title="Undo">↶</button>
                            <button type="button" class="word-tool" data-cmd="redo" title="Redo">↷</button>
                        </div>

                        <div class="word-canvas-wrap">
                            <div
                                id="wordEditor"
                                class="word-paper"
                                contenteditable="true"
                                data-placeholder="Write your page content here... Select any word to make it Bold, Italic, Heading, List, or Link."></div>
                        </div>

                        <div class="word-footer">
                            <span>Tip: Highlight text and click <strong>B</strong>, <strong>I</strong>, <strong>U</strong>, or press <strong>Ctrl+B</strong>.</span>
                            <span id="wordCountLabel">0 words</span>
                        </div>
                    </div>
                </div>

                <!-- SEO & Navigation Settings -->
                <div class="grid sm:grid-cols-2 gap-4">
                    <label>
                        <span class="pg-label">SEO Meta Title <span class="font-normal text-stone-400">(Optional)</span></span>
                        <input type="text" name="meta_title" id="metaTitle" class="pg-input" maxlength="255" placeholder="Defaults to Page Title">
                    </label>
                    <label>
                        <span class="pg-label">SEO Meta Description <span class="font-normal text-stone-400">(Optional)</span></span>
                        <input type="text" name="meta_description" id="metaDescription" class="pg-input" maxlength="500" placeholder="Short search summary">
                    </label>
                </div>

                <div class="grid sm:grid-cols-4 gap-4 items-end">
                    <label class="flex items-center gap-2.5 border border-stone-200 rounded-xl px-3.5 py-2.5 bg-stone-50 cursor-pointer">
                        <input type="checkbox" name="show_in_header" id="showInHeader" value="1" class="w-4 h-4 accent-amber-700">
                        <span class="text-xs font-bold text-stone-800">Show in Header</span>
                    </label>

                    <label class="flex items-center gap-2.5 border border-stone-200 rounded-xl px-3.5 py-2.5 bg-stone-50 cursor-pointer">
                        <input type="checkbox" name="show_in_footer" id="showInFooter" value="1" checked class="w-4 h-4 accent-amber-700">
                        <span class="text-xs font-bold text-stone-800">Show in Footer</span>
                    </label>

                    <label>
                        <span class="pg-label">Menu Sort Order</span>
                        <input type="number" name="sort_order" id="sortOrder" class="pg-input" step="1" value="0">
                    </label>

                    <label>
                        <span class="pg-label">Status</span>
                        <select name="status" id="status" class="pg-input">
                            <option value="published">Published</option>
                            <option value="draft">Draft</option>
                        </select>
                    </label>
                </div>
            </div>

            <div class="flex items-center justify-end gap-3 px-6 py-4 border-t border-stone-200 bg-stone-50">
                <button type="button" id="cancelModalBtn" class="pg-btn px-4 py-2.5">Cancel</button>
                <button type="submit" id="savePageBtn" class="bg-amber-700 hover:bg-amber-800 text-white rounded-xl px-5 py-2.5 text-sm font-bold cursor-pointer disabled:opacity-50">
                    Save Page
                </button>
            </div>
        </form>
    </dialog>

    <!-- Preview Modal -->
    <dialog id="previewModal" class="pg-modal rounded-2xl p-0 w-[95%] max-w-3xl shadow-2xl border border-stone-200 overflow-hidden m-auto">
        <div class="bg-white">
            <div class="flex items-center justify-between px-6 py-4 border-b border-stone-200 bg-stone-50">
                <div>
                    <h3 id="previewTitle" class="text-lg font-bold text-stone-900"></h3>
                    <p id="previewSlug" class="text-xs font-mono text-stone-500"></p>
                </div>
                <button type="button" id="closePreviewBtn" class="pg-btn">✕</button>
            </div>
            <div id="previewBody" class="word-paper max-w-none max-h-[70vh] overflow-y-auto"></div>
        </div>
    </dialog>

    <!-- Alert / Confirm Dialog -->
    <dialog id="alertDialog" class="pg-modal rounded-2xl p-6 w-[90%] max-w-sm shadow-xl border border-stone-200 m-auto">
        <h3 id="alertTitle" class="font-bold text-lg text-stone-900"></h3>
        <p id="alertMessage" class="text-sm text-stone-600 mt-2 whitespace-pre-wrap"></p>
        <div id="alertActions" class="flex justify-end gap-2 mt-5">
            <button type="button" id="alertCloseBtn" class="pg-btn px-4 py-2">Done</button>
        </div>
    </dialog>

    <script src="<?= ADMIN_URL ?>/javascripts/pages.js"></script>
</body>

</html>