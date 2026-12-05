(() => {

    'use strict';

    const $ = id => document.getElementById(id);
    const root = $('wb');

    if (!root) return;

    const endpoint = new URL(root.dataset.endpoint, location.href);
    const imageEndpoint = new URL(root.dataset.imageEndpoint, location.href);

    if (
        endpoint.origin !== location.origin ||
        imageEndpoint.origin !== location.origin
    ) {
        $('wbStatus').textContent = 'Invalid API configuration.';
        return;
    }

    // ==========================================
    // SECTION LIBRARY
    // ==========================================

    const types = {
        announcement: 'Announcement',
        header: 'Header',
        hero: 'Hero banner',
        services: 'Services',
        products: 'Products',
        pooja: 'Pooja services',
        yantra: 'Yantra products',
        steps: 'How it works',
        offers: 'Offers',
        about: 'About us',
        testimonials: 'Testimonials',
        faq: 'FAQ',
        contact: 'Contact',
        footer: 'Footer',
        custom: 'Custom HTML'
    };

    let sections = [];
    let selected = null;
    let tab = 'content';
    let ready = false;
    let busy = false;

    let history = [];
    let future = [];

    const saved = new Map();

    // ==========================================
    // HELPERS
    // ==========================================

    const esc = value => String(value ?? '').replace(
        /[&<>"']/g,
        char => ({
            '&': '&amp;',
            '<': '&lt;',
            '>': '&gt;',
            '"': '&quot;',
            "'": '&#39;'
        })[char]
    );

    const choice = (value, allowed, fallback) =>
        allowed.includes(value) ? value : fallback;

    const number = (value, min, max, fallback) => {
        const n = Number(value);

        return Number.isFinite(n)
            ? Math.max(min, Math.min(max, Math.round(n)))
            : fallback;
    };

    const color = (value, fallback) =>
        /^#[a-f0-9]{6}$/i.test(value || '') ? value : fallback;

    const text = (value, max) =>
        typeof value === 'string' ? value.slice(0, max) : '';

    const status = message => {
        $('wbStatus').textContent = message;
    };

    const current = () =>
        sections.find(section => section.id === selected);

    const object = value =>
        value && typeof value === 'object' && !Array.isArray(value)
            ? value
            : {};

    function imageURL(id) {
        const url = new URL(imageEndpoint.href);
        url.searchParams.set('id', id);
        return url.href;
    }

    function button(label, callback, className = 'wb-btn') {

        const element = document.createElement('button');

        element.type = 'button';
        element.className = className;
        element.textContent = label;
        element.onclick = callback;

        return element;
    }

    function setBusy(value) {

        busy = value;

        root.querySelectorAll('button, input, select, textarea')
            .forEach(element => {
                element.disabled = value;
            });

        $('wbAdd').disabled = value || !ready;
        $('wbSave').disabled = value || !ready || !current();
        $('wbImport').disabled = value || !ready;
        $('wbUndo').disabled = value || !history.length;
        $('wbRedo').disabled = value || !future.length;
    }

    // ==========================================
    // EMPTY SECTION
    // ==========================================

    function make(type) {

        return {
            id: crypto.randomUUID(),
            version: 1,
            type,
            title: types[type],
            layout: 'stack',

            content: {
                heading: '',
                subtitle: '',
                body: '',
                buttonText: '',
                buttonUrl: '',
                menu: true
            },

            design: {
                background: '#ffffff',
                textColor: '#292524',
                accentColor: '#c69a48',
                fontFamily: 'Arial',
                fontSize: 24,
                padding: 20,
                radius: 0,
                logoSize: 44,
                align: 'left',
                animation: 'none'
            },

            responsive: {
                mobileFontSize: 18,
                mobilePadding: 12,
                hideMobileButton: false
            },

            custom: {
                html: '',
                css: ''
            },

            asset: null,
            visible: true,
            revision: 0
        };
    }

    // ==========================================
    // JSON NORMALIZATION
    // ==========================================

    function normalize(data, imported = false) {

        if (!data || !Object.hasOwn(types, data.type)) {
            throw new Error('Invalid section type.');
        }

        const section = make(data.type);

        const c = object(data.content);
        const d = object(data.design);
        const r = object(data.responsive);
        const custom = object(data.custom);

        section.title = text(data.title, 150) || types[data.type];

        section.layout = choice(
            data.layout,
            ['stack', 'split', 'cards'],
            'stack'
        );

        section.content = {
            heading: text(c.heading, 250),
            subtitle: text(c.subtitle, 500),
            body: text(c.body, 10000),
            buttonText: text(c.buttonText, 120),
            buttonUrl: text(c.buttonUrl, 500),
            menu: c.menu !== false
        };

        section.design = {
            background: color(d.background, '#ffffff'),
            textColor: color(d.textColor, '#292524'),
            accentColor: color(d.accentColor, '#c69a48'),

            fontFamily: choice(
                d.fontFamily,
                ['Arial', 'Georgia', 'Verdana', 'system-ui'],
                'Arial'
            ),

            fontSize: number(d.fontSize, 12, 72, 24),
            padding: number(d.padding, 0, 120, 20),
            radius: number(d.radius, 0, 50, 0),
            logoSize: number(d.logoSize, 20, 150, 44),

            align: choice(
                d.align,
                ['left', 'center', 'right'],
                'left'
            ),

            animation: choice(
                d.animation,
                ['none', 'fade', 'rise'],
                'none'
            )
        };

        section.responsive = {
            mobileFontSize: number(r.mobileFontSize, 12, 48, 18),
            mobilePadding: number(r.mobilePadding, 0, 60, 12),
            hideMobileButton: r.hideMobileButton === true
        };

        section.custom = {
            html: text(custom.html, 30000),
            css: text(custom.css, 12000)
        };

        section.visible = data.visible !== false;

        if (!imported) {

            if (!/^[a-f0-9-]{36}$/i.test(data.id || '')) {
                throw new Error('Invalid section ID.');
            }

            section.id = data.id;

            section.revision = number(
                data.revision,
                0,
                2147483647,
                0
            );

            section.asset = /^[a-f0-9]{32}$/.test(data.asset || '')
                ? data.asset
                : null;
        }

        return section;
    }

    // ==========================================
    // API
    // ==========================================

    async function api(action, data = {}) {

        const form = new FormData();

        form.set('csrf', root.dataset.csrf);
        form.set('action', action);

        Object.entries(data).forEach(([key, value]) => {
            form.set(key, value);
        });

        const response = await fetch(endpoint.href, {
            method: 'POST',
            body: form,
            credentials: 'same-origin',
            cache: 'no-store',
            redirect: 'manual',

            headers: {
                'Accept': 'application/json',
                'X-Requested-With': 'XMLHttpRequest'
            }
        });

        if (
            response.type === 'opaqueredirect' ||
            response.redirected
        ) {
            throw new Error('Unexpected redirect. Check login and AJAX URL.');
        }

        const contentType = response.headers.get('content-type') || '';

        if (!contentType.includes('application/json')) {

            throw new Error(
                `Invalid API response (HTTP ${response.status}). ` +
                'Check AJAX path and .htaccess.'
            );
        }

        const result = await response.json();

        if (!response.ok || result.success !== true) {
            throw new Error(result.error || 'Request failed.');
        }

        return result;
    }

    // ==========================================
    // UNDO / REDO
    // ==========================================

    function snapshot() {

        history.push(JSON.stringify(sections));

        if (history.length > 50) {
            history.shift();
        }

        future = [];

        $('wbUndo').disabled = false;
        $('wbRedo').disabled = true;
    }

    function change(callback) {

        if (!ready || busy) return;

        snapshot();
        callback();
        render();
    }

    function restore(source, destination) {

        if (busy || !source.length) return;

        destination.push(JSON.stringify(sections));

        sections = JSON.parse(source.pop());

        if (!current()) {
            selected = sections[0]?.id || null;
        }

        render();
    }

    // ==========================================
    // SAFE CUSTOM HTML
    // ==========================================

    function safeHTML(html) {

        const template = document.createElement('template');

        template.innerHTML = String(html || '');

        const allowed = new Set([
            'DIV', 'SPAN', 'P',
            'H1', 'H2', 'H3', 'H4', 'H5', 'H6',
            'STRONG', 'EM', 'B', 'I',
            'UL', 'OL', 'LI',
            'BR', 'HR',
            'BLOCKQUOTE', 'SMALL'
        ]);

        function walk(node) {

            if (node.nodeType === 3) {
                return esc(node.textContent);
            }

            if (node.nodeType !== 1 || !allowed.has(node.tagName)) {
                return '';
            }

            const tag = node.tagName.toLowerCase();

            const classes = (node.getAttribute('class') || '')
                .split(/\s+/)
                .filter(value => /^[a-zA-Z0-9:_/-]{1,80}$/.test(value))
                .join(' ');

            if (tag === 'br' || tag === 'hr') {
                return `<${tag}>`;
            }

            return `<${tag} class="${esc(classes)}">` +
                Array.from(node.childNodes, walk).join('') +
                `</${tag}>`;
        }

        return Array.from(template.content.childNodes, walk).join('');
    }

    // ==========================================
    // SAFE SCOPED CSS
    // ==========================================

    function safeCSS(css, id) {

        if (!/^[a-f0-9-]{36}$/i.test(id)) return '';

        const allowed = new Set([
            'color', 'background-color',
            'font-size', 'font-family', 'font-weight',
            'line-height', 'letter-spacing',
            'padding', 'margin',
            'padding-top', 'padding-bottom',
            'margin-top', 'margin-bottom',
            'border', 'border-color', 'border-width',
            'border-style', 'border-radius', 'border-bottom',
            'width', 'height', 'max-width', 'min-height',
            'display', 'gap', 'opacity',
            'text-align', 'text-transform',
            'justify-content', 'align-items',
            'flex-direction', 'flex-wrap'
        ]);

        let output = '';

        for (const rule of String(css || '').matchAll(
            /([^{}]+)\{([^{}]*)\}/g
        )) {

            const selector = rule[1].trim();

            if (
                !/^(?:&|[a-zA-Z][a-zA-Z0-9-]*|\.[a-zA-Z][a-zA-Z0-9_-]*)(?:[ ]+(?:[a-zA-Z][a-zA-Z0-9-]*|\.[a-zA-Z][a-zA-Z0-9_-]*))*$/.test(selector)
            ) {
                continue;
            }

            const declarations = rule[2]
                .split(';')
                .map(value => value.trim())
                .filter(value => {

                    const index = value.indexOf(':');

                    if (index < 1) return false;

                    return allowed.has(value.slice(0, index).trim()) &&
                        /^[a-zA-Z0-9 #.,%_-]+$/.test(
                            value.slice(index + 1).trim()
                        );
                })
                .join(';');

            const scope = '#section-' + id;

            output += scope +
                (selector === '&' ? '' : ' ' + selector.replace(/^&\s*/, '')) +
                '{' + declarations + '}';
        }

        return output;
    }

    // ==========================================
    // LIVE PREVIEW SECTION
    // ==========================================

    function sectionHTML(section) {

        if (!section.visible) return '';

        const c = section.content;
        const d = section.design;
        const r = section.responsive;

        const image = section.asset
            ? `<img class="section-image"
                src="${esc(imageURL(section.asset))}" alt="">`
            : '';

        const action = c.buttonText
            ? `<span class="action ${r.hideMobileButton ? 'hide-mobile' : ''}">
                ${esc(c.buttonText)}
               </span>`
            : '';

        const body = c.body.split('\n')
            .filter(value => value.trim())
            .map(value => `<p>${esc(value)}</p>`)
            .join('');

        let content = '';

        if (section.type === 'header') {

            content = `
                <div class="site-header">

                    <div class="brand">

                        ${image}

                        <div>
                            <div class="heading">
                                ${esc(c.heading)}
                            </div>

                            <small>${esc(c.subtitle)}</small>
                        </div>

                    </div>

                    <div class="header-actions">

                        ${action}

                        ${c.menu ? `
                            <details>
                                <summary aria-label="Open menu">☰</summary>
                                <div class="menu-content">
                                    ${safeHTML(section.custom.html)}
                                </div>
                            </details>
                        ` : ''}

                    </div>

                </div>
            `;

        } else if (section.type === 'custom') {

            content = image + safeHTML(section.custom.html);

        } else {

            content = `
                <div class="section-layout ${section.layout}">

                    ${image}

                    <div class="section-copy">

                        <small>${esc(c.subtitle)}</small>

                        ${c.heading
                    ? `<h2 class="heading">${esc(c.heading)}</h2>`
                    : ''}

                        <div class="${section.layout === 'cards' ? 'card-grid' : ''}">
                            ${body}
                        </div>

                        ${safeHTML(section.custom.html)}

                        ${action}

                    </div>

                </div>
            `;
        }

        return `
            <section
                id="section-${esc(section.id)}"
                class="${d.animation}"
                style="
                    --bg:${d.background};
                    --fg:${d.textColor};
                    --accent:${d.accentColor};
                    --size:${d.fontSize}px;
                    --mobile-size:${r.mobileFontSize}px;
                    --pad:${d.padding}px;
                    --mobile-pad:${r.mobilePadding}px;
                    --logo-size:${d.logoSize}px;
                    --radius:${d.radius}px;
                    font-family:${d.fontFamily};
                    text-align:${d.align};
                ">

                ${content}

            </section>
        `;
    }

    function preview() {

        const html = sections.map(sectionHTML).join('');

        const css = sections.map(section =>
            safeCSS(section.custom.css, section.id)
        ).join('');

        $('wbFrame').srcdoc = `
            <!DOCTYPE html>
            <html lang="en">

            <head>

                <meta charset="UTF-8">

                <meta name="viewport"
                    content="width=device-width,initial-scale=1">

                <meta http-equiv="Content-Security-Policy"
                    content="
                        default-src 'none';
                        img-src ${location.origin};
                        style-src 'unsafe-inline';
                        script-src 'none';
                        object-src 'none';
                        base-uri 'none';
                        form-action 'none';
                    ">

                <style>

                    * { box-sizing: border-box; }

                    body {
                        margin: 0;
                        background: #fff;
                        font-family: Arial, sans-serif;
                    }

                    section {
                        background: var(--bg);
                        color: var(--fg);
                        padding: var(--pad);
                        border-radius: var(--radius);
                        overflow-wrap: anywhere;
                    }

                    .heading {
                        font-size: var(--size);
                        font-weight: 700;
                        margin: 0 0 8px;
                    }

                    p { line-height: 1.7; }

                    small {
                        font-size: 11px;
                        letter-spacing: 1px;
                    }

                    .section-image {
                        max-width: 100%;
                        max-height: 400px;
                        object-fit: contain;
                        border-radius: 12px;
                    }

                    .site-header,
                    .brand,
                    .header-actions {
                        display: flex;
                        align-items: center;
                        gap: 12px;
                    }

                    .site-header {
                        justify-content: space-between;
                    }

                    .brand {
                        min-width: 0;
                    }

                    .brand .heading {
                        margin: 0;
                    }

                    .brand .section-image {
                        width: var(--logo-size);
                        height: var(--logo-size);
                        border-radius: 50%;
                        flex-shrink: 0;
                    }

                    .action {
                        display: inline-block;
                        padding: 10px 18px;
                        border: 1px solid var(--accent);
                        border-radius: 30px;
                        font-size: 13px;
                        transition: background .3s, transform .3s;
                    }

                    .action:hover {
                        background: var(--accent);
                        color: #2d0b13;
                        transform: translateY(-2px);
                    }

                    details {
                        position: relative;
                    }

                    summary {
                        list-style: none;
                        cursor: pointer;
                        padding: 8px;
                        border: 1px solid var(--accent);
                        border-radius: 8px;
                    }

                    .menu-content {
                        position: absolute;
                        right: 0;
                        top: 110%;
                        background: var(--bg);
                        border: 1px solid var(--accent);
                        border-radius: 10px;
                        min-width: 160px;
                        padding: 12px;
                        z-index: 10;
                    }

                    .split {
                        display: grid;
                        grid-template-columns: 1fr 1fr;
                        align-items: center;
                        gap: 24px;
                    }

                    .card-grid {
                        display: grid;
                        grid-template-columns:
                            repeat(auto-fit, minmax(140px, 1fr));
                        gap: 12px;
                    }

                    .card-grid p {
                        border: 1px solid var(--accent);
                        border-radius: 12px;
                        padding: 18px;
                    }

                    .fade {
                        animation: fade .5s ease;
                    }

                    .rise {
                        animation: rise .5s ease;
                    }

                    @keyframes fade {
                        from { opacity: 0; }
                        to { opacity: 1; }
                    }

                    @keyframes rise {
                        from {
                            opacity: 0;
                            transform: translateY(12px);
                        }

                        to {
                            opacity: 1;
                            transform: translateY(0);
                        }
                    }

                    /* Common safe utility classes */

                    .flex { display: flex; }
                    .grid { display: grid; }
                    .items-center { align-items: center; }
                    .justify-center { justify-content: center; }
                    .justify-between { justify-content: space-between; }
                    .text-center { text-align: center; }
                    .font-bold { font-weight: 700; }
                    .font-semibold { font-weight: 600; }
                    .text-sm { font-size: 14px; }
                    .text-xl { font-size: 20px; }
                    .gap-2 { gap: 8px; }
                    .gap-4 { gap: 16px; }
                    .p-4 { padding: 16px; }
                    .rounded-lg { border-radius: 8px; }

                    @media (max-width: 600px) {

                        section {
                            padding: var(--mobile-pad);
                        }

                        .heading {
                            font-size: var(--mobile-size);
                        }

                        .split {
                            grid-template-columns: 1fr;
                        }

                        .hide-mobile {
                            display: none;
                        }

                        .brand .section-image {
                            max-width: 36px;
                            max-height: 36px;
                        }

                    }

                    @media (prefers-reduced-motion: reduce) {
                        * {
                            animation: none !important;
                            transition: none !important;
                        }
                    }

                    ${css}

                </style>

            </head>

            <body>${html}</body>

            </html>
        `;
    }

    // ==========================================
    // SECTION LIBRARY
    // ==========================================

    Object.entries(types).forEach(([type, label]) => {

        const card = button('', () => {

            if (!ready || busy) return;

            change(() => {

                const section = make(type);

                sections.push(section);

                selected = section.id;

                tab = 'content';

            });

            $('wbLibrary').close();

        }, 'wb-library-card');

        card.innerHTML = `
            <div class="wb-thumbnail">
                <div class="wb-thumb-line"></div>
                <div class="wb-thumb-line"></div>
                <div class="wb-thumb-line"></div>
            </div>

            <strong class="text-sm">${esc(label)}</strong>
        `;

        $('wbLibraryGrid').append(card);
    });

    $('wbAdd').onclick = () => {
        if (ready && !busy) $('wbLibrary').showModal();
    };

    // ==========================================
    // SECTION LIST
    // ==========================================

    function renderLayers() {

        const container = $('wbLayers');

        container.replaceChildren();

        $('wbCount').textContent = sections.length + ' sections';

        if (!sections.length) {

            const empty = document.createElement('div');

            empty.className = 'wb-empty';
            empty.textContent = 'Your website is empty. Add your first section.';

            container.append(empty);

            return;
        }

        sections.forEach((section, index) => {

            const row = document.createElement('div');

            row.className = 'wb-layer' +
                (selected === section.id ? ' active' : '');

            row.draggable = !busy;

            row.ondragstart = event => {
                event.dataTransfer.setData('text/plain', section.id);
            };

            row.ondragover = event => event.preventDefault();

            row.ondrop = event => {

                event.preventDefault();

                const from = sections.findIndex(item =>
                    item.id === event.dataTransfer.getData('text/plain')
                );

                if (from >= 0) reorder(from, index);
            };

            row.append(

                button('↕ ' + section.title, () => {

                    if (busy) return;

                    selected = section.id;
                    render();

                }, 'wb-layer-title'),

                button(section.visible ? 'Hide' : 'Show', () => {

                    change(() => {
                        section.visible = !section.visible;
                    });

                }, 'wb-icon-btn'),

                button('↑', () => reorder(index, index - 1), 'wb-icon-btn'),

                button('↓', () => reorder(index, index + 1), 'wb-icon-btn')

            );

            container.append(row);
        });
    }

    // ==========================================
    // COMMON FORM FIELD
    // ==========================================

    function field(container, label, obj, key, type = 'text', options = []) {

        const wrapper = document.createElement('label');

        wrapper.className = 'wb-field';

        const title = document.createElement('span');

        title.className = 'wb-label';
        title.textContent = label;

        const input = document.createElement(
            type === 'select'
                ? 'select'
                : type === 'textarea'
                    ? 'textarea'
                    : 'input'
        );

        input.className = 'wb-input';

        if (type === 'select') {

            options.forEach(value => {
                input.add(new Option(value, value));
            });

        } else if (type === 'textarea') {

            input.rows = 5;

        } else {

            input.type = type;
        }

        if (type === 'checkbox') {

            input.checked = Boolean(obj[key]);

        } else {

            input.value = obj[key] ?? '';
        }

        input.oninput = () => {

            if (busy) return;

            snapshot();

            obj[key] = type === 'number'
                ? Number(input.value)
                : type === 'checkbox'
                    ? input.checked
                    : input.value;

            preview();
        };

        input.onchange = () => {

            if (key === 'title') {
                renderLayers();
            }
        };

        wrapper.append(title, input);

        container.append(wrapper);

        return input;
    }

    // ==========================================
    // PROPERTY EDITOR
    // ==========================================

    function renderProperties() {

        const container = $('wbProperties');

        container.replaceChildren();

        const section = current();

        $('wbEditorTitle').textContent = section
            ? 'Edit ' + types[section.type]
            : 'Section editor';

        if (!section) {

            const empty = document.createElement('div');

            empty.className = 'wb-empty';
            empty.textContent = 'Select a section to edit.';

            container.append(empty);

            return;
        }

        const c = section.content;
        const d = section.design;
        const r = section.responsive;

        if (tab === 'content') {

            field(container, 'Section name', section, 'title');

            field(
                container,
                section.type === 'header' ? 'Brand name' : 'Heading',
                c,
                'heading'
            );

            field(container, 'Subtitle', c, 'subtitle');

            field(container, 'Description / content', c, 'body', 'textarea');

            field(container, 'Button text', c, 'buttonText');

            field(container, 'Button URL', c, 'buttonUrl');

            if (section.type === 'header') {
                field(container, 'Show burger menu', c, 'menu', 'checkbox');
            }

            renderUpload(container, section);

        } else if (tab === 'design') {

            field(container, 'Layout', section, 'layout', 'select', [
                'stack', 'split', 'cards'
            ]);

            field(container, 'Background', d, 'background', 'color');

            field(container, 'Text color', d, 'textColor', 'color');

            field(container, 'Accent color', d, 'accentColor', 'color');

            field(container, 'Font family', d, 'fontFamily', 'select', [
                'Arial', 'Georgia', 'Verdana', 'system-ui'
            ]);

            field(container, 'Font size', d, 'fontSize', 'number');

            field(container, 'Padding', d, 'padding', 'number');

            field(container, 'Corner radius', d, 'radius', 'number');

            if (section.type === 'header') {
                field(container, 'Logo size', d, 'logoSize', 'number');
            }

            field(container, 'Alignment', d, 'align', 'select', [
                'left', 'center', 'right'
            ]);

            field(container, 'Animation', d, 'animation', 'select', [
                'none', 'fade', 'rise'
            ]);

            field(container, 'Mobile font size', r, 'mobileFontSize', 'number');

            field(container, 'Mobile padding', r, 'mobilePadding', 'number');

            field(
                container,
                'Hide button on mobile',
                r,
                'hideMobileButton',
                'checkbox'
            );

        } else {

            field(container, 'Custom HTML', section.custom, 'html', 'textarea');

            field(container, 'Custom CSS', section.custom, 'css', 'textarea');

            const note = document.createElement('p');

            note.className = 'text-xs text-gray-500 mb-3';

            note.textContent =
                'Only safe HTML tags and scoped CSS are supported. ' +
                'PHP and JavaScript are blocked.';

            container.append(note);

            const json = document.createElement('textarea');

            json.className = 'wb-input font-mono';
            json.rows = 14;

            json.value = JSON.stringify(exportData(section), null, 4);

            container.append(json);

            container.append(

                button('Apply JSON changes', () => {

                    try {

                        if (json.value.length > 150000) {
                            throw new Error('JSON is too large.');
                        }

                        const updated = normalize(JSON.parse(json.value), true);

                        updated.id = section.id;
                        updated.asset = section.asset;
                        updated.revision = section.revision;

                        change(() => {

                            sections = sections.map(item =>
                                item.id === section.id ? updated : item
                            );

                        });

                        status('JSON changes applied.');

                    } catch (error) {

                        status(error.message);
                    }

                }),

                button('Copy JSON', async () => {

                    try {

                        await navigator.clipboard.writeText(
                            JSON.stringify(exportData(section), null, 4)
                        );

                        status('Section JSON copied.');

                    } catch {

                        status('Select the JSON text and copy manually.');
                    }

                })

            );
        }

        const actions = document.createElement('div');

        actions.className = 'flex flex-wrap gap-2 mt-4';

        actions.append(

            button(
                section.revision ? 'Update section' : 'Save section',
                () => save(section),
                'wb-btn wb-primary'
            ),

            button('Duplicate', () => {

                change(() => {

                    const copy = structuredClone(section);

                    copy.id = crypto.randomUUID();
                    copy.revision = 0;
                    copy.title += ' copy';

                    sections.push(copy);

                    selected = copy.id;

                });

            }),

            button('Delete', () => remove(section))

        );

        container.append(actions);
    }

    // ==========================================
    // IMAGE UPLOAD
    // ==========================================

    function renderUpload(container, section) {

        const box = document.createElement('div');

        box.className = 'wb-upload';

        if (section.asset) {

            const image = document.createElement('img');

            image.src = imageURL(section.asset);
            image.alt = 'Section image';

            box.append(image);
        }

        const label = document.createElement('p');

        label.className = 'text-sm font-medium mb-3';

        label.textContent = section.type === 'header'
            ? 'Website logo'
            : 'Section image';

        const input = document.createElement('input');

        input.type = 'file';
        input.accept = 'image/jpeg,image/png,image/webp';
        input.className = 'wb-input';

        input.onchange = async () => {

            const file = input.files[0];

            if (!file || busy) return;

            if (file.size > 3 * 1024 * 1024) {

                status('Maximum image size is 3 MB.');

                return;
            }

            setBusy(true);

            status('Uploading image...');

            try {

                const result = await api('upload', { image: file });

                if (!/^[a-f0-9]{32}$/.test(result.id || '')) {
                    throw new Error('Invalid image response.');
                }

                snapshot();

                section.asset = result.id;

                status('Image updated. Save section to confirm.');

            } catch (error) {

                status(error.message);

            } finally {

                busy = false;
                render();
            }
        };

        box.append(label, input);

        if (section.asset) {

            box.append(button('Remove image', () => {

                change(() => {
                    section.asset = null;
                });

            }));
        }

        container.append(box);
    }

    // ==========================================
    // SAVE
    // ==========================================

    async function save(section) {

        if (!ready || busy || !section) return;

        if (!section.title.trim()) {

            status('Enter a section name.');

            return;
        }

        setBusy(true);

        status('Saving section...');

        try {

            const cleaned = normalize(section);

            const result = await api('save', {
                section: JSON.stringify(cleaned),
                revision: section.revision
            });

            cleaned.revision = result.revision;

            sections = sections.map(item =>
                item.id === section.id ? cleaned : item
            );

            saved.set(cleaned.id, JSON.stringify(cleaned));

            history = [];
            future = [];

            status('Section saved successfully.');

        } catch (error) {

            status('Save failed: ' + error.message);

        } finally {

            busy = false;
            render();
        }
    }

    // ==========================================
    // DELETE
    // ==========================================

    async function remove(section) {

        if (busy || !confirm('Delete this section?')) return;

        setBusy(true);

        try {

            if (section.revision) {

                await api('delete', {
                    id: section.id,
                    revision: section.revision
                });
            }

            saved.delete(section.id);

            sections = sections.filter(item => item.id !== section.id);

            selected = sections[0]?.id || null;

            history = [];
            future = [];

            status('Section deleted.');

        } catch (error) {

            status(error.message);

        } finally {

            busy = false;
            render();
        }
    }

    // ==========================================
    // REORDER
    // ==========================================

    async function reorder(from, to) {

        if (
            busy ||
            from < 0 ||
            to < 0 ||
            from >= sections.length ||
            to >= sections.length ||
            from === to
        ) return;

        if (sections.some(section => !section.revision)) {

            status('Save all new sections before reordering.');

            return;
        }

        const next = sections.slice();

        next.splice(to, 0, next.splice(from, 1)[0]);

        setBusy(true);

        try {

            await api('order', {
                ids: JSON.stringify(next.map(section => section.id))
            });

            sections = next;

            history = [];
            future = [];

            status('Section order saved.');

        } catch (error) {

            status(error.message);

        } finally {

            busy = false;
            render();
        }
    }

    // ==========================================
    // JSON IMPORT / EXPORT
    // ==========================================

    function exportData(section) {

        const copy = structuredClone(section);

        delete copy.id;
        delete copy.asset;
        delete copy.revision;

        return copy;
    }

    $('wbImport').onclick = () => {

        if (!ready || busy) return;

        $('wbImportText').value = '';
        $('wbImportError').textContent = '';

        $('wbImportDialog').showModal();
    };

    $('wbImportConfirm').onclick = () => {

        if (!ready || busy) return;

        try {

            const raw = $('wbImportText').value.trim();

            if (raw.length > 150000) {
                throw new Error('JSON is too large.');
            }

            const section = normalize(JSON.parse(raw), true);

            change(() => {

                sections.push(section);

                selected = section.id;

                tab = 'content';

            });

            $('wbImportDialog').close();

            status('Section imported. Save when ready.');

        } catch (error) {

            $('wbImportError').textContent = error.message;
        }
    };

    // ==========================================
    // EDITOR TABS
    // ==========================================

    root.querySelectorAll('[data-tab]').forEach(btn => {

        btn.onclick = () => {

            if (busy) return;

            tab = btn.dataset.tab;

            render();
        };
    });

    root.querySelectorAll('[data-close]').forEach(btn => {

        btn.onclick = () => {
            $(btn.dataset.close).close();
        };
    });

    root.querySelectorAll('[data-width]').forEach(btn => {

        btn.onclick = () => {

            root.querySelectorAll('[data-width]').forEach(item => {
                item.classList.remove('active');
            });

            btn.classList.add('active');

            $('wbFrame').style.width = btn.dataset.width;
        };
    });

    $('wbSave').onclick = () => save(current());

    $('wbUndo').onclick = () => restore(history, future);

    $('wbRedo').onclick = () => restore(future, history);

    // ==========================================
    // RENDER
    // ==========================================

    function render() {

        root.querySelectorAll('[data-tab]').forEach(btn => {

            btn.classList.toggle(
                'active',
                btn.dataset.tab === tab
            );
        });

        renderLayers();

        renderProperties();

        preview();

        setBusy(busy);
    }

    // ==========================================
    // LOAD DATABASE
    // ==========================================

    async function load() {

        setBusy(true);

        try {

            const result = await api('load');

            if (!Array.isArray(result.sections)) {
                throw new Error('Invalid section list.');
            }

            sections = result.sections.map(section => normalize(section));

            saved.clear();

            sections.forEach(section => {

                saved.set(section.id, JSON.stringify(section));

            });

            selected = sections[0]?.id || null;

            ready = true;

            status(
                sections.length
                    ? 'Website sections loaded.'
                    : 'Start building your website.'
            );

        } catch (error) {

            ready = false;

            status('Load failed: ' + error.message);

        } finally {

            busy = false;

            render();
        }
    }

    window.addEventListener('beforeunload', event => {

        const dirty = sections.some(section =>
            saved.get(section.id) !== JSON.stringify(section)
        );

        if (dirty || busy) {

            event.preventDefault();

            event.returnValue = '';
        }
    });

    load();

})();