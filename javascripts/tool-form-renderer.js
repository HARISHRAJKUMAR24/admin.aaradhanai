/* Shared form presentation (v6). Submitted field names and canonical values remain unchanged.
   Every key saved in form_design is applied here, so admin preview == customer page. */
window.ToolForm = {
  render(root, c, opt = {}) {
    const d = c.form_design || {};
    const form = opt.form;
    const old = form ? new FormData(form) : null;
    const lang = opt.language || 'en';

    const make = (tag, parent, text) => {
      const n = document.createElement(tag);
      if (text != null) n.textContent = text;
      parent.append(n);
      return n;
    };
    const hex = (v, f) => (/^#[0-9a-f]{6}$/i.test(v || '') ? v : f);
    const num = (v, f, min, max) =>
      v !== '' && v != null && Number.isFinite(+v) ? Math.min(max, Math.max(min, +v)) : f;
    const oneOf = (v, list, f) => (list.includes(String(v)) ? String(v) : f);
    const pad = v => String(v).padStart(2, '0');

    /* ---- form_design values (all of them are used) ---- */
    const baseSize = num(d.fontSize, 16, 10, 64);
    const weight = oneOf(d.fontWeight, ['400', '500', '600', '700', '800'], '600');
    const align = oneOf(d.textAlign, ['left', 'center', 'right'], 'left');
    const mainColor = hex(d.color, '#50151f');
    const borderCol = hex(d.borderColor, '');

    /* ---- container ---- */
    root.replaceChildren();
    Object.assign(root.style, {
      display: 'block',
      minWidth: '0',
      maxWidth: opt.device === 'mobile' ? '375px' : opt.device === 'tablet' ? '768px' : '100%',
      marginInline: 'auto',
      boxSizing: 'border-box',
      background: hex(d.background, '#fffdf8'),
      padding: num(d.padding, 16, 0, 64) + 'px',
      borderRadius: num(d.radius, 12, 0, 40) + 'px',
      color: mainColor,
      fontSize: baseSize + 'px',
      fontWeight: weight,
      textAlign: align,
      border: borderCol ? '1px solid ' + borderCol : '0'
    });

    if (d.title) {
      const h = make('h2', root, d.title);
      Object.assign(h.style, {
        color: mainColor,
        fontSize: Math.round(baseSize * 1.5) + 'px',
        fontWeight: oneOf(d.fontWeight, ['600', '700', '800'], '700'),
        textAlign: align,
        margin: '0 0 14px',
        lineHeight: '1.25'
      });
    }

    const grid = make('div', root);
    grid.style.display = 'grid';
    grid.style.gap = num(d.gap, 12, 0, 40) + 'px';

    const resize = () => {
      const device =
        opt.device ||
        (root.clientWidth < 480 ? 'mobile' : root.clientWidth < 720 ? 'tablet' : 'desktop');
      const cols = num(d[device], device === 'mobile' ? 1 : 2, 1, 4);
      grid.style.gridTemplateColumns = `repeat(${cols},minmax(0,1fr))`;
      for (const l of grid.children) l.style.gridColumn = `span ${Math.min(cols, +l.dataset.width || 1)}`;
    };
    root._toolObserver?.disconnect();
    if (!opt.device && window.ResizeObserver) {
      root._toolObserver = new ResizeObserver(resize);
      root._toolObserver.observe(root);
    }

    /* ---- fields ---- */
    for (const x of c.form_config || []) {
      const tr = x.translations?.[lang] || {};
      const s = { ...d, ...x.style };
      const l = make('div', grid);
      l.dataset.width = x.width || 1;
      l.style.minWidth = '0';

      const label = make('label', l, (tr.label || x.label || x.key) + (x.required ? ' *' : ''));
      Object.assign(label.style, {
        display: 'block',
        margin: '0 0 6px',
        color: hex(s.labelColor, mainColor),
        fontSize: baseSize + 'px',
        fontWeight: weight,
        textAlign: align
      });

      const name = 'field[' + x.key + ']';
      const value = old?.get(name) ?? x.default ?? '';

      const decorate = (n, kind) => {
        const bc = hex(s.borderColor, '#e4d3b6');
        Object.assign(n.style, {
          display: 'block',
          width: '100%',
          minWidth: '0',
          boxSizing: 'border-box',
          borderRadius: num(s.radius, 12, 0, 40) + 'px',
          border: '1px solid ' + bc,
          background: hex(s.inputBackground, '#fffdf8'),
          color: hex(s.inputTextColor, '#292524'),
          fontSize: num(s.fontSize, 14, 10, 64) + 'px',
          fontWeight: '400',
          fontFamily: 'inherit',
          margin: '0',
          padding: '8px'
        });
        if (kind === 'textarea') n.style.minHeight = Math.max(96, num(s.height, 48, 32, 96) * 2) + 'px';
        else n.style.height = num(s.height, 48, 32, 96) + 'px';
        if (kind === 'text') n.style.textAlign = align;
        n.addEventListener('focus', () => (n.style.borderColor = hex(s.focusColor, '#b58b48')));
        n.addEventListener('blur', () => (n.style.borderColor = bc));
        return n;
      };

      let n;
      if (['radio', 'select'].includes(x.type)) {
        n = decorate(make('select', l), 'select');
        for (const o of x.options || []) {
          const a = make('option', n, typeof o === 'object' ? o.label ?? o.value : o);
          a.value = typeof o === 'object' ? o.value ?? o.label : o;
        }
        if (x.choiceStyle === 'card') {
          const cards = make('div', l);
          Object.assign(cards.style, { display: 'flex', flexWrap: 'wrap', gap: '8px' });
          Object.assign(n.style, { position: 'absolute', opacity: '0', width: '1px', height: '1px' });
          for (const a of n.options) {
            const b = make('button', cards);
            b.type = 'button';
            Object.assign(b.style, {
              flex: '1',
              background: '#fffdf8',
              color: mainColor,
              border: '1px solid #e4d3b6',
              borderRadius: '12px',
              padding: '16px 8px',
              margin: '0',
              width: 'auto',
              fontSize: baseSize + 'px'
            });
            const icon = { male: '♂', female: '♀', other: '✦' }[a.value.toLowerCase()];
            if (icon) make('div', b, icon).style.fontSize = '26px';
            make('span', b, a.textContent);
            b.onclick = () => {
              n.value = a.value;
              n.dispatchEvent(new Event('change'));
            };
            const sync = () => {
              b.style.borderColor = n.value === a.value ? '#b58b48' : '#e4d3b6';
              b.setAttribute('aria-pressed', String(n.value === a.value));
            };
            n.addEventListener('change', sync);
            queueMicrotask(sync);
          }
        }
      } else {
        const isArea = x.type === 'textarea';
        n = decorate(make(isArea ? 'textarea' : 'input', l), isArea ? 'textarea' : 'text');
        if (n.tagName === 'INPUT') n.type = ['date', 'time', 'number', 'checkbox'].includes(x.type) ? x.type : 'text';
      }

      /* Admin live preview must never take part in form validation or submission. */
      if (!opt.preview) n.name = name;
      n.required = !!x.required && !opt.preview;
      n.placeholder = tr.placeholder || x.placeholder || '';
      n.id = 'tool-field-' + x.key;
      label.htmlFor = n.id;
      if (n.type === 'checkbox') {
        n.checked = !!value;
        n.style.width = '18px';
        n.style.height = '18px';
      } else if (value !== '' || n.tagName !== 'SELECT') n.value = value;

      /* ---- dropdown / separate pickers for date & time ---- */
      if ((x.type === 'date' && x.dateStyle !== 'native') ||
          (x.type === 'time' && ['dropdown', 'separate'].includes(x.timeStyle || 'dropdown'))) {
        const date = x.type === 'date';
        const twelve = x.timeFormat !== '24';
        const row = make('div', l);
        Object.assign(row.style, { display: 'flex', gap: '6px' });
        Object.assign(n.style, { position: 'absolute', opacity: '0', width: '1px', height: '1px' });
        n.tabIndex = -1;
        const parts = [];
        const part = (lbl, vals, input = false) => {
          const z = decorate(make(input ? 'input' : 'select', row), input ? 'text' : 'select');
          z.style.flex = '1 1 0';
          z.style.width = '0';
          z.setAttribute('aria-label', lbl);
          if (input) {
            z.type = 'number';
            z.min = Math.min(...vals.map(Number));
            z.max = Math.max(...vals.map(Number));
            z.placeholder = lbl;
          } else {
            const blank = make('option', z, lbl);
            blank.value = '';
            for (const v of vals) {
              const a = make('option', z, v);
              a.value = v;
            }
          }
          parts.push(z);
          return z;
        };
        const range = (a, b, step = 1) =>
          Array.from({ length: Math.floor((b - a) / step) + 1 }, (_, i) => pad(a + i * step));
        if (date) {
          const yr = new Date().getFullYear();
          part('DD', range(1, 31));
          part('MM', range(1, 12));
          part('YYYY', Array.from({ length: yr - 1899 }, (_, i) => String(yr - i)));
        } else {
          part('HH', range(twelve ? 1 : 0, twelve ? 12 : 23), x.timeStyle === 'separate');
          part('MM', range(0, 59, num(x.minuteInterval, 1, 1, 30)), x.timeStyle === 'separate');
          if (twelve) part('AM/PM', ['AM', 'PM']);
        }
        const sync = () => {
          const partial = parts.some(z => z.value !== '');
          parts.forEach(z => (z.required = !opt.preview && (!!x.required || partial)));
          if (parts.some(z => z.value === '')) { n.value = ''; return; }
          if (date) {
            n.value = parts[2].value + '-' + pad(parts[1].value) + '-' + pad(parts[0].value);
          } else {
            let h = +parts[0].value, m = +parts[1].value;
            if (h < (twelve ? 1 : 0) || h > (twelve ? 12 : 23) || m < 0 || m > 59) { n.value = ''; return; }
            if (twelve) h = (h % 12) + (parts[2].value === 'PM' ? 12 : 0);
            n.value = pad(h) + ':' + pad(m);
          }
        };
        parts.forEach(z => z.addEventListener('input', sync));
        n.atSyncDate = () => {
          if (!n.value) { parts.forEach(z => (z.value = '')); return; }
          const v = n.value.split(date ? '-' : ':');
          const vals = date
            ? [v[2], v[1], v[0]]
            : [pad(twelve ? +v[0] % 12 || 12 : +v[0]), v[1], +v[0] >= 12 ? 'PM' : 'AM'];
          parts.forEach((z, i) => {
            if (z.tagName === 'SELECT' && !Array.from(z.options).some(a => a.value === vals[i])) {
              const a = make('option', z, vals[i]);
              a.value = vals[i];
            }
            z.value = vals[i];
          });
        };
        n.atSyncDate();
        sync();
        n.addEventListener('invalid', () => parts[0].focus());
      }

      if (x.help || tr.help) {
        const h = make('small', l, tr.help || x.help);
        h.style.display = 'block';
        h.style.marginTop = '4px';
        h.style.fontSize = Math.max(10, baseSize - 3) + 'px';
        h.style.fontWeight = '400';
      }
    }
    resize();

    /* ---- button ---- */
    const created = !opt.button;
    const b = opt.button || make('button', root);
    if (created) b.type = 'button';
    b.textContent = d.buttonText || 'Generate result';
    Object.assign(b.style, {
      background: hex(d.buttonBackground, mainColor),
      color: hex(d.buttonTextColor, '#ffffff'),
      width: '100%',
      borderRadius: num(d.radius, 12, 0, 40) + 'px',
      fontSize: baseSize + 'px',
      fontWeight: '700',
      border: '0'
    });
    /* Only the self-made (admin preview) button gets its own spacing; the customer page's
       existing button keeps the page layout so it lines up with "Clear details". */
    if (created) Object.assign(b.style, { minHeight: '48px', marginTop: '12px', cursor: 'pointer' });
  }
};
