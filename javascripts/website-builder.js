(() => {

    'use strict';

    const $ = id => document.getElementById(id);
    const root = $('wb');

    if (!root) return;

    const SCRIPT_SRC = document.currentScript?.src || location.href;

    const appUrl = relPath => {
        try {
            return new URL('../' + relPath.replace(/^\/+/, ''), SCRIPT_SRC);
        } catch {
            return new URL(relPath.replace(/^\/+/, ''), location.href);
        }
    };

    const endpoint = appUrl('ajax/website-builder.php');
    const imageEndpoint = appUrl('ajax/website-image.php');

    if (endpoint.origin !== location.origin) {
        $('wbStatus').textContent = 'Invalid API configuration.';
        return;
    }

    const frame = $('wbFrame');
    const mobile = window.matchMedia('(max-width: 1023px)');

    // ==========================================
    // SECTION TYPES & DATA SOURCES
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

    const DATA_SOURCES = [
        { value: 'none', label: 'Manual content (typed below)' },
        { value: 'astro_domains', label: 'Live DB: Astro Domains (Published)' },
        { value: 'admin_settings', label: 'Live DB: Admin Settings (Brand & Contact)' }
    ];

    const layoutTypes = new Set(Object.keys(types).filter(
        type => !['announcement', 'header', 'custom'].includes(type)
    ));

    // ==========================================
    // READY-MADE TEMPLATES
    // ==========================================

    const tpl = (type, name, kind, layout, content, design = {}, html = '') => ({
        type, name, kind, layout, content, design, html
    });

    const LIBRARY = [
        {
            group: 'Header & footer', items: [
                tpl('header', 'Header · Logo + menu', 'header', 'stack', {
                    heading: 'AARADHANAI',
                    subtitle: 'Vedic astrology & pooja',
                    buttonText: 'Book now',
                    buttonUrl: '/book',
                    menu: true
                }, { padding: 14 },
                    '<p>Home</p><p>Services</p><p>Pooja</p><p>Yantra</p><p>Contact</p>'),

                tpl('announcement', 'Announcement bar', 'bar', 'stack', {
                    heading: 'Free shipping on all yantras above ₹999'
                }, {
                    background: '#2d0b13', textColor: '#fbeacb',
                    fontSize: 14, padding: 10, align: 'center'
                }),

                tpl('footer', 'Footer · 3 columns', 'footer', 'cards', {
                    heading: 'AARADHANAI',
                    subtitle: 'Guidance with devotion',
                    body: 'About us\nPooja services\nContact\nPrivacy policy'
                }, {
                    background: '#2d0b13', textColor: '#f5e9d7',
                    fontSize: 22, padding: 32
                })
            ]
        },
        {
            group: 'Hero', items: [
                tpl('hero', 'Hero · Image right', 'split-r', 'split', {
                    imageSide: 'right',
                    subtitle: 'TRUSTED VEDIC ASTROLOGY',
                    heading: 'Find clarity with expert astrology guidance',
                    body: 'Personal kundli reading, pooja booking and remedies from experienced astrologers.',
                    buttonText: 'Book a consultation',
                    buttonUrl: '/book'
                }, { background: '#fffaf0', fontSize: 38, padding: 44 }),

                tpl('hero', 'Hero · Image left', 'split-l', 'split', {
                    imageSide: 'left',
                    subtitle: 'PUJA AT HOME',
                    heading: 'Sacred pooja performed by trusted pandits',
                    body: 'Book a pooja online and receive prasad at your doorstep.',
                    buttonText: 'Explore pooja',
                    buttonUrl: '/pooja'
                }, { background: '#fffaf0', fontSize: 38, padding: 44 }),

                tpl('hero', 'Hero · Centered', 'stack', 'stack', {
                    subtitle: 'WELCOME',
                    heading: 'Your path to peace and prosperity',
                    body: 'Astrology, pooja and sacred yantras in one place.',
                    buttonText: 'Get started',
                    buttonUrl: '/book'
                }, { background: '#2d0b13', textColor: '#fbeacb', fontSize: 40, padding: 56, align: 'center' })
            ]
        },
        {
            group: 'Live Database & Services', items: [
                tpl('services', 'Astro Domains · Live DB Grid', 'cards', 'cards', {
                    subtitle: 'VEDIC PREDICTIONS',
                    heading: 'Explore Our Astrology Services',
                    dataSource: 'astro_domains',
                    itemLimit: 6
                }, { fontSize: 30, padding: 40, align: 'center' }),

                tpl('services', 'Services · 3 manual cards', 'cards', 'cards', {
                    subtitle: 'OUR SERVICES',
                    heading: 'How we can help you',
                    body: 'Kundli reading\nMarriage matching\nCareer guidance'
                }, { fontSize: 30, padding: 40, align: 'center' }),

                tpl('products', 'Products · 3 cards', 'cards', 'cards', {
                    subtitle: 'SHOP',
                    heading: 'Popular products',
                    body: 'Rudraksha mala\nGemstone ring\nPooja kit',
                    buttonText: 'View all',
                    buttonUrl: '/shop'
                }, { fontSize: 30, padding: 40, align: 'center' }),

                tpl('pooja', 'Pooja services · cards', 'cards', 'cards', {
                    subtitle: 'POOJA',
                    heading: 'Book a pooja',
                    body: 'Ganesh pooja\nLaxmi pooja\nGraha shanti',
                    buttonText: 'Book now',
                    buttonUrl: '/pooja'
                }, { fontSize: 30, padding: 40, align: 'center' })
            ]
        },
        {
            group: 'About & process', items: [
                tpl('about', 'About · Image left', 'split-l', 'split', {
                    imageSide: 'left',
                    subtitle: 'ABOUT US',
                    heading: 'Guided by tradition, trusted by families',
                    body: 'We bring authentic Vedic knowledge to your doorstep.\nEvery ritual is performed with care.'
                }, { fontSize: 30, padding: 44 }),

                tpl('steps', 'How it works · 3 steps', 'cards', 'cards', {
                    subtitle: 'SIMPLE PROCESS',
                    heading: 'How it works',
                    body: '1. Choose a service\n2. Pick a date and time\n3. Receive guidance'
                }, { fontSize: 30, padding: 40, align: 'center' })
            ]
        },
        {
            group: 'Contact & custom', items: [
                tpl('contact', 'Contact · Live Admin Settings', 'split-r', 'split', {
                    imageSide: 'right',
                    subtitle: 'GET IN TOUCH',
                    heading: 'Talk to us today',
                    dataSource: 'admin_settings',
                    buttonText: 'Send message',
                    buttonUrl: '/contact'
                }, { fontSize: 30, padding: 44 }),

                tpl('custom', 'Custom HTML block', 'code', 'stack', {
                    heading: ''
                }, { padding: 24 },
                    '<h2>Your heading</h2><p>Write your own content here.</p>')
            ]
        }
    ];

    const THUMB = {
        'split-r': '<div class="th th-split"><div><i class="h s"></i><i></i><i class="s"></i><b></b></div><div class="ti"></div></div>',
        'split-l': '<div class="th th-split rev"><div><i class="h s"></i><i></i><i class="s"></i><b></b></div><div class="ti"></div></div>',
        stack: '<div class="th th-stack"><i class="h s"></i><i></i><i class="s"></i><b></b></div>',
        cards: '<div class="th th-cards"><div><i class="h s"></i></div><div class="row"><u></u><u></u><u></u></div></div>',
        bar: '<div class="th th-bar"><i></i></div>',
        header: '<div class="th th-header"><span class="logo"></span><div><i></i><i class="s"></i></div><span class="bur"></span></div>',
        footer: '<div class="th th-footer"><div class="row"><div><i></i><i class="s"></i></div><div><i></i><i class="s"></i></div><div><i></i><i class="s"></i></div></div></div>',
        code: '<div class="th th-code">&lt;/&gt;</div>'
    };

    // ==========================================
    // ICONS
    // ==========================================

    const ICON = {
        up: '<path d="M12 19V5M5 12l7-7 7 7"/>',
        down: '<path d="M12 5v14M19 12l-7 7-7-7"/>',
        eye: '<path d="M1 12s4-7 11-7 11 7 11 7-4 7-11 7S1 12 1 12z"/><circle cx="12" cy="12" r="3"/>',
        eyeOff: '<path d="M17.9 17.9A10.9 10.9 0 0112 20C5 20 1 12 1 12a18.5 18.5 0 015.1-5.9M9.9 4.2A9.1 9.1 0 0112 4c7 0 11 8 11 8a18.5 18.5 0 01-2.2 3.2M1 1l22 22"/>',
        upload: '<path d="M21 15v4a2 2 0 01-2 2H5a2 2 0 01-2-2v-4M17 8l-5-5-5 5M12 3v12"/>',
        trash: '<path d="M3 6h18M8 6V4h8v2M19 6l-1 14H6L5 6"/>',
        copy: '<rect x="9" y="9" width="13" height="13" rx="2"/><path d="M5 15H4a2 2 0 01-2-2V4a2 2 0 012-2h9a2 2 0 012 2v1"/>'
    };

    const svg = name =>
        '<svg viewBox="0 0 24 24" width="16" height="16" fill="none" ' +
        'stroke="currentColor" stroke-width="2" stroke-linecap="round" ' +
        'stroke-linejoin="round" aria-hidden="true">' + ICON[name] + '</svg>';

    // ==========================================
    // STATE
    // ==========================================

    let sections = [];
    let liveData = { astro_domains: [], admin_settings: {} };
    let selected = null;
    let tab = 'content';
    let ready = false;
    let busy = false;

    let history = [];
    let future = [];
    let lastSnap = { key: '', time: 0 };

    let previewY = 0;
    let jumpToSelected = false;
    let previewTimer = 0;
    let lastListSelected = null;
    let lastEditKey = '';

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

    const object = value =>
        value && typeof value === 'object' && !Array.isArray(value)
            ? value
            : {};

    const urlOk = value =>
        value === '' || /^\/(?!\/)[a-zA-Z0-9/_?&=.#%~-]*$/.test(value);

    const status = (message, kind = '') => {
        const el = $('wbStatus');
        el.textContent = message;
        el.dataset.kind = kind;
    };

    const current = () => sections.find(section => section.id === selected);

    const isDirty = section =>
        saved.get(section.id) !== JSON.stringify(section);

    function brandLogoURL() {
        const st = liveData.admin_settings || {};
        for (const candidate of [st.logo_image, root.dataset.brandLogo]) {
            const raw = String(candidate || '').trim();
            if (!raw || /[\\\x00-\x20]/.test(raw) || raw.startsWith('//')) continue;
            try {
                const u = /^https?:\/\//i.test(raw) ? new URL(raw) : appUrl(raw);
                if (u.origin === location.origin && /^https?:$/.test(u.protocol) && !u.username && !u.password) return u.href;
            } catch (_) {}
        }
        return '';
    }

    function sectionImageURL(section) {
        if (section.assetPath) {
            return appUrl(section.assetPath).href;
        }
        if (section.asset) {
            const url = new URL(imageEndpoint.href);
            url.searchParams.set('id', section.asset);
            return url.href;
        }
        if (section.type === 'header') {
            return brandLogoURL();
        }
        return '';
    }

    function enableCodeTab(textarea) {
        textarea.spellcheck = false;
        textarea.addEventListener('keydown', e => {
            if (e.key === 'Tab') {
                e.preventDefault();
                const start = textarea.selectionStart;
                const end = textarea.selectionEnd;
                textarea.value = textarea.value.substring(0, start) + '  ' + textarea.value.substring(end);
                textarea.selectionStart = textarea.selectionEnd = start + 2;
                textarea.dispatchEvent(new Event('input', { bubbles: true }));
            }
        });
    }

    function button(label, callback, className = 'wb-btn', icon = '', aria = '') {

        const element = document.createElement('button');

        element.type = 'button';
        element.className = className;

        if (icon) element.insertAdjacentHTML('beforeend', svg(icon));

        if (label) {
            const span = document.createElement('span');
            span.textContent = label;
            element.append(span);
        }

        if (aria) {
            element.setAttribute('aria-label', aria);
            element.title = aria;
        }

        element.onclick = callback;

        return element;
    }

    function setPane(pane) {
        root.dataset.pane = pane;

        root.querySelectorAll('.wb-nav [data-pane]').forEach(btn => {
            btn.classList.toggle('active', btn.dataset.pane === pane);
        });
    }

    // ==========================================
    // BLANK SECTION + TEMPLATES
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
                menu: true,
                imageSide: 'right',
                dataSource: 'none',
                itemLimit: 6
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
            assetPath: null,
            visible: true,
            revision: 0
        };
    }

    function fromTemplate(item) {

        const section = make(item.type);

        section.title = item.name;
        section.layout = item.layout;

        Object.assign(section.content, item.content);
        Object.assign(section.design, item.design);

        section.custom.html = item.html || '';

        return section;
    }

    // ==========================================
    // JSON NORMALIZATION (same rules as the server)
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
            buttonUrl: urlOk(text(c.buttonUrl, 500))
                ? text(c.buttonUrl, 500)
                : '',
            menu: c.menu !== false,
            imageSide: choice(c.imageSide, ['left', 'right'], 'right'),
            dataSource: choice(c.dataSource, ['none', 'astro_domains', 'admin_settings'], 'none'),
            itemLimit: number(c.itemLimit, 1, 24, 6)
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

            section.assetPath = typeof data.assetPath === 'string' && data.assetPath !== ''
                ? data.assetPath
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
                `Invalid API response (HTTP ${response.status}) from ` +
                endpoint.pathname + '. Check that the file exists.'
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

    function snapshot(key = '') {

        const now = Date.now();

        if (key && key === lastSnap.key && now - lastSnap.time < 1200) {
            lastSnap.time = now;
            return;
        }

        lastSnap = { key, time: now };

        history.push(JSON.stringify(sections));

        if (history.length > 50) history.shift();

        future = [];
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

        lastSnap = { key: '', time: 0 };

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

        const clean = Array.from(template.content.childNodes, walk).join('');
        const st = liveData.admin_settings || {};
        const name = String(st.site_name || root.dataset.brandName || 'AARADHANAI');
        const logo = brandLogoURL();
        const values = {
            site_name: esc(name),
            site_logo: logo ? `<img class="wb-dynamic-logo" src="${esc(logo)}" alt="${esc(name)}">` : esc(name),
            explore_button: '<a class="wb-hero-action-link" href="#services">Explore predictions →</a>'
        };
        return clean.replace(/<span class="wb-(site-name|site-logo|hero-action)"><\/span>|\{\{\s*(site_name|site_logo|explore_button)\s*\}\}/g,
            (_, marker, token) => values[token || ({'site-name':'site_name','site-logo':'site_logo','hero-action':'explore_button'})[marker]]);
    }

    // ==========================================
    // SAFE SCOPED CSS (WITH @KEYFRAMES & 3D)
    // ==========================================

    function safeCSS(css, id) {

        if (!/^[a-f0-9-]{36}$/i.test(id)) return '';

        const allowed = new Set([
            'color', 'background', 'background-color', 'background-image',
            'font-size', 'font-family', 'font-weight',
            'line-height', 'letter-spacing',
            'padding', 'margin',
            'padding-top', 'padding-bottom', 'padding-left', 'padding-right',
            'margin-top', 'margin-bottom', 'margin-left', 'margin-right',
            'border', 'border-color', 'border-width',
            'border-style', 'border-radius', 'border-bottom', 'border-top',
            'width', 'height', 'max-width', 'min-height', 'aspect-ratio',
            'position', 'inset', 'top', 'left', 'right', 'bottom', 'z-index',
            'display', 'gap', 'opacity', 'overflow',
            'text-align', 'text-transform', 'text-shadow',
            'justify-content', 'align-items', 'place-items',
            'flex-direction', 'flex-wrap', 'grid-template-columns',
            'animation', 'animation-direction', 'animation-duration',
            'transform', 'transform-style', 'perspective', 'box-shadow',
            'transition', 'filter', 'backdrop-filter', 'object-fit', 'object-position', 'min-width', 'max-height', 'flex', 'flex-shrink', 'flex-grow', 'box-sizing', 'text-decoration', 'align-self', 'backface-visibility'
        ]);

        const cleanDecls = block => block
            .split(';')
            .map(v => v.trim())
            .filter(v => {
                const idx = v.indexOf(':');
                if (idx < 1) return false;
                const prop = v.slice(0, idx).trim().toLowerCase();
                const val = v.slice(idx + 1).trim();
                if (!allowed.has(prop)) return false;
                if (/url\s*\(|expression|@import|javascript:|behavior/i.test(val)) return false;
                return /^[a-zA-Z0-9 #.,%_()-]+$/.test(val);
            })
            .join(';');

        let output = '';
        const src = String(css || '');

        for (const kf of src.matchAll(/@keyframes\s+([a-zA-Z][a-zA-Z0-9_-]{0,40})\s*\{((?:[^{}]|\{[^{}]*\})*)\}/gi)) {
            let frames = '';
            for (const step of kf[2].matchAll(/(from|to|\d{1,3}%)\s*\{([^{}]*)\}/gi)) {
                const decls = cleanDecls(step[2]);
                if (decls) frames += `${step[1].toLowerCase()}{${decls}}`;
            }
            if (frames) output += `@keyframes ${kf[1]}{${frames}}`;
        }

        const withoutKf = src.replace(/@keyframes\s+[a-zA-Z][a-zA-Z0-9_-]{0,40}\s*\{(?:[^{}]|\{[^{}]*\})*\}/gi, '');

        function scopedRules(source, depth = 0) {
            if (depth > 4) return '';
            let result = '', pos = 0;
            source = source.replace(/\/\*[\s\S]*?\*\//g, '');
            while (pos < source.length) {
                const open = source.indexOf('{', pos);
                if (open < 0) break;
                const selector = source.slice(pos, open).trim();
                let level = 1, end = open + 1;
                while (end < source.length && level) {
                    if (source[end] === '{') level++;
                    if (source[end] === '}') level--;
                    end++;
                }
                if (level) break;
                const body = source.slice(open + 1, end - 1);
                pos = end;
                if (/^@media\s+\((?:min|max)-width:\s*\d{1,4}px\)$/i.test(selector)) {
                    result += selector + '{' + scopedRules(body, depth + 1) + '}';
                    continue;
                }
                const selectors = selector.split(',').map(v => v.trim());
                if (!selectors.every(v => /^(?:&|[a-zA-Z][a-zA-Z0-9-]*|\.[a-zA-Z][a-zA-Z0-9_-]*)(?:[ ]+(?:[a-zA-Z][a-zA-Z0-9-]*|\.[a-zA-Z][a-zA-Z0-9_-]*))*$/.test(v))) continue;
                const declarations = cleanDecls(body);
                if (declarations) result += selectors.map(v => '#section-' + id + (v === '&' ? '' : ' ' + v.replace(/^&\s*/, ''))).join(',') + '{' + declarations + '}';
            }
            return result;
        }
        output += scopedRules(withoutKf);

        return output;
    }

    // ==========================================
    // LIVE PREVIEW
    // ==========================================

    function renderDataSourceHTML(section) {
        const c = section.content;
        const limit = number(c.itemLimit, 1, 24, 6);

        if (c.dataSource === 'astro_domains') {
            const items = (liveData.astro_domains || []).slice(0, limit);
            if (!items.length) {
                return '<div class="wb-db-empty">No published Astro Domains found in database yet.</div>';
            }
            const curr = esc(liveData.admin_settings?.currency || '₹');
            const cards = items.map(dom => {
                const img = dom.main_image
                    ? `<img src="${esc(appUrl(dom.main_image).href)}" alt="${esc(dom.name)}">`
                    : '';
                const price = Number(dom.is_free) === 1
                    ? 'Free'
                    : `${curr}${Math.round(Number(dom.actual_price) || 0)}`;
                return `
                    <article class="wb-db-card">
                        ${img}
                        <h3>${esc(dom.name)}</h3>
                        ${dom.short_description ? `<p>${esc(dom.short_description)}</p>` : ''}
                        <div class="wb-db-meta">
                            <span>${price}</span>
                            <span>Explore &rarr;</span>
                        </div>
                    </article>`;
            }).join('');
            return `<div class="card-grid wb-db-grid">${cards}</div>`;
        }

        if (c.dataSource === 'admin_settings') {
            const st = liveData.admin_settings || {};
            const lines = [
                st.header_top_content ? `<p>${esc(st.header_top_content)}</p>` : '',
                st.mobile_number ? `<p><strong>Phone:</strong> ${esc(st.mobile_number)}</p>` : '',
                st.email_address ? `<p><strong>Email:</strong> ${esc(st.email_address)}</p>` : '',
                st.address ? `<p><strong>Address:</strong> ${esc(st.address)}</p>` : ''
            ].filter(Boolean).join('');
            return `<div class="${section.layout === 'cards' ? 'card-grid' : ''}">${lines || '<p>Admin settings loaded.</p>'}</div>`;
        }

        const body = c.body.split('\n')
            .filter(value => value.trim())
            .map(value => `<p>${esc(value)}</p>`)
            .join('');

        return `<div class="${section.layout === 'cards' ? 'card-grid' : ''}">${body}</div>`;
    }

    function sectionHTML(section) {

        const c = section.content;
        const d = section.design;
        const r = section.responsive;

        const bg = color(d.background, '#ffffff');
        const fg = color(d.textColor, '#292524');
        const accent = color(d.accentColor, '#c69a48');
        const font = choice(d.fontFamily, ['Arial', 'Georgia', 'Verdana', 'system-ui'], 'Arial');
        const align = choice(d.align, ['left', 'center', 'right'], 'left');
        const animation = choice(d.animation, ['none', 'fade', 'rise'], 'none');

        const size = number(d.fontSize, 12, 72, 24);
        const pad = number(d.padding, 0, 120, 20);
        const radius = number(d.radius, 0, 50, 0);
        const logo = number(d.logoSize, 20, 150, 44);
        const mSize = number(r.mobileFontSize, 12, 48, 18);
        const mPad = number(r.mobilePadding, 0, 60, 12);

        const split = section.layout === 'split';
        const imgUrl = sectionImageURL(section);

        const image = imgUrl
            ? `<img class="section-image" src="${esc(imgUrl)}" alt="">`
            : (split ? '<div class="ph">Image</div>' : '');

        const action = c.buttonText
            ? `<span class="action ${r.hideMobileButton ? 'hide-mobile' : ''}">${esc(c.buttonText)}</span>`
            : '';

        const bodyBlock = renderDataSourceHTML(section);
        const headingText = c.heading || (c.dataSource === 'admin_settings' ? (liveData.admin_settings?.site_name || '') : '');

        let content = '';

        if (section.type === 'header') {

            content = `
                <div class="site-header">
                    <div class="brand">
                        ${image}
                        <div>
                            <div class="heading">${esc(headingText)}</div>
                            <small>${esc(c.subtitle)}</small>
                        </div>
                    </div>
                    <div class="header-actions">
                        ${action}
                        ${c.menu ? `
                            <details>
                                <summary aria-label="Open menu">☰</summary>
                                <div class="menu-content">${safeHTML(section.custom.html)}</div>
                            </details>` : ''}
                    </div>
                </div>`;

        } else if (section.type === 'custom') {

            content = image + safeHTML(section.custom.html) + (c.dataSource !== 'none' ? bodyBlock : '');

        } else {

            const copy = `
                <div class="section-copy">
                    ${c.subtitle ? `<small>${esc(c.subtitle)}</small>` : ''}
                    ${headingText ? `<h2 class="heading">${esc(headingText)}</h2>` : ''}
                    ${bodyBlock}
                    ${safeHTML(section.custom.html)}
                    ${action}
                </div>`;

            const imageFirst = !split || c.imageSide === 'left';

            content = `
                <div class="section-layout ${esc(section.layout)}">
                    ${imageFirst ? image + copy : copy + image}
                </div>`;
        }

        return `
            <section
                id="section-${esc(section.id)}"
                class="${animation}"
                style="--bg:${bg};--fg:${fg};--accent:${accent};--size:${size}px;--mobile-size:${mSize}px;--pad:${pad}px;--mobile-pad:${mPad}px;--logo-size:${logo}px;--radius:${radius}px;font-family:${font};text-align:${align};">
                ${content}
            </section>`;
    }

    function preview() {

        clearTimeout(previewTimer);

        const visible = sections.filter(section => section.visible);

        const html = visible.length
            ? visible.map(section => `
                <div class="sec ${section.id === selected ? 'sel' : ''}"
                     data-sec="${esc(section.id)}">
                    <span class="tag">${esc(types[section.type])} · ${esc(section.title)}</span>
                    ${sectionHTML(section)}
                </div>`).join('')
            : '<div class="empty">Your website is empty.<br>Add your first section.</div>';

        const css = visible.map(section =>
            safeCSS(section.custom.css, section.id)
        ).join('');

        const nonce = Array.from(
            crypto.getRandomValues(new Uint8Array(12)),
            byte => byte.toString(16).padStart(2, '0')
        ).join('');

        const script = `(function(){
var Y=${Math.max(0, Math.round(previewY)) | 0},JUMP=${jumpToSelected ? 1 : 0},SEL=${JSON.stringify(selected || '')};
function mark(id,scroll,smooth){
  document.querySelectorAll('.sec').forEach(function(n){n.classList.toggle('sel',n.getAttribute('data-sec')===id);});
  if(scroll){var t=document.querySelector('.sec.sel');if(t)t.scrollIntoView({block:'start',behavior:smooth?'smooth':'auto'});}
}
window.addEventListener('load',function(){if(JUMP&&SEL){mark(SEL,true,false);}else{window.scrollTo(0,Y);}});
var tick=0;
window.addEventListener('scroll',function(){if(tick)return;tick=requestAnimationFrame(function(){tick=0;parent.postMessage({wb:'scroll',y:window.scrollY},'*');});});
document.addEventListener('click',function(e){var s=e.target.closest&&e.target.closest('.sec');if(s)parent.postMessage({wb:'select',id:s.getAttribute('data-sec')},'*');});
window.addEventListener('message',function(e){if(e.source!==parent)return;var d=e.data;if(d&&d.wb==='focus'&&typeof d.id==='string')mark(d.id,!!d.scroll,true);});
})();`;

        jumpToSelected = false;

        frame.srcdoc = `<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width,initial-scale=1">
<meta http-equiv="Content-Security-Policy"
      content="default-src 'none'; img-src ${location.origin} data:; style-src 'unsafe-inline'; script-src 'nonce-${nonce}'; object-src 'none'; base-uri 'none'; form-action 'none';">
<style>
* { box-sizing: border-box; }
html { scroll-padding-top: 8px; }
body { margin: 0; padding: 10px; background: #f3f4f6; font-family: Arial, sans-serif; perspective: 1200px; }

.sec { position: relative; margin: 0 0 12px; border-radius: 10px; cursor: pointer; }
.sec:hover { outline: 2px dashed #f59e0b; outline-offset: 2px; }
.sec.sel { outline: 2px solid #d97706; outline-offset: 2px; }
.tag { position: absolute; top: 0; left: 0; z-index: 5; padding: 3px 9px; border-radius: 0 0 8px 0;
       background: #d97706; color: #fff; font: 600 11px Arial; opacity: 0; pointer-events: none; }
.sec:hover .tag, .sec.sel .tag { opacity: 1; }
.empty { padding: 60px 20px; text-align: center; color: #78716c; font-size: 15px; line-height: 1.6; }

section { background: var(--bg); color: var(--fg); padding: var(--pad); border-radius: var(--radius); overflow-wrap: anywhere; }
.heading { font-size: var(--size); font-weight: 700; margin: 0 0 8px; line-height: 1.2; }
p { line-height: 1.7; margin: 0 0 10px; }
small { display: block; margin-bottom: 8px; font-size: 11px; letter-spacing: 1px; opacity: .8; }

.wb-dynamic-logo { display:block; width:100%; height:100%; max-width:150px; max-height:150px; object-fit:contain; margin:auto; }
.wb-hero-action-link { display:inline-block; color:inherit; text-decoration:none; }
.section-image { display: block; max-width: 100%; max-height: 400px; object-fit: contain; border-radius: 12px; }
.ph { display: flex; align-items: center; justify-content: center; width: 100%; min-height: 180px;
      border: 2px dashed var(--accent); border-radius: 12px; color: var(--accent); font-weight: 700; opacity: .8; }

.site-header, .brand, .header-actions { display: flex; align-items: center; gap: 12px; }
.site-header { justify-content: space-between; }
.brand { min-width: 0; }
.brand .heading { margin: 0; font-size: 20px; }
.brand small { margin: 0; }
.brand .section-image, .brand .ph { width: var(--logo-size); height: var(--logo-size); min-height: 0; border-radius: 50%; flex-shrink: 0; }

.action { display: inline-block; padding: 10px 18px; border: 1px solid var(--accent); border-radius: 30px; font-size: 13px; font-weight: 600; transition: transform .35s, box-shadow .35s; }
.action:hover { transform: translateY(-4px) rotateX(8deg) scale(1.03); }
details { position: relative; }
summary { list-style: none; cursor: pointer; padding: 8px 10px; border: 1px solid var(--accent); border-radius: 8px; }
.menu-content { position: absolute; right: 0; top: 110%; background: var(--bg); border: 1px solid var(--accent); border-radius: 10px; min-width: 160px; padding: 12px; z-index: 10; }

.section-layout.split { display: grid; grid-template-columns: 1fr 1fr; align-items: center; gap: 28px; }
.split .section-image { width: 100%; max-height: 420px; aspect-ratio: 4 / 3; object-fit: cover; }
.split .ph { aspect-ratio: 4 / 3; }

.card-grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(190px, 1fr)); gap: 14px; margin-top: 14px; text-align: left; }
.card-grid p, .wb-db-card { margin: 0; padding: 16px; border: 1px solid var(--accent); border-radius: 12px; background: #ffffff14; display: flex; flex-direction: column; gap: 8px; }
.wb-db-card img { width: 100%; height: 140px; object-fit: cover; border-radius: 8px; }
.wb-db-card h3 { margin: 0; font-size: 16px; font-weight: 700; }
.wb-db-card p { margin: 0; padding: 0; border: 0; background: none; font-size: 13px; opacity: .9; }
.wb-db-meta { margin-top: auto; padding-top: 8px; border-top: 1px solid #00000018; display: flex; justify-content: space-between; align-items: center; font-size: 12px; font-weight: 700; color: var(--accent); }
.wb-db-empty { padding: 14px; border: 1px dashed var(--accent); border-radius: 10px; font-size: 13px; opacity: .8; }

.section-layout.cards .section-image { margin: 0 auto 14px; }
.section-layout.stack .section-image { margin: 0 0 14px; }
.section-copy .action { margin-top: 10px; }

.fade { animation: fade .5s ease; }
.rise { animation: rise .5s ease; }
@keyframes fade { from { opacity: 0; } to { opacity: 1; } }
@keyframes rise { from { opacity: 0; transform: translateY(12px); } to { opacity: 1; transform: translateY(0); } }

@keyframes float3D {
  0%, 100% { transform: translateY(0) rotateX(0) rotateY(0); }
  33% { transform: translateY(-14px) rotateX(6deg) rotateY(-6deg); }
  66% { transform: translateY(-6px) rotateX(-4deg) rotateY(4deg); }
}
@keyframes spinSlow {
  from { transform: rotate(0deg); }
  to { transform: rotate(360deg); }
}
@keyframes spinReverse {
  from { transform: rotate(15deg); }
  to { transform: rotate(-345deg); }
}
@keyframes twinkle3D {
  0%, 100% { opacity: 0.45; transform: scale(1) rotateY(0); }
  50% { opacity: 1; transform: scale(1.28) rotateY(180deg); }
}

.flex { display: flex; } .grid { display: grid; } .items-center { align-items: center; }
.justify-center { justify-content: center; } .justify-between { justify-content: space-between; }
.text-center { text-align: center; } .font-bold { font-weight: 700; } .font-semibold { font-weight: 600; }
.text-sm { font-size: 14px; } .text-xl { font-size: 20px; }
.gap-2 { gap: 8px; } .gap-4 { gap: 16px; } .p-4 { padding: 16px; } .rounded-lg { border-radius: 8px; }

@media (max-width: 600px) {
  body { padding: 6px; }
  section { padding: var(--mobile-pad); }
  .heading { font-size: var(--mobile-size); }
  .section-layout.split { grid-template-columns: 1fr; gap: 16px; }
  .hide-mobile { display: none; }
}
@media (prefers-reduced-motion: reduce) { * { animation: none !important; transition: none !important; } }

${css}
</style>
</head>
<body>${html}<script nonce="${nonce}">${script}</script></body>
</html>`;
    }

    const schedulePreview = () => {
        clearTimeout(previewTimer);
        previewTimer = setTimeout(preview, 150);
    };

    window.addEventListener('message', event => {

        if (event.source !== frame.contentWindow) return;

        const data = event.data;

        if (!data || typeof data !== 'object') return;

        if (data.wb === 'scroll') {
            previewY = Number(data.y) || 0;
            return;
        }

        if (data.wb === 'select' && typeof data.id === 'string') {
            if (sections.some(section => section.id === data.id)) {
                select(data.id, { scroll: false });
            }
        }
    });

    // ==========================================
    // SELECTING
    // ==========================================

    function select(id, { scroll = true, pane = true } = {}) {

        if (busy || !sections.some(section => section.id === id)) return;

        selected = id;

        renderLayers();
        renderProperties();

        if (frame.contentWindow) {
            frame.contentWindow.postMessage({ wb: 'focus', id, scroll }, '*');
        }

        if (pane && mobile.matches) setPane('edit');
    }

    // ==========================================
    // TEMPLATE LIBRARY
    // ==========================================

    function buildLibrary() {

        const grid = $('wbLibraryGrid');

        LIBRARY.forEach(group => {

            const title = document.createElement('h3');
            title.className = 'wb-lib-group';
            title.textContent = group.group;

            const list = document.createElement('div');
            list.className = 'wb-lib-grid';

            group.items.forEach(item => {

                const card = document.createElement('button');

                card.type = 'button';
                card.className = 'wb-lib-card';
                card.innerHTML = THUMB[item.kind] + `<strong>${esc(item.name)}</strong>`;

                card.onclick = () => addTemplate(item);

                list.append(card);
            });

            grid.append(title, list);
        });
    }

    function addTemplate(item) {

        if (!ready || busy) return;

        if (sections.length >= 100) {
            status('Maximum 100 sections allowed.', 'error');
            return;
        }

        snapshot();

        const section = fromTemplate(item);

        sections.push(section);

        selected = section.id;
        tab = 'content';
        jumpToSelected = true;

        $('wbLibrary').close();

        render();

        if (mobile.matches) setPane('edit');

        status('Section added. Edit it, then press Save section.', 'ok');
    }

    $('wbAdd').onclick = () => {
        if (ready && !busy) $('wbLibrary').showModal();
    };

    // ==========================================
    // SECTION LIST
    // ==========================================

    function renderLayers() {

        const container = $('wbLayers');

        container.replaceChildren();

        $('wbCount').textContent =
            sections.length + (sections.length === 1 ? ' section' : ' sections');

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
                (selected === section.id ? ' active' : '') +
                (section.visible ? '' : ' is-hidden');

            row.draggable = !busy;

            row.ondragstart = event => {
                event.dataTransfer.setData('text/plain', section.id);
            };

            row.ondragover = event => {
                event.preventDefault();
                row.classList.add('drag-over');
            };

            row.ondragleave = () => row.classList.remove('drag-over');

            row.ondrop = event => {

                event.preventDefault();
                row.classList.remove('drag-over');

                const from = sections.findIndex(item =>
                    item.id === event.dataTransfer.getData('text/plain')
                );

                if (from >= 0) reorder(from, index);
            };

            const main = document.createElement('button');

            main.type = 'button';
            main.className = 'wb-layer-main';
            main.innerHTML =
                `<span class="wb-chip">${esc(types[section.type])}</span>` +
                `<span class="wb-layer-title">${esc(section.title)}</span>` +
                (isDirty(section)
                    ? '<i class="wb-dot" title="Not saved yet"></i>'
                    : '');

            main.onclick = () => select(section.id);

            const up = button('', () => reorder(index, index - 1), 'wb-mini', 'up', 'Move up');
            const down = button('', () => reorder(index, index + 1), 'wb-mini', 'down', 'Move down');

            up.disabled = index === 0;
            down.disabled = index === sections.length - 1;

            row.append(
                main,
                button('', () => change(() => {
                    section.visible = !section.visible;
                }), 'wb-mini', section.visible ? 'eye' : 'eyeOff',
                    section.visible ? 'Hide section' : 'Show section'),
                up,
                down
            );

            container.append(row);
        });

        if (selected !== lastListSelected) {

            lastListSelected = selected;

            const body = container.closest('.wb-list-body');
            const active = container.querySelector('.wb-layer.active');

            if (body && active) {

                const b = body.getBoundingClientRect();
                const a = active.getBoundingClientRect();

                if (a.bottom > b.bottom) body.scrollTop += a.bottom - b.bottom + 8;
                else if (a.top < b.top) body.scrollTop -= b.top - a.top + 8;
            }
        }
    }

    // ==========================================
    // FORM FIELDS
    // ==========================================

    function touch() {
        renderLayers();
        updateButtons();
        schedulePreview();
    }

    function field(container, label, obj, key, type = 'text', opts = {}) {

        const wrapper = document.createElement('label');

        wrapper.className = 'wb-field' +
            (type === 'checkbox' ? ' wb-check' : '') +
            (opts.className ? ' ' + opts.className : '');

        const title = document.createElement('span');

        title.className = 'wb-label';
        title.textContent = label;

        let input;

        if (type === 'select') {

            input = document.createElement('select');

            (opts.options || []).forEach(opt => {
                if (typeof opt === 'object' && opt !== null) {
                    input.add(new Option(opt.label, opt.value));
                } else {
                    input.add(new Option(opt, opt));
                }
            });

        } else if (type === 'textarea') {

            input = document.createElement('textarea');
            input.rows = opts.rows || 5;

        } else {

            input = document.createElement('input');
            input.type = type;

            if (type === 'number') {
                input.inputMode = 'numeric';
                if (opts.min !== undefined) input.min = opts.min;
                if (opts.max !== undefined) input.max = opts.max;
            }
        }

        if (type !== 'checkbox') input.className = 'wb-input';

        if (opts.maxLength) input.maxLength = opts.maxLength;
        if (opts.placeholder) input.placeholder = opts.placeholder;

        if (type === 'checkbox') {
            input.checked = Boolean(obj[key]);
        } else {
            input.value = obj[key] ?? '';
        }

        let hint = null;

        if (opts.hint) {
            hint = document.createElement('span');
            hint.className = 'wb-hint';
            hint.textContent = opts.hint;
        }

        const sectionId = selected;
        const discrete = type === 'select' || type === 'checkbox';

        input.addEventListener('input', () => {

            if (busy) return;

            snapshot(discrete ? '' : sectionId + ':' + key);

            obj[key] = type === 'number'
                ? (input.value === '' ? 0 : Number(input.value))
                : type === 'checkbox'
                    ? input.checked
                    : input.value;

            if (opts.validate && hint) {
                const bad = !opts.validate(input.value);
                hint.classList.toggle('bad', bad);
            }

            if (opts.rerender) {
                renderProperties();
            }

            touch();
        });

        if (type === 'checkbox') {
            wrapper.prepend(input);
            wrapper.append(title);
        } else {
            wrapper.append(title, input);
        }

        if (hint) {
            wrapper.append(hint);

            if (opts.validate) {
                hint.classList.toggle('bad', !opts.validate(input.value));
            }
        }

        container.append(wrapper);

        return input;
    }

    function group(container, label) {
        const heading = document.createElement('h3');
        heading.className = 'wb-group';
        heading.textContent = label;
        container.append(heading);
    }

    function row(container, className) {
        const element = document.createElement('div');
        element.className = className;
        container.append(element);
        return element;
    }

    // ==========================================
    // LAYOUT PICKER
    // ==========================================

    function renderLayoutPicker(container, section) {

        const options = [
            ['stack', '', 'Stacked', 'stack'],
            ['split', 'left', 'Image left', 'split-l'],
            ['split', 'right', 'Image right', 'split-r'],
            ['cards', '', 'Cards', 'cards']
        ];

        const wrap = row(container, 'wb-layouts');

        options.forEach(([layout, side, label, kind]) => {

            const active = section.layout === layout &&
                (layout !== 'split' || section.content.imageSide === side);

            const btn = document.createElement('button');

            btn.type = 'button';
            btn.className = 'wb-layout-btn' + (active ? ' active' : '');
            btn.innerHTML = THUMB[kind] + `<span>${label}</span>`;

            btn.onclick = () => change(() => {
                section.layout = layout;
                if (side) section.content.imageSide = side;
            });

            wrap.append(btn);
        });
    }

    // ==========================================
    // PROPERTY EDITOR
    // ==========================================

    function renderProperties() {

        const container = $('wbProperties');
        const actions = $('wbActions');
        const scrollKeep = container.scrollTop;

        container.replaceChildren();
        actions.replaceChildren();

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

        const editKey = section.id + ':' + tab;
        const keepScroll = editKey === lastEditKey ? scrollKeep : 0;

        lastEditKey = editKey;

        if (tab === 'content') {

            group(container, 'Database Feed & Text');

            field(container, 'Section name', section, 'title', 'text', { maxLength: 150 });

            if (section.type !== 'announcement') {
                field(container, 'Data source', c, 'dataSource', 'select', {
                    options: DATA_SOURCES,
                    rerender: true,
                    hint: 'Fetch live published records directly from MySQL without touching backend PHP.'
                });

                if (c.dataSource === 'astro_domains') {
                    field(container, 'Max Astro Domains to display', c, 'itemLimit', 'number', {
                        min: 1,
                        max: 24
                    });
                }
            }

            field(
                container,
                section.type === 'header' ? 'Brand name' : 'Heading',
                c, 'heading', 'text', { maxLength: 250 }
            );

            field(container, 'Subtitle', c, 'subtitle', 'text', { maxLength: 500 });

            if (c.dataSource === 'none') {
                field(container, 'Description / content', c, 'body', 'textarea', {
                    maxLength: 10000,
                    hint: section.layout === 'cards'
                        ? 'Each new line becomes one card.'
                        : 'Each new line becomes one paragraph.'
                });
            }

            group(container, 'Button');

            field(container, 'Button text', c, 'buttonText', 'text', { maxLength: 120 });

            field(container, 'Button link', c, 'buttonUrl', 'text', {
                maxLength: 500,
                placeholder: '/contact',
                hint: 'Must start with / (example: /contact).',
                validate: urlOk
            });

            if (section.type === 'header') {

                field(container, 'Show burger menu', c, 'menu', 'checkbox', {
                    className: 'wb-check'
                });

                const note = document.createElement('p');

                note.className = 'wb-hint';
                note.textContent = 'Menu items are edited in Advanced → Custom HTML.';

                container.append(note);
            }

            group(container, section.type === 'header' ? 'Logo' : 'Image');

            renderUpload(container, section);

        } else if (tab === 'design') {

            if (layoutTypes.has(section.type)) {
                group(container, 'Layout');
                renderLayoutPicker(container, section);
            }

            group(container, 'Colors');

            const colors = row(container, 'wb-grid3');

            field(colors, 'Background', d, 'background', 'color');
            field(colors, 'Text', d, 'textColor', 'color');
            field(colors, 'Accent', d, 'accentColor', 'color');

            group(container, 'Typography');

            field(container, 'Font family', d, 'fontFamily', 'select', {
                options: ['Arial', 'Georgia', 'Verdana', 'system-ui']
            });

            const type2 = row(container, 'wb-grid2');

            field(type2, 'Font size', d, 'fontSize', 'number', { min: 12, max: 72 });
            field(type2, 'Mobile font size', r, 'mobileFontSize', 'number', { min: 12, max: 48 });

            group(container, 'Spacing & shape');

            const space = row(container, 'wb-grid2');

            field(space, 'Padding', d, 'padding', 'number', { min: 0, max: 120 });
            field(space, 'Mobile padding', r, 'mobilePadding', 'number', { min: 0, max: 60 });
            field(space, 'Corner radius', d, 'radius', 'number', { min: 0, max: 50 });

            if (section.type === 'header') {
                field(space, 'Logo size', d, 'logoSize', 'number', { min: 20, max: 150 });
            }

            group(container, 'Alignment & motion');

            const look = row(container, 'wb-grid2');

            field(look, 'Alignment', d, 'align', 'select', {
                options: ['left', 'center', 'right']
            });

            field(look, 'Animation', d, 'animation', 'select', {
                options: ['none', 'fade', 'rise']
            });

            field(container, 'Hide button on mobile', r, 'hideMobileButton', 'checkbox', {
                className: 'wb-check'
            });

        } else {

            group(container, 'VS Code Custom Markup & Scoped CSS');

            const htmlField = field(container, 'Custom HTML (Tab indents)', section.custom, 'html', 'textarea', {
                rows: 7, maxLength: 30000, className: ''
            });
            htmlField.classList.add('wb-mono');
            enableCodeTab(htmlField);

            const cssField = field(container, 'Custom CSS & @keyframes (scoped to this section)', section.custom, 'css', 'textarea', {
                rows: 7, maxLength: 12000
            });
            cssField.classList.add('wb-mono');
            enableCodeTab(cssField);

            const note = document.createElement('p');

            note.className = 'wb-note';
            note.textContent =
                '100% XSS & Injection Protected: Safe HTML tags, scoped CSS, and @keyframes are preserved. ' +
                'Raw PHP, <script>, event handlers, external URLs, and @import are stripped automatically.';

            container.append(note);

            group(container, 'Section JSON');

            const json = document.createElement('textarea');

            json.className = 'wb-input wb-mono';
            json.rows = 12;
            json.value = JSON.stringify(exportData(section), null, 2);
            enableCodeTab(json);

            container.append(json);

            const buttons = row(container, 'wb-grid2');

            buttons.append(

                button('Apply JSON', () => {

                    try {

                        if (json.value.length > 150000) {
                            throw new Error('JSON is too large.');
                        }

                        const updated = normalize(JSON.parse(json.value), true);

                        updated.id = section.id;
                        updated.asset = section.asset;
                        updated.assetPath = section.assetPath;
                        updated.revision = section.revision;

                        change(() => {
                            sections = sections.map(item =>
                                item.id === section.id ? updated : item
                            );
                        });

                        status('JSON applied.', 'ok');

                    } catch (error) {

                        status(error.message, 'error');
                    }

                }),

                button('Copy JSON', async () => {

                    try {

                        await navigator.clipboard.writeText(
                            JSON.stringify(exportData(section), null, 2)
                        );

                        status('Section JSON copied.', 'ok');

                    } catch {

                        status('Select the JSON text and copy it manually.');
                    }

                })
            );
        }

        actions.append(

            button(
                section.revision ? 'Update section' : 'Save section',
                () => saveList([section]),
                'wb-btn wb-primary'
            ),

            button('', () => change(() => {

                const copy = structuredClone(section);

                copy.id = crypto.randomUUID();
                copy.revision = 0;
                copy.title = (copy.title + ' copy').slice(0, 150);

                sections.push(copy);

                selected = copy.id;
                jumpToSelected = true;

            }), 'wb-btn', 'copy', 'Duplicate'),

            button('', () => remove(section), 'wb-btn wb-danger', 'trash', 'Delete')
        );

        container.scrollTop = keepScroll;
    }

    // ==========================================
    // SIMPLE IMAGE UPLOAD
    // ==========================================

    function renderUpload(container, section) {

        const box = document.createElement('div');

        box.className = 'wb-upload';

        const imgUrl = sectionImageURL(section);

        if (imgUrl) {

            const image = document.createElement('img');

            image.className = 'wb-upload-img';
            image.src = imgUrl;
            image.alt = 'Section image';

            box.append(image);
        }

        const drop = document.createElement('label');

        drop.className = 'wb-drop';
        drop.innerHTML =
            svg('upload') +
            `<span>${section.asset ? 'Replace image' : 'Upload image'}</span>` +
            '<small>JPG, PNG or WebP · max 3 MB</small>';

        const input = document.createElement('input');

        input.type = 'file';
        input.accept = '.png,.jpg,.jpeg,.webp,image/jpeg,image/png,image/webp';
        input.className = 'wb-drop-input';
        input.tabIndex = -1;

        input.onchange = async () => {

            const file = input.files[0];

            input.value = '';

            if (!file || busy) return;

            const okType = ['image/jpeg', 'image/png', 'image/webp'].includes(file.type) ||
                /\.(png|jpe?g|webp)$/i.test(file.name);

            if (!okType) {
                status('Only JPG, PNG and WebP images are allowed.', 'error');
                return;
            }

            if (file.size > 3 * 1024 * 1024) {
                status('Image must be under 3 MB.', 'error');
                return;
            }

            setBusy(true);

            status('Uploading image...');

            try {

                const payload = { image: file };
                if (section.asset) {
                    payload.replace_asset = section.asset;
                }

                const result = await api('upload', payload);

                if (!/^[a-f0-9]{32}$/.test(result.id || '')) {
                    throw new Error('Invalid image response.');
                }

                snapshot();

                section.asset = result.id;
                section.assetPath = result.path || null;

                status('Image uploaded. Save the section to confirm.', 'ok');

            } catch (error) {

                status(error.message, 'error');

            } finally {

                busy = false;
                render();
            }
        };

        drop.append(input);
        box.append(drop);

        if (section.asset) {

            box.append(button('Remove image', () => {
                change(() => {
                    section.asset = null;
                    section.assetPath = null;
                });
            }, 'wb-btn', 'trash'));
        }

        container.append(box);
    }

    // ==========================================
    // SAVE
    // ==========================================

    async function saveList(list) {

        if (!ready || busy || !list.length) return;

        for (const section of list) {

            if (!section.title.trim()) {
                select(section.id);
                status('Enter a section name.', 'error');
                return;
            }

            if (!urlOk(section.content.buttonUrl)) {
                select(section.id);
                status('Button link must start with / (example: /contact).', 'error');
                return;
            }
        }

        setBusy(true);

        let done = 0;

        try {

            for (const section of list) {

                status(`Saving ${done + 1} of ${list.length}...`);

                const cleaned = normalize(section);

                const result = await api('save', {
                    section: JSON.stringify(cleaned),
                    revision: section.revision
                });

                cleaned.revision = result.revision;
                cleaned.assetPath = result.assetPath || section.assetPath || null;

                sections = sections.map(item =>
                    item.id === section.id ? cleaned : item
                );

                saved.set(cleaned.id, JSON.stringify(cleaned));

                done++;
            }

            history = [];
            future = [];

            status(
                done > 1 ? `${done} sections saved.` : 'Section saved successfully.',
                'ok'
            );

        } catch (error) {

            status(
                'Save failed: ' + error.message +
                (done ? ` (${done} saved before the error)` : ''),
                'error'
            );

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

            status('Section deleted.', 'ok');

            if (mobile.matches) setPane('list');

        } catch (error) {

            status(error.message, 'error');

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

            status('Save all new sections first (Save all), then reorder.', 'error');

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

            status('Section order saved.', 'ok');

        } catch (error) {

            status(error.message, 'error');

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
        delete copy.assetPath;
        delete copy.revision;

        return copy;
    }

    function parseImport(raw) {

        const data = JSON.parse(raw);

        const list = Array.isArray(data)
            ? data
            : Array.isArray(data?.sections)
                ? data.sections
                : [data];

        if (!list.length || list.length > 20) {
            throw new Error('Import between 1 and 20 sections at a time.');
        }

        return list.map(item => normalize(item, true));
    }

    $('wbImport').onclick = () => {

        if (!ready || busy) return;

        $('wbImportText').value = '';
        $('wbImportFile').value = '';
        $('wbImportError').textContent = '';

        $('wbImportDialog').showModal();
    };

    $('wbImportFile').onchange = async event => {

        const file = event.target.files[0];

        if (!file) return;

        if (file.size > 150000) {
            $('wbImportError').textContent = 'File is too large (max 150 KB).';
            return;
        }

        $('wbImportText').value = await file.text();
        $('wbImportError').textContent = '';
    };

    $('wbImportConfirm').onclick = () => {

        if (!ready || busy) return;

        try {

            const raw = $('wbImportText').value.trim();

            if (!raw) throw new Error('Paste JSON or choose a file first.');

            if (raw.length > 150000) throw new Error('JSON is too large.');

            const list = parseImport(raw);

            if (sections.length + list.length > 100) {
                throw new Error('Maximum 100 sections allowed.');
            }

            snapshot();

            sections.push(...list);

            selected = list[0].id;
            tab = 'content';
            jumpToSelected = true;

            $('wbImportDialog').close();

            render();

            if (mobile.matches) setPane('edit');

            status(
                list.length > 1
                    ? `${list.length} sections imported. Press Save all.`
                    : 'Section imported. Press Save section.',
                'ok'
            );

        } catch (error) {

            $('wbImportError').textContent =
                error instanceof SyntaxError
                    ? 'This is not valid JSON.'
                    : error.message;
        }
    };

    // ==========================================
    // TOOLBAR, TABS, DIALOGS
    // ==========================================

    root.querySelectorAll('.wb-tabs [data-tab]').forEach(btn => {

        btn.onclick = () => {

            if (busy) return;

            tab = btn.dataset.tab;

            render({ preview: false });
        };
    });

    root.querySelectorAll('.wb-nav [data-pane]').forEach(btn => {
        btn.onclick = () => setPane(btn.dataset.pane);
    });

    root.querySelectorAll('[data-close]').forEach(btn => {
        btn.onclick = () => $(btn.dataset.close).close();
    });

    root.querySelectorAll('dialog').forEach(dialog => {
        dialog.addEventListener('click', event => {
            if (event.target === dialog) dialog.close();
        });
    });

    root.querySelectorAll('[data-width]').forEach(btn => {

        btn.onclick = () => {

            root.querySelectorAll('[data-width]').forEach(item => {
                item.classList.remove('active');
            });

            btn.classList.add('active');

            frame.style.width = btn.dataset.width;
        };
    });

    $('wbSave').onclick = () => saveList(current() ? [current()] : []);

    $('wbSaveAll').onclick = () => saveList(sections.filter(isDirty));

    $('wbUndo').onclick = () => restore(history, future);

    $('wbRedo').onclick = () => restore(future, history);

    document.addEventListener('keydown', event => {

        if (!(event.ctrlKey || event.metaKey)) return;

        const key = event.key.toLowerCase();
        const typing = /^(input|textarea|select)$/i.test(event.target.tagName);

        if (key === 's') {
            event.preventDefault();
            if (current()) saveList([current()]);
        } else if (!typing && key === 'z') {
            event.preventDefault();
            restore(history, future);
        } else if (!typing && key === 'y') {
            event.preventDefault();
            restore(future, history);
        }
    });

    enableCodeTab($('wbImportText'));

    // ==========================================
    // BUSY / BUTTON STATES
    // ==========================================

    function updateButtons() {

        const dirty = sections.filter(isDirty).length;

        $('wbAdd').disabled = busy || !ready;
        $('wbImport').disabled = busy || !ready;
        $('wbSave').disabled = busy || !ready || !current();
        $('wbSaveAll').disabled = busy || !ready || !dirty;
        $('wbUndo').disabled = busy || !history.length;
        $('wbRedo').disabled = busy || !future.length;

        $('wbSaveAllCount').textContent = dirty > 1 ? String(dirty) : '';
    }

    function setBusy(value) {

        busy = value;

        root.classList.toggle('is-busy', value);

        root.querySelectorAll(
            'button:not([data-keep]), input, select, textarea'
        ).forEach(element => {
            element.disabled = value;
        });

        updateButtons();
    }

    // ==========================================
    // RENDER
    // ==========================================

    function render({ preview: redraw = true } = {}) {

        root.querySelectorAll('.wb-tabs [data-tab]').forEach(btn => {
            btn.classList.toggle('active', btn.dataset.tab === tab);
        });

        renderLayers();

        renderProperties();

        if (redraw) preview();

        setBusy(busy);
    }

    // ==========================================
    // LOAD
    // ==========================================

    async function load() {

        setBusy(true);

        try {

            const result = await api('load');

            if (!Array.isArray(result.sections)) {
                throw new Error('Invalid section list.');
            }

            liveData = result.liveData || { astro_domains: [], admin_settings: {} };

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

            status('Load failed: ' + error.message, 'error');

        } finally {

            busy = false;

            render();
        }
    }

    window.addEventListener('beforeunload', event => {

        const dirty = sections.some(isDirty);

        if (dirty || busy) {

            event.preventDefault();

            event.returnValue = '';
        }
    });

    buildLibrary();

    setPane('list');

    load();

})();