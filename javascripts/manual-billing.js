function mbError(message, title = 'Unable to continue') {
    const dialog = document.getElementById('mbErrorDialog');
    document.getElementById('mbErrorTitle').textContent = title;
    const target = document.getElementById('mbErrorMessage');
    const text = String(message || 'Unexpected error. Please try again.');
    if (dialog.open) { if (!target.textContent.includes(text)) target.textContent += '\n\n' + text; }
    else { target.textContent = text; dialog.showModal(); }
}

        function renderPrediction(root, value) {
            root.replaceChildren();
            const inline = (parent, text) => {
                const pattern = /(\*\*[^*\n]+\*\*|__[^_\n]+__|\*[^*\n]+\*|`[^`\n]+`)/g;
                let last = 0;
                for (const match of text.matchAll(pattern)) {
                    parent.append(document.createTextNode(text.slice(last, match.index)));
                    const token = match[0];
                    const bold = token.startsWith('**') || token.startsWith('__');
                    const node = document.createElement(bold ? 'strong' : token.startsWith('`') ? 'code' : 'em');
                    node.textContent = token.slice(bold ? 2 : 1, bold ? -2 : -1);
                    parent.append(node);
                    last = match.index + token.length;
                }
                parent.append(document.createTextNode(text.slice(last)));
            };
            let list = null,
                paragraph = null;
            for (const raw of String(value).split(/\r?\n/)) {
                const line = raw.trim();
                if (!line) {
                    list = paragraph = null;
                    continue;
                }
                const heading = line.match(/^#{1,6}\s+(.+)$/);
                const bullet = line.match(/^([-*+]|\d+[.)])\s+(.+)$/);
                if (heading || /^([-*_])\1{2,}$/.test(line)) {
                    list = paragraph = null;
                    const node = document.createElement(heading ? 'h3' : 'hr');
                    if (heading) inline(node, heading[1]);
                    root.append(node);
                } else if (bullet) {
                    paragraph = null;
                    const tag = /^\d/.test(bullet[1]) ? 'OL' : 'UL';
                    if (!list || list.tagName !== tag) {
                        list = document.createElement(tag);
                        root.append(list);
                    }
                    const item = document.createElement('li');
                    inline(item, bullet[2]);
                    list.append(item);
                } else {
                    list = null;
                    if (!paragraph) {
                        paragraph = document.createElement('p');
                        root.append(paragraph);
                    } else paragraph.append(document.createElement('br'));
                    inline(paragraph, line);
                }
            }
        }

        /* ===== CORE ===== */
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
            DY = {
                Ketu: 7,
                Venus: 20,
                Sun: 6,
                Moon: 10,
                Mars: 7,
                Rahu: 18,
                Jupiter: 16,
                Saturn: 19,
                Mercury: 17
            };
        const PT = {
            Sun: 'சூரியன்',
            Moon: 'சந்திரன்',
            Mars: 'செவ்வாய்',
            Mercury: 'புதன்',
            Jupiter: 'குரு',
            Venus: 'சுக்கிரன்',
            Saturn: 'சனி',
            Rahu: 'ராகு',
            Ketu: 'கேது'
        };
        const PA = {
            Sun: 'சூ',
            Moon: 'சந்',
            Mars: 'செ',
            Mercury: 'பு',
            Jupiter: 'குரு',
            Venus: 'சுக்',
            Saturn: 'சனி',
            Rahu: 'ரா',
            Ketu: 'கே'
        };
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
            P.Rahu = {
                l: rahu(jd),
                r: true
            };
            P.Ketu = {
                l: n360(P.Rahu.l + 180),
                r: true
            };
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
                o.push({
                    L,
                    st,
                    en: st + len,
                    y: DY[L]
                });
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
                o.push({
                    L,
                    st,
                    en: st + len
                });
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
            [0, 1],
            [0, 2],
            [0, 3],
            [1, 3],
            [2, 3],
            [3, 3],
            [3, 2],
            [3, 1],
            [3, 0],
            [2, 0],
            [1, 0],
            [0, 0]
        ];

        /* ===== FAST WORLDWIDE LOCATION AUTOCOMPLETE ===== */
        const cleanText = v => String(v ?? '').trim();

        function getLocationDetails(properties) {
            const p = properties || {};
            const city = p.name || p.city || p.locality || p.municipality || p.district || p.county || '';
            const district = p.district || p.county || '';
            const state = p.state || p.province || '';
            const country = p.country || '';

            const unique = [];
            [city, district, state, country].forEach(val => {
                val = cleanText(val);
                if (val && !unique.some(e => e.toLowerCase() === val.toLowerCase())) {
                    unique.push(val);
                }
            });

            return {
                city: cleanText(city),
                district: cleanText(district),
                state: cleanText(state),
                country: cleanText(country),
                display: cleanText(city)
            };
        }

        function getPlacePriority(feature) {
            const p = feature.properties || {};
            const ranks = {
                city: 100,
                town: 95,
                village: 90,
                municipality: 85,
                hamlet: 80,
                locality: 75,
                suburb: 70,
                district: 65,
                county: 60,
                neighbourhood: 55,
                isolated_dwelling: 50
            };
            return Math.max(ranks[p.type] || 0, ranks[p.osm_value] || 0, ranks[p.layer] || 0, p.source === 'wikidata' ? 75 : 0);
        }

        function validCoordinates(feature) {
            const c = feature.geometry?.coordinates;
            return Array.isArray(c) && Number.isFinite(c[0]) && Number.isFinite(c[1]) && Math.abs(c[0]) <= 180 && Math.abs(c[1]) <= 90;
        }

        const locationCache = new Map();

        function readCachedLocations(cacheKey) {
            const mem = locationCache.get(cacheKey);
            if (mem && Date.now() - mem.time < 3600000) return mem.results;
            try {
                const raw = localStorage.getItem('ar_loc_' + cacheKey);
                if (!raw) return null;
                const parsed = JSON.parse(raw);
                if (parsed && Array.isArray(parsed.results) && Date.now() - parsed.time < 3600000) {
                    locationCache.set(cacheKey, parsed);
                    return parsed.results;
                }
            } catch (_) {}
            return null;
        }

        function writeCachedLocations(cacheKey, results) {
            const entry = {
                time: Date.now(),
                results
            };
            if (locationCache.size >= 250) locationCache.delete(locationCache.keys().next().value);
            locationCache.set(cacheKey, entry);
            try {
                localStorage.setItem('ar_loc_' + cacheKey, JSON.stringify(entry));
            } catch (_) {}
        }

        function locationLanguage() {
            const lang = String($('lang')?.value || 'en').toLowerCase().split(/[-_]/)[0];
            return /^[a-z]{2,3}$/.test(lang) ? lang : 'en';
        }

        function locationMessage(key) {
            const messages = {
                en: {
                    search: 'Searching…',
                    empty: 'No matching location. Try another spelling or add state/country.',
                    error: 'Location search unavailable. Try again.',
                    select: 'Select your birthplace from the suggestions.'
                },
                ta: {
                    search: 'தேடப்படுகிறது…',
                    empty: 'இடம் கிடைக்கவில்லை. வேறு எழுத்து முறை அல்லது மாநிலத்தை முயற்சிக்கவும்.',
                    error: 'இடம் தேடும் சேவை தற்போது கிடைக்கவில்லை.',
                    select: 'பட்டியலில் இருந்து பிறந்த இடத்தை தேர்வு செய்யவும்.'
                },
                ml: {
                    search: 'തിരയുന്നു…',
                    empty: 'സ്ഥലം കണ്ടെത്തിയില്ല. മറ്റൊരു സ്പെല്ലിംഗ് ശ്രമിക്കുക.',
                    error: 'സ്ഥല തിരയൽ സേവനം ലഭ്യമല്ല.',
                    select: 'പട്ടികയിൽ നിന്ന് ജനനസ്ഥലം തിരഞ്ഞെടുക്കുക.'
                }
            };
            return (messages[locationLanguage()] || messages.en)[key];
        }

        function dedupeAndSortLocations(rawFeatures) {
            const seen = new Set();
            return rawFeatures
                .filter(f => validCoordinates(f) && getPlacePriority(f) > 0)
                .sort((a, b) => getPlacePriority(b) - getPlacePriority(a))
                .filter(f => {
                    const k = f.geometry.coordinates.map(n => Number(n).toFixed(3)).join(',');
                    if (seen.has(k)) return false;
                    seen.add(k);
                    return true;
                })
                .slice(0, 10);
        }

        async function fetchLocations(query, signal = new AbortController().signal) {
            query = String(query || '').normalize('NFC').trim();
            if ([...query].length < 2) return [];
            const lang = locationLanguage();
            const key = 'city-v2:' + lang + ':' + query.toLocaleLowerCase();
            const cached = readCachedLocations(key);
            if (cached) return cached;

            const request = async (url, timeoutMs) => {
                if (signal.aborted) throw new DOMException('Cancelled', 'AbortError');
                const controller = new AbortController();
                const cancel = () => controller.abort();
                signal.addEventListener('abort', cancel, {
                    once: true
                });
                const timer = setTimeout(cancel, timeoutMs);
                try {
                    const r = await fetch(url, {
                        signal: controller.signal,
                        credentials: 'omit',
                        referrerPolicy: 'no-referrer'
                    });
                    if (!r.ok) throw Error('Location service unavailable');
                    const data = await r.json();
                    if (data.error) throw Error('Location service unavailable');
                    return data;
                } catch (e) {
                    if (signal.aborted) throw new DOMException('Cancelled', 'AbortError');
                    throw e;
                } finally {
                    clearTimeout(timer);
                    signal.removeEventListener('abort', cancel);
                }
            };

            const photonUrl = 'https://photon.komoot.io/api/?' + new URLSearchParams({
                q: query,
                limit: '12'
            });

            const photon = async () => {
                const data = await request(photonUrl, 1500);
                return dedupeAndSortLocations(data.features || []);
            };
            const wikidata = async () => {
                    const base = 'https://www.wikidata.org/w/api.php';
                    const scriptLang = /[\u0B80-\u0BFF]/u.test(query) ? 'ta' :
                        /[\u0D00-\u0D7F]/u.test(query) ? 'ml' :
                        /[\u0A80-\u0AFF]/u.test(query) ? 'gu' : lang;

                    const searchUrl = base + '?' + new URLSearchParams({
                        format: 'json',
                        origin: '*',
                        action: 'wbsearchentities',
                        search: query,
                        language: scriptLang,
                        uselang: lang,
                        limit: '8',
                        type: 'item'
                    });
                    const data = await request(searchUrl, 1200);
                    const hits = (data.search || []).filter(x => /^Q[0-9]+$/.test(x.id));
                    if (hits.length) {
                        const entitiesUrl = base + '?' + new URLSearchParams({
                            format: 'json',
                            origin: '*',
                            action: 'wbgetentities',
                            ids: hits.map(x => x.id).join('|'),
                            props: 'claims|labels|descriptions',
                            languages: [lang, scriptLang, 'en'].filter((x, i, a) => a.indexOf(x) === i).join('|'),
                            languagefallback: '1'
                        });
                        const entities = await request(entitiesUrl, 1200);
                        return dedupeAndSortLocations(hits.flatMap(hit => {
                            const e = entities.entities?.[hit.id];
                            const claims = e?.claims || {};
                            if (!claims.P17?.length || !claims.P131?.length || claims.P625?.length !== 1) return [];
                            const c = claims.P625[0]?.mainsnak?.datavalue?.value;
                            if (!c || c.globe !== 'http://www.wikidata.org/entity/Q2') return [];
                            const description = e.descriptions?.[lang]?.value || e.descriptions?.en?.value || hit.description || '';
                            const english = e.descriptions?.en?.value || '';
                            if (!/\b(city|town|village|municipality|hamlet|suburb|settlement|locality|district)\b/i.test(english)) return [];
                            return [{
                                geometry: {
                                    coordinates: [c.longitude, c.latitude]
                                },
                                properties: {
                                    name: e.labels?.[lang]?.value || e.labels?.[scriptLang]?.value || hit.label,
                                    state: '',
                                    type: 'locality',
                                    source: 'wikidata'
                                }
                            }];
                        }));
                    }
                return [];
            };
            // Start fallback after a short head start, not after Photon times out.
            let successful = false;
            const nonempty = async task => {
                const rows = await task();
                successful = true;
                if (!rows.length) throw Error('No matches');
                return rows;
            };
            const fallback = async () => {
                await new Promise(resolve => setTimeout(resolve, 250));
                if (signal.aborted || finished) throw new DOMException('Cancelled', 'AbortError');
                return wikidata();
            };
            let finished = false;
            try {
                const results = await Promise.any([nonempty(photon), nonempty(fallback)]);
                if (signal.aborted) throw new DOMException('Cancelled', 'AbortError');
                writeCachedLocations(key, results);
                return results;
            } catch (e) {
                if (signal.aborted) throw new DOMException('Cancelled', 'AbortError');
                if (successful) return [];
                throw Error(locationMessage('error'));
            } finally {
                finished = true;
            }
        }

        function attachLocationAutocomplete(inputEl, onSelect) {
            const wrap = document.createElement('div');
            wrap.className = 'loc-wrap';
            inputEl.parentNode.insertBefore(wrap, inputEl);
            wrap.appendChild(inputEl);
            inputEl.setAttribute('autocomplete', 'off');

            const statusBadge = document.createElement('div');
            statusBadge.className = 'loc-meta';
            statusBadge.hidden = true;

            const listBox = document.createElement('div');
            listBox.className = 'loc-suggestions';
            listBox.setAttribute('role', 'listbox');
            listBox.hidden = true;

            wrap.append(statusBadge, listBox);

            let timer = null;
            let reqController = null;
            let activeIndex = -1;
            let currentItems = [];
            let version = 0;
            let composing = false;

            const closeDropdown = () => {
                listBox.hidden = true;
                listBox.replaceChildren();
                activeIndex = -1;
                currentItems = [];
            };

            const setHighlight = idx => {
                const nodes = listBox.querySelectorAll('.loc-item');
                nodes.forEach((n, i) => n.classList.toggle('active', i === idx));
                if (nodes[idx]) nodes[idx].scrollIntoView({
                    block: 'nearest'
                });
            };

            const chooseFeature = feature => {
                version++;
                clearTimeout(timer);
                reqController?.abort();
                const [lon, lat] = feature.geometry.coordinates;
                const details = getLocationDetails(feature.properties);
                const label = details.display || details.city || inputEl.value.trim();
                const coords = {
                    name: label,
                    city: details.city,
                    state: details.state,
                    country: details.country,
                    lat: Number(lat.toFixed(6)),
                    lon: Number(lon.toFixed(6))
                };

                inputEl.value = label;
                statusBadge.hidden = false;
                statusBadge.className = 'loc-meta confirmed';
                statusBadge.textContent = '✓ ' + label;
                closeDropdown();
                onSelect(coords);
            };

            const renderItems = (q, results, curVer) => {
                if (curVer !== version || inputEl.value.trim() !== q) return;
                listBox.replaceChildren();
                currentItems = results;
                activeIndex = -1;

                if (!results.length) {
                    statusBadge.hidden = false;
                    statusBadge.className = 'loc-meta warn';
                    statusBadge.textContent = locationMessage('empty');
                    const empty = document.createElement('div');
                    empty.className = 'loc-empty';
                    empty.textContent = locationMessage('empty');
                    listBox.appendChild(empty);
                    listBox.hidden = false;
                    return;
                }

                statusBadge.hidden = true;
                results.forEach((feature, idx) => {
                    const p = feature.properties || {};
                    const details = getLocationDetails(p);

                    const row = document.createElement('div');
                    row.className = 'loc-item';
                    row.setAttribute('role', 'option');

                    const info = document.createElement('div');
                    const title = document.createElement('strong');
                    title.textContent = details.city || p.name || 'Unknown';
                    const sub = document.createElement('small');
                    sub.textContent = details.display;
                    info.append(title);

                    row.append(info);
                    row.addEventListener('mousedown', e => e.preventDefault());
                    row.addEventListener('click', () => chooseFeature(feature));
                    row.addEventListener('mouseenter', () => {
                        activeIndex = idx;
                        setHighlight(idx);
                    });
                    listBox.appendChild(row);
                });
                listBox.hidden = false;
            };

            const handleInput = () => {
                const currentVersion = ++version;
                onSelect(null);
                clearTimeout(timer);
                reqController?.abort();
                closeDropdown();
                const q = inputEl.value.trim();

                if (composing || [...q].length < 2) {
                    statusBadge.hidden = true;
                    closeDropdown();
                    return;
                }

                const cacheKey = 'city-v2:' + locationLanguage() + ':' + q.normalize('NFC').toLocaleLowerCase();
                const cached = readCachedLocations(cacheKey);
                if (cached) {
                    renderItems(q, cached, currentVersion);
                    return;
                }

                statusBadge.hidden = false;
                statusBadge.className = 'loc-meta searching';
                statusBadge.textContent = locationMessage('search');

                timer = setTimeout(async () => {
                    reqController = new AbortController();
                    try {
                        const results = await fetchLocations(q, reqController.signal);
                        renderItems(q, results, currentVersion);
                    } catch (err) {
                        if (currentVersion === version && err.name !== 'AbortError') {
                            statusBadge.hidden = false;
                            statusBadge.className = 'loc-meta warn';
                            statusBadge.textContent = locationMessage('error');
                            closeDropdown();
                        }
                    }
                }, 80);
            };

            inputEl.addEventListener('compositionstart', () => {
                composing = true;
                version++;
                clearTimeout(timer);
                reqController?.abort();
                onSelect(null);
                closeDropdown();
            });
            inputEl.addEventListener('compositionend', () => {
                composing = false;
                handleInput();
            });
            inputEl.addEventListener('input', e => {
                if (!e.isComposing) handleInput();
            });

            inputEl.addEventListener('keydown', e => {
                if (listBox.hidden || !currentItems.length) return;
                if (e.key === 'ArrowDown') {
                    e.preventDefault();
                    activeIndex = (activeIndex + 1) % currentItems.length;
                    setHighlight(activeIndex);
                } else if (e.key === 'ArrowUp') {
                    e.preventDefault();
                    activeIndex = (activeIndex - 1 + currentItems.length) % currentItems.length;
                    setHighlight(activeIndex);
                } else if (e.key === 'Enter' && activeIndex >= 0) {
                    e.preventDefault();
                    chooseFeature(currentItems[activeIndex]);
                } else if (e.key === 'Escape') {
                    closeDropdown();
                }
            });

            document.addEventListener('click', e => {
                if (!wrap.contains(e.target)) {
                    version++;
                    clearTimeout(timer);
                    reqController?.abort();
                    closeDropdown();
                    if (statusBadge.classList.contains('searching')) statusBadge.hidden = true;
                }
            });
        }

        function chart(el, sign, lgSign, title) {
            el.innerHTML = '';
            HOME.forEach((p, i) => {
                const c = document.createElement('div');
                c.className = 'c' + (i === lgSign ? ' lg' : '');
                c.style.gridRow = p[0] + 1;
                c.style.gridColumn = p[1] + 1;
                const pl = Object.keys(sign).filter(k => sign[k] === i).map(k => PA[k]);
                if (i === lgSign) pl.unshift('ல');
                c.innerHTML = '<b>' + pl.join(' ') + '</b><i>' + RA[i] + '</i>';
                el.appendChild(c);
            });
            const m = document.createElement('div');
            m.className = 'c mid';
            m.innerHTML = title;
            el.appendChild(m);
        }

        const SL = ['Mars', 'Venus', 'Mercury', 'Moon', 'Sun', 'Mercury', 'Venus', 'Mars', 'Jupiter', 'Saturn', 'Saturn', 'Jupiter'],
            EX = {
                Sun: 0,
                Moon: 1,
                Mars: 9,
                Mercury: 5,
                Jupiter: 3,
                Venus: 11,
                Saturn: 6
            };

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
                pk = {
                    Mars: 'Ruchaka',
                    Mercury: 'Bhadra',
                    Jupiter: 'Hamsa',
                    Venus: 'Malavya',
                    Saturn: 'Sasa'
                };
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
            const satFromMoon = ((ts - ms + 12) % 12) + 1;
            if ([(ms + 11) % 12, ms, (ms + 1) % 12].includes(ts)) y.push(['ஏழரைச் சனி / Sade Sati (running now)', 'Transit Saturn in ' + RAE[ts] + ' near natal Moon', 'Dosha']);
            if (!y.length) y.push(['—', 'No major classical yoga/dosha detected by the rules coded here', '—']);
            const ctx = 'Saturn house from natal Moon: ' + satFromMoon + '.\nLagna (ascendant): ' + RAE[ls] + ' ' + (R.lg % 30).toFixed(1) + '°. Moon rasi: ' + RAE[ms] + ', nakshatra ' + NKE[nak(R.P.Moon.l).i] + ' pada ' + nak(R.P.Moon.l).pada + '. Weekday: ' + VA[R.wd] + ', tithi no. ' + R.ti + '/30 (1-15 shukla, 16-30 krishna), karana ' + R.ka + ', nithya yoga ' + R.yg + '.\nPlanets: ' +
                Object.keys(R.P).map(k => PT[k] + '(' + k + '): ' + RAE[sg[k]] + ', house ' + hs[k] + ', ' + NKE[nak(R.P[k].l).i] + (dig(k) ? ', ' + dig(k) : '') + (R.P[k].r && k != 'Rahu' && k != 'Ketu' ? ', retrograde' : '')).join('; ') +
                '.\nHouses: ' + [...Array(12)].map((_, i) => {
                    const h = i + 1,
                        L = lord(h),
                        oc = Object.keys(R.P).filter(k => hs[k] == h);
                    return 'H' + h + ' ' + RAE[(ls + i) % 12] + ' lord ' + L + ' in H' + hs[L] + (oc.length ? ' [occupied by ' + oc.join(',') + ']' : '');
                }).join('; ') +
                '.\nYogas/doshas found: ' + y.map(a => a[0]).join('; ') + '.';
            return {
                ls,
                sg,
                hs,
                lord,
                dig,
                y,
                ctx,
                now
            };
        }

        let SYS = '',
            ab = null,
            LAST = null,
            config = null,
            submitted = {},
            selectedCoords = null;
        const controls = new Map();

        let step = 0,
            fields = [],
            wizard = false,
            approximateRun = false;
        const words = {
            en: ['Back', 'Next', 'Generate Prediction', 'Completed', "I don’t know the exact time", 'Select approximate birth time', 'Early Morning', 'Morning', 'Noon', 'Evening', 'Night', 'Midnight', 'Please complete this field.'],
            ta: ['பின்', 'அடுத்து', 'பலன்களைப் பெறுங்கள்', 'நிறைவடைந்தது', 'சரியான நேரம் தெரியவில்லை', 'தோராயமான நேரத்தை தேர்வு செய்யவும்', 'அதிகாலை', 'காலை', 'நண்பகல்', 'மாலை', 'இரவு', 'நள்ளிரவு', 'இந்த விவரத்தை உள்ளிடவும்.'],
            ml: ['പിന്നോട്ട്', 'അടുത്തത്', 'ഫലം നേടുക', 'പൂർത്തിയായി', 'കൃത്യമായ സമയം അറിയില്ല', 'ഏകദേശ സമയം തിരഞ്ഞെടുക്കുക', 'പുലർച്ചെ', 'രാവിലെ', 'ഉച്ച', 'വൈകുന്നേരം', 'രാത്രി', 'അർദ്ധരാത്രി', 'ഈ വിവരം നൽകുക.']
        };
        const periods = ['00:00–05:59', '06:00–11:59', '12:00–13:59', '14:00–18:59', '19:00–23:59', 'Around 00:00'];
        const tr = () => words[$('lang').value] || words.en;

        function updateStep() {
            fields.forEach((f, i) => f.w.hidden = wizard && i !== step);
            $('wizardProgress').hidden = !wizard;
            const pct = step === 0 ? 0 : Number(fields[step - 1]?.f.progress ?? Math.round(step / Math.max(fields.length, 1) * 100));
            $('wizardPercent').textContent = Math.max(0, Math.min(100, pct)) + '% ' + tr()[3];
            $('wizardBar').style.width = Math.max(0, Math.min(100, pct)) + '%';
            $('wizardBack').hidden = !wizard || step === 0;
            $('wizardNext').hidden = !wizard || step >= fields.length - 1;
            $('generate').hidden = wizard && step < fields.length - 1;
            $('wizardBack').textContent = tr()[0];
            $('wizardNext').textContent = tr()[1];
            $('generate').textContent = $('lang').value === 'en' ? (config.design_config?.buttonText || tr()[2]) : tr()[2];
        }

        function validField(item) {
            const {
                f,
                w
            } = item;
            if (f.disabled) return true;
            const v = controls.get(f.key)?.();
            if (f.required && (v == null || v === '' || v === false || (Array.isArray(v) && !v.length))) return false;
            return [...w.querySelectorAll('input,select,textarea')].every(n => n.disabled || n.checkValidity());
        }
        $('wizardNext').onclick = () => {
            if (!validField(fields[step])) {
                mbError((fields[step]?.f?.label || 'Required field') + ': ' + tr()[12], 'Check required details');
                return;
            }
            $('err').textContent = '';
            step++;
            updateStep();
        };
        $('wizardBack').onclick = () => {
            step = Math.max(0, step - 1);
            updateStep();
        };

        function loadConfig(x) {
            if (!Array.isArray(x.form_config) || !Array.isArray(x.topics_config)) throw Error('Invalid configuration');
            config = x;
            const d = x.design_config || {};
            wizard = !!d.wizard;
            step = 0;
            controls.clear();
            fields = [];
            selectedCoords = null;
            $('domainTitle').textContent = x.general?.name || 'Astro Domain';
            $('reportDomain').textContent = $('domainTitle').textContent;
            $('domainDesc').textContent = x.general?.short_description || '';
            $('configStatus').textContent = 'Configuration loaded';
            const root = $('dynamicFields');
            root.replaceChildren();
            root.classList.toggle('wizard', wizard);
            root.style.backgroundColor = d.background || '';
            root.style.color = d.textColor || '';
            root.style.gap = (Number(d.gap) || 16) + 'px';
            $('lang').replaceChildren();
            for (const code of x.general?.languages || ['en']) $('lang').add(new Option(({
                en: 'English',
                ta: 'தமிழ்',
                ml: 'മലയാളം'
            })[code] || code, code));
            if ([...$('lang').options].some(o => o.value === d.previewLanguage)) $('lang').value = d.previewLanguage;
            for (const f of x.form_config) {
                if (['heading', 'description', 'divider', 'button'].includes(f.type)) continue;
                if (['file', 'image'].includes(f.type)) throw Error('File fields are not supported in this test.');
                const w = document.createElement('div'),
                    l = document.createElement('label');
                w.append(l);
                root.append(w);
                w.style.gridColumn = Number(f.width) > 1 ? '1 / -1' : '';
                const translations = () => f.translations?.[$('lang').value] || {};
                const updates = [];
                let n;
                const opts = (f.options || []).map(o => typeof o === 'string' ? o : o.value);
                const optionLabel = (o, i) => translations().options?.[i] || o;
                if (f.type === 'time' && f.approximate) {
                    const exact = document.createElement('input');
                    exact.type = 'time';
                    exact.required = !!f.required;
                    w.append(exact);
                    const check = document.createElement('input');
                    check.type = 'checkbox';
                    const cl = document.createElement('label'),
                        ct = document.createTextNode('');
                    cl.append(check, ct);
                    w.append(cl);
                    const box = document.createElement('div');
                    box.className = 'approx-box';
                    box.hidden = true;
                    const title = document.createElement('strong');
                    box.append(title);
                    const row = document.createElement('div');
                    row.className = 'choice-grid';
                    box.append(row);
                    w.append(box);
                    periods.forEach((p, i) => {
                        const lab = document.createElement('label'),
                            r = document.createElement('input'),
                            t = document.createElement('span');
                        lab.className = 'choice-card';
                        r.type = 'radio';
                        r.name = 'period_' + fields.length;
                        r.value = p;
                        r.disabled = true;
                        lab.append(r, t);
                        row.append(lab);
                        updates.push(() => t.textContent = tr()[6 + i] + ' · ' + p);
                    });
                    check.onchange = () => {
                        exact.hidden = check.checked;
                        exact.disabled = check.checked || !!f.disabled;
                        box.hidden = !check.checked;
                        row.querySelectorAll('input').forEach(r => r.disabled = !check.checked || !!f.disabled);
                    };
                    exact.disabled = check.disabled = !!f.disabled;
                    updates.push(() => {
                        ct.textContent = ' ' + tr()[4];
                        title.textContent = tr()[5];
                    });
                    controls.set(f.key, () => check.checked ? (row.querySelector(':checked')?.value ? 'approximate: ' + row.querySelector(':checked').value : '') : exact.value);
                } else if (f.type === 'radio' && f.choiceStyle !== 'dropdown') {
                    const row = document.createElement('div');
                    row.className = 'choice-grid';
                    w.append(row);
                    opts.forEach((o, i) => {
                        const lab = document.createElement('label'),
                            r = document.createElement('input'),
                            t = document.createElement('span');
                        lab.className = 'choice-card';
                        r.type = 'radio';
                        r.name = 'choice_' + fields.length;
                        r.value = o;
                        r.required = !!f.required;
                        r.disabled = !!f.disabled;
                        r.checked = o === f.default;
                        lab.append(r);
                        if (f.iconCards) {
                            const icon = document.createElement('span');
                            icon.className = 'choice-icon';
                            icon.textContent = ({
                                male: '♂',
                                female: '♀'
                            })[String(o).toLowerCase()] || '✦';
                            lab.append(icon);
                        }
                        lab.append(t);
                        row.append(lab);
                        updates.push(() => t.textContent = optionLabel(o, i));
                    });
                    controls.set(f.key, () => row.querySelector(':checked')?.value || '');
                } else {
                    if (['select', 'radio', 'multiselect'].includes(f.type)) {
                        n = document.createElement('select');
                        n.multiple = f.type === 'multiselect';
                        if (!n.multiple) n.add(new Option('—', ''));
                        opts.forEach((o, i) => {
                            const op = new Option(o, o);
                            n.add(op);
                            updates.push(() => op.textContent = optionLabel(o, i));
                        });
                    } else if (f.type === 'textarea') n = document.createElement('textarea');
                    else {
                        n = document.createElement('input');
                        n.type = ['date', 'time', 'number', 'email', 'tel', 'password', 'range', 'checkbox'].includes(f.type) ? f.type : 'text';
                    }
                    n.required = !!f.required;
                    n.disabled = !!f.disabled;
                    n.readOnly = !!f.readonly;
                    n.value = f.default || '';
                    w.append(n);
                    if (f.type === 'location') attachLocationAutocomplete(n, c => selectedCoords = c);
                    updates.push(() => n.placeholder = translations().placeholder || f.placeholder || '');
                    controls.set(f.key, () => n.disabled ? undefined : n.multiple ? [...n.selectedOptions].map(o => o.value) : n.type === 'checkbox' ? n.checked : n.value);
                }
                const help = document.createElement('p');
                help.className = 'note';
                w.append(help);
                updates.push(() => {
                    l.textContent = translations().label || f.label || f.key;
                    help.textContent = translations().help || f.help || '';
                });
                fields.push({
                    f,
                    w,
                    updates
                });
            }
            $('lang').onchange = () => {
                fields.forEach(i => i.updates.forEach(fn => fn()));
                updateStep();
            };
            $('lang').onchange();
        }

        function sections() {
            return config.topics_config.filter(t => t.enabled !== false).map(t => {
                const title = (typeof t === 'string' ? t : t.title || '').trim();
                return [title, title];
            }).filter(([title]) => title !== '');
        }

        const MB=JSON.parse(document.getElementById('mbConfig').textContent);
        let mbCustomer=0, mbOrder=0, mbBusy=false, mbTimer, mbSearch=0;
        const mbKey=crypto.randomUUID();
        async function mbCall(action,data,signal){const u=new URL(MB.endpoint);const domainId=Number(MB.id); if(!Number.isSafeInteger(domainId)||domainId<1||Number($('mbDomainSelect')?.value)!==domainId)throw Error('Select an enabled Astro Domain and reload this page.'); u.searchParams.set('domain_id',String(domainId));u.searchParams.set('id',String(domainId));u.searchParams.set('action',action);const r=await fetch(u,{method:'POST',headers:{'Content-Type':'application/json','X-CSRF-Token':MB.csrf},body:JSON.stringify(data),signal});let j;try{j=await r.json();}catch(e){throw Error('Server returned an invalid response (HTTP '+r.status+'). Check PHP error logs.');}if(!r.ok||!j.success)throw Error(j.message||'Request failed');return j;}
        const mbList=$('mbSuggestions'), mbStatus=$('mbCustomerStatus');
        let mbSearchController=null, mbActiveField=null;
        function mbClose(){mbList.hidden=true;mbList.replaceChildren();mbActiveField?.setAttribute('aria-expanded','false');}
        function mbShow(input){input.parentElement.append(mbList);mbList.hidden=false;input.setAttribute('aria-expanded','true');}
        function mbMessage(input,message){mbList.replaceChildren();const el=document.createElement('div');el.className='mb-match-empty';el.textContent=message;mbList.append(el);mbShow(input);}
        for(const field of ['mbName','mbMobile']) {
          const input=$(field);
          input.addEventListener('input',()=>{
            mbCustomer=0;mbStatus.dataset.selected='false';mbStatus.textContent='New customer';clearTimeout(mbTimer);mbSearchController?.abort();mbClose();mbActiveField=input;
            const seq=++mbSearch,q=input.value.trim();if(q.length<2)return;
            mbTimer=setTimeout(async()=>{const controller=new AbortController();mbSearchController=controller;try{
              const u=new URL(MB.endpoint);u.searchParams.set('action','search');u.searchParams.set('q',q);
              const r=await fetch(u,{signal:controller.signal,cache:'no-store'});const j=await r.json();if(seq!==mbSearch)return;if(!r.ok||!j.success)throw Error(j.message || 'Search unavailable');
              mbList.replaceChildren();if(!j.customers?.length){mbMessage(input,'No existing customer · Create new customer');return;}
              for(const c of j.customers){const btn=document.createElement('button');btn.type='button';btn.className='mb-match';const avatar=document.createElement('span');avatar.className='mb-match-avatar';avatar.textContent=(c.name||'C').trim().charAt(0).toUpperCase()||'C';const info=document.createElement('span');info.className='mb-match-info';const name=document.createElement('strong');name.textContent=c.name||'Name not provided';const mobile=document.createElement('small');mobile.textContent=c.mobile||'Mobile not provided';const email=document.createElement('small');email.textContent=c.email||'Email not provided';info.append(name,mobile,email);const tag=document.createElement('span');tag.className='mb-match-tag';tag.textContent='Existing';btn.append(avatar,info,tag);btn.onclick=()=>{++mbSearch;mbSearchController?.abort();mbCustomer=Number(c.id);$('mbName').value=c.name||'';$('mbMobile').value=c.mobile||'';$('mbEmail').value=c.email||'';mbClose();mbStatus.dataset.selected='true';mbStatus.textContent='Existing customer selected · '+(c.name||c.mobile||c.email||'Customer')+(!c.name?' · Enter customer name':'');if(!c.name)$('mbName').focus();};mbList.append(btn);}mbShow(input);
            }catch(e){if(seq===mbSearch&&e.name!=='AbortError'){mbMessage(input,'Customer search unavailable. Try again.');mbError(e.message,'Customer search failed');}}},150);
          });input.addEventListener('keydown',e=>{if(e.key==='Escape'){++mbSearch;clearTimeout(mbTimer);mbSearchController?.abort();mbClose();}if(e.key==='ArrowDown'&&!mbList.hidden){e.preventDefault();mbList.querySelector('button')?.focus();}});
        }
        document.addEventListener('click',e=>{if(!mbList.contains(e.target)&&e.target!==$('mbName')&&e.target!==$('mbMobile')){++mbSearch;clearTimeout(mbTimer);mbSearchController?.abort();mbClose();}});
        async function llm(user,signal){const context=JSON.parse(user);if(!mbOrder){if(!$('mbPaidConfirm').checked)throw Error('Confirm payment first.');const j=await mbCall('save',{name:$('mbName').value,mobile:$('mbMobile').value,email:$('mbEmail').value,customer_id:mbCustomer,method:$('mbMethod').value,payment_status:$('mbPayment').value,reference:$('mbReference').value,context,request_key:mbKey},signal);mbOrder=j.order_id;for(const id of ['mbMethod','mbReference','mbPaidConfirm'])$(id).disabled=true;$('mbCustomerStatus').textContent='Billing saved #'+mbOrder;}const j=await mbCall('predict',{order_id:mbOrder,context},signal);return j.text;}
        async function runAll() {
            if(mbBusy||mbOrder)return; mbBusy=true; let completed=0; $('mbSend').hidden=true; $('mbSend').disabled=true; $('generate').disabled=true;
            const {
                A,
                ds
            } = LAST;
            const S = sections();
            const controller = new AbortController();
            ab = controller;
            const sig = controller.signal;
            $('preds').replaceChildren();
            $('preds').style.display = 'block';
            $('ld').style.display = 'block';
            $('lb').style.width = '0%';
            $('lp').textContent = '0%';
            $('ln').textContent = '0 / ' + S.length;

            const active = ds.find(d => A.now >= d.st && A.now < d.en);
            const bh = active && bhuktis(active).find(b => A.now >= b.st && A.now < b.en);
            const facts = approximateRun ?
                'No chart calculated: exact birth time unavailable. Do not infer chart positions.' :
                A.ctx +
                '\nDetected rules: ' + JSON.stringify(A.y) +
                '\nCurrent date (IST): ' + fd(A.now) +
                '\nCurrent Saturn sign: ' + RAE[Math.floor(sidLon('Saturn', A.now) / 30)] +
                '\nCurrent dasha: ' + (active ? PT[active.L] + ' ' + fd(active.st) + ' to ' + fd(active.en) : 'Unavailable') +
                '\nCurrent bhukti: ' + (bh ? PT[bh.L] + ' ' + fd(bh.st) + ' to ' + fd(bh.en) : 'Unavailable') +
                '\nOnly Saturn transit is calculated; other transit dates are unavailable.';

            const langCode = $('lang').value || 'en';
            const langLabel = $('lang').selectedOptions[0]?.textContent || 'English';

            try {
                for (let i = 0; i < S.length; i++) {
                    if (sig.aborted) break;
                    const topicTitle = S[i][0];
                    $('lc').textContent = topicTitle;
                    const panel = document.createElement('section');
                    panel.className = 'panel pred';
                    const h = document.createElement('h2');
                    h.textContent = topicTitle;
                    const body = document.createElement('div');
                    body.className = 'pt';
                    panel.append(h, body);
                    $('preds').append(panel);
                    try {
                        const vars = {
                            form_data: submitted,
                            calculated_data: facts,
                            selected_topic: topicTitle,
                            topic: topicTitle,
                            domain: $('domainTitle').textContent || '',
                            language_code: langCode,
                            language: langLabel,
                            current_date: fd(A.now)
                        };
                        const t = await llm(JSON.stringify(vars), sig);
                        if(!t.trim())throw Error('Empty AI response'); renderPrediction(body,t.trim()); completed++;
                    } catch (e) {
                        if (sig.aborted) break;
                        body.classList.add('failed');
                        body.textContent = 'Prediction unavailable: ' + e.message;
                        mbError(topicTitle + ': ' + e.message, 'Prediction failed');
                        if (!mbOrder) break;
                    }
                    if (sig.aborted) break;
                    const percent = Math.round((i + 1) / S.length * 100);
                    $('lb').style.width = percent + '%';
                    $('lp').textContent = percent + '%';
                    $('ln').textContent = (i + 1) + ' / ' + S.length;
                }
            } finally {
                if (ab === controller) $('ld').style.display = 'none'; mbBusy=false; if(!mbOrder) $('generate').disabled=false; if(mbOrder && S.length>0 && completed===S.length && !sig.aborted){$('mbSend').hidden=false;$('mbSend').disabled=false;$('mbSendStatus').textContent='All topics generated. Ready to send.';}
            }
        }
        $('mbSend').onclick=async()=>{const b=$('mbSend');if(b.disabled||!mbOrder)return;if(!confirm('Publish this report to the selected customer account?'))return;b.disabled=true;try{const j=await mbCall('send',{order_id:mbOrder});b.textContent='Saved to Customer';mbShareData=j.share;if(mbShareData && ['paid','free'].includes(mbShareData.payment)){$('mbShare').hidden=false;}$('mbSendStatus').textContent='Report published successfully · #'+j.report_id;}catch(e){b.disabled=false;$('mbSendStatus').textContent='';mbError(e.message,'Unable to send report');}};
        let mbShareData=null;
        function mbPaymentLines(s,l){const labels={ta:['பில்லிங் எண்','அறிக்கை எண்','கட்டண முறை','பரிவர்த்தனை எண்'],en:['Billing order','Report number','Payment method','Transaction reference'],hi:['बिलिंग क्रमांक','रिपोर्ट क्रमांक','भुगतान का तरीका','लेनदेन संदर्भ']}[l];const methods={cash:['ரொக்கம்','Cash','नकद'],gpay:['GPay','GPay','GPay'],phonepe:['PhonePe','PhonePe','PhonePe'],bank:['வங்கிப் பரிமாற்றம்','Bank transfer','बैंक ट्रांसफर'],razorpay:['Razorpay','Razorpay','Razorpay'],manual:['பிற முறை','Other','अन्य']};const i={ta:0,en:1,hi:2}[l];return [s.order_id?labels[0]+': '+s.order_id:'',s.report_id?labels[1]+': '+s.report_id:'',s.payment==='paid'&&methods[s.method]?labels[2]+': '+methods[s.method][i]:'',s.payment==='paid'&&s.reference?labels[3]+': '+s.reference:''].filter(Boolean);}

        function mbShareGenerate(){const s=mbShareData,l=$('mbShareLang').value;if(!s||!['paid','free'].includes(s.payment))return;const t={ta:['வணக்கம்','சேவை','உங்கள் அறிக்கை பதிவு செய்யப்பட்டுள்ளது.','உங்கள் கட்டணம் பெறப்பட்டது.','கட்டணம் நிலுவையில் உள்ளது.','பதிவு செய்த மொபைல் எண்ணில் உள்நுழைந்து பிறந்த தேதியைத் தேர்வு செய்யுங்கள்.','நன்றி'],en:['Hello','Service','Your report has been saved.','Your payment has been received.','Payment is pending.','Sign in with your registered mobile number and select your birth date.','Thank you'],hi:['नमस्ते','सेवा','आपकी रिपोर्ट सहेज दी गई है।','आपका भुगतान प्राप्त हो गया है।','भुगतान लंबित है।','पंजीकृत मोबाइल नंबर से लॉग इन करें और जन्म तिथि चुनें।','धन्यवाद']}[l];$('mbShareText').value=[t[0]+' '+(s.name||'')+',',t[2],t[1]+': '+s.domain,s.payment==='paid'?t[3]+' ₹'+(s.amount_paise/100).toFixed(2):'',...mbPaymentLines(s,l),'https://aaradhanai.in/report/'+encodeURIComponent(s.slug),t[5],t[6]+', AARADHANAI'].filter(Boolean).join('\n\n');}
        $('mbShare').onclick=()=>{if(!mbShareData||!['paid','free'].includes(mbShareData.payment))return;$('mbSharePhone').value=mbShareData.mobile||'';$('mbShareLang').value='ta';mbShareGenerate();$('mbShareDialog').showModal();};
        $('mbShareLang').onchange=mbShareGenerate;
        $('mbShareClose').onclick=()=>$('mbShareDialog').close();
        $('mbShareOpen').onclick=()=>{let n=$('mbSharePhone').value.replace(/[\s()-]/g,'');if(/^\d{10}$/.test(n))n='+91'+n;if(!/^\+?[1-9]\d{7,14}$/.test(n)||!$('mbShareText').value.trim())return mbError('Valid mobile and message required.');window.open('https://wa.me/'+n.replace(/^\+/,'')+'?text='+encodeURIComponent($('mbShareText').value),'_blank','noopener,noreferrer');};
        $('stop').onclick = () => ab && ab.abort();

        function render(R, name, place, date, time, gender) {
            const mo = R.P.Moon.l,
                mn = nak(mo),
                sn = nak(R.P.Sun.l),
                ls = Math.floor(R.lg / 30),
                ms = Math.floor(mo / 30),
                ln = nak(R.lg),
                A = analyse(R);
            const tn = R.ti <= 15 ? 'சுக்ல பக்ஷம் — ' + (R.ti == 15 ? 'பௌர்ணமி' : TI[R.ti - 1]) : 'கிருஷ்ண பக்ஷம் — ' + (R.ti == 30 ? 'அமாவாசை' : TI[R.ti - 16]);
            const rows = [
                ['Name / பெயர்', name],
                ['Date / Time', date + ' · ' + time],
                ['Place / இடம்', place],
                ['Ayanamsa / அயனாம்சம்', dms(ayan(R.jd)) + ' (Lahiri)'],
                ['Lagna / லக்கினம்', RA[ls] + ' / ' + RAE[ls] + ' · ' + dms(R.lg % 30) + ' · ' + NK[ln.i] + ' ' + ln.pada],
                ['Lagna lord / அதிபதி', LORD[ls]],
                ['Rasi / ராசி', RA[ms] + ' / ' + RAE[ms] + ' — ' + LORD[ms]],
                ['Nakshatra / நட்சத்திரம்', NK[mn.i] + ' (' + NKE[mn.i] + ') — Pada ' + mn.pada],
                ['Tithi / திதி', tn],
                ['Karana / கரணம்', R.ka],
                ['Nithya Yoga / யோகம்', R.yg],
                ['Vara / கிழமை', VA[R.wd]],
                ['Sun / சூரியன்', RA[Math.floor(R.P.Sun.l / 30)] + ' — ' + NK[sn.i]]
            ];
            $('prof').replaceChildren();
            rows.forEach(r => {
                const tr = $('prof').insertRow();
                const th = document.createElement('th');
                th.textContent = r[0];
                tr.append(th);
                tr.insertCell().textContent = r[1];
            });
            const nv = {};
            for (const k in R.P) nv[k] = Math.floor(R.P[k].l * 9 / 30) % 12;
            chart($('d1'), A.sg, ls, 'ராசி<br>D1');
            chart($('d9'), nv, Math.floor(R.lg * 9 / 30) % 12, 'நவாம்சம்<br>D9');
            $('pl_t').innerHTML = '<tr><th>Planet / கிரகம்</th><th>Longitude</th><th>Rasi</th><th>House</th><th>In sign</th><th>Nakshatra</th><th>Pada</th><th>Navamsa</th></tr>' + [
                ['Lagna', R.lg]
            ].concat(Object.keys(R.P).map(k => [k, R.P[k].l])).map(([k, l]) => {
                const n = nak(l);
                return '<tr><td>' + (k === 'Lagna' ? 'லக்கினம்' : PT[k]) + (R.P[k] && R.P[k].r && k !== 'Rahu' && k !== 'Ketu' ? ' (வ)' : '') + '</td><td>' + dms(l) + '</td><td>' + RA[Math.floor(l / 30)] + '</td><td>' + (k === 'Lagna' ? 1 : A.hs[k]) + '</td><td>' + dms(l % 30) + '</td><td>' + NK[n.i] + '</td><td>' + n.pada + '</td><td>' + RA[Math.floor(l * 9 / 30) % 12] + '</td></tr>';
            }).join('');
            $('refnote').textContent = '(வ) = வக்ரம் / retrograde. Rahu = mean node. Houses are whole-sign from Lagna.';
            $('yg').innerHTML = '<tr><th>Yoga / Dosha</th><th>Reason</th><th>Type</th></tr>' + A.y.map(a => '<tr><td>' + a[0] + '</td><td>' + a[1] + '</td><td>' + a[2] + '</td></tr>').join('');
            const ds = dashas(mo, R.jd);
            $('ds').innerHTML = '<tr><th>Mahadasha / தசை</th><th>Start</th><th>End</th><th>Years</th></tr>' + ds.map(d => '<tr' + (A.now >= d.st && A.now < d.en ? ' class="hl"' : '') + '><td>' + PT[d.L] + ' / ' + d.L + '</td><td>' + fd(d.st) + '</td><td>' + fd(d.en) + '</td><td>' + d.y + '</td></tr>').join('');
            $('bh').innerHTML = ds.map(d => '<div><b>' + PT[d.L] + '</b><table>' + bhuktis(d).map(b => '<tr' + (A.now >= b.st && A.now < b.en ? ' class="hl"' : '') + '><td>' + PT[b.L] + '</td><td>' + fd(b.st) + '</td><td>' + fd(b.en) + '</td></tr>').join('') + '</table></div>').join('');
            $('cvn').textContent = name;
            $('report').style.display = 'block';
            $('printReport').hidden = false;
            $('report').scrollIntoView({
                behavior: 'smooth'
            });
            LAST = {
                R,
                A,
                name,
                gender,
                ds
            };
            runAll();
        }

        $('f').onsubmit = async e => {
            e.preventDefault();
            try {
                if (!config) throw Error('Select a saved domain first');
                if (wizard && step < fields.length - 1) {
                    $('wizardNext').click();
                    return;
                }
                const invalid = fields.findIndex(i => !validField(i));
                if (invalid >= 0) {
                    step = invalid;
                    updateStep();
                    throw Error((fields[invalid]?.f?.label || 'Required field') + ': ' + tr()[12]);
                }
                if (!$('mbPaidConfirm').checked) throw Error('Confirm receipt of payment before generating the report.');
                if ($('mbMethod').value !== 'cash' && !$('mbReference').value.trim()) throw Error('Enter the actual payment transaction reference.');
                if (ab) ab.abort();
                submitted = Object.fromEntries([...controls].map(([k, get]) => [k, get()]));
                const get = (mapping, keys, type) => {
                    const f = config.form_config.find(f => f.mapping === mapping) || config.form_config.find(f => keys.includes(f.key)) || config.form_config.find(f => f.type === type);
                    return f ? submitted[f.key] : '';
                };
                const name = get('person.name', ['name', 'full_name'], 'text') || 'Customer',
                    date = get('birth.date', ['dob', 'birth_date'], 'date'),
                    time = get('birth.time', ['birth_time', 'time'], 'time'),
                    place = get('birth.place', ['birth_place', 'place'], 'location');
                if (!date || !time || !place) throw Error('Birth date, time and place are required.');
                approximateRun = String(time).startsWith('approximate:');
                submitted.birth_time_mode = approximateRun ? 'approximate' : 'exact';
                if (approximateRun) {
                    $('report').querySelectorAll(':scope > section.panel').forEach(el => el.hidden = true);
                    $('cvn').textContent = name;
                    $('report').style.display = 'block';
                    $('printReport').hidden = false;
                    LAST = {
                        R: null,
                        A: {
                            now: Date.now() / 864e5 + 2440587.5
                        },
                        name,
                        gender: submitted.gender || '',
                        ds: []
                    };
                    $('err').textContent = '';
                    runAll();
                    return;
                }
                $('report').querySelectorAll(':scope > section.panel').forEach(el => el.hidden = false);

                if (!selectedCoords) {
                    $('err').textContent = 'Resolving birth place...';
                    const results = await fetchLocations(String(place).trim());
                    if (!results.length) throw Error('Select a valid city from the suggestions.');
                    const [lon, lat] = results[0].geometry.coordinates;
                    const details = getLocationDetails(results[0].properties);
                    selectedCoords = {
                        name: details.display || String(place).trim(),
                        lat: Number(lat.toFixed(6)),
                        lon: Number(lon.toFixed(6))
                    };
                }

                submitted.birth_coordinates = {
                    latitude: selectedCoords.lat,
                    longitude: selectedCoords.lon
                };

                const [y, m, d] = date.split('-').map(Number),
                    [hh, mm, ss = 0] = time.split(':').map(Number);
                $('err').textContent = '';
                render(compute(y, m, d, hh, mm, ss, 5.5, selectedCoords.lat, selectedCoords.lon), name, selectedCoords.name, date, time, submitted.gender || '');
            } catch (e) {
                $('err').textContent = ''; mbError(e.message);
            }
        };

        try {
            const saved = MB.config;
            if (saved) loadConfig(saved);
            else { $('configStatus').textContent = 'No saved domain found.'; mbError(MB.pageError || 'No enabled Astro Domain found.'); }
        } catch (e) {
            $('err').textContent = ''; mbError(e.message);
        }
    