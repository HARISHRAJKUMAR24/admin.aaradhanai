function aaChoiceSvg(value) {
 const ns='http://www.w3.org/2000/svg', svg=document.createElementNS(ns,'svg');
 svg.setAttribute('viewBox','0 0 40 40'); svg.setAttribute('aria-hidden','true'); svg.setAttribute('width','100%'); svg.setAttribute('height','100%');
 const path=document.createElementNS(ns,'path'); const key=String(value).toLowerCase();
 path.setAttribute('d',key==='male'?'M24 16a10 10 0 1 0 0 14a10 10 0 0 0 0-14 M24 16L35 5 M25 5H35V15':key==='female'?'M20 4a10 10 0 1 0 0 20a10 10 0 0 0 0-20 M20 24V37 M13 31H27':'M20 4L24 15L36 20L24 25L20 36L16 25L4 20L16 15Z');
 path.setAttribute('fill','none'); path.setAttribute('stroke','currentColor'); path.setAttribute('stroke-width','1.8'); path.setAttribute('stroke-linecap','round'); path.setAttribute('stroke-linejoin','round'); svg.append(path); return svg;
}
(() => {
    'use strict';

    const $ = id => document.getElementById(id);
    const form = $('astroForm');

    // Ajax endpoint is defined here (not in the page markup).
    // Resolved from this script's own URL: <admin>/javascripts/ -> <admin>/ajax/
    const SAVE_ENDPOINT = (() => {
        const src = document.currentScript?.src;

        try {
            return src
                ? new URL('../ajax/add-astro-domain.php', src).href
                : 'ajax/add-astro-domain.php';
        } catch {
            return 'ajax/add-astro-domain.php';
        }
    })();

    if (!form) return;

    const types = {
        text: 'Text Input',
        number: 'Number',
        email: 'Email',
        tel: 'Phone',
        password: 'Password',
        textarea: 'Textarea',
        date: 'Date Picker',
        time: 'Time Picker',
        radio: 'Radio Buttons',
        checkbox: 'Checkboxes',
        select: 'Dropdown',
        search: 'Searchable Input',
        multiselect: 'Multi Select',
        location: 'Birth Place / Location',
        file: 'File Upload',
        image: 'Image Upload',
        toggle: 'Toggle',
        range: 'Range Slider',
        heading: 'Heading',
        description: 'Description',
        divider: 'Divider',
        button: 'Button'
    };

    const defaults = {
        interconnect_config: {heading:"",subheading:"",domain_ids:[]},
        form_config: [],

        design_config: {
            wizard: false, previewLanguage: "en",
            title: '',
            buttonText: 'Generate Prediction',
            color: '#b45309',
            background: '#ffffff',
            textColor: '#292524',
            borderColor: '#d6d3d1',
            radius: 10,
            height: 44,
            gap: 16,
            padding: 20,
            fontSize: 14,
            fontFamily: 'Arial',
            desktop: 2,
            tablet: 2,
            mobile: 1,
            choiceStyle: "inherit", iconCards: null, choiceColumns: 2, choiceTabletColumns: 2, choiceMobileColumns: 1, choiceGap: 8, choiceRadius: 10, choiceIconSize: 36, choiceMinHeight: 85, inputBackground: null, inputTextColor: null, labelColor: null, buttonBackground: null, buttonTextColor: null, focusColor: null, headingColor: null, placeholderColor: null, inputPadding: null, labelSize: null, labelWeight: null, buttonRadius: null, buttonHeight: null, buttonFontSize: null, headingSize: null, borderWidth: null, textareaHeight: null, focusWidth: null, controlSize: null, buttonAlign: null, formShadow: null, formAnimation: null
        },

        ai_config: {
            name: '',
            provider: '',
            base_url: '',
            model: ''
        },

        topics_config: [],

        system_prompt: '',

        report_time_config: [{ type: 'instant', text: '', is_default: true }]
    };

    let cfg = structuredClone(defaults);
    let device = 'desktop';
    let selected = null;
    let dirty = false;
    let saved = false;
    let imageURL = '';
    let manualSlug = false;

    const history = [];
    const future = [];
    const collapsed = new Set();

    const uid = () => {
        return globalThis.crypto?.randomUUID?.() ||
            'id_' + Date.now() + '_' +
            Math.random().toString(36).slice(2);
    };

    const fields = () => cfg.form_config;

    function el(tag, cls = '', text = '') {
        const node = document.createElement(tag);
        node.className = cls;
        node.textContent = text;
        return node;
    }

    function btn(text, callback) {
        const button = el('button', 'ad-btn', text);
        button.type = 'button';
        button.onclick = callback;
        return button;
    }

    function touch() {
        dirty = true;
        saved = false;

        if ($('saveBtn')) {
            $('saveBtn').disabled = false;
        }
    }

    function checkpoint() {
        history.push(JSON.stringify(cfg));

        if (history.length > 50) {
            history.shift();
        }

        future.length = 0;
        touch();
    }

    function change(callback) {
        checkpoint();
        callback();
        renderAll();
    }

    function restore(from, to) {
        if (!from.length) return;

        to.push(JSON.stringify(cfg));
        cfg = JSON.parse(from.pop());

        touch();
        renderAll();
    }

    function move(items, from, to) {
        if (to < 0 || to >= items.length) return;

        const [item] = items.splice(from, 1);
        items.splice(to, 0, item);
    }

    function slugify(value) {
        return String(value)
            .toLowerCase()
            .trim()
            .replace(/[^a-z0-9]+/g, '-')
            .replace(/^-+|-+$/g, '');
    }

    function fieldKey(label, type, id) {
        let key = String(label)
            .toLowerCase()
            .trim()
            .replace(/[^a-z0-9]+/g, '_')
            .replace(/^_+|_+$/g, '');

        if (!key || !/^[a-z]/.test(key)) {
            key = type + '_' + id.slice(0, 8);
        }

        const existing = fields()
            .filter(f => f.id !== id)
            .map(f => f.key);

        const original = key;
        let count = 2;

        while (existing.includes(key)) {
            key = original + '_' + count++;
        }

        return key;
    }

    // Common input control

    function control(
        parent,
        label,
        value,
        callback,
        options = {}
    ) {
        const wrapper = el('label', 'block min-w-0');

        wrapper.append(
            el('span', 'ad-label', label)
        );

        let input;

        if (options.options) {
            input = el('select', 'ad-input');

            options.options.forEach(item => {
                const val = typeof item === 'object'
                    ? item.value : item;

                const title = typeof item === 'object'
                    ? item.label : item;

                const option = el('option', '', title);
                option.value = val;

                input.append(option);
            });

        } else if (options.type === 'textarea') {

            input = el('textarea', 'ad-input');
            input.rows = options.rows || 3;

        } else {

            input = el(
                'input',
                options.type === 'checkbox'
                    ? 'mr-2'
                    : 'ad-input'
            );

            input.type = options.type || 'text';

            if (options.min !== undefined) {
                input.min = options.min;
            }

            if (options.max !== undefined) {
                input.max = options.max;
            }

            if (options.step !== undefined) {
                input.step = options.step;
            }
        }

        if (input.type === 'checkbox') {
            input.checked = Boolean(value);
        } else {
            input.value = value ?? '';
        }

        input.addEventListener('input', () => {
            let result = input.value;

            if (input.type === 'checkbox') {
                result = input.checked;
            }

            if (
                input.type === 'number' ||
                input.type === 'range'
            ) {
                result = input.value === ''
                    ? null
                    : Number(input.value);
            }

            callback(result);
        });

        wrapper.append(input);
        parent.append(wrapper);

        return input;
    }

    // Tabs

    function tab(name) {
        document.querySelectorAll('[data-tab]')
            .forEach(button => {
                button.classList.toggle(
                    'active',
                    button.dataset.tab === name
                );
            });

        document.querySelectorAll('[data-panel]')
            .forEach(panel => {
                panel.hidden =
                    panel.dataset.panel !== name;
            });
    }

    document.querySelectorAll('[data-tab]')
        .forEach(button => {
            button.onclick = () => tab(button.dataset.tab);
        });

    // Component selector

    if ($('componentType')) {
        $('componentType').replaceChildren();

        Object.entries(types).forEach(([key, label]) => {
            const option = el('option', '', label);
            option.value = key;

            $('componentType').append(option);
        });
    }

    // Add form field

    function addField() {
        const type = $('componentType').value;
        const id = uid();

        const label = {
            text: 'Full Name',
            date: 'Date of Birth',
            time: 'Birth Time',
            location: 'Birth Place',
            button: 'Generate Prediction'
        }[type] || types[type];

        change(() => {
            selected = id;

            fields().push({
                id,
                type,
                key: fieldKey(label, type, id),
                label,
                placeholder: '',
                default: '',
                help: '',
                required: false,
                readonly: false,
                disabled: false,

                options: ['Option 1', 'Option 2'],

                width: 1,
                radius: null,
                height: null,

                format: '12',
                timeStyle: 'dropdown',
                ampmStyle: 'toggle',
                seconds: false,
                minuteStep: 1,

                dateStyle: 'native',
                dateFormat: 'DD/MM/YYYY',

                choiceStyle: 'radio'
            });
        });

        requestAnimationFrame(() => {
            $('field-editor-' + id)?.scrollIntoView({
                behavior: 'smooth',
                block: 'nearest'
            });
        });
    }

    if ($('addField')) {
        $('addField').onclick = addField;
    }

    // Form field settings

    function layers() {
        const root = $('layers');

        if (!root) return;

        root.replaceChildren();

        if (!fields().length) {
            root.append(
                el(
                    'p',
                    'ad-card text-sm text-stone-500',
                    'Select an input type and click Add Field.'
                )
            );

            return;
        }

        fields().forEach((field, index) => {

            const card = el(
                'details',
                'ad-card ad-field-card'
            );

            card.id = 'field-editor-' + field.id;
            card.open = !collapsed.has(field.id);

            card.ontoggle = () => {
                if (card.open) {
                    collapsed.delete(field.id);
                } else {
                    collapsed.add(field.id);
                }
            };

            const heading = el(
                'summary',
                'font-semibold text-sm',
                `${index + 1}. ${field.label} · ${types[field.type]}`
            );

            card.append(heading);

            const actions = el(
                'div',
                'flex flex-wrap gap-2 my-3'
            );

            const up = btn('↑ Move up', () => {
                change(() => {
                    move(fields(), index, index - 1);
                });
            });

            up.disabled = index === 0;

            const down = btn('↓ Move down', () => {
                change(() => {
                    move(fields(), index, index + 1);
                });
            });

            down.disabled =
                index === fields().length - 1;

            const duplicate = btn('Duplicate', () => {
                change(() => {
                    const copy = structuredClone(field);

                    copy.id = uid();
                    copy.key = fieldKey(
                        copy.label,
                        copy.type,
                        copy.id
                    );

                    fields().splice(index + 1, 0, copy);
                    selected = copy.id;
                });
            });

            const remove = btn('Remove', () => {
                if (!confirm('Remove this field?')) return;

                change(() => {
                    fields().splice(index, 1);
                });
            });

            actions.append(
                up,
                down,
                duplicate,
                remove
            );

            card.append(actions);

            const grid = el('div', 'ad-field-grid');
            card.append(grid);

            function c(
                key,
                label,
                options = {},
                parent = grid
            ) {
                return control(
                    parent,
                    label,
                    field[key],
                    value => {
                        checkpoint();

                        field[key] = value;

                        if (key === 'label') {
                            field.key = fieldKey(
                                value,
                                field.type,
                                field.id
                            );
                        }

                        heading.textContent =
                            `${index + 1}. ${field.label} · ${types[field.type]}`;

                        preview();
                    },
                    options
                );
            }

            c('label', 'Field Label');

            const decorative = [
                'heading',
                'description',
                'divider',
                'button'
            ].includes(field.type);

            if (!decorative) {
                c('placeholder', 'Placeholder');
                c('default', 'Default Value');

                c('required', 'Required', {
                    type: 'checkbox'
                });
            }

            c('width', 'Field Width', {
                options: [
                    { label: '1 Column', value: '1' },
                    { label: '2 Columns', value: '2' },
                    { label: '3 Columns', value: '3' },
                    { label: '4 Columns', value: '4' }
                ]
            });

            // Radio, dropdown and checkbox settings

            if ([
                'radio',
                'checkbox',
                'select',
                'multiselect',
                'search'
            ].includes(field.type)) {

                control(
                    grid,
                    'Options (one per line)',
                    (field.options || []).join('\n'),
                    value => {
                        checkpoint();

                        field.options = value
                            .split('\n')
                            .map(v => v.trim())
                            .filter(Boolean);

                        preview();
                    },
                    {
                        type: 'textarea',
                        rows: 4
                    }
                );

                c('choiceStyle', 'Selection Style', {
                    options: [
                        'radio',
                        'card',
                        'toggle',
                        'dropdown'
                    ]
                });
            }

            // Date settings

            if (field.type === 'date') {

                c('dateStyle', 'Date Input Style', {
                    options: [
                        { label: 'Date Picker', value: 'native' },
                        { label: 'Separate Inputs', value: 'split' },
                        { label: 'Dropdowns', value: 'dropdown' }
                    ]
                });

                c('dateFormat', 'Date Format', {
                    options: [
                        'DD/MM/YYYY',
                        'MM/DD/YYYY',
                        'YYYY-MM-DD'
                    ]
                });
            }

            // Time settings

            if (field.type === 'time') {

                c('format', 'Time Format', {
                    options: [
                        { label: '12 Hour (AM/PM)', value: '12' },
                        { label: '24 Hour', value: '24' }
                    ]
                });

                c('timeStyle', 'Time Input Style', {
                    options: [
                        { label: 'Dropdown', value: 'dropdown' },
                        { label: 'Separate Inputs', value: 'split' },
                        { label: 'Native Time Picker', value: 'native' }
                    ]
                });

                c('ampmStyle', 'AM / PM Style', {
                    options: [
                        'toggle',
                        'radio',
                        'dropdown',
                        'card'
                    ]
                });

                c('seconds', 'Show Seconds', {
                    type: 'checkbox'
                });

                c('minuteStep', 'Minute Interval', {
                    options: ['1', '5', '10', '15', '30']
                });
            }

            // Optional advanced field settings

            const advanced = el(
                'details',
                'mt-4 border-t pt-3'
            );

            advanced.append(
                el(
                    'summary',
                    'text-sm text-stone-600 cursor-pointer',
                    'Field Style & Advanced Settings'
                )
            );

            const advancedGrid = el(
                'div',
                'ad-field-grid mt-3'
            );

            advanced.append(advancedGrid);

            c('help', 'Help Text', {}, advancedGrid);

            c('radius', 'Border Radius', {
                type: 'number',
                min: 0,
                max: 40
            }, advancedGrid);

            c('height', 'Field Height', {
                type: 'number',
                min: 24,
                max: 100
            }, advancedGrid);

            c('readonly', 'Readonly', {
                type: 'checkbox'
            }, advancedGrid);

            c('disabled', 'Disabled', {
                type: 'checkbox'
            }, advancedGrid);

            if (['number', 'range', 'date'].includes(field.type)) {
                c('min', 'Minimum', {}, advancedGrid);
                c('max', 'Maximum', {}, advancedGrid);
            }

            card.append(advanced);
            premiumField(card, field);
            root.append(card);
        });
    }

    // Live form preview

    function aaAdvancedDesign(root,d) {
 if(!root)return;
 root.classList.add('aa-design-scope');
 const colors=["inputBackground", "inputTextColor", "labelColor", "buttonBackground", "buttonTextColor", "focusColor", "headingColor", "placeholderColor"], limits={"inputPadding": [0, 30], "labelSize": [10, 30], "labelWeight": [100, 900], "buttonRadius": [0, 50], "buttonHeight": [32, 100], "buttonFontSize": [10, 30], "headingSize": [14, 48], "borderWidth": [0, 4], "textareaHeight": [40, 300], "focusWidth": [0, 6], "controlSize": [12, 32]};
 for(const k of [...colors,...Object.keys(limits)]) {
  const v=d[k], range=limits[k];
  const ok=range?Number.isInteger(v)&&v>=range[0]&&v<=range[1]:typeof v==='string'&&/^#[0-9a-f]{6}$/i.test(v);
  if(ok)root.style.setProperty('--aad-'+k, String(v)+(range&&k!=='labelWeight'?'px':''));else root.style.removeProperty('--aad-'+k);
 }
 for(const [k,allowed] of Object.entries({buttonAlign:['left','center','right','stretch'],formShadow:['none','soft','strong'],formAnimation:['none','fade','rise']})){
  if(allowed.includes(d[k]))root.dataset[k]=d[k];else delete root.dataset[k];
 }
}

    function preview() {
        aaAdvancedDesign($("preview"),cfg.design_config);
        if (cfg.design_config.wizard) { const r=$("preview"); if(r){r.style.maxWidth=device==="mobile"?"375px":"100%"; premiumPreview(r,cfg.design_config); return;} }
        const root = $('preview');

        if (!root) return;

        const d = cfg.design_config;

        root.replaceChildren();

        Object.assign(root.style, {
            maxWidth: device === 'mobile'
                ? '375px'
                : device === 'tablet'
                    ? '768px'
                    : '100%',

            margin: '0 auto',
            background: d.background,
            color: d.textColor,
            fontFamily: d.fontFamily,
            fontSize: d.fontSize + 'px',
            padding: d.padding + 'px'
        });

        root.append(
            el(
                'h2',
                'text-xl font-bold mb-4',
                d.title ||
                form.elements.name?.value ||
                'Form Preview'
            )
        );

        const columns = Math.max(
            1,
            Math.min(4, Number(d[device]) || 1)
        );

        const grid = el('div');

        Object.assign(grid.style, {
            display: 'grid',
            gridTemplateColumns:
                `repeat(${columns}, minmax(0, 1fr))`,
            gap: d.gap + 'px'
        });

        root.append(grid);

        function decorate(input, field) {

            Object.assign(input.style, {
                width: '100%',
                minWidth: '0',
                border: '1px solid ' + d.borderColor,
                borderRadius:
                    (field.radius ?? d.radius) + 'px',
                minHeight:
                    (field.height ?? d.height) + 'px',
                padding: '8px',
                background: 'transparent'
            });

            input.disabled = Boolean(field.disabled);

            if ('readOnly' in input) {
                input.readOnly = Boolean(field.readonly);
            }

            return input;
        }

        function select(values, field) {
            const input = el('select');

            values.forEach(value => {
                const option = el(
                    'option',
                    '',
                    String(value)
                );

                option.value = value;
                input.append(option);
            });

            return decorate(input, field);
        }

        function sequence(start, end, step = 1) {
            const values = [];

            step = Math.max(1, Number(step) || 1);

            for (let i = start; i <= end; i += step) {
                values.push(String(i).padStart(2, '0'));
            }

            return values;
        }

        function previewButton(label) {
            const button = el(
                'button',
                'font-semibold',
                label
            );

            button.type = 'button';
            button.dataset.aaDesignButton = '1';

            Object.assign(button.style, {
                background: d.color,
                color: '#ffffff',
                padding: '12px',
                borderRadius: d.radius + 'px',
                width: '100%'
            });

            return button;
        }

        fields().forEach(field => {

            const wrapper = el('div', 'min-w-0');

            wrapper.style.gridColumn =
                'span ' + Math.min(
                    columns,
                    Math.max(1, Number(field.width) || 1)
                );

            wrapper.onclick = () => {
                selected = field.id;

                const editor = $('field-editor-' + field.id);

                if (editor) {
                    editor.open = true;

                    editor.scrollIntoView({
                        behavior: 'smooth',
                        block: 'nearest'
                    });
                }
            };

            grid.append(wrapper);

            if (field.type === 'divider') {
                wrapper.append(el('hr'));
                return;
            }

            if (field.type === 'heading') {
                wrapper.append(
                    el('h3', 'font-bold text-lg', field.label)
                );

                return;
            }

            if (field.type === 'description') {
                wrapper.append(el('p', '', field.label));
                return;
            }

            if (field.type === 'button') {
                wrapper.append(previewButton(field.label));
                return;
            }

            wrapper.append(
                el(
                    'label',
                    'block font-semibold mb-1',
                    field.label + (field.required ? ' *' : '')
                )
            );

            // Separate time controls

            if (
                field.type === 'time' &&
                field.timeStyle !== 'native'
            ) {
                const row = el('div', 'flex flex-wrap gap-2');

                const is12 = field.format === '12';

                const hourValues = sequence(
                    is12 ? 1 : 0,
                    is12 ? 12 : 23
                );

                const minuteValues = sequence(
                    0,
                    59,
                    field.minuteStep
                );

                const parts = [
                    ['HH', hourValues],
                    ['MM', minuteValues]
                ];

                if (field.seconds) {
                    parts.push(['SS', sequence(0, 59)]);
                }

                parts.forEach(([placeholder, values]) => {

                    let input;

                    if (field.timeStyle === 'dropdown') {

                        input = select(values, field);

                    } else {

                        input = el('input');
                        input.type = 'number';
                        input.placeholder = placeholder;
                        input.min = Number(values[0]);
                        input.max = Number(values.at(-1));

                        decorate(input, field);
                    }

                    input.style.flex = '1';
                    input.style.width = '0';

                    row.append(input);
                });

                if (is12) {

                    if (field.ampmStyle === 'dropdown') {

                        const ampm = select(['AM', 'PM'], field);

                        ampm.style.width = '75px';
                        row.append(ampm);

                    } else {

                        const choices = el(
                            'div',
                            'flex items-center gap-1'
                        );

                        ['AM', 'PM'].forEach(value => {

                            const label = el(
                                'label',
                                'border rounded-lg px-2 py-2 cursor-pointer'
                            );

                            const input = el('input');

                            input.type = 'radio';
                            input.name = 'ampm_' + field.id;
                            input.value = value;
                            input.checked = value === 'AM';
                            input.disabled = Boolean(field.disabled);

                            if (field.ampmStyle !== 'radio') {
                                input.className = 'sr-only';

                                label.style.background =
                                    input.checked ? d.color : '';

                                label.style.color =
                                    input.checked ? '#ffffff' : '';

                                input.onchange = () => {
                                    choices.querySelectorAll('label')
                                        .forEach(item => {
                                            const checked =
                                                item.querySelector('input').checked;

                                            item.style.background =
                                                checked ? d.color : '';

                                            item.style.color =
                                                checked ? '#ffffff' : '';
                                        });
                                };
                            }

                            label.append(
                                input,
                                document.createTextNode(' ' + value)
                            );

                            choices.append(label);
                        });

                        row.append(choices);
                    }
                }

                wrapper.append(row);
                return;
            }

            // Separate date controls

            if (
                field.type === 'date' &&
                field.dateStyle !== 'native'
            ) {
                const row = el('div', 'flex gap-2');

                const parts = {
                    DD: sequence(1, 31),
                    MM: sequence(1, 12),
                    YYYY: sequence(
                        1900,
                        new Date().getFullYear()
                    ).reverse()
                };

                const format =
                    field.dateFormat || 'DD/MM/YYYY';

                format.split(/[-/]/).forEach(part => {

                    const values = parts[part];

                    if (!values) return;

                    let input;

                    if (field.dateStyle === 'dropdown') {

                        input = select(values, field);

                    } else {

                        input = el('input');
                        input.type = 'number';
                        input.placeholder = part;
                        input.min = Math.min(...values.map(Number));
                        input.max = Math.max(...values.map(Number));

                        decorate(input, field);
                    }

                    input.style.flex = '1';
                    input.style.width = '0';

                    row.append(input);
                });

                wrapper.append(row);
                return;
            }

            // Radio and checkbox controls

            if (
                ['radio', 'checkbox', 'toggle']
                    .includes(field.type) &&
                field.choiceStyle !== 'dropdown'
            ) {
                const row = el(
                    'div',
                    'flex flex-wrap gap-2'
                );

                const values = field.type === 'toggle'
                    ? ['Enabled']
                    : field.options || [];

                const choiceNum = (v, fallback, min, max) => Number.isInteger(v) && v >= min && v <= max ? v : fallback;
                const choiceCount = choiceNum(device === 'mobile' ? d.choiceMobileColumns : device === 'tablet' ? d.choiceTabletColumns : d.choiceColumns, 2, 1, 6);
                const globalCards = d.choiceStyle === 'card';
                const globalRadio = d.choiceStyle === 'radio' && field.type === 'radio';
                if (globalCards || globalRadio) Object.assign(row.style, {display:'grid',gridTemplateColumns:`repeat(${choiceCount},minmax(0,1fr))`,gap:choiceNum(d.choiceGap,8,0,30)+'px'});
                values.forEach(value => {

                    const label = el(
                        'label',
                        field.choiceStyle === 'radio'
                            ? 'flex items-center gap-1'
                            : 'border rounded-lg p-2 cursor-pointer'
                    );

                    const input = el('input');

                    input.type = field.type === 'radio'
                        ? 'radio'
                        : 'checkbox';

                    input.name = 'preview_' + field.id;
                    input.value = value;
                    input.disabled = Boolean(field.disabled);

                    label.append(
                        input,
                        document.createTextNode(' ' + value)
                    );

                    if (globalCards) {
                        Object.assign(label.style,{display:'flex',flexDirection:'column',alignItems:'center',justifyContent:'center',minWidth:'0',overflowWrap:'anywhere',padding:'6px',border:'1px solid '+(/^#[0-9a-f]{6}$/i.test(d.borderColor)?d.borderColor:'#d6d3d1'),borderRadius:choiceNum(d.choiceRadius,10,0,40)+'px',minHeight:choiceNum(d.choiceMinHeight,85,44,160)+'px'});
                        if (d.iconCards ?? field.iconCards) { const icon=el('span','',({male:'♂',female:'♀'})[String(value).toLowerCase()]||'✦'); const size=choiceNum(d.choiceIconSize,36,20,64); Object.assign(icon.style,{display:'grid',placeItems:'center',width:size+'px',height:size+'px',borderRadius:'50%',background:'#ffce80',fontSize:(size*.55)+'px'}); label.insertBefore(icon,label.lastChild); }
                    }
                    if (globalRadio) {
                        label.className = '';
                        Object.assign(label.style,{display:'flex',flexDirection:'column',alignItems:'center',justifyContent:'center',gap:'5px',minWidth:'0',minHeight:choiceNum(d.choiceMinHeight,60,44,160)+'px',cursor:input.disabled?'not-allowed':'pointer',border:'0',background:'transparent',textAlign:'center'});
                        Object.assign(input.style,{appearance:'auto',position:'static',opacity:'1',width:'16px',height:'16px',margin:'0',accentColor:d.color});
                        input.checked = String(field.defaultValue ?? '') === String(value);
                        if (d.iconCards ?? field.iconCards) {const icon=el('span'); const size=choiceNum(d.choiceIconSize,28,20,64); Object.assign(icon.style,{width:size+'px',height:size+'px',color:d.color}); icon.append(aaChoiceSvg(value)); label.insertBefore(icon,label.lastChild);}
                    }
                    if (globalCards && input.type === 'radio') {
                        label.style.position = 'relative';
                        label.style.cursor = input.disabled ? 'not-allowed' : 'pointer';
                        Object.assign(input.style, {position:'absolute',opacity:'0',width:'1px',height:'1px',padding:'0',margin:'0'});
                        const refreshCards = () => {
                            row.querySelectorAll('label').forEach(card => {
                                const radio = card.querySelector('input[type="radio"]');
                                if (!radio) return;
                                const color = /^#[0-9a-f]{6}$/i.test(d.color) ? d.color : '#50151f';
                                card.style.background = radio.checked ? '#fff3dc' : 'transparent';
                                card.style.borderColor = radio.checked ? color : (/^#[0-9a-f]{6}$/i.test(d.borderColor) ? d.borderColor : '#d6d3d1');
                                card.style.boxShadow = radio.checked ? 'inset 0 0 0 1px '+color : 'none';
                            });
                        };
                        input.addEventListener('change', refreshCards);
                        input.addEventListener('focus', () => { label.style.outline = '2px solid currentColor'; label.style.outlineOffset = '2px'; });
                        input.addEventListener('blur', () => { label.style.outline = ''; });
                        if (String(field.defaultValue ?? '') === String(value)) input.checked = true;
                        row.append(label);
                        refreshCards();
                    } else {
                        row.append(label);
                    }
                });

                wrapper.append(row);
                return;
            }

            // Other input controls

            let input;

            if ([
                'select',
                'multiselect',
                'radio',
                'checkbox',
                'toggle'
            ].includes(field.type)) {

                input = select(field.options || [], field);
                input.multiple = field.type === 'multiselect';

            } else if (field.type === 'textarea') {

                input = decorate(el('textarea'), field);
                input.rows = 3;

            } else {

                input = el('input');

                input.type = {
                    location: 'text',
                    image: 'file'
                }[field.type] || field.type;

                decorate(input, field);

                if (field.type === 'image') {
                    input.accept = 'image/*';
                }

                if (field.min != null) {
                    input.min = field.min;
                }

                if (field.max != null) {
                    input.max = field.max;
                }

                if (field.type === 'time') {
                    input.step = field.seconds ? 1 : 60;
                }

                if (field.type === 'search') {

                    const list = el('datalist');
                    list.id = 'options_' + field.id;

                    (field.options || []).forEach(value => {
                        const option = el('option');
                        option.value = value;
                        list.append(option);
                    });

                    input.setAttribute('list', list.id);
                    wrapper.append(list);
                }
            }

            input.placeholder = field.placeholder || '';

            if (input.type !== 'file') {
                input.value = field.default || '';
            }

            wrapper.append(input);

            if (field.help) {
                wrapper.append(
                    el('p', 'text-xs mt-1', field.help)
                );
            }
        });

        if (
            fields().length &&
            !fields().some(field => field.type === 'button')
        ) {
            const wrapper = el('div', 'mt-4');

            wrapper.append(
                previewButton(
                    d.buttonText || 'Generate Prediction'
                )
            );

            root.append(wrapper);
        }

        if (!fields().length) {
            root.append(
                el(
                    'p',
                    'text-sm text-stone-500',
                    'Add fields to see your form preview.'
                )
            );
        }
    }

    // Common configuration group

    function group(id, object, specs, after = () => { }) {
        const root = $(id);

        if (!root) return;

        root.replaceChildren();

        specs.forEach(([key, label, options]) => {

            control(
                root,
                label,
                object[key],
                value => {
                    checkpoint();
                    object[key] = value;
                    after(key, value);
                },
                options || {}
            );
        });
    }

    // Form design settings

    function design() {
        group(
            'designControls',
            cfg.design_config,
            [
                ['title', 'Form Title'],
                ['buttonText', 'Button Text'],

                ['color', 'Button / Primary Color', {
                    type: 'color'
                }],

                ['background', 'Background Color', {
                    type: 'color'
                }],

                ['textColor', 'Text Color', {
                    type: 'color'
                }],

                ['borderColor', 'Border Color', {
                    type: 'color'
                }],

                ['radius', 'Border Radius', {
                    type: 'number',
                    min: 0,
                    max: 40
                }],

                ['height', 'Input Height', {
                    type: 'number',
                    min: 24,
                    max: 100
                }],

                ['gap', 'Field Spacing', {
                    type: 'number',
                    min: 0,
                    max: 50
                }],

                ['padding', 'Form Padding', {
                    type: 'number',
                    min: 0,
                    max: 50
                }],

                ['fontSize', 'Font Size', {
                    type: 'number',
                    min: 10,
                    max: 30
                }],

                ['fontFamily', 'Font Family', {
                    options: [
                        'Arial',
                        'Verdana',
                        'Georgia',
                        'Tahoma',
                        'sans-serif'
                    ]
                }],

                ['desktop', 'Desktop Columns', {
                    type: 'number',
                    min: 1,
                    max: 4
                }],

                ['tablet', 'Tablet Columns', {
                    type: 'number',
                    min: 1,
                    max: 4
                }],

                ['mobile', 'Mobile Columns', {
                    type: 'number',
                    min: 1,
                    max: 2
                }]
            ],
            preview
        );
    }

    // Basic AI configuration

    function ai() {
        group('aiControls', cfg.ai_config, [
            ['name', 'AI Configuration Name / Hint *'],
            ['provider', 'AI Provider'],
            ['base_url', 'API Base URL', { type: 'url' }],
            ['model', 'Model ID']
        ]);
    }

    // System prompt

    function prompts() {
        const root = $('promptControls');

        if (!root) return;

        root.replaceChildren();

        const input = control(
            root,
            'System Prompt',
            cfg.system_prompt,
            value => {
                checkpoint();
                cfg.system_prompt = value;
            },
            {
                type: 'textarea',
                rows: 16
            }
        );

        input.id = 'systemPromptInput';

        input.placeholder =
            'Enter instructions for your AI astrologer...';
    }

    // Dynamic prompt variables

    function variables() {
        const root = $('variables');

        if (!root) return;

        root.replaceChildren();

        [
            'form_data',
            'calculated_data',
            'selected_topic',
            'current_date',
            'language'
        ].forEach(key => {

            const variable = '{{' + key + '}}';

            root.append(
                btn(variable, () => {

                    const input = $('systemPromptInput');

                    if (!input) return;

                    checkpoint();

                    const start = input.selectionStart;
                    const end = input.selectionEnd;

                    input.setRangeText(
                        variable,
                        start,
                        end,
                        'end'
                    );

                    cfg.system_prompt = input.value;

                    input.focus();
                })
            );
        });
    }

    // Prediction topics

    function addTopic() {
        const input = $('topicInput');

        if (!input) return;

        const value = input.value.trim();

        if (!value) return;

        if (
            cfg.topics_config.some(topic =>
                topic.toLowerCase() === value.toLowerCase()
            )
        ) {
            dialog(
                'Duplicate Topic',
                'This topic is already added.'
            );

            return;
        }

        change(() => {
            cfg.topics_config.push(value);
        });

        input.value = '';
        input.focus();
    }

    if ($('addTopic')) {
        $('addTopic').onclick = addTopic;
    }

    if ($('topicInput')) {
        $('topicInput').onkeydown = event => {
            if (event.key === 'Enter') {
                event.preventDefault();
                addTopic();
            }
        };
    }

    function topics() {
        const root = $('topics');

        if (!root) return;

        root.replaceChildren();

        cfg.topics_config.forEach((topic, index) => {

            const row = el(
                'div',
                'flex items-center gap-2 border rounded-xl p-3'
            );

            const title = el(
                'strong',
                'flex-1 text-sm',
                topic
            );

            const up = btn('↑', () => {
                change(() => {
                    move(
                        cfg.topics_config,
                        index,
                        index - 1
                    );
                });
            });

            up.disabled = index === 0;

            const down = btn('↓', () => {
                change(() => {
                    move(
                        cfg.topics_config,
                        index,
                        index + 1
                    );
                });
            });

            down.disabled =
                index === cfg.topics_config.length - 1;

            const remove = btn('×', () => {
                change(() => {
                    cfg.topics_config.splice(index, 1);
                });
            });

            row.append(title, up, down, remove);
            root.append(row);
        });

        if (!cfg.topics_config.length) {
            root.append(
                el(
                    'p',
                    'text-sm text-stone-500',
                    'Add your prediction topics.'
                )
            );
        }
    }

    // Languages

    function languages() {
        return Array.from(
            form.querySelectorAll(
                '[name="languages[]"]:checked'
            ),
            input => input.value
        );
    }

    function setLanguages(values) {
        form.querySelectorAll('[name="languages[]"]')
            .forEach(input => {
                input.checked = values.includes(input.value);
            });

        touch();
    }

    if ($('allLang')) {
        $('allLang').onclick = () => {

            const values = Array.from(
                form.querySelectorAll('[name="languages[]"]'),
                input => input.value
            );

            setLanguages(values);
        };
    }

    if ($('clearLang')) {
        $('clearLang').onclick = () => setLanguages([]);
    }

    // Automatic slug

    if (form.elements.slug) {
        form.elements.slug.oninput = () => {
            manualSlug = true;
        };
    }

    if (form.elements.name) {
        form.elements.name.oninput = () => {

            if (!manualSlug && form.elements.slug) {
                form.elements.slug.value =
                    slugify(form.elements.name.value);
            }

            preview();
        };
    }

    form.addEventListener('input', touch);

    // Image upload

    function image() {
        const input = $('mainImage');
        const imagePreview = $('imagePreview');

        if (!input || !imagePreview) return;

        const file = input.files[0];

        if (imageURL) {
            URL.revokeObjectURL(imageURL);
            imageURL = '';
        }

        imagePreview.hidden = true;
        imagePreview.removeAttribute('src');

        if (!file) return;

        const allowed = [
            'image/png',
            'image/jpeg',
            'image/webp'
        ];

        if (
            !allowed.includes(file.type) ||
            file.size > 3 * 1024 * 1024
        ) {
            input.value = '';

            dialog(
                'Invalid Image',
                'Choose PNG, JPG or WEBP under 3 MB.'
            );

            return;
        }

        imageURL = URL.createObjectURL(file);

        imagePreview.src = imageURL;
        imagePreview.hidden = false;

        touch();
    }

    // Browsers may scroll the (overflow hidden) body when a file input
    // is focused, which leaves a blank gap. Always reset it.
    function resetPageScroll() {
        [document.documentElement, document.body].forEach(node => {
            node.scrollTop = 0;
            node.scrollLeft = 0;
        });
        window.scrollTo(0, 0);
    }

    if ($('mainImage')) {
        $('mainImage').addEventListener('focus', resetPageScroll);
        $('mainImage').addEventListener('click', () => {
            requestAnimationFrame(resetPageScroll);
        });
        $('mainImage').onchange = () => {
            image();
            resetPageScroll();
            requestAnimationFrame(resetPageScroll);
        };
    }
    window.addEventListener('scroll', resetPageScroll);

    if ($('removeImage')) {
        $('removeImage').onclick = () => {

            if (!confirm('Remove selected image?')) return;

            $('mainImage').value = '';

            image();
            touch();
        };
    }

    if ($('imageZone')) {

        $('imageZone').ondragover = event => {
            event.preventDefault();
        };

        $('imageZone').ondrop = event => {

            event.preventDefault();

            if (event.dataTransfer.files.length) {

                const transfer = new DataTransfer();

                transfer.items.add(
                    event.dataTransfer.files[0]
                );

                $('mainImage').files = transfer.files;

                image();
            }
        };
    }

    // Pricing

    function syncPricing() {
        const free = $('isFree').checked;
        const mrp = form.elements.mrp;
        const actual = form.elements.actual_price;

        if (free) {
            actual.value = '0';
            mrp.value = '';
        }

        actual.disabled = free;
        mrp.disabled = free;

        const hint = $('priceHint');
        const a = Number(actual.value);
        const m = Number(mrp.value);

        if (free) {
            hint.textContent = 'This domain is free. MRP and price are not used.';
        } else if (mrp.value !== '' && actual.value !== '' && m > a && a > 0) {
            const off = Math.round((1 - a / m) * 100);
            hint.textContent = 'Customers see ₹' + a + ' instead of ₹' + m + ' (' + off + '% off).';
        } else {
            hint.textContent = 'Actual price is required. Type 0 or tick "Free" for a free domain. MRP is optional and is shown as the struck-through price.';
        }
    }

    function readPricing() {
        if ($('isFree').checked) {
            return { free: true, mrp: '', actual: '0.00' };
        }

        const actualRaw = form.elements.actual_price.value.trim();
        const mrpRaw = form.elements.mrp.value.trim();
        const pattern = /^\d{1,8}(\.\d{1,2})?$/;

        if (actualRaw === '') {
            throw Error('Enter the actual price. Type 0 or tick Free for a free domain.');
        }

        if (!pattern.test(actualRaw)) {
            throw Error('Enter a valid actual price (maximum 2 decimals).');
        }

        const actual = Number(actualRaw);

        if (actual === 0) {
            return { free: true, mrp: '', actual: '0.00' };
        }

        if (mrpRaw !== '') {
            if (!pattern.test(mrpRaw)) {
                throw Error('Enter a valid MRP (maximum 2 decimals).');
            }

            if (Number(mrpRaw) < actual) {
                throw Error('MRP cannot be less than the actual price.');
            }
        }

        return {
            free: false,
            mrp: mrpRaw === '' ? '' : Number(mrpRaw).toFixed(2),
            actual: actual.toFixed(2)
        };
    }

    $('isFree').addEventListener('change', syncPricing);
    form.elements.mrp.addEventListener('input', syncPricing);
    form.elements.actual_price.addEventListener('input', syncPricing);

    // Typing 0 (after leaving the field) switches the domain to Free.
    form.elements.actual_price.addEventListener('change', () => {
        const value = form.elements.actual_price.value.trim();

        if (value !== '' && Number(value) === 0) {
            $('isFree').checked = true;
        }

        syncPricing();
    });

    // Schedule + duration
    // Years use the existing months column; preserve legacy mixed durations.
    let legacyDuration = null;
    function applyDuration() {
        const unlimited = $('durationUnlimited').checked;
        const unit = $('durationUnit').value;
        const input = $('durationValue');
        input.max = unit === 'years' ? 83 : unit === 'months' ? 999 : 9999;
        input.disabled = unlimited || unit === 'mixed';
        $('durationUnit').disabled = unlimited;
        $('durationRow').style.opacity = unlimited ? '0.5' : '1';
        const v = Number(input.value);
        form.elements.customer_duration.value = unlimited || unit === 'mixed' ? 0 : v;
        form.elements.customer_duration_unit.value = unlimited ? 'unlimited' : unit;
        form.elements.duration_months.value = unlimited ? 0 : unit === 'mixed' ? legacyDuration.m : unit === 'years' ? v * 12 : unit === 'months' ? v : 0;
        form.elements.duration_days.value = unlimited ? 0 : unit === 'mixed' ? legacyDuration.d : unit === 'days' ? v : 0;
    }

    function loadDuration() {
        const m = Number(form.elements.duration_months.value) || 0;
        const d = Number(form.elements.duration_days.value) || 0;
        legacyDuration = {m, d};
        $('durationUnlimited').checked = !m && !d;
        $('durationUnit').value = m && d ? 'mixed' : m && m % 12 === 0 ? 'years' : m ? 'months' : 'days';
        $('durationValue').value = m && d ? m : m && m % 12 === 0 ? m / 12 : m || d || 1;
        const savedUnit = form.elements.customer_duration_unit.value;
        const savedCount = Number(form.elements.customer_duration.value);
        if (['days','months','years'].includes(savedUnit) && savedCount > 0) {
            $('durationUnlimited').checked = false;
            $('durationUnit').value = savedUnit;
            $('durationValue').value = savedCount;
        }
    }

    function syncSchedule() {
        const status = form.elements.publish_status.value;
        const box = $('scheduleBox');
        if (box) box.hidden = status !== 'scheduled';

        applyDuration();

        const m = Number(form.elements.duration_months.value) || 0;
        const d = Number(form.elements.duration_days.value) || 0;
        const parts = [];
        if (m) parts.push($('durationUnit').value === 'years' ? (m / 12) + (m === 12 ? ' year' : ' years') : m + (m === 1 ? ' month' : ' months'));
        if (d) parts.push(d + (d === 1 ? ' day' : ' days'));

        $('durationHint').textContent = parts.length
            ? 'Customer access: ' + parts.join(' ') + '.'
            : 'No time limit.';
    }

    function readExtras() {
        applyDuration();
        const unit = $('durationUnit').value;
        const count = Number($('durationValue').value);
        if (!$('durationUnlimited').checked && unit !== 'mixed' && (!Number.isInteger(count) || count < 1 || count > Number($('durationValue').max))) {
            throw new Error('Enter a valid positive duration count.');
        }
        const months = form.elements.duration_months.value.trim() || '0';
        const days = form.elements.duration_days.value.trim() || '0';

        if (!/^\d{1,3}$/.test(months) || !/^\d{1,4}$/.test(days)) {
            throw Error('Enter valid duration months and days (whole numbers).');
        }

        if (form.elements.terms_conditions.value.length > 20000) {
            throw Error('Terms & Conditions is too long.');
        }

        if (form.elements.publish_status.value === 'scheduled') {
            const from = form.elements.publish_from.value;
            const to = form.elements.publish_to.value;

            if (!from || !to) {
                throw Error('Select Publish From and Publish To date and time.');
            }

            if (new Date(to) <= new Date(from)) {
                throw Error('Publish To must be after Publish From.');
            }
        }
    }

    form.elements.publish_status.addEventListener('change', syncSchedule);
    $('durationUnlimited').addEventListener('change', syncSchedule);
    $('durationValue').addEventListener('input', syncSchedule);
    $('durationUnit').addEventListener('change', syncSchedule);

    // Additional images

    const MAX_EXTRA = 5;
    let extraFiles = [];
    let extraURLs = [];

    function renderExtra() {
        const root = $('extraPreview');

        if (!root) return;

        extraURLs.forEach(url => URL.revokeObjectURL(url));
        extraURLs = [];

        root.replaceChildren();

        extraFiles.forEach((file, index) => {
            const url = URL.createObjectURL(file);
            extraURLs.push(url);

            const card = el('div', 'relative');
            const img = el('img', 'w-full h-24 object-cover rounded-lg border border-stone-200');

            img.src = url;
            img.alt = 'Additional image ' + (index + 1);

            const remove = el(
                'button',
                'absolute top-1 right-1 w-6 h-6 rounded-full bg-white/95 border border-stone-300 text-xs font-bold leading-none',
                '×'
            );

            remove.type = 'button';
            remove.setAttribute('aria-label', 'Remove image ' + (index + 1));

            remove.onclick = () => {
                extraFiles.splice(index, 1);
                renderExtra();
                touch();
            };

            card.append(img, remove);
            root.append(card);
        });

        $('extraCount').textContent =
            extraFiles.length + ' / ' + MAX_EXTRA + ' images';
    }

    function addExtra(list) {
        const allowed = ['image/png', 'image/jpeg', 'image/webp'];
        const problems = [];

        Array.from(list).forEach(file => {
            if (!allowed.includes(file.type)) {
                problems.push(file.name + ': only PNG, JPG or WEBP.');
                return;
            }

            if (file.size > 3 * 1024 * 1024) {
                problems.push(file.name + ': larger than 3 MB.');
                return;
            }

            if (extraFiles.some(item =>
                item.name === file.name &&
                item.size === file.size &&
                item.lastModified === file.lastModified
            )) {
                return;
            }

            if (extraFiles.length >= MAX_EXTRA) {
                problems.push(file.name + ': maximum ' + MAX_EXTRA + ' images allowed.');
                return;
            }

            extraFiles.push(file);
        });

        renderExtra();
        touch();

        if (problems.length) {
            dialog('Additional Images', problems.join('\n'));
        }
    }

    if ($('extraImages')) {
        $('extraImages').addEventListener('focus', resetPageScroll);

        $('extraImages').onchange = () => {
            addExtra($('extraImages').files);
            $('extraImages').value = '';
            resetPageScroll();
            requestAnimationFrame(resetPageScroll);
        };
    }

    if ($('extraZone')) {
        $('extraZone').ondragover = event => event.preventDefault();

        $('extraZone').ondrop = event => {
            event.preventDefault();

            if (event.dataTransfer.files.length) {
                addExtra(event.dataTransfer.files);
            }
        };
    }

    // Dialog

    function dialog(title, message) {
        if (
            !$('adDialog') ||
            !$('dialogTitle') ||
            !$('dialogMessage')
        ) {
            alert(title + '\n\n' + message);
            return;
        }

        $('dialogTitle').textContent = title;
        $('dialogMessage').textContent = message;

        if (!$('adDialog').open) {
            $('adDialog').showModal();
        }
    }

    if ($('dialogClose')) {
        $('dialogClose').onclick = () => {
            $('adDialog').close();
        };
    }

    // Export JSON

    if ($('exportConfig')) {
        $('exportConfig').onclick = () => {

            const general = {
                languages: languages()
            };

            [
                'name',
                'slug',
                'short_description',
                'meta_title',
                'meta_description',
                'meta_keywords',
                'description',
                'status',
                'publish_status',
                'mrp',
                'actual_price',
                'duration_months',
                'duration_days',
                'customer_duration',
                'customer_duration_unit',
                'terms_conditions',
                'publish_from',
                'publish_to'
            ].forEach(key => {
                general[key] =
                    form.elements[key]?.value || '';
            });

            general.is_free = $('isFree').checked ? 1 : 0;

            const data = {
                version: 2,
                general,
                ...cfg
            };

            const blob = new Blob(
                [JSON.stringify(data, null, 2)],
                { type: 'application/json' }
            );

            const url = URL.createObjectURL(blob);
            const link = el('a');

            link.href = url;

            link.download =
                (general.slug || 'astro-domain') + '.json';

            document.body.append(link);
            link.click();
            link.remove();

            setTimeout(() => {
                URL.revokeObjectURL(url);
            }, 1000);
        };
    }

    // Import JSON
    // Supports old and new configuration structures.

    if ($('importConfig')) {
        $('importConfig').onchange = async event => {

            try {
                const file = event.target.files[0];

                if (!file) return;

                if (file.size > 1024 * 1024) {
                    throw Error('JSON file must be under 1 MB.');
                }

                const data = JSON.parse(await file.text());

                if (
                    !Array.isArray(data.form_config) ||
                    !Array.isArray(data.topics_config)
                ) {
                    throw Error('Invalid Astro Domain JSON.');
                }

                if (
                    data.form_config.length > 200 ||
                    data.topics_config.length > 100
                ) {
                    throw Error('Configuration is too large.');
                }

                const next = structuredClone(defaults);

                next.form_config = data.form_config.map(field => {

                    if (!field || !Object.hasOwn(types, field.type)) {
                        throw Error('Unsupported field type.');
                    }

                    return {
                        ...field,

                        id: uid(),

                        label: String(
                            field.label || types[field.type]
                        ),

                        options: Array.isArray(field.options)
                            ? field.options.map(String)
                            : []
                    };
                });

                if (data.design_config) {
                    Object.keys(next.design_config)
                        .forEach(key => {
                            if (
                                Object.hasOwn(
                                    data.design_config,
                                    key
                                )
                            ) {
                                next.design_config[key] =
                                    data.design_config[key];
                            }
                        });
                }

                if (data.ai_config) {
                    next.ai_config = {
                        name: String(data.ai_config.name ?? '').trim(),
                        provider: String(data.ai_config.provider ?? '').trim(),
                        base_url: String(data.ai_config.base_url ?? '').trim(),
                        model: String(data.ai_config.model ?? '').trim()
                    };
                }

                next.topics_config = [
                    ...new Set(
                        data.topics_config
                            .map(topic =>
                                typeof topic === 'string'
                                    ? topic
                                    : topic?.title || ''
                            )
                            .map(topic => topic.trim())
                            .filter(Boolean)
                    )
                ];

                next.system_prompt = String(
                    data.system_prompt ||
                    data.prompt_config?.system_prompt ||
                    ''
                );

                next.report_time_config = normalizeReportTimes(data.report_time_config);
        next.interconnect_config = normalizeInterconnect(data.interconnect_config ?? cfg.interconnect_config);

                checkpoint();
                cfg = next;

                fields().forEach(field => {

                    if (
                        !field.key ||
                        !/^[a-zA-Z][a-zA-Z0-9_]*$/.test(field.key) ||
                        fields().filter(f => f.key === field.key).length > 1
                    ) {
                        field.key = fieldKey(
                            field.label,
                            field.type,
                            field.id
                        );
                    }
                });

                const general = data.general || {};

                [
                    'name',
                    'slug',
                    'short_description',
                'meta_title',
                'meta_description',
                'meta_keywords',
                    'description',
                    'status',
                    'publish_status',
                    'mrp',
                    'actual_price',
                    'duration_months',
                    'duration_days',
                'customer_duration',
                'customer_duration_unit',
                    'terms_conditions',
                    'publish_from',
                    'publish_to'
                ].forEach(key => {
                    if (
                        form.elements[key] &&
                        general[key] !== undefined
                    ) {
                        form.elements[key].value = general[key];
                    }
                });

                if (general.is_free !== undefined) {
                    $('isFree').checked = Boolean(Number(general.is_free));
                }

                syncPricing();
                loadDuration();
                syncSchedule();

                const importedLanguages =
                    general.languages ||
                    data.languages ||
                    data.prompt_config?.languages ||
                    [general.language || 'ta'];

                setLanguages(
                    Array.isArray(importedLanguages)
                        ? importedLanguages
                        : ['ta']
                );

                manualSlug = Boolean(
                    form.elements.slug?.value
                );

                selected = null;

                renderAll();

                dialog(
                    'Import Successful',
                    'Astro Domain configuration imported. Enter your API key and save.'
                );

            } catch (error) {

                dialog('Import Failed', error.message);

            } finally {

                event.target.value = '';
            }
        };
    }

    // Save Astro Domain

    form.onsubmit = async event => {

        event.preventDefault();

        if (saved) return;

        const name = form.elements.name?.value.trim() || '';
        const slug = form.elements.slug?.value.trim() || '';

        if (!name) {
            tab('general');
            dialog('Validation', 'Enter the domain name.');
            return;
        }

        if (!/^[a-z0-9]+(?:-[a-z0-9]+)*$/.test(slug)) {
            tab('general');
            dialog('Validation', 'Enter a valid domain slug.');
            return;
        }

        if (!languages().length) {
            tab('general');
            dialog('Validation', 'Select at least one language.');
            return;
        }

        if (!fields().length) {
            tab('form');
            dialog('Validation', 'Add at least one form field.');
            return;
        }

        if (!cfg.topics_config.length) {
            tab('topics');
            dialog('Validation', 'Add at least one topic.');
            return;
        }

        if (!cfg.system_prompt.trim()) {
            dialog('Validation', 'Enter the system prompt.');
            return;
        }

        let price;

        try {
            price = readPricing();
        } catch (error) {
            tab('general');
            dialog('Validation', error.message);
            return;
        }

        try {
            readExtras();
        } catch (error) {
            tab('general');
            dialog('Validation', error.message);
            return;
        }

        const keys = fields().map(field => field.key);

        if (
            keys.some(key =>
                !/^[a-zA-Z][a-zA-Z0-9_]*$/.test(key)
            ) ||
            new Set(keys).size !== keys.length
        ) {
            dialog('Validation', 'Invalid or duplicate field names.');
            return;
        }

        if (!cfg.ai_config.name?.trim() || cfg.ai_config.name.trim().length > 150) { tab('ai'); dialog('Validation','Enter an AI configuration name (maximum 150 characters).'); return; }
        const published =
            ['published', 'scheduled'].includes(form.elements.publish_status?.value);

        if (
            published &&
            (
                !cfg.ai_config.base_url.trim() ||
                !cfg.ai_config.model.trim()
            )
        ) {
            dialog(
                'Validation',
                'Enter the API URL and model before publishing.'
            );

            return;
        }

        const data = new FormData(form);

        // Remove old database configuration fields.

        [
            'language',
            'sort_order',
            'prompt_config',
            'mapping_config',
            'workflow_config',
            'report_config',
            'pdf_config',
            'languages[]'
        ].forEach(key => data.delete(key));

        // Remove any named preview controls.

        Array.from(data.keys()).forEach(key => {
            if (
                key.startsWith('preview_') ||
                key.startsWith('ampm_')
            ) {
                data.delete(key);
            }
        });

        // New simplified database fields.

        data.set(
            'languages',
            JSON.stringify(languages())
        );

        data.set(
            'form_config',
            JSON.stringify(cfg.form_config)
        );

        data.set(
            'design_config',
            JSON.stringify(cfg.design_config)
        );

        data.set(
            'ai_config',
            JSON.stringify(cfg.ai_config)
        );

        data.set(
            'topics_config',
            JSON.stringify(cfg.topics_config)
        );

        data.set(
            'system_prompt',
            cfg.system_prompt
        );

        data.set('interconnect_config', JSON.stringify(cfg.interconnect_config));
        data.set('report_time_config', JSON.stringify(normalizeReportTimes(cfg.report_time_config)));

        // Pricing (disabled inputs are not sent by FormData).

        data.set('is_free', price.free ? '1' : '0');
        data.set('mrp', price.mrp);
        data.set('actual_price', price.actual);

        // Additional images are managed in JavaScript.

        data.delete('additional_images[]');

        extraFiles.forEach(file => {
            data.append('additional_images[]', file, file.name);
        });

        const button = $('saveBtn');

        if (button) button.disabled = true;

        if ($('saveStatus')) {
            $('saveStatus').textContent = 'Saving...';
        }

        try {

            const response = await fetch(
                SAVE_ENDPOINT,
                {
                    method: 'POST',
                    body: data,
                    credentials: 'same-origin'
                }
            );

            const raw = await response.text();

            let result;

            try {
                result = JSON.parse(raw);
            } catch {
                throw Error(
                    'Server returned HTTP ' + response.status +
                    ' (not JSON) from ' + SAVE_ENDPOINT
                );
            }

            if (!response.ok || !result.success) {
                throw Error(
                    result.message || 'Unable to save Astro Domain.'
                );
            }

            dirty = false;
            saved = true;

            if (form.elements.ai_api_key) {
                form.elements.ai_api_key.value = '';
            }

            if ($('saveStatus')) {
                $('saveStatus').textContent =
                    'Saved #' + result.id;
            }

            dialog(
                'Success',
                result.message || 'Astro Domain saved successfully.'
            );

        } catch (error) {

            if ($('saveStatus')) {
                $('saveStatus').textContent = '';
            }

            dialog('Save Failed', error.message);

        } finally {

            if (button) button.disabled = saved;
        }
    };

    // Undo / Redo

    if ($('undo')) {
        $('undo').onclick = () => restore(history, future);
    }

    if ($('redo')) {
        $('redo').onclick = () => restore(future, history);
    }

    // Responsive preview

    if ($('devices')) {
        $('devices').onclick = event => {

            const button = event.target.closest('[data-device]');

            if (!button) return;

            device = button.dataset.device;

            $('devices')
                .querySelectorAll('[data-device]')
                .forEach(item => {
                    item.classList.toggle(
                        'active',
                        item.dataset.device === device
                    );
                });

            preview();
        };
    }

    // Unsaved changes warning

    window.addEventListener('beforeunload', event => {

        if (dirty) {
            event.preventDefault();
            event.returnValue = '';
        }
    });

    // Mobile sidebar

    $('openSidebarBtn')?.addEventListener('click', () => {

        $('sidebar')?.classList.remove('-translate-x-full');
        $('sidebarOverlay')?.classList.remove('hidden');
    });

    function closeSidebar() {

        $('sidebar')?.classList.add('-translate-x-full');
        $('sidebarOverlay')?.classList.add('hidden');
    }

    $('closeSidebarBtn')?.addEventListener(
        'click',
        closeSidebar
    );

    $('sidebarOverlay')?.addEventListener(
        'click',
        closeSidebar
    );

    // Admin dropdown

    $('adminDropdownBtn')?.addEventListener('click', () => {

        $('adminDropdownMenu')?.classList.toggle('hidden');
    });

    // Render everything


    // Form-only configuration: never imports AI settings.
    function premiumControls() {
        const host = $('designControls');
        if (!host) return;
        const d = cfg.design_config;
        control(host, 'Form layout', d.wizard ? 'wizard' : 'normal', v => { checkpoint(); d.wizard = v === 'wizard'; preview(); }, {options:['normal','wizard']});
        control(host, 'Preview language', d.previewLanguage || 'en', v => { checkpoint(); d.previewLanguage = v; preview(); }, {options:['en','ta','hi','te','ml','kn']});
        const panel = el('div', 'col-span-full space-y-2 border rounded-xl p-3');
        panel.append(el('h3','font-bold text-sm','Form JSON Editor'), el('p','text-xs text-stone-600','Design only. Existing fields and calculation inputs are preserved.'));
        const editor = el('textarea','ad-input font-mono text-xs');
        editor.rows = 12; editor.spellcheck = false;
        editor.setAttribute('aria-label','Form design JSON');
        const status = el('p','text-xs'); status.setAttribute('role','status');
        const actions = el('div','flex flex-wrap gap-2');
        const limits = {radius:[0,40],height:[24,100],gap:[0,50],padding:[0,50],fontSize:[10,30],desktop:[1,4],tablet:[1,4],mobile:[1,2],choiceColumns:[1,6],choiceTabletColumns:[1,6],choiceMobileColumns:[1,4],choiceGap:[0,30],choiceRadius:[0,40],choiceIconSize:[20,64],choiceMinHeight:[44,160]};
        const colors = ['color','background','textColor','borderColor'];
        const fonts = ['Arial','Verdana','Georgia','Tahoma','sans-serif'];
        const object = x => x !== null && typeof x === 'object' && !Array.isArray(x);
        function parse() {
            if (editor.value.length > 20000) throw Error('JSON is too large.');
            const root = JSON.parse(editor.value);
            if (!object(root)) throw Error('Expected a JSON object.');
            const wrapped = Object.hasOwn(root,'design_config');
            if (wrapped && Object.keys(root).length !== 1) throw Error('Only design_config is accepted.');
            const data = wrapped ? root.design_config : root;
            if (!object(data)) throw Error('Invalid design configuration.');
            const next = {...d};
            for (const [k,v] of Object.entries(data)) {
                if (!Object.hasOwn(defaults.design_config,k)) throw Error('Unsupported property: '+k);
                let valid = false;
                if (["inputBackground", "inputTextColor", "labelColor", "buttonBackground", "buttonTextColor", "focusColor", "headingColor", "placeholderColor", "inputPadding", "labelSize", "labelWeight", "buttonRadius", "buttonHeight", "buttonFontSize", "headingSize", "borderWidth", "textareaHeight", "focusWidth", "controlSize", "buttonAlign", "formShadow", "formAnimation"].includes(k)) { const ranges={"inputPadding": [0, 30], "labelSize": [10, 30], "labelWeight": [100, 900], "buttonRadius": [0, 50], "buttonHeight": [32, 100], "buttonFontSize": [10, 30], "headingSize": [14, 48], "borderWidth": [0, 4], "textareaHeight": [40, 300], "focusWidth": [0, 6], "controlSize": [12, 32]}; const choices={buttonAlign:['left','center','right','stretch'],formShadow:['none','soft','strong'],formAnimation:['none','fade','rise']}; valid=v===null || (["inputBackground", "inputTextColor", "labelColor", "buttonBackground", "buttonTextColor", "focusColor", "headingColor", "placeholderColor"].includes(k)?typeof v==='string'&&/^#[0-9a-f]{6}$/i.test(v):Object.hasOwn(ranges,k)?Number.isInteger(v)&&v>=ranges[k][0]&&v<=ranges[k][1]:choices[k].includes(v)); }
                else if (colors.includes(k)) valid = typeof v === 'string' && /^#[0-9a-f]{6}$/i.test(v);
                else if (Object.hasOwn(limits,k)) valid = Number.isInteger(v) && v >= limits[k][0] && v <= limits[k][1];
                else if (k === 'title' || k === 'buttonText') valid = typeof v === 'string' && Array.from(v).length <= 200 && !/[<>\x00-\x1f\x7f]/.test(v);
                else if (k === 'fontFamily') valid = fonts.includes(v);
                else if (k === 'choiceStyle') valid = ['inherit','card','radio'].includes(v);
                else if (k === 'iconCards') valid = v === null || typeof v === 'boolean';
                else if (k === 'wizard') valid = typeof v === 'boolean';
                else if (k === 'previewLanguage') valid = ['en','ta','hi','te','ml','kn'].includes(v);
                if (!valid) throw Error('Invalid value: '+k);
                next[k] = v;
            }
            return next;
        }
        const load = () => { editor.value = JSON.stringify({design_config:cfg.design_config},null,2); };
        const say = (message,ok) => {status.textContent=message;status.className='text-xs '+(ok?'text-green-700':'text-red-700');};
        load();
        editor.addEventListener('input',()=>{try{parse();say('JSON valid locally. Preview or Apply for server validation.',true);}catch(e){say(e.message,false);}});
        editor.addEventListener('keydown',e=>{if(e.key==='Tab'&&!e.shiftKey){e.preventDefault();editor.setRangeText('  ',editor.selectionStart,editor.selectionEnd,'end');editor.dispatchEvent(new Event('input'));}});
        let checking = false;
        async function runDesign(action) {
            if (checking) return;
            checking = true;
            const buttons = Array.from(actions.querySelectorAll('button'));
            buttons.forEach(b => b.disabled = true);
            try {
                const raw = editor.value;
                if (raw.length > 20000) throw Error('JSON is too large.');
                const data = new FormData();
                data.append('csrf', form.elements.csrf.value);
                data.append('action', 'validate_form_design');
                data.append('design_config', raw);
                const response = await fetch(SAVE_ENDPOINT, {method:'POST',body:data,credentials:'same-origin',headers:{Accept:'application/json'}});
                const result = await response.json();
                if (result.security_logout || response.status === 401) { window.location.reload(); return; }
                if (!response.ok || !result.success) throw Error(result.message || 'Design validation failed.');
                if (editor.value !== raw) throw Error('JSON changed during validation. Please try again.');
                const next = parse();
                if (action === 'preview') {
                    const previous = cfg.design_config;
                    try { cfg.design_config = next; preview(); }
                    finally { cfg.design_config = previous; }
                    say('Preview only. Apply or Save to keep this design.',true);
                } else {
                    checkpoint(); cfg.design_config = next; renderAll();
                    const status = $('adDesignImportStatus');
                    if (status) { status.textContent='Design applied.'; status.className='text-xs text-green-700'; }
                    if (action === 'save') form.requestSubmit($('saveBtn'));
                }
            } catch(e) { say(e.message,false); }
            finally { checking = false; buttons.forEach(b => b.disabled = false); }
        }
        actions.append(btn('Preview',()=>runDesign('preview')),btn('Apply',()=>runDesign('apply')),btn('Save Changes',()=>runDesign('save')));

        status.id='adDesignImportStatus';
        panel.append(editor,actions,status);
        const jsonHost = $('formJsonEditor') || host;
        if (jsonHost !== host) jsonHost.replaceChildren();
        jsonHost.append(panel);
    }
    function premiumField(card, field) {
        const box=el('div','grid gap-2 mt-3'); card.append(box);
        control(box,'Progress after this step (%)',field.progress ?? '',v=>{checkpoint();field.progress=v;preview();},{type:'number',min:0,max:100});
        control(box,'Icon cards',!!field.iconCards,v=>{checkpoint();field.iconCards=v;preview();},{type:'checkbox'});
        control(box,'Allow approximate time',!!field.approximate,v=>{checkpoint();field.approximate=v;preview();},{type:'checkbox'});
        control(box,'Translations JSON (language → label, placeholder, options)',JSON.stringify(field.translations||{}),v=>{try{const x=JSON.parse(v);if(!x||Array.isArray(x)||typeof x!=='object')return;checkpoint();field.translations=x;preview();}catch{}},{type:'textarea'});
    }
    function premiumPreview(root,d) {
        const lang=d.previewLanguage||'en'; const list=fields().filter(f=>!f.disabled && !['button','divider','heading','description'].includes(f.type));
        let index=0; const values=Object.create(null);
        const periods=['00:00–05:59','06:00–11:59','12:00–13:59','14:00–18:59','19:00–23:59','around 00:00'];
        const words=lang==='ta'?['அதிகாலை','காலை','நண்பகல்','மாலை','இரவு','நள்ளிரவு']:['Early morning','Morning','Noon','Evening','Night','Midnight'];
        const tr=(a,b)=>lang==='ta'?b:a;
        function draw(){root.replaceChildren(); const f=list[index];if(!f)return; const t=f.translations?.[lang]||{}; const pct=index===0?0:Math.max(0,Math.min(100,Number(list[index-1].progress ?? Math.round(index/list.length*100))));
            root.append(el('p','text-center font-bold mb-2',pct+'% '+tr('Completed','நிறைவடைந்தது')));const bar=el('progress','w-full');bar.max=100;bar.value=pct;root.append(bar,el('h2','text-2xl font-bold text-center my-6',String(t.label||f.label)));
            const area=el('div','grid gap-3');root.append(area);let valid=()=>!f.required||!!values[f.key];
            function cards(opts,labels,icons){const g=el('div','grid grid-cols-2 gap-3');area.append(g);if(d.choiceStyle==='radio' && f.type==='radio'){const n=device==='mobile'?d.choiceMobileColumns:device==='tablet'?d.choiceTabletColumns:d.choiceColumns;g.style.gridTemplateColumns=`repeat(${Number.isInteger(n)&&n>=1&&n<=6?n:3},minmax(0,1fr))`;g.style.gap=(d.choiceGap??8)+'px';opts.forEach((v,i)=>{const l=el('label','flex flex-col items-center justify-center gap-1 text-center');const r=el('input');r.type='radio';r.name='wizard_preview_'+f.id;r.value=v;r.checked=values[f.key]===v;r.disabled=!!f.disabled;r.style.cssText='appearance:auto;position:static;opacity:1;width:16px;height:16px';r.onchange=()=>{values[f.key]=v;};l.append(r);if(d.iconCards??f.iconCards){const ic=el('span');ic.style.width=ic.style.height=(d.choiceIconSize??28)+'px';ic.append(aaChoiceSvg(v));l.append(ic);}l.append(document.createTextNode(labels[i]||v));g.append(l);});return;}if(d.choiceStyle==='card' && f.type==='radio'){const n=device==='mobile'?d.choiceMobileColumns:device==='tablet'?d.choiceTabletColumns:d.choiceColumns;g.style.gridTemplateColumns=`repeat(${Number.isInteger(n)&&n>=1&&n<=6?n:2},minmax(0,1fr))`;g.style.gap=(Number.isInteger(d.choiceGap)&&d.choiceGap>=0&&d.choiceGap<=30?d.choiceGap:8)+'px';}opts.forEach((v,i)=>{const b=btn((icons[i]||'')+' '+(labels[i]||v),()=>{values[f.key]=v;draw();});b.className='border rounded-2xl p-5 text-center font-bold '+(values[f.key]===v?'bg-amber-100 border-amber-600':'bg-white');g.append(b);});}
            function input(type){const a=el('input','ad-input');a.type=type;a.placeholder=String(t.placeholder||f.placeholder||'');a.value=values[f.key]||'';a.oninput=()=>{values[f.key]=a.value;};area.append(a);}
            if(f.type==='radio'||f.type==='select'){const opts=f.options||[];cards(opts,t.options||opts,(d.iconCards ?? f.iconCards)?['♂','♀','✦','☀']:[]);}else if(f.type==='time'&&f.approximate){const check=el('input');check.type='checkbox';check.checked=periods.includes(values[f.key]);const label=el('label','text-sm font-bold');label.append(check,document.createTextNode(tr(' I do not know the exact time',' சரியான நேரம் தெரியவில்லை')));area.append(label);check.onchange=()=>{values[f.key]=check.checked?periods[0]:'';draw();};if(check.checked){cards(periods,words.map((w,i)=>w+' · '+periods[i]),['☾','☀','◉','◒','✦','◐']);area.append(el('p','text-sm text-amber-800',tr('Approximate time may limit the reading.','தோராயமான நேரம் பலன்களின் துல்லியத்தை பாதிக்கலாம்.')));}else input('time');}else input(['date','time','email','number','tel'].includes(f.type)?f.type:'text');
            const nav=el('div','flex justify-between gap-3 mt-6');root.append(nav);if(index>0)nav.append(btn(tr('Back','பின்'),()=>{index--;draw();}));const next=btn(index===list.length-1?tr('Finish preview','முன்னோட்டம் முடி'):tr('Next','அடுத்து'),()=>{if(!valid()){alert(tr('Required field','கட்டாய புலம்'));return;}if(index<list.length-1){index++;draw();}else{root.replaceChildren(el('h2','text-xl font-bold','100% · Preview complete'));}});next.className='rounded-full bg-amber-500 text-stone-900 px-8 py-3 font-bold';nav.append(next);
        } draw();
    }

    // ==========================================
    // REPORT TIME
    // ==========================================

    const REPORT_MAX = { min: 59, hrs: 72 };

    function normalizeReportTimes(value) {
        const out = [{ type: 'instant', text: '', is_default: false }];
        const seen = new Set();

        (Array.isArray(value) ? value : []).forEach(item => {
            if (!item) return;
            const text = typeof item.text === 'string' ? Array.from(item.text.trim()).slice(0, 250).join('') : '';
            if (item.type === 'instant') { out[0].text = text; out[0].is_default = item.is_default === true; return; }
            if (item.type !== 'delay') return;

            const unit = item.unit === 'hrs' ? 'hrs' : item.unit === 'min' ? 'min' : null;
            const v = Number(item.value);

            if (!unit || !Number.isInteger(v) || v < 1 || v > REPORT_MAX[unit]) return;

            const total = unit === 'hrs' ? v * 60 : v;
            if (seen.has(total) || out.length >= 21) return;

            seen.add(total);
            out.push({ type: 'delay', value: v, unit, text, is_default: item.is_default === true });
        });

        const chosen = out.findIndex(item => item.is_default);
        out.forEach((item, i) => item.is_default = i === Math.max(0, chosen));
        return out;
    }

    function reportTimes() {
        const root = $('reportTags');
        if (!root) return;

        root.replaceChildren();
        if (cfg.report_time_config.filter(item => item.is_default === true).length !== 1) cfg.report_time_config = normalizeReportTimes(cfg.report_time_config);

        cfg.report_time_config.forEach((item, index) => {
            const isInstant = item.type === 'instant';

            const tag = el(
                'span',
                'inline-flex items-center gap-2 rounded-full border px-3 py-1.5 text-sm font-semibold ' +
                (isInstant
                    ? 'bg-amber-100 border-amber-600 text-amber-900'
                    : 'bg-white border-stone-300 text-stone-800')
            );

            tag.append(document.createTextNode(
                isInstant ? 'Instant' : item.value + ' ' + (item.unit === 'hrs' ? 'Hrs' : 'Min')
            ));

            if (item.is_default) {
                tag.append(el('span', 'text-[10px] uppercase tracking-wide text-amber-800', 'Default'));
            }
            if (!isInstant) {
                const x = el('button', 'w-5 h-5 rounded-full text-xs font-bold hover:bg-red-100', '×');
                x.type = 'button';
                x.setAttribute('aria-label', 'Remove ' + item.value + ' ' + item.unit);
                x.onclick = () => change(() => {
                    cfg.report_time_config.splice(index, 1);
                    if (item.is_default) cfg.report_time_config[0].is_default = true;
                });
                tag.append(x);
            }

            const card = el('div', 'w-full border border-stone-200 rounded-xl p-3 bg-white');
            const head = el('div', 'flex items-center justify-between gap-2 flex-wrap');
            head.append(tag);
            const edit = btn('Edit text', () => { editor.hidden = !editor.hidden; if (!editor.hidden) input.focus(); });
            head.append(edit);
            const choice = el('label', 'flex items-center gap-2 text-sm mt-3 cursor-pointer');
            const radio = el('input');
            radio.type = 'radio';
            radio.name = 'report_default_ui';
            radio.checked = item.is_default === true;
            radio.onchange = () => change(() => cfg.report_time_config.forEach((option, i) => option.is_default = i === index));
            choice.append(radio, document.createTextNode('Set as default'));
            const preview = el('p', 'text-sm text-stone-600 mt-2 break-words', item.text || 'No description added');
            const editor = el('div', 'mt-3');
            editor.hidden = true;
            const input = el('textarea', 'ad-input');
            input.rows = 2;
            input.maxLength = 250;
            input.value = item.text || '';
            input.placeholder = 'Enter customer-facing description';
            input.setAttribute('aria-label', 'Delivery description');
            input.addEventListener('input', () => {
                if (!editor.dataset.changed) { checkpoint(); editor.dataset.changed = '1'; }
                item.text = input.value;
                preview.textContent = item.text || 'No description added';
                touch();
            });
            editor.append(input, btn('Done', () => { editor.hidden = true; }));
            card.append(head, preview, editor, choice);
            root.append(card);
        });
    }

    function addReportTime() {
        const input = $('reportValue');
        const unitSel = $('reportUnit');
        if (!input || !unitSel) return;

        const raw = input.value.trim();
        const unit = unitSel.value === 'hrs' ? 'hrs' : 'min';

        if (!/^\d{1,3}$/.test(raw) || Number(raw) < 1) {
            dialog('Report Time', 'Enter a whole number (1 or more). Text is not allowed.');
            return;
        }

        const value = Number(raw);

        if (value > REPORT_MAX[unit]) {
            dialog('Report Time', 'Maximum is ' + REPORT_MAX[unit] + ' ' + (unit === 'hrs' ? 'hours' : 'minutes') + '.');
            return;
        }

        const total = unit === 'hrs' ? value * 60 : value;

        const duplicate = cfg.report_time_config.some(item =>
            item.type === 'delay' &&
            (item.unit === 'hrs' ? item.value * 60 : item.value) === total
        );

        if (duplicate) {
            dialog('Report Time', 'This time is already added.');
            return;
        }

        if (cfg.report_time_config.length >= 21) {
            dialog('Report Time', 'Maximum 20 extra options are allowed.');
            return;
        }

        change(() => {
            cfg.report_time_config.push({ type: 'delay', value, unit, text: $('reportText')?.value.trim() || '', is_default: false });
        });

        input.value = '';
        if ($('reportText')) $('reportText').value = '';
        input.focus();
    }

    if ($('addReportTime')) $('addReportTime').onclick = addReportTime;

    if ($('reportValue')) {
        $('reportValue').addEventListener('keydown', event => {
            if (['e', 'E', '+', '-', '.', ','].includes(event.key)) {
                event.preventDefault();
                return;
            }
            if (event.key === 'Enter') {
                event.preventDefault();
                addReportTime();
            }
        });
    }

    function normalizeInterconnect(raw) {
        const v = raw && typeof raw === 'object' ? raw : {};
        return {heading: String(v.heading ?? '').slice(0,150), subheading: String(v.subheading ?? '').slice(0,500), domain_ids: [...new Set((Array.isArray(v.domain_ids)?v.domain_ids:[]).filter(id=>Number.isSafeInteger(id)&&id>0))].slice(0,100)};
    }
    function renderInterconnect() {
        const root = $('adInterconnect');
        if (!root) return;
        const v = cfg.interconnect_config;
        const choices = JSON.parse($('adInterconnectChoices').textContent);
        root.replaceChildren();
        for (const [key,label,max] of [['heading','Heading',150],['subheading','Subheading',500]]) {
            const input=control(root,label,v[key],value=>{checkpoint();v[key]=value;},{type:key==='subheading'?'textarea':'text'});
            input.maxLength=max;
        }
        const search=el('input','ad-input'); search.placeholder='Search Astro Domains'; search.type='search'; root.append(search);
        const count=el('p','text-sm font-semibold text-amber-800'); root.append(count);
        const list=el('div','grid sm:grid-cols-2 gap-2 max-h-96 overflow-auto'); root.append(list);
        const ordered=el('div','space-y-2 mt-4'); root.append(ordered);
        let dragging=null;
        function drawOrder(){
            ordered.replaceChildren(el('h3','font-semibold','Selected domains — display order'));
            v.domain_ids.forEach((id,index)=>{
                const row=el('div','flex flex-wrap items-center gap-2 border rounded-xl p-3 bg-white');
                const handle=el('span','cursor-move select-none','☰'); handle.draggable=true;
                handle.ondragstart=e=>{dragging=id;e.dataTransfer.setData('text/plain',String(id));e.dataTransfer.effectAllowed='move';};
                handle.ondragend=()=>{dragging=null;};
                row.ondragover=e=>{if(dragging!==null)e.preventDefault();};
                row.ondrop=e=>{e.preventDefault();const from=v.domain_ids.indexOf(dragging);dragging=null;if(from<0||from===index)return;checkpoint();move(v.domain_ids,from,index);draw();};
                const up=btn('↑',()=>{checkpoint();move(v.domain_ids,index,index-1);draw();});up.disabled=index===0;up.setAttribute('aria-label','Move up');
                const down=btn('↓',()=>{checkpoint();move(v.domain_ids,index,index+1);draw();});down.disabled=index===v.domain_ids.length-1;down.setAttribute('aria-label','Move down');
                row.append(handle,el('span','font-bold text-amber-800',String(index+1)),el('span','flex-1 min-w-0 break-words',String(choices.find(c=>Number(c.id)===id)?.name??'Unavailable domain #'+id)),up,down);ordered.append(row);
            });
        }
        function draw() {
            drawOrder();
            count.textContent=v.domain_ids.length+' selected (maximum 100)'; list.replaceChildren();
            const all=[...choices,...v.domain_ids.filter(id=>!choices.some(c=>Number(c.id)===id)).map(id=>({id,name:'Unavailable domain #'+id}))];
            for(const item of all) {
                if(!String(item.name).toLowerCase().includes(search.value.toLowerCase())) continue;
                const id=Number(item.id), label=el('label','flex items-center gap-3 border rounded-xl p-3 text-sm cursor-pointer');
                const check=el('input','accent-amber-700');check.type='checkbox';check.checked=v.domain_ids.includes(id);
                check.onchange=()=>{if(check.checked&&v.domain_ids.length>=100){check.checked=false;return;}checkpoint();v.domain_ids=check.checked?[...v.domain_ids,id]:v.domain_ids.filter(x=>x!==id);draw();};
                label.append(check,el('span','',String(item.name)));list.append(label);
            }
        }
        search.oninput=draw;
        root.append(btn('Clear selection',()=>{checkpoint();v.domain_ids=[];draw();}));draw();
    }

    function renderAll() {
        renderInterconnect();
        layers();
        preview();
        design();
        premiumControls();
        ai();
        topics();
        prompts();
        variables();
        reportTimes();
    }

    syncPricing();
    loadDuration();
    syncSchedule();
    renderAll();

})();
