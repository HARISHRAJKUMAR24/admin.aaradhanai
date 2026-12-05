<?php
require_once __DIR__ . '/config/autoload.php';
requireAdminLogin();
$admin = getAuthenticatedAdmin();
date_default_timezone_set('Asia/Kolkata');
$today = date('Y-m-d');
// District headquarters PIN codes; custom PIN supports other towns.
$cities = ['Ariyalur' => '621704', 'Chengalpattu' => '603001', 'Chennai' => '600001', 'Coimbatore' => '641001', 'Cuddalore' => '607001', 'Dharmapuri' => '636701', 'Dindigul' => '624001', 'Erode' => '638001', 'Kallakurichi' => '606202', 'Kanchipuram' => '631501', 'Karur' => '639001', 'Krishnagiri' => '635001', 'Madurai' => '625001', 'Mayiladuthurai' => '609001', 'Nagapattinam' => '611001', 'Nagercoil (Kanyakumari)' => '629001', 'Namakkal' => '637001', 'Ooty (Nilgiris)' => '643001', 'Perambalur' => '621212', 'Pudukkottai' => '622001', 'Ramanathapuram' => '623501', 'Ranipet' => '632401', 'Salem' => '636001', 'Sivaganga' => '630561', 'Tenkasi' => '627811', 'Thanjavur' => '613001', 'Theni' => '625531', 'Thoothukudi' => '628001', 'Tiruchirappalli' => '620001', 'Tirunelveli' => '627001', 'Tirupathur' => '635601', 'Tiruppur' => '641601', 'Tiruvallur' => '602001', 'Tiruvannamalai' => '606601', 'Tiruvarur' => '610001', 'Vellore' => '632001', 'Viluppuram' => '605602', 'Virudhunagar' => '626001'];
$e = static fn($v) => htmlspecialchars((string)$v, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');

function calFetch($path)
{
    if (!function_exists('curl_init')) return ['error' => 'PHP cURL required'];
    $ch = curl_init('https://api.dharun.dev' . $path);
    curl_setopt_array($ch, [CURLOPT_RETURNTRANSFER => true, CURLOPT_CONNECTTIMEOUT => 8, CURLOPT_TIMEOUT => 25, CURLOPT_SSL_VERIFYPEER => true, CURLOPT_SSL_VERIFYHOST => 2, CURLOPT_FOLLOWLOCATION => false, CURLOPT_HTTPHEADER => ['Accept: application/json']]);
    $raw = curl_exec($ch);
    $status = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    $err = curl_error($ch);
    curl_close($ch);
    if ($raw === false) {
        error_log($err);
        return ['error' => 'API connection failed'];
    }
    $body = json_decode($raw, true);
    if ($status !== 200 || !is_array($body['data'] ?? null)) return ['error' => 'API HTTP ' . $status . ' / invalid data'];
    return ['data' => $body['data']];
}

if (($_GET['action'] ?? '') === 'calendar') {
    header('Content-Type: application/json; charset=UTF-8');
    header('Cache-Control: no-store');
    header('X-Content-Type-Options: nosniff');
    $date = $_GET['date'] ?? '';
    $pin = $_GET['pin'] ?? '';
    $valid = is_string($date) && preg_match('/^\d{4}-\d{2}-\d{2}$/D', $date) && checkdate((int)substr($date, 5, 2), (int)substr($date, 8, 2), (int)substr($date, 0, 4));
    if (!$valid || $date < '1950-01-01' || $date > '2100-12-31' || !is_string($pin) || !preg_match('/^[1-9]\d{5}$/D', $pin)) {
        http_response_code(400);
        echo json_encode(['error' => 'Invalid date or PIN']);
        exit;
    }
    if (session_status() !== PHP_SESSION_ACTIVE) session_start();
    $key = 'cal3:' . $date . ':' . $pin;
    $cached = $_SESSION['cal3'][$key] ?? null;
    if ($cached && $cached['until'] > time()) {
        session_write_close();
        echo json_encode($cached['value'], JSON_UNESCAPED_UNICODE);
        exit;
    }
    if (microtime(true) - ($_SESSION['cal3_last'] ?? 0) < 1) {
        session_write_close();
        http_response_code(429);
        echo json_encode(['error' => 'Please retry after one second']);
        exit;
    }
    $_SESSION['cal3_last'] = microtime(true);
    session_write_close();
    $p = calFetch('/v1/panchang/' . $date . '?' . http_build_query(['pincode' => $pin, 'tz' => 'Asia/Kolkata']));
    $f = calFetch('/v1/festivals/' . substr($date, 0, 4) . '?' . http_build_query(['month' => (int)substr($date, 5, 2), 'state' => 'TN']));
    if (isset($p['data']) && ($p['data']['date'] ?? null) !== $date) $p = ['error' => 'API date mismatch'];
    $out = ['panchang' => $p, 'festivals' => $f];
    if (isset($p['data'], $f['data'])) {
        session_start();
        $_SESSION['cal3'][$key] = ['until' => time() + 86400, 'value' => $out];
        while (count($_SESSION['cal3']) > 30) array_shift($_SESSION['cal3']);
        session_write_close();
    }
    echo json_encode($out, JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE);
    exit;
}
?>
<!DOCTYPE html>
<html lang="en">

<head><?php include __DIR__ . '/includes/header.php'; ?><title><?= getPageTitle('Tamil Daily Calendar') ?></title>
    <style>
        html,
        body {
            height: 100dvh;
            overflow: hidden
        }

        .cal-main {
            min-height: 0;
            display: flex;
            flex-direction: column;
            gap: 14px;
            padding: 18px;
            overflow: hidden
        }

        .cal-toolbar,
        .cal-card {
            background: white;
            border: 1px solid #e7e2da;
            border-radius: 14px;
            padding: 16px
        }

        .cal-toolbar {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 12px;
            flex-wrap: wrap
        }

        .cal-controls {
            display: flex;
            gap: 8px;
            flex-wrap: wrap;
            align-items: center
        }

        .cal-controls input,
        .cal-controls select,
        .cal-btn {
            border: 1px solid #ddd6cc;
            border-radius: 8px;
            padding: 8px 10px;
            font-size: 13px;
            background: white;
            color: #292524
        }

        .cal-btn {
            cursor: pointer
        }

        .cal-primary {
            background: #92400e;
            color: white;
            border-color: #92400e
        }

        .cal-layout {
            display: grid;
            grid-template-columns: minmax(0, 1fr) minmax(250px, 310px);
            gap: 14px;
            flex: 1;
            min-height: 0
        }

        .cal-left,
        .cal-right {
            min-height: 0;
            overflow: auto;
            display: flex;
            flex-direction: column;
            gap: 12px
        }

        .cal-card {
            flex-shrink: 0
        }

        .cal-title {
            font-size: 15px;
            font-weight: 700;
            margin-bottom: 12px;
            color: #78350f
        }

        .cal-grid {
            display: grid;
            grid-template-columns: repeat(2, minmax(0, 1fr));
            gap: 8px
        }

        .cal-item {
            background: #faf9f6;
            border: 1px solid #eee8df;
            border-radius: 9px;
            padding: 10px;
            min-width: 0
        }

        .cal-item small {
            display: block;
            color: #78716c;
            font-size: 12px;
            margin-bottom: 5px
        }

        .cal-item strong {
            font-size: 14px;
            overflow-wrap: anywhere;
            display: block
        }

        .cal-item p {
            font-size: 12px;
            margin-top: 4px;
            color: #57534e
        }

        .cal-date {
            text-align: center;
            padding: 14px 0
        }

        .cal-day {
            font-size: 76px;
            line-height: 1;
            font-weight: 750;
            color: #92400e
        }

        .cal-row {
            display: flex;
            justify-content: space-between;
            gap: 8px;
            align-items: center;
            padding: 9px 0;
            border-bottom: 1px solid #eee8df;
            font-size: 13px
        }

        .cal-row:last-child {
            border: 0
        }

        .cal-muted {
            font-size: 12px;
            color: #78716c
        }

        .cal-error {
            color: #b91c1c;
            font-size: 13px
        }

        .cal-festival {
            padding: 9px 0;
            border-bottom: 1px solid #eee8df;
            font-size: 13px
        }

        .cal-festival:last-child {
            border: 0
        }

        @media(max-width:1000px) {
            .cal-main {
                overflow: auto;
                display: block
            }

            .cal-layout {
                display: flex;
                flex-direction: column;
                margin-top: 12px
            }

            .cal-right {
                order: -1
            }

            .cal-left,
            .cal-right {
                overflow: visible
            }

            .cal-toolbar {
                position: sticky;
                top: 0;
                z-index: 5
            }
        }

        @media(max-width:480px) {
            .cal-main {
                padding: 10px
            }

            .cal-grid {
                grid-template-columns: 1fr
            }

            .cal-controls>* {
                max-width: 100%
            }
        }

        .cal-tabs {
            position: sticky;
            top: 0;
            z-index: 3;
            display: flex;
            gap: 6px;
            flex-wrap: wrap;
            background: #f6f4f0;
            padding: 4px 0 8px
        }

        .cal-tabs .active {
            background: #92400e;
            color: white
        }

        .cal-card[hidden] {
            display: none !important
        }

        .cal-right .cal-card:first-child {
            border-top: 5px solid #92400e
        }

        .cal-row strong {
            text-align: right
        }

        .cal-tabs button {
            flex: 1
        }

        .cal-left {
            scrollbar-gutter: stable
        }
    </style>
</head>

<body class="flex bg-[#f6f4f0] text-[#1f242d] overflow-hidden">
    <div id="sidebarOverlay" class="fixed inset-0 bg-black/50 z-30 hidden lg:hidden"></div><?php include __DIR__ . '/includes/sidebar.php'; ?><div class="flex-1 min-w-0 h-full flex flex-col overflow-hidden"><?php include __DIR__ . '/includes/topbar.php'; ?>
        <main class="cal-main flex-1">
            <header class="cal-toolbar">
                <div><small class="cal-muted">AARADHANAI</small>
                    <h1 class="text-xl font-bold" data-l="Daily Calendar|தினசரி காலண்டர்"></h1>
                </div>
                <div class="cal-controls"><select id="city" aria-label="District"><?php foreach ($cities as $name => $pin): ?><option value="<?= $e($pin) ?>" <?= $name === 'Thanjavur' ? 'selected' : '' ?>><?= $e($name) ?></option><?php endforeach; ?><option value="custom">Other town / PIN</option></select><input id="pin" aria-label="PIN code" inputmode="numeric" maxlength="6" hidden style="width:100px" placeholder="PIN code"><input id="date" aria-label="Date" type="date" min="1950-01-01" max="2100-12-31" value="<?= $e($today) ?>"><select id="lang" aria-label="Language">
                        <option value="ta">தமிழ்</option>
                        <option value="en">English</option>
                    </select><button id="today" class="cal-btn cal-primary" data-l="Today|இன்று"></button></div>
            </header>
            <div id="status" role="status" class="cal-muted"></div>
            <div class="cal-layout">
                <section class="cal-left custom-scroll">
                    <nav class="cal-tabs" aria-label="Calendar sections">
                        <button class="cal-btn" data-tab="daily" data-l="Daily|தினசரி"></button>
                        <button class="cal-btn" data-tab="advanced" data-l="Advanced|மேம்பட்ட"></button>
                        <button class="cal-btn" data-tab="muhurtham" data-l="Muhurtham|முகூர்த்தம்"></button>
                        <button class="cal-btn" data-tab="festivals" data-l="Festivals|பண்டிகைகள்"></button>
                    </nav>
                    <article class="cal-card" data-panel="daily">
                        <h2 class="cal-title" data-l="Sun & Moon|சூரியன் மற்றும் சந்திரன்"></h2>
                        <div id="sun" class="cal-grid"></div>
                    </article>
                    <article class="cal-card" data-panel="daily">
                        <h2 class="cal-title" data-l="Daily Panchangam|தினசரி பஞ்சாங்கம்"></h2>
                        <div id="anga" class="cal-grid"></div>
                    </article>
                    <article class="cal-card" data-panel="daily">
                        <h2 class="cal-title" data-l="Daily timings (IST)|தினசரி நேரங்கள் (IST)"></h2>
                        <div id="timings"></div>
                    </article>
                    <article class="cal-card" data-panel="festivals">
                        <h2 class="cal-title" data-l="Monthly festivals|மாதப் பண்டிகைகள்"></h2>
                        <div id="monthly"></div>
                    </article>
                    <article class="cal-card" data-panel="daily">
                        <h2 class="cal-title" data-l="Nalla Neram & Gowri Nalla Neram|நல்ல நேரம் & கௌரி நல்ல நேரம்"></h2>
                        <div id="traditional"></div>
                        <p class="cal-muted"><a href="https://calendar.goldenchennai.com/tamil-monthly-calendar/december-2026/" target="_blank" rel="noopener noreferrer">Golden Chennai calendar source</a></p>
                        <p class="cal-muted" data-l="Published Tamil calendar reference (not district-adjusted).|வெளியிடப்பட்ட தமிழ் காலண்டர் நேரம் (ஊர் சார்ந்த மாற்றம் இல்லை)."></p>
                    </article>
                    <article class="cal-card" data-panel="advanced">
                        <h2 class="cal-title" data-l="Advanced Panchangam & 12 Rasi Palan|மேம்பட்ட பஞ்சாங்கம் & இராசிபலன்"></h2>
                        <div id="advanced"></div>
                    </article>
                    <article class="cal-card" data-panel="muhurtham">
                        <h2 class="cal-title" data-l="Muhurtham|முகூர்த்தம்"></h2>
                        <div id="muhurtham"></div>
                        <p class="cal-muted" data-l="Marriage, housewarming and other ceremony dates require a verified annual calendar. Abhijit is not a marriage date.|திருமணம், புதுமனை புகுவிழா போன்ற முகூர்த்தங்களுக்கு சரிபார்க்கப்பட்ட ஆண்டு காலண்டர் தேவை."></p>
                    </article>
                    <p class="cal-muted">Source: <a href="https://api.dharun.dev/docs/panchang" target="_blank" rel="noopener">India API</a> · Lahiri · IST</p>
                </section>
                <aside class="cal-right custom-scroll">
                    <article class="cal-card">
                        <div class="cal-row"><button id="prev" class="cal-btn" aria-label="Previous day">‹</button><strong id="month"></strong><button id="next" class="cal-btn" aria-label="Next day">›</button></div>
                        <div class="cal-date">
                            <div id="day" class="cal-day"></div>
                            <h2 id="weekday" class="font-bold text-lg mt-2"></h2>
                            <p id="place" class="cal-muted mt-2"></p>
                        </div>
                        <div id="tamil"></div>
                    </article>
                    <article class="cal-card">
                        <h2 class="cal-title" data-l="Selected day festivals|இன்றைய பண்டிகைகள்"></h2>
                        <div id="daily"></div>
                    </article>
                </aside>
            </div>
        </main>
    </div>
    <script src="javascripts/main.js"></script>
    <script>
        (() => {
            'use strict';
            const $ = id => document.getElementById(id);
            let data = null,
                controller, timer;
            const today = <?= json_encode($today) ?>;
            const tr = (en, ta) => $('lang').value === 'ta' ? ta : en;
            let tab = 'daily';

            function showTab() {
                document.querySelectorAll('[data-panel]').forEach(n => n.hidden = n.dataset.panel !== tab);
                document.querySelectorAll('[data-tab]').forEach(n => {
                    n.classList.toggle('active', n.dataset.tab === tab);
                    n.setAttribute('aria-pressed', String(n.dataset.tab === tab));
                });
            }
            document.querySelectorAll('[data-tab]').forEach(n => n.onclick = () => {
                tab = n.dataset.tab;
                showTab();
                document.querySelector('.cal-left').scrollTop = 0;
            });

            const missing = () => tr('Not available', 'தகவல் இல்லை');
            const el = (tag, cls, text) => {
                const n = document.createElement(tag);
                n.className = cls;
                n.textContent = text ?? '';
                return n;
            };

            const names = {
                Ganda: 'கண்டம்',
                Vriddhi: 'விருத்தி',
                Balava: 'பாலவம்',
                Kaulava: 'கௌலவம்',
                Saubhagya: 'சௌபாக்கியம்',
                Naga: 'நாகம்',
                Bava: 'பவம்',
                Taitila: 'தைதுலம்',
                Gara: 'கரசை',
                Vanija: 'வணிசை',
                Vishti: 'பத்திரை',
                Shakuni: 'சகுனி',
                Chatushpada: 'சதுஷ்பாதம்',
                Kimstughna: 'கிம்ஸ்துக்னம்',
                Christmas: 'கிறிஸ்துமஸ்',
                Easter: 'ஈஸ்டர்'
            };
            const name = x => x ? tr(x.name ?? missing(), x.tamil ?? names[x.name] ?? x.name ?? missing()) : missing();

            // Date-specific published calendar reference; no extrapolation.
            const PRINTED_CALENDAR = {
                '2026-12-05': {
                    nallaM: '07:45 AM – 08:45 AM',
                    nallaE: '04:45 PM – 05:45 PM',
                    gowriM: '10:45 AM – 11:45 AM',
                    gowriE: '09:30 PM – 10:30 PM',
                    soolam: ['East', 'கிழக்கு'],
                    parigaram: ['Curd', 'தயிர்'],
                    muhurtham: false
                },
                '2026-12-06': {
                    nallaM: '07:45 AM – 08:45 AM',
                    nallaE: '03:15 PM – 04:15 PM',
                    gowriM: '10:45 AM – 11:45 AM',
                    gowriE: '01:30 PM – 02:30 PM',
                    soolam: ['West', 'மேற்கு'],
                    parigaram: ['Jaggery', 'வெல்லம்'],
                    muhurtham: false
                },
                '2026-12-07': {
                    nallaM: '06:15 AM – 07:15 AM',
                    nallaE: '04:45 PM – 05:45 PM',
                    gowriM: '09:15 AM – 10:15 AM',
                    gowriE: '07:30 PM – 08:30 PM',
                    soolam: ['East', 'கிழக்கு'],
                    parigaram: ['Curd', 'தயிர்'],
                    muhurtham: false
                },
                '2026-12-08': {
                    nallaM: '07:45 AM – 08:45 AM',
                    nallaE: '04:45 PM – 05:45 PM',
                    gowriM: '10:45 AM – 11:45 AM',
                    gowriE: '07:30 PM – 08:30 PM',
                    soolam: ['North', 'வடக்கு'],
                    parigaram: ['Milk', 'பால்'],
                    muhurtham: false
                }
            };

            const NAKSHATRAS = [
                ['Ashwini', 'அசுவினி'],
                ['Bharani', 'பரணி'],
                ['Krittika', 'கார்த்திகை'],
                ['Rohini', 'ரோகிணி'],
                ['Mrigashira', 'மிருகசீரிடம்'],
                ['Ardra', 'திருவாதிரை'],
                ['Punarvasu', 'புனர்பூசம்'],
                ['Pushya', 'பூசம்'],
                ['Ashlesha', 'ஆயில்யம்'],
                ['Magha', 'மகம்'],
                ['Purva Phalguni', 'பூரம்'],
                ['Uttara Phalguni', 'உத்திரம்'],
                ['Hasta', 'அஸ்தம்'],
                ['Chitra', 'சித்திரை'],
                ['Swati', 'சுவாதி'],
                ['Vishakha', 'விசாகம்'],
                ['Anuradha', 'அனுஷம்'],
                ['Jyeshtha', 'கேட்டை'],
                ['Mula', 'மூலம்'],
                ['Purva Ashadha', 'பூராடம்'],
                ['Uttara Ashadha', 'உத்திராடம்'],
                ['Shravana', 'திருவோணம்'],
                ['Dhanishta', 'அவிட்டம்'],
                ['Shatabhisha', 'சதயம்'],
                ['Purva Bhadrapada', 'பூரட்டாதி'],
                ['Uttara Bhadrapada', 'உத்திரட்டாதி'],
                ['Revati', 'ரேவதி']
            ];

            const SIGNS = [
                ['Mesha', 'மேஷம்'],
                ['Vrishabha', 'ரிஷபம்'],
                ['Mithuna', 'மிதுனம்'],
                ['Karka', 'கடகம்'],
                ['Simha', 'சிம்மம்'],
                ['Kanya', 'கன்னி'],
                ['Tula', 'துலாம்'],
                ['Vrishchika', 'விருச்சிகம்'],
                ['Dhanu', 'தனுசு'],
                ['Makara', 'மகரம்'],
                ['Kumbha', 'கும்பம்'],
                ['Meena', 'மீனம்']
            ];



            function time(v) {
                if (typeof v !== 'string' || !/^\d{4}-\d\d-\d\dT/.test(v)) return missing();
                const d = new Date(v);
                if (!Number.isFinite(+d)) return missing();
                const day = new Intl.DateTimeFormat('en-CA', {
                    timeZone: 'Asia/Kolkata',
                    year: 'numeric',
                    month: '2-digit',
                    day: '2-digit'
                }).format(d);
                return new Intl.DateTimeFormat('en-US', {
                    timeZone: 'Asia/Kolkata',
                    hour: '2-digit',
                    minute: '2-digit',
                    hour12: true
                }).format(d) + (day !== $('date').value ? ' (' + day + ')' : '');
            }

            function row(id, label, value, card = false) {
                const n = el('div', card ? 'cal-item' : 'cal-row');
                n.append(el(card ? 'small' : 'span', '', label), el('strong', '', value ?? missing()));
                $(id).append(n);
                return n;
            }

            function render() {
                document.querySelectorAll('[data-l]').forEach(n => n.textContent = tr(...n.dataset.l.split('|')));
                const d = new Date($('date').value + 'T12:00:00Z');
                if (!Number.isFinite(+d)) return;
                const locale = tr('en-GB', 'ta-IN');
                const langIdx = $('lang').value === 'ta' ? 1 : 0;

                $('day').textContent = d.getUTCDate();
                $('month').textContent = d.toLocaleDateString(locale, {
                    month: 'short',
                    year: 'numeric',
                    timeZone: 'UTC'
                });
                $('weekday').textContent = d.toLocaleDateString(locale, {
                    weekday: 'long',
                    timeZone: 'UTC'
                });

                ['sun', 'anga', 'timings', 'tamil', 'daily', 'monthly', 'traditional', 'advanced', 'muhurtham'].forEach(id => $(id).replaceChildren());
                $('place').textContent = '';
                showTab();

                const wk = PRINTED_CALENDAR[$('date').value] ?? {};
                row('traditional', tr('Nalla Neram (Morning)', 'நல்ல நேரம் (காலை)'), wk.nallaM);
                row('traditional', tr('Nalla Neram (Evening)', 'நல்ல நேரம் (மாலை)'), wk.nallaE);
                row('traditional', tr('Gowri Nalla Neram (Morning)', 'கௌரி நல்ல நேரம் (காலை)'), wk.gowriM);
                row('traditional', tr('Gowri Nalla Neram (Evening)', 'கௌரி நல்ல நேரம் (மாலை)'), wk.gowriE);


                row('advanced', tr('Soolam', 'சூலம்'), wk.soolam?.[langIdx]);
                row('advanced', tr('Traditional remedy', 'பரிகாரம்'), wk.parigaram?.[langIdx]);

                row('muhurtham', tr('Published Muhurtham date', 'முகூர்த்த நாள்'), wk.muhurtham === false ? tr('No', 'இல்லை') : missing());
                if (!data) return;
                const p = data.panchang?.data;
                if (p) {
                    $('place').textContent = p.place?.name ?? '';
                    row('tamil', tr('Tamil date', 'தமிழ் தேதி'), p.tamilMonth ? name(p.tamilMonth) + ' ' + (p.tamilMonth.day ?? missing()) : missing());
                    row('tamil', tr('Tamil year', 'தமிழ் வருடம்'), name(p.tamilYear));

                    for (const [k, en, ta] of [
                            ['sunrise', 'Sunrise', 'சூரிய உதயம்'],
                            ['sunset', 'Sunset', 'சூரிய அஸ்தமனம்'],
                            ['moonrise', 'Moonrise', 'சந்திர உதயம்'],
                            ['moonset', 'Moonset', 'சந்திர அஸ்தமனம்']
                        ]) row('sun', tr(en, ta), time(p[k]), true);

                    for (const [k, en, ta] of [
                            ['tithi', 'Tithi', 'திதி'],
                            ['nakshatra', 'Nakshatra', 'நட்சத்திரம்'],
                            ['yoga', 'Yoga', 'யோகம்'],
                            ['karana', 'Karana', 'கரணம்']
                        ]) {
                        const n = row('anga', tr(en, ta), '', true);
                        n.lastChild.remove();
                        for (const x of (Array.isArray(p[k]) ? p[k] : [])) {
                            n.append(el('strong', '', name(x)), el('p', '', tr('Until ', 'வரை ') + time(x.end)));
                        }
                        if (n.children.length === 1) n.append(el('strong', '', missing()));
                    }
                    row('anga', tr('Moon sign', 'சந்திர ராசி'), name(p.moonSign), true);
                    row('anga', tr('Sun sign', 'சூரிய ராசி'), name(p.sunSign), true);

                    for (const [k, en, ta] of [
                            ['rahuKalam', 'Rahu Kalam', 'ராகு காலம்'],
                            ['yamagandam', 'Yamagandam', 'எமகண்டம்'],
                            ['gulikaKalam', 'Gulikai', 'குளிகை'],
                            ['abhijitMuhurta', 'Abhijit Muhurta', 'அபிஜித் முகூர்த்தம்']
                        ]) row('timings', tr(en, ta), p[k] ? time(p[k].start) + ' – ' + time(p[k].end) : missing());
                } else $('sun').append(el('p', 'cal-error', data.panchang?.error ?? missing()));

                const range = x => x?.start && x?.end ? time(x.start) + ' – ' + time(x.end) : missing();
                row('muhurtham', tr('Selected day Abhijit', 'இன்றைய அபிஜித் முகூர்த்தம்'), range(p?.abhijitMuhurta));

                const moonIdx = SIGNS.findIndex(x => x[0].toLowerCase() === String(p?.moonSign?.name ?? '').toLowerCase() || x[1] === p?.moonSign?.tamil);
                row('advanced', tr('Chandrashtamam (from reported Moon sign)', 'சந்திராஷ்டமம் (சந்திர ராசி அடிப்படையில்)'), moonIdx < 0 ? missing() : SIGNS[(moonIdx + 5) % 12][langIdx]);

                for (const [key, en, ta] of [
                        ['durmuhurta', 'Durmuhurta', 'துர்முகூர்த்தம்'],
                        ['varjyam', 'Varjyam', 'வர்ஜ்யம்'],
                        ['hora', 'Hora', 'ஓரை']
                    ]) {
                    const values = Array.isArray(p?.[key]) ? p[key] : p?.[key] ? [p[key]] : [];
                    row('advanced', tr(en, ta), values.length ? values.map(x => range(x)).join(' / ') : missing());
                }

                // 12 Rasi Palan
                SIGNS.forEach((sign, i) => {
                    const palan = missing();
                    row('advanced', `${tr('Rasi Palan', 'இராசிபலன்')} · ${sign[langIdx]}`, palan);
                });

                const f = data.festivals?.data;
                if (Array.isArray(f)) {
                    const items = f.filter(x => typeof x.date === 'string' && x.date.startsWith($('date').value.slice(0, 7))).sort((a, b) => a.date.localeCompare(b.date));
                    for (const x of items) {
                        const label = name(x) + (x.kind === 'islamic' ? tr(' (expected)', ' (உத்தேசம்)') : '');
                        $('monthly').append(el('div', 'cal-festival', x.date + ' · ' + label));
                        if (x.date === $('date').value) $('daily').append(el('div', 'cal-festival', label));
                    }
                    for (const id of ['daily', 'monthly'])
                        if (!$(id).children.length) $(id).append(el('p', 'cal-muted', tr('No festivals returned', 'பண்டிகைகள் இல்லை')));
                } else
                    for (const id of ['daily', 'monthly']) $(id).append(el('p', 'cal-error', data.festivals?.error ?? missing()));
            }

            async function load() {
                const pin = $('city').value === 'custom' ? $('pin').value : $('city').value;
                if (!/^[1-9]\d{5}$/.test(pin) || !$('date').checkValidity() || !$('date').value) {
                    $('status').textContent = tr('Enter a valid date and PIN', 'சரியான தேதி மற்றும் அஞ்சல் குறியீட்டை உள்ளிடவும்');
                    return;
                }
                const c = new AbortController();
                controller = c;
                $('status').textContent = tr('Loading…', 'ஏற்றுகிறது…');
                try {
                    const u = new URL(location.href);
                    u.search = new URLSearchParams({
                        action: 'calendar',
                        date: $('date').value,
                        pin
                    });
                    const r = await fetch(u, {
                        signal: c.signal,
                        credentials: 'same-origin',
                        cache: 'no-store'
                    });
                    const j = await r.json();
                    if (!r.ok) throw Error(j.error ?? 'Request failed');
                    if (c.signal.aborted) return;
                    data = j;
                    render();
                    $('status').textContent = '';
                } catch (e) {
                    if (e.name !== 'AbortError') $('status').textContent = e.message;
                }
            }

            function schedule() {
                controller?.abort();
                clearTimeout(timer);
                data = null;
                render();
                timer = setTimeout(load, 1100);
            }
            $('city').onchange = () => {
                $('pin').hidden = $('city').value !== 'custom';
                schedule();
            };
            $('pin').oninput = schedule;
            $('date').onchange = schedule;
            $('lang').onchange = () => {
                try {
                    localStorage.setItem('calLang', $('lang').value);
                } catch {}
                render();
            };
            try {
                if (localStorage.getItem('calLang') === 'en') $('lang').value = 'en';
            } catch {}
            $('today').onclick = () => {
                $('date').value = today;
                schedule();
            };

            function move(n) {
                const d = new Date($('date').value + 'T12:00:00Z');
                if (!Number.isFinite(+d)) return;
                d.setUTCDate(d.getUTCDate() + n);
                const v = d.toISOString().slice(0, 10);
                if (v >= $('date').min && v <= $('date').max) {
                    $('date').value = v;
                    schedule();
                }
            }
            $('prev').onclick = () => move(-1);
            $('next').onclick = () => move(1);
            render();
            load();
        })();
    </script>
</body>

</html>