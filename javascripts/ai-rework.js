(() => {
    const D = Math.PI / 180,
        n360 = x => ((x % 360) + 360) % 360,
        AYAN0 = 23.8520;

    const jdUT = (y, m, d, h) => {
        if (m <= 2) {
            y--;
            m += 12;
        }
        const A = Math.floor(y / 100),
            B = 2 - A + Math.floor(A / 4);
        return Math.floor(365.25 * (y + 4716)) + Math.floor(30.6001 * (m + 1)) + d + B - 1524.5 + h / 24;
    };

    const T = jd => (jd - 2451545) / 36525,
        ayan = jd => {
            const t = T(jd);
            return AYAN0 + (5028.796195 * t + 1.1054348 * t * t) / 3600;
        };

    const rahu = jd => n360(125.04452 - 1934.136261 * T(jd) - ayan(jd));

    function lagna(jd, lat, lon) {
        const t = T(jd),
            g = n360(280.46061837 + 360.98564736629 * (jd - 2451545) + 0.000387933 * t * t),
            r = n360(g + lon) * D,
            e = (23.4392911 - 0.0130042 * t) * D;
        return n360(Math.atan2(Math.cos(r), -(Math.sin(r) * Math.cos(e) + Math.tan(lat * D) * Math.sin(e))) / D - ayan(jd));
    }

    function sidLon(body, jd) {
        const dt = new Date((jd - 2440587.5) * 864e5),
            v = Astronomy.GeoVector(body, dt, true),
            e = 23.4392911 * D;
        return n360(Math.atan2(v.y * Math.cos(e) + v.z * Math.sin(e), v.x) / D - ayan(jd));
    }

    const NK = ['அசுவினி', 'பரணி', 'கார்த்திகை', 'ரோகிணி', 'மிருகசீரிஷம்', 'திருவாதிரை', 'புனர்பூசம்', 'பூசம்', 'ஆயில்யம்', 'மகம்', 'பூரம்', 'உத்திரம்', 'அஸ்தம்', 'சித்திரை', 'சுவாதி', 'விசாகம்', 'அனுஷம்', 'கேட்டை', 'மூலம்', 'பூராடம்', 'உத்திராடம்', 'திருவோணம்', 'அவிட்டம்', 'சதயம்', 'பூரட்டாதி', 'உத்திரட்டாதி', 'ரேவதி'];
    const NKE = ['Ashwini', 'Bharani', 'Krittika', 'Rohini', 'Mrigashira', 'Ardra', 'Punarvasu', 'Pushya', 'Ashlesha', 'Magha', 'P.Phalguni', 'U.Phalguni', 'Hasta', 'Chitra', 'Swati', 'Vishakha', 'Anuradha', 'Jyeshtha', 'Mula', 'P.Ashadha', 'U.Ashadha', 'Shravana', 'Dhanishta', 'Shatabhisha', 'P.Bhadrapada', 'U.Bhadrapada', 'Revati'];
    const RA = ['மேஷம்', 'ரிஷபம்', 'மிதுனம்', 'கடகம்', 'சிம்மம்', 'கன்னி', 'துலாம்', 'விருச்சிகம்', 'தனுசு', 'மகரம்', 'கும்பம்', 'மீனம்'],
        RAE = ['Aries', 'Taurus', 'Gemini', 'Cancer', 'Leo', 'Virgo', 'Libra', 'Scorpio', 'Sagittarius', 'Capricorn', 'Aquarius', 'Pisces'];
    const LORD = ['செவ்வாய்', 'சுக்கிரன்', 'புதன்', 'சந்திரன்', 'சூரியன்', 'புதன்', 'சுக்கிரன்', 'செவ்வாய்', 'குரு', 'சனி', 'சனி', 'குரு'];
    const DL = ['Ketu', 'Venus', 'Sun', 'Moon', 'Mars', 'Rahu', 'Jupiter', 'Saturn', 'Mercury'],
        DY = { Ketu: 7, Venus: 20, Sun: 6, Moon: 10, Mars: 7, Rahu: 18, Jupiter: 16, Saturn: 19, Mercury: 17 };
    const PT = { Sun: 'சூரியன்', Moon: 'சந்திரன்', Mars: 'செவ்வாய்', Mercury: 'புதன்', Jupiter: 'குரு', Venus: 'சுக்கிரன்', Saturn: 'சனி', Rahu: 'ராகு', Ketu: 'கேது' };
    const PA = { Sun: 'சூ', Moon: 'சந்', Mars: 'செ', Mercury: 'பு', Jupiter: 'குரு', Venus: 'சுக்', Saturn: 'சனி', Rahu: 'ரா', Ketu: 'கே' };
    const TI = ['பிரதமை', 'துவிதியை', 'திருதியை', 'சதுர்த்தி', 'பஞ்சமி', 'சஷ்டி', 'சப்தமி', 'அஷ்டமி', 'நவமி', 'தசமி', 'ஏகாதசி', 'துவாதசி', 'திரயோதசி', 'சதுர்த்தசி'],
        KA = ['பவம்', 'பாலவம்', 'கௌலவம்', 'தைதுலம்', 'கரசை', 'வணிசை', 'பத்திரை'],
        YG = 'Vishkambha Priti Ayushman Saubhagya Shobhana Atiganda Sukarma Dhriti Shula Ganda Vriddhi Dhruva Vyaghata Harshana Vajra Siddhi Vyatipata Variyan Parigha Shiva Siddha Sadhya Shubha Shukla Brahma Indra Vaidhriti'.split(' '),
        VA = ['ஞாயிறு', 'திங்கள்', 'செவ்வாய்', 'புதன்', 'வியாழன்', 'வெள்ளி', 'சனி'];

    const nak = l => {
        const s = 360 / 27,
            i = Math.floor(l / s);
        return {
            i,
            pada: Math.floor((l % s) / (s / 4)) + 1,
            frac: (l % s) / s
        };
    };

    function compute(y, mo, d, h, mi, s, off, lat, lon) {
        const jd = jdUT(y, mo, d, h + mi / 60 + s / 3600 - off),
            P = {};
        for (const b of ['Sun', 'Moon', 'Mercury', 'Venus', 'Mars', 'Jupiter', 'Saturn']) {
            const l = sidLon(b, jd),
                a = sidLon(b, jd - .5),
                c = sidLon(b, jd + .5);
            P[b] = {
                l,
                r: b !== 'Sun' && b !== 'Moon' && n360(c - a + 180) - 180 < 0
            };
        }
        P.Rahu = { l: rahu(jd), r: true };
        P.Ketu = { l: n360(P.Rahu.l + 180), r: true };
        const lg = lagna(jd, lat, lon),
            m = P.Moon.l,
            sn = P.Sun.l,
            df = n360(m - sn),
            ti = Math.floor(df / 12) + 1,
            ki = Math.floor(df / 6) + 1;
        const ka = ki == 1 ? 'கிம்ஸ்துக்னம்' : ki >= 58 ? ['சகுனி', 'சதுஷ்பாதம்', 'நாகவம்'][ki - 58] : KA[(ki - 2) % 7];
        return {
            jd,
            P,
            lg,
            ti,
            ka,
            yg: YG[Math.floor(n360(sn + m) / (360 / 27))],
            wd: new Date(Date.UTC(y, mo - 1, d)).getUTCDay()
        };
    }

    function dashas(moon, jd) {
        const n = nak(moon),
            i0 = n.i % 9,
            o = [];
        let st = jd - n.frac * DY[DL[i0]] * 365.25;
        for (let k = 0; k < 9; k++) {
            const L = DL[(i0 + k) % 9],
                len = DY[L] * 365.25;
            o.push({ L, st, en: st + len, y: DY[L] });
            st += len;
        }
        return o;
    }

    function bhuktis(md) {
        const i0 = DL.indexOf(md.L),
            o = [];
        let st = md.st;
        for (let k = 0; k < 9; k++) {
            const L = DL[(i0 + k) % 9],
                len = md.y * DY[L] / 120 * 365.25;
            o.push({ L, st, en: st + len });
            st += len;
        }
        return o;
    }

    const $ = id => document.getElementById(id),
        fd = jd => {
            const d = new Date((jd - 2440587.5) * 864e5 + 19800e3);
            return String(d.getUTCDate()).padStart(2, '0') + '-' + String(d.getUTCMonth() + 1).padStart(2, '0') + '-' + d.getUTCFullYear();
        };
    const dms = x => {
        x = Math.round(x * 3600);
        return Math.floor(x / 3600) + '°' + String(Math.floor(x % 3600 / 60)).padStart(2, '0') + "'" + String(x % 60).padStart(2, '0') + '"';
    };
    const HOME = [
        [0, 1], [0, 2], [0, 3], [1, 3], [2, 3], [3, 3],
        [3, 2], [3, 1], [3, 0], [2, 0], [1, 0], [0, 0]
    ];

    const SL = ['Mars', 'Venus', 'Mercury', 'Moon', 'Sun', 'Mercury', 'Venus', 'Mars', 'Jupiter', 'Saturn', 'Saturn', 'Jupiter'],
        EX = { Sun: 0, Moon: 1, Mars: 9, Mercury: 5, Jupiter: 3, Venus: 11, Saturn: 6 };

    function analyse(R) {
        const ls = Math.floor(R.lg / 30),
            sg = {},
            hs = {};
        for (const k in R.P) {
            sg[k] = Math.floor(R.P[k].l / 30);
            hs[k] = (sg[k] - ls + 12) % 12 + 1;
        }
        const lord = h => SL[(ls + h - 1) % 12],
            dig = k => EX[k] == null ? '' : sg[k] == EX[k] ? 'exalted' : sg[k] == (EX[k] + 6) % 12 ? 'debilitated' : SL[sg[k]] == k ? 'own sign' : '';
        const ms = sg.Moon,
            y = [],
            now = Date.now() / 864e5 + 2440587.5,
            pk = { Mars: 'Ruchaka', Mercury: 'Bhadra', Jupiter: 'Hamsa', Venus: 'Malavya', Saturn: 'Sasa' };
        if ((sg.Jupiter - ms + 12) % 12 % 3 == 0) y.push(['கஜகேசரி யோகம் / Gajakesari', 'Jupiter in a kendra from Moon: fame, wisdom, respect', 'Yes']);
        if (sg.Sun == sg.Mercury) y.push(['புத ஆதித்ய யோகம் / Budhaditya', 'Sun+Mercury together: intelligence, skill', 'Yes']);
        if (sg.Moon == sg.Mars) y.push(['சந்திர மங்கள யோகம் / Chandra-Mangala', 'Moon+Mars together: earning ability, boldness', 'Yes']);
        for (const k in pk)
            if ([1, 4, 7, 10].includes(hs[k]) && ['exalted', 'own sign'].includes(dig(k))) y.push([pk[k] + ' (Pancha Mahapurusha)', k + ' strong in a kendra', 'Yes']);
        for (const kh of [1, 4, 7, 10])
            for (const th of [5, 9])
                if (sg[lord(kh)] == sg[lord(th)] && lord(kh) != lord(th)) y.push(['ராஜ யோகம் / Raja yoga', 'Kendra lord ' + lord(kh) + ' with trikona lord ' + lord(th), 'Yes']);
        if (['Mars', 'Mercury', 'Jupiter', 'Venus', 'Saturn'].every(k => ![ms, (ms + 1) % 12, (ms + 11) % 12].includes(sg[k]))) y.push(['கேமத்துரும தோஷம் / Kemadruma', 'No planet beside the Moon: mental restlessness, ups and downs in support', 'Dosha']);
        const ar = ['Sun', 'Moon', 'Mars', 'Mercury', 'Jupiter', 'Venus', 'Saturn'].map(k => n360(R.P[k].l - R.P.Rahu.l));
        if (ar.every(a => a < 180) || ar.every(a => a > 180)) y.push(['காலசர்ப்ப தோஷம் / Kala Sarpa', 'All planets hemmed between Rahu and Ketu', 'Dosha']);
        if ([1, 2, 4, 7, 8, 12].includes(hs.Mars)) y.push(['செவ்வாய் தோஷம் / Mars (Kuja) dosha', 'Mars in house ' + hs.Mars + ' from Lagna', 'Dosha']);
        const ts = Math.floor(sidLon('Saturn', now) / 30);
        if ([(ms + 11) % 12, ms, (ms + 1) % 12].includes(ts)) y.push(['ஏழரைச் சனி / Sade Sati (running now)', 'Transit Saturn in ' + RAE[ts] + ' near natal Moon', 'Dosha']);
        if (!y.length) y.push(['—', 'No major classical yoga/dosha detected by the rules coded here', '—']);
        const ctx = 'Lagna (ascendant): ' + RAE[ls] + ' ' + (R.lg % 30).toFixed(1) + '°. Moon rasi: ' + RAE[ms] + ', nakshatra ' + NKE[nak(R.P.Moon.l).i] + ' pada ' + nak(R.P.Moon.l).pada + '. Weekday: ' + VA[R.wd] + ', tithi no. ' + R.ti + '/30 (1-15 shukla, 16-30 krishna), karana ' + R.ka + ', nithya yoga ' + R.yg + '.\nPlanets: ' +
            Object.keys(R.P).map(k => PT[k] + '(' + k + '): ' + RAE[sg[k]] + ', house ' + hs[k] + ', ' + NKE[nak(R.P[k].l).i] + (dig(k) ? ', ' + dig(k) : '') + (R.P[k].r && k != 'Rahu' && k != 'Ketu' ? ', retrograde' : '')).join('; ') +
            '.\nHouses: ' + [...Array(12)].map((_, i) => {
                const h = i + 1,
                    L = lord(h),
                    oc = Object.keys(R.P).filter(k => hs[k] == h);
                return 'H' + h + ' ' + RAE[(ls + i) % 12] + ' lord ' + L + ' in H' + hs[L] + (oc.length ? ' [occupied by ' + oc.join(',') + ']' : '');
            }).join('; ') +
            '.\nYogas/doshas found: ' + y.map(a => a[0]).join('; ') + '.';
        return { ls, sg, hs, lord, dig, y, ctx, now };
    }


    const box = document.getElementById('rw-chart-status');
    try {
        const data = JSON.parse(document.getElementById('rw-birth-json').textContent), input = data.input;
        const fields = Array.isArray(data.fields) ? data.fields : [];
        const val = (type, ...keys) => { for (const k of keys) if (input[k]) return input[k]; return input[fields.find(f => f.type === type)?.key]; };
        const date = String(val('date', 'dob', 'birth_date') || ''), time = String(val('time', 'birth_time') || '');
        const coords = input.birth_coordinates || input, rawLat = coords.latitude ?? coords.lat, rawLon = coords.longitude ?? coords.lon ?? coords.lng;
        const lat = rawLat == null || String(rawLat).trim() === '' ? NaN : Number(rawLat), lon = rawLon == null || String(rawLon).trim() === '' ? NaN : Number(rawLon);
        if (typeof Astronomy === 'undefined') throw Error('Astronomy engine failed to load. Check the CDN connection.');
        if (input.birth_time_mode === 'approximate' || input.time_unknown || !/^\d{4}-\d{2}-\d{2}$/.test(date) || !/^\d{2}:\d{2}(:\d{2})?$/.test(time) || !Number.isFinite(lat) || !Number.isFinite(lon) || Math.abs(lat) > 90 || Math.abs(lon) > 180) throw Error('Exact saved birth date, time and coordinates are required.');
        const [y, m, d] = date.split('-').map(Number), [hh, mm, ss = 0] = time.split(':').map(Number); const dt = new Date(Date.UTC(y, m - 1, d)); if (dt.getUTCFullYear() !== y || dt.getUTCMonth() !== m - 1 || dt.getUTCDate() !== d || hh > 23 || mm > 59 || ss > 59) throw Error('Invalid birth date or time.');
        const R = compute(y, m, d, hh, mm, ss, 5.5, lat, lon), A = analyse(R), ds = dashas(R.P.Moon.l, R.jd), approximateRun = false;
        const active = ds.find(d => A.now >= d.st && A.now < d.en);
        const bh = active && bhuktis(active).find(b => A.now >= b.st && A.now < b.en);
        const saturnHouse = approximateRun ? null : (Math.floor(sidLon('Saturn', A.now) / 30) - Math.floor(R.P.Moon.l / 30) + 12) % 12 + 1;
        const facts = approximateRun ? 'Exact birth chart unavailable. Do not infer chart positions.' : 'Saturn house from natal Moon: ' + saturnHouse + '; Sade Sati active: ' + [12, 1, 2].includes(saturnHouse) + '\n' + A.ctx + '\nDetected rules: ' + JSON.stringify(A.y) + '\nCurrent date (IST): ' + fd(A.now) + '\nCurrent Saturn sign: ' + RAE[Math.floor(sidLon('Saturn', A.now) / 30)] + '\nCurrent dasha: ' + (active ? PT[active.L] + ' ' + fd(active.st) + ' to ' + fd(active.en) : 'Unavailable') + '\nCurrent bhukti: ' + (bh ? PT[bh.L] + ' ' + fd(bh.st) + ' to ' + fd(bh.en) : 'Unavailable') + '\nOnly Saturn transit is calculated; other transit dates are unavailable.';

        const draw = (id, sign, asc) => { const el = document.getElementById(id); HOME.forEach(([r, c], i) => { const cell = document.createElement('div'); cell.style.gridRow = r + 1; cell.style.gridColumn = c + 1; cell.textContent = RAE[i] + '\n' + (i === asc ? 'Asc ' : '') + Object.keys(sign).filter(k => sign[k] === i).join(' '); el.append(cell); }); };
        draw('rw-d1', A.sg, A.ls); draw('rw-d9', Object.fromEntries(Object.entries(R.P).map(([k, v]) => [k, Math.floor(v.l * 9 / 30) % 12])), Math.floor(R.lg * 9 / 30) % 12);
        box.textContent = 'Calculated using customer engine (IST, approximate astronomy).'; document.getElementById('rw-facts').textContent = facts;
        for (const form of document.querySelectorAll('form')) { if (!['retry', 'export', 'import', 'send'].includes(form.querySelector('[name=action]')?.value)) continue; const field = document.createElement('input'); field.type = 'hidden'; field.name = 'recovery_calculated_data'; field.value = facts; form.append(field); }
    } catch (e) { box.textContent = e.message; }
})();
