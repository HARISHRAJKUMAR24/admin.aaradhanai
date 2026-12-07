(() => {
    'use strict';

    const $ = id => document.getElementById(id);
    const form = $('pageForm');
    const modal = $('pageModal');
    const previewModal = $('previewModal');
    const alertDialog = $('alertDialog');
    const editor = $('wordEditor');

    const SAVE_ENDPOINT = (() => {
        const src = document.currentScript?.src;
        try {
            return src
                ? new URL('../ajax/pages.php', src).href
                : 'ajax/pages.php';
        } catch {
            return 'ajax/pages.php';
        }
    })();

    if (!form || !editor) return;

    let allPages = [];
    let slugManuallyEdited = false;

    function slugify(text) {
        return String(text || '')
            .toLowerCase()
            .trim()
            .replace(/[^a-z0-9\s-]/g, '')
            .replace(/[\s_-]+/g, '-')
            .replace(/^-+|-+$/g, '')
            .slice(0, 180);
    }

    function dialog(title, message) {
        if (!alertDialog || !$('alertTitle') || !$('alertMessage')) {
            alert(title + '\n\n' + message);
            return;
        }
        $('alertTitle').textContent = title;
        $('alertMessage').textContent = message;
        $('alertActions').innerHTML = '';

        const ok = document.createElement('button');
        ok.type = 'button';
        ok.className = 'pg-btn px-4 py-2 font-bold';
        ok.textContent = 'Done';
        ok.onclick = () => alertDialog.close();

        $('alertActions').append(ok);
        if (!alertDialog.open) alertDialog.showModal();
    }

    function confirmBox(title, message, onConfirm) {
        if (!alertDialog) {
            if (confirm(title + '\n\n' + message)) onConfirm();
            return;
        }
        $('alertTitle').textContent = title;
        $('alertMessage').textContent = message;
        $('alertActions').innerHTML = '';

        const cancel = document.createElement('button');
        cancel.type = 'button';
        cancel.className = 'pg-btn px-4 py-2';
        cancel.textContent = 'Cancel';
        cancel.onclick = () => alertDialog.close();

        const confirmBtn = document.createElement('button');
        confirmBtn.type = 'button';
        confirmBtn.className = 'bg-red-700 hover:bg-red-800 text-white rounded-lg px-4 py-2 text-xs font-bold cursor-pointer';
        confirmBtn.textContent = 'Confirm';
        confirmBtn.onclick = async () => {
            alertDialog.close();
            await onConfirm();
        };

        $('alertActions').append(cancel, confirmBtn);
        if (!alertDialog.open) alertDialog.showModal();
    }

    async function postApi(payload) {
        const body = payload instanceof FormData ? payload : new URLSearchParams(payload);
        if (!(payload instanceof FormData)) {
            body.set('csrf', form.elements.csrf.value);
        }

        const response = await fetch(SAVE_ENDPOINT, {
            method: 'POST',
            body,
            credentials: 'same-origin'
        });

        const raw = await response.text();
        let result;
        try {
            result = JSON.parse(raw);
        } catch {
            throw new Error(
                'Server returned HTTP ' + response.status +
                ' (not JSON) from ' + SAVE_ENDPOINT
            );
        }

        if (!response.ok || !result.success) {
            throw new Error(result.message || 'Unable to process request.');
        }

        return result;
    }

    function formatDate(sqlDt) {
        if (!sqlDt) return '-';
        const d = new Date(String(sqlDt).replace(' ', 'T'));
        if (Number.isNaN(d.getTime())) return sqlDt;
        return d.toLocaleString('en-IN', {
            day: '2-digit',
            month: 'short',
            year: 'numeric',
            hour: '2-digit',
            minute: '2-digit'
        });
    }

    function updateWordCount() {
        const plain = (editor.innerText || '').trim();
        const words = plain ? plain.split(/\s+/).length : 0;
        if ($('wordCountLabel')) {
            $('wordCountLabel').textContent = `${words} word${words === 1 ? '' : 's'}`;
        }
    }

    function syncToolbarState() {
        document.querySelectorAll('#wordToolbar [data-cmd]').forEach(btn => {
            const cmd = btn.getAttribute('data-cmd');
            try {
                const active = document.queryCommandState(cmd);
                btn.classList.toggle('is-active', Boolean(active));
            } catch {
                btn.classList.remove('is-active');
            }
        });
    }

    function execEditorCommand(cmd, value = null) {
        editor.focus();
        document.execCommand(cmd, false, value);
        syncToolbarState();
        updateWordCount();
    }

    // Strip unsafe tags/attributes when pasting from external Word/web pages
    editor.addEventListener('paste', event => {
        const html = event.clipboardData?.getData('text/html');
        if (!html) return;
        event.preventDefault();

        const doc = new DOMParser().parseFromString(html, 'text/html');
        doc.querySelectorAll('script, style, iframe, object, embed, form, meta, link').forEach(el => el.remove());
        doc.querySelectorAll('*').forEach(el => {
            Array.from(el.attributes).forEach(attr => {
                const name = attr.name.toLowerCase();
                if (name.startsWith('on') || name === 'style' || name === 'class' || name === 'id') {
                    el.removeAttribute(attr.name);
                }
            });
        });

        document.execCommand('insertHTML', false, doc.body.innerHTML);
        updateWordCount();
    });

    document.querySelectorAll('#wordToolbar [data-cmd]').forEach(btn => {
        btn.addEventListener('mousedown', e => e.preventDefault());
        btn.addEventListener('click', () => {
            execEditorCommand(btn.getAttribute('data-cmd'));
        });
    });

    $('blockFormatSelect')?.addEventListener('change', () => {
        const tag = $('blockFormatSelect').value;
        execEditorCommand('formatBlock', `<${tag}>`);
    });

    $('foreColorPicker')?.addEventListener('input', e => {
        execEditorCommand('foreColor', e.target.value);
    });

    $('insertLinkBtn')?.addEventListener('mousedown', e => e.preventDefault());
    $('insertLinkBtn')?.addEventListener('click', () => {
        const url = prompt('Enter full URL (https://...):', 'https://');
        if (!url) return;
        const cleanUrl = url.trim();
        if (!/^https?:\/\//i.test(cleanUrl) && !cleanUrl.startsWith('/')) {
            dialog('Invalid URL', 'URL must start with https://, http://, or /');
            return;
        }
        execEditorCommand('createLink', cleanUrl);
    });

    editor.addEventListener('keyup', () => {
        syncToolbarState();
        updateWordCount();
    });
    editor.addEventListener('mouseup', syncToolbarState);
    editor.addEventListener('input', updateWordCount);

    function openAddModal() {
        form.reset();
        slugManuallyEdited = false;
        $('formAction').value = 'create';
        $('pageId').value = '';
        $('modalTitle').textContent = 'Add New Page';
        $('showInHeader').checked = false;
        $('showInFooter').checked = true;
        $('sortOrder').value = '0';
        $('status').value = 'published';
        editor.innerHTML = '';
        updateWordCount();
        syncToolbarState();
        if (modal && !modal.open) modal.showModal();
    }

    function openEditModal(item) {
        form.reset();
        slugManuallyEdited = true;
        $('formAction').value = 'update';
        $('pageId').value = item.id;
        $('modalTitle').textContent = 'Edit Page #' + item.id;
        $('pageTitle').value = item.title || '';
        $('pageSlug').value = item.slug || '';
        $('metaTitle').value = item.meta_title || '';
        $('metaDescription').value = item.meta_description || '';
        $('showInHeader').checked = Number(item.show_in_header) === 1;
        $('showInFooter').checked = Number(item.show_in_footer) === 1;
        $('sortOrder').value = String(item.sort_order ?? 0);
        $('status').value = item.status || 'published';
        editor.innerHTML = item.content_html || '';
        updateWordCount();
        syncToolbarState();
        if (modal && !modal.open) modal.showModal();
    }

    function openPreviewModal(item) {
        $('previewTitle').textContent = item.title || '';
        $('previewSlug').textContent = '/' + (item.slug || '');
        $('previewBody').innerHTML = item.content_html || '';
        if (previewModal && !previewModal.open) previewModal.showModal();
    }

    function renderStats(items) {
        let published = 0;
        let draft = 0;
        let nav = 0;

        items.forEach(item => {
            if (item.status === 'published') published++;
            else draft++;

            if (Number(item.show_in_header) === 1 || Number(item.show_in_footer) === 1) {
                nav++;
            }
        });

        $('statTotal').textContent = String(items.length);
        $('statPublished').textContent = String(published);
        $('statDraft').textContent = String(draft);
        $('statNav').textContent = String(nav);
    }

    function renderTable() {
        const q = $('searchInput').value.trim().toLowerCase();
        const statusFilter = $('statusFilter').value;
        const menuFilter = $('menuFilter').value;

        const filtered = allPages.filter(item => {
            if (statusFilter && item.status !== statusFilter) return false;
            if (menuFilter === 'header' && Number(item.show_in_header) !== 1) return false;
            if (menuFilter === 'footer' && Number(item.show_in_footer) !== 1) return false;
            if (!q) return true;
            return (item.title || '').toLowerCase().includes(q) ||
                (item.slug || '').toLowerCase().includes(q);
        });

        const tbody = $('pagesTableBody');
        if (!filtered.length) {
            tbody.innerHTML = '<tr><td colspan="7" class="py-8 text-center text-stone-500">No pages found.</td></tr>';
            return;
        }

        tbody.innerHTML = '';

        filtered.forEach(item => {
            const tr = document.createElement('tr');
            tr.className = 'hover:bg-stone-50/80';

            const navBadges = [];
            if (Number(item.show_in_header) === 1) {
                navBadges.push('<span class="px-2 py-0.5 rounded-full text-[11px] font-semibold bg-amber-100 text-amber-800">Header</span>');
            }
            if (Number(item.show_in_footer) === 1) {
                navBadges.push('<span class="px-2 py-0.5 rounded-full text-[11px] font-semibold bg-stone-200 text-stone-800">Footer</span>');
            }
            if (!navBadges.length) {
                navBadges.push('<span class="text-xs text-stone-400">Hidden</span>');
            }

            const isPublished = item.status === 'published';
            const statusBadge = isPublished
                ? '<span class="px-2 py-0.5 rounded-full text-xs font-semibold bg-emerald-100 text-emerald-800">Published</span>'
                : '<span class="px-2 py-0.5 rounded-full text-xs font-semibold bg-stone-200 text-stone-700">Draft</span>';

            tr.innerHTML = `
                <td class="py-3 px-3">
                    <div class="font-semibold text-stone-900"></div>
                    <div class="text-xs text-stone-500"></div>
                </td>
                <td class="py-3 px-3">
                    <span class="font-mono text-xs bg-stone-100 border border-stone-200 text-stone-800 px-2.5 py-1 rounded-md"></span>
                </td>
                <td class="py-3 px-3 space-x-1">${navBadges.join(' ')}</td>
                <td class="py-3 px-3 text-xs font-semibold text-stone-700"></td>
                <td class="py-3 px-3 text-xs text-stone-600">${formatDate(item.updated_at || item.created_at)}</td>
                <td class="py-3 px-3">${statusBadge}</td>
                <td class="py-3 px-3 text-right whitespace-nowrap space-x-1"></td>
            `;

            tr.children[0].children[0].textContent = item.title;
            tr.children[0].children[1].textContent = item.meta_title ? `SEO: ${item.meta_title}` : 'Standard page';
            tr.children[1].firstElementChild.textContent = '/' + item.slug;
            tr.children[3].textContent = String(item.sort_order ?? 0);

            const actions = tr.children[6];

            const previewBtn = document.createElement('button');
            previewBtn.type = 'button';
            previewBtn.className = 'pg-btn';
            previewBtn.textContent = 'View';
            previewBtn.onclick = () => openPreviewModal(item);

            const editBtn = document.createElement('button');
            editBtn.type = 'button';
            editBtn.className = 'pg-btn';
            editBtn.textContent = 'Edit';
            editBtn.onclick = () => openEditModal(item);

            const toggleBtn = document.createElement('button');
            toggleBtn.type = 'button';
            toggleBtn.className = 'pg-btn';
            toggleBtn.textContent = isPublished ? 'Unpublish' : 'Publish';
            toggleBtn.onclick = async () => {
                try {
                    await postApi({
                        action: 'toggle_status',
                        id: item.id,
                        status: isPublished ? 'draft' : 'published'
                    });
                    await loadPages();
                } catch (err) {
                    dialog('Error', err.message);
                }
            };

            const delBtn = document.createElement('button');
            delBtn.type = 'button';
            delBtn.className = 'pg-btn text-red-700 hover:bg-red-50';
            delBtn.textContent = 'Delete';
            delBtn.onclick = () => {
                confirmBox(
                    'Delete Page',
                    `Delete page "${item.title}"?`,
                    async () => {
                        try {
                            await postApi({ action: 'delete', id: item.id });
                            await loadPages();
                            dialog('Deleted', 'Page deleted.');
                        } catch (err) {
                            dialog('Error', err.message);
                        }
                    }
                );
            };

            actions.append(previewBtn, editBtn, toggleBtn, delBtn);
            tbody.append(tr);
        });
    }

    async function loadPages() {
        $('pageStatus').textContent = 'Refreshing...';
        try {
            const data = await postApi({ action: 'list' });
            allPages = Array.isArray(data.pages) ? data.pages : [];
            renderStats(allPages);
            renderTable();
            $('pageStatus').textContent = `${allPages.length} total`;
        } catch (err) {
            $('pageStatus').textContent = '';
            $('pagesTableBody').innerHTML =
                `<tr><td colspan="7" class="py-8 text-center text-red-600">${err.message}</td></tr>`;
        }
    }

    $('openAddPageBtn').onclick = openAddModal;
    $('closeModalBtn')?.addEventListener('click', () => modal?.close());
    $('cancelModalBtn')?.addEventListener('click', () => modal?.close());
    $('closePreviewBtn')?.addEventListener('click', () => previewModal?.close());
    $('alertCloseBtn')?.addEventListener('click', () => alertDialog?.close());

    $('pageTitle').addEventListener('input', () => {
        if (!slugManuallyEdited) {
            $('pageSlug').value = slugify($('pageTitle').value);
        }
    });

    $('pageSlug').addEventListener('input', () => {
        slugManuallyEdited = true;
        $('pageSlug').value = slugify($('pageSlug').value);
    });

    $('autoSlugBtn').onclick = () => {
        slugManuallyEdited = false;
        $('pageSlug').value = slugify($('pageTitle').value);
    };

    $('searchInput').oninput = renderTable;
    $('statusFilter').onchange = renderTable;
    $('menuFilter').onchange = renderTable;

    form.onsubmit = async event => {
        event.preventDefault();
        const saveBtn = $('savePageBtn');
        if (saveBtn) saveBtn.disabled = true;

        try {
            const title = $('pageTitle').value.trim();
            const slug = slugify($('pageSlug').value);
            const html = editor.innerHTML.trim();
            const plainText = (editor.innerText || '').trim();

            if (!title) {
                throw new Error('Page Title is required.');
            }
            if (!slug) {
                throw new Error('Page Slug is required.');
            }
            if (!plainText && !html) {
                throw new Error('Page Content cannot be empty.');
            }

            $('pageSlug').value = slug;
            $('contentHtmlInput').value = html;

            const fd = new FormData(form);
            if (!$('showInHeader').checked) fd.set('show_in_header', '0');
            if (!$('showInFooter').checked) fd.set('show_in_footer', '0');

            const result = await postApi(fd);
            modal?.close();
            await loadPages();
            dialog('Success', result.message || 'Page saved.');
        } catch (err) {
            dialog('Validation Error', err.message);
        } finally {
            if (saveBtn) saveBtn.disabled = false;
        }
    };

    $('openSidebarBtn')?.addEventListener('click', () => {
        $('sidebar')?.classList.remove('-translate-x-full');
        $('sidebarOverlay')?.classList.remove('hidden');
    });

    function closeSidebar() {
        $('sidebar')?.classList.add('-translate-x-full');
        $('sidebarOverlay')?.classList.add('hidden');
    }

    $('closeSidebarBtn')?.addEventListener('click', closeSidebar);
    $('sidebarOverlay')?.addEventListener('click', closeSidebar);
    $('adminDropdownBtn')?.addEventListener('click', () => {
        $('adminDropdownMenu')?.classList.toggle('hidden');
    });

    loadPages();
})();