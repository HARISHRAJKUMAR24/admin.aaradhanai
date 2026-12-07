<?php
// Buffer bootstrap output for binary font responses.
if (isset($_GET['font'])) ob_start();
require_once __DIR__ . '/config/autoload.php';
requireAdminLogin();
if (!isSuperAdmin() && !canAccessPage('website-basic-settings')) {
    http_response_code(403);
    exit('Access denied');
}
if (session_status() !== PHP_SESSION_ACTIVE) session_start();
header('Cache-Control: no-store');
$_SESSION['theme_csrf'] ??= bin2hex(random_bytes(32));
function th($v): string
{
    return htmlspecialchars((string)$v, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}
$defaults = json_decode(file_get_contents(__DIR__ . '/config/theme-defaults.json'), true, 512, JSON_THROW_ON_ERROR);
$groups = json_decode(file_get_contents(__DIR__ . '/config/theme-groups.json'), true, 512, JSON_THROW_ON_ERROR);
$fonts = $db->query('SELECT id,name,format FROM website_theme_fonts ORDER BY id DESC')->fetchAll(PDO::FETCH_ASSOC);
$families = ['system' => 'System UI', 'arial' => 'Arial', 'georgia' => 'Georgia', 'verdana' => 'Verdana', 'times' => 'Times New Roman'];
foreach ($fonts as $f) $families['font_' . $f['id']] = $f['name'];
if (isset($_GET['font'])) {
    $id = filter_var($_GET['font'], FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
    if (!$id) {
        http_response_code(404);
        exit;
    }
    $q = $db->prepare('SELECT format,font_data FROM website_theme_fonts WHERE id=?');
    $q->execute([$id]);
    $f = $q->fetch(PDO::FETCH_ASSOC);
    if (!$f) {
        http_response_code(404);
        exit;
    }
    if (session_status() === PHP_SESSION_ACTIVE) session_write_close();
    if (is_resource($f['font_data'])) $f['font_data'] = stream_get_contents($f['font_data']);
    if (!is_string($f['font_data'])) {
        http_response_code(500);
        exit;
    }
    while (ob_get_level() > 0) ob_end_clean();
    header('Content-Type: ' . (['woff2' => 'font/woff2', 'woff' => 'font/woff', 'ttf' => 'font/ttf'][$f['format']] ?? 'application/octet-stream'));
    header('X-Content-Type-Options: nosniff');
    header('Content-Length: ' . strlen($f['font_data']));
    echo $f['font_data'];
    exit;
}
function themeClean(array $input, array $defaults, array $families): array
{
    $out = [];
    foreach ($defaults as $k => $v) {
        $x = $input[$k] ?? $v;
        if (is_string($v) && str_starts_with($v, '#')) $out[$k] = is_string($x) && preg_match('/^#[0-9a-fA-F]{6}$/D', $x) ? strtolower($x) : $v;
        elseif (str_ends_with($k, '_mode')) $out[$k] = in_array($x, ['solid', 'gradient'], true) ? $x : $v;
        elseif (str_ends_with($k, '_font')) $out[$k] = is_string($x) && isset($families[$x]) ? $x : $v;
        elseif (str_ends_with($k, '_angle')) $out[$k] = is_scalar($x) ? max(0, min(360, (int)$x)) : $v;
        else $out[$k] = is_scalar($x) && in_array((int)$x, [100, 200, 300, 400, 500, 600, 700, 800, 900], true) ? (int)$x : $v;
    }
    return $out;
}
$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        if (!is_string($_POST['csrf'] ?? null) || !hash_equals($_SESSION['theme_csrf'], $_POST['csrf'])) throw new RuntimeException('Invalid request. Refresh and try again.');
        $action = $_POST['action'] ?? '';
        if ($action === 'upload') {
            $f = $_FILES['font'] ?? [];
            $name = trim((string)($_POST['font_name'] ?? ''));
            if (!preg_match('/^[\p{L}\p{N} ._-]{1,100}$/uD', $name) || ($f['error'] ?? 1) !== UPLOAD_ERR_OK || !is_uploaded_file($f['tmp_name']) || $f['size'] > 2097152 || $f['size'] < 12) throw new RuntimeException('Choose a valid font name and file under 2 MB.');
            $data = file_get_contents($f['tmp_name']);
            $format = ['wOF2' => 'woff2', 'wOFF' => 'woff', "\x00\x01\x00\x00" => 'ttf'][substr($data, 0, 4)] ?? null;
            if (!$format || strtolower(pathinfo($f['name'], PATHINFO_EXTENSION)) !== $format) throw new RuntimeException('Only WOFF2, WOFF and TTF fonts are accepted.');
            $db->beginTransaction();
            $q = $db->prepare('INSERT INTO website_theme_fonts(name,format,font_data) VALUES(?,?,?)');
            $q->bindValue(1, $name);
            $q->bindValue(2, $format);
            $q->bindValue(3, $data, PDO::PARAM_LOB);
            $q->execute();
            // Apply the uploaded font to every typography role, preserving saved colors.
            $fontKey = 'font_' . $db->lastInsertId();
            $families[$fontKey] = $name;
            $raw = $db->query('SELECT theme_json FROM website_basic_settings WHERE id=1 FOR UPDATE')->fetchColumn();
            $saved = json_decode((string)$raw, true);
            $theme = themeClean(is_array($saved) ? $saved : [], $defaults, $families);
            foreach (['heading', 'subheading', 'paragraph', 'nav', 'button', 'footer'] as $role) {
                $theme[$role . '_font'] = $fontKey;
                $theme[$role . '_weight'] = 400;
            }
            $q = $db->prepare('INSERT INTO website_basic_settings(id,theme_json) VALUES(1,?) ON DUPLICATE KEY UPDATE theme_json=VALUES(theme_json)');
            $q->execute([json_encode($theme, JSON_THROW_ON_ERROR)]);
            $db->commit();
        } elseif (in_array($action, ['save', 'reset'], true)) {
            $theme = $action === 'reset' ? $defaults : themeClean(is_array($_POST['theme'] ?? null) ? $_POST['theme'] : [], $defaults, $families);
            $q = $db->prepare('INSERT INTO website_basic_settings(id,theme_json) VALUES(1,?) ON DUPLICATE KEY UPDATE theme_json=VALUES(theme_json)');
            $q->execute([json_encode($theme, JSON_THROW_ON_ERROR)]);
        } else throw new RuntimeException('Invalid action.');
        $_SESSION['theme_notice'] = $action === 'upload' ? 'Font uploaded and applied to all typography settings.' : 'Changes saved.';
        header('Location: ' . adminUrl('website-basic-settings'), true, 303);
        exit;
    } catch (Throwable $e) {
        if ($db->inTransaction()) $db->rollBack();
        error_log('Theme settings: ' . $e->getMessage());
        $error = $e instanceof PDOException ? 'Database operation failed.' : $e->getMessage();
    }
}
$raw = $db->query('SELECT theme_json FROM website_basic_settings WHERE id=1')->fetchColumn();
$theme = themeClean(json_decode((string)$raw, true) ?: [], $defaults, $families);
$notice = $_SESSION['theme_notice'] ?? '';
unset($_SESSION['theme_notice']);
$admin = getAuthenticatedUser();
?>
<!doctype html>
<html lang="en">

<head><?php include __DIR__ . '/includes/header.php'; ?><title><?= th(getPageTitle('Website Basic Settings')) ?></title>
    <style>
        .wbs * {
            box-sizing: border-box
        }

        .wbs h1 {
            font-size: 26px;
            font-weight: 750
        }

        .wbs h2 {
            font-size: 16px;
            font-weight: 700
        }

        .wbs p {
            margin: 6px 0
        }

        .wbs-layout {
            display: grid;
            grid-template-columns: minmax(0, 1fr) minmax(280px, .85fr);
            gap: 20px;
            align-items: start
        }

        .wbs-card {
            background: white;
            border: 1px solid #e7e5e4;
            border-radius: 14px;
            padding: 18px;
            margin-bottom: 14px
        }

        .wbs-fields {
            display: grid;
            grid-template-columns: repeat(2, minmax(0, 1fr));
            gap: 12px;
            margin-top: 12px
        }

        .wbs label {
            display: block;
            font-size: 12px;
            font-weight: 600
        }

        .wbs input,
        .wbs select {
            width: 100%;
            border: 1px solid #d6d3d1;
            border-radius: 7px;
            padding: 8px;
            background: white;
            margin-top: 5px
        }

        .wbs input[type=color] {
            height: 40px;
            padding: 4px;
            cursor: pointer
        }

        .wbs button,
        .wbs .link {
            padding: 9px 15px;
            border-radius: 8px;
            background: #78313c;
            color: white;
            font-weight: 650;
            cursor: pointer;
            border: 0
        }

        .wbs .secondary {
            background: #eee;
            color: #444
        }

        .wbs-preview {
            position: sticky;
            top: 0
        }

        .wbs-demo {
            border-radius: 12px;
            overflow: hidden;
            border: 1px solid #ddd
        }

        .wbs-demo header,
        .wbs-demo footer {
            padding: 18px
        }

        .wbs-demo section {
            padding: 24px 18px
        }

        .wbs-demo h2 {
            font-size: 26px;
            line-height: 1.2
        }

        .wbs-demo h3 {
            font-size: 17px;
            margin: 10px 0
        }

        .wbs-demo button {
            margin: 10px 0
        }

        .wbs-toolbar {
            display: flex;
            gap: 8px;
            flex-wrap: wrap;
            margin: 14px 0
        }

        .wbs small {
            color: #78716c
        }

        .wbs details summary {
            cursor: pointer;
            font-weight: 700
        }

        .wbs details[open] summary {
            margin-bottom: 12px
        }

        .wbs .swatches {
            display: flex;
            gap: 8px
        }

        .wbs .swatches span {
            padding: 8px;
            border-radius: 6px;
            color: white;
            text-shadow: 0 1px 3px black
        }

        .wbs .msg {
            padding: 12px;
            background: #fef3c7;
            border-radius: 8px;
            margin: 12px 0
        }

        /* Font Upload Header */
        .wbs-font-header {
            display: flex;
            align-items: center;
            justify-content: space-between;
            flex-wrap: wrap;
            gap: 10px;
            margin-bottom: 12px;
        }

        .wbs-font-header h2 {
            margin: 0;
        }

        /* Download Now Button */
        .wbs-download-btn {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 8px;
            padding: 8px 14px;
            background: #fff7ed;
            color: #b45309;
            border: 1px solid #fed7aa;
            border-radius: 7px;
            font-size: 12px;
            font-weight: 600;
            text-decoration: none;
            white-space: nowrap;
            transition: all .2s ease;
        }

        .wbs-download-btn svg {
            width: 15px;
            height: 15px;
            flex-shrink: 0;
        }

        .wbs-download-btn:hover {
            background: #b45309;
            color: #ffffff;
            border-color: #b45309;
        }

        .wbs-download-btn:focus-visible {
            outline: 2px solid #b45309;
            outline-offset: 3px;
        }

        .wbs-font-card {
            margin-top: 14px;
        }

        .wbs-upload-btn {
            margin-top: 10px;
        }

        /* Force live preview typography */

        #demo h2,
        #demo h3,
        #demo p,
        #demo button,
        #demo header,
        #demo footer {
            font-synthesis: weight style;
        }

        #demoNav strong,
        #demoNav span,
        #demoFooter strong,
        #demoFooter p,
        #demoFooter span,
        #demoPopup p,
        #demoBody .swatches span {
            font-family: inherit !important;
            font-weight: inherit !important;
        }

        @media(max-width:1050px) {
            .wbs-layout {
                grid-template-columns: 1fr
            }

            .wbs-preview {
                position: static;
                grid-row: 1
            }
        }

        @media(max-width:420px) {
            .wbs-fields {
                grid-template-columns: 1fr
            }
        }

        /* Keep preview descendants on their selected typography role. */
        .wbs-demo #demoNav strong,
        .wbs-demo #demoNav span,
        .wbs-demo #demoFooter strong,
        .wbs-demo #demoFooter p,
        .wbs-demo #demoFooter span,
        .wbs-demo .swatches span,
        .wbs-demo #demoPopup p {
            font-family: inherit !important;
            font-weight: inherit !important;
        }

        .wbs-demo {
            font-synthesis: weight style;
        }
    </style>
</head>

<body class="h-screen overflow-hidden flex bg-[#f6f4f0] text-[#1f242d]">
    <?php include __DIR__ . '/includes/sidebar.php'; ?><div class="flex-1 min-w-0 flex flex-col h-screen"><?php include __DIR__ . '/includes/topbar.php'; ?>
        <main class="flex-1 overflow-y-auto p-4 sm:p-7 wbs">
            <h1>Website Basic Settings</h1>
            <p>Global colors, gradients and typography. Manage your website theme and preview changes before saving.</p>
            <?php if ($error || $notice): ?><div class="msg" role="status"><?= th($error ?: $notice) ?></div><?php endif; ?>
            <div class="wbs-layout">
                <div>
                    <form method="post" id="themeForm"><input type="hidden" name="csrf" value="<?= th($_SESSION['theme_csrf']) ?>">
                        <div class="wbs-toolbar"><button name="action" value="save">Save settings</button><button class="secondary" name="action" value="reset" onclick="return confirm('Restore original theme colors and fonts?')">Reset defaults</button></div>
                        <?php foreach ($groups as $title => $fields): ?><details class="wbs-card" open>
                                <summary><?= th($title) ?></summary>
                                <div class="wbs-fields">
                                    <?php foreach ($fields as $key => $default): ?><label><?= th(ucwords(str_replace('_', ' ', $key))) ?><input type="color" name="theme[<?= th($key) ?>]" data-key="<?= th($key) ?>" value="<?= th($theme[$key]) ?>"><small data-hex="<?= th($key) ?>"><?= th($theme[$key]) ?></small></label><?php endforeach; ?>
                                    <?php $prefix = ['Navbar' => 'nav', 'Navbar button' => 'nav_button', 'Website buttons' => 'button', 'Footer' => 'footer', 'Astro popup' => 'popup'][$title] ?? null;
                                    if ($prefix): ?><label>Background style<select data-key="<?= $prefix ?>_mode" name="theme[<?= $prefix ?>_mode]"><?php foreach (['solid', 'gradient'] as $mode): ?><option <?= $theme[$prefix . '_mode'] === $mode ? 'selected' : '' ?>><?= $mode ?></option><?php endforeach; ?></select></label><label>Gradient angle<input type="number" min="0" max="360" data-key="<?= $prefix ?>_angle" name="theme[<?= $prefix ?>_angle]" value="<?= $theme[$prefix . '_angle'] ?>"></label><?php endif; ?></div>
                            </details><?php endforeach; ?>
                        <details class="wbs-card" open>
                            <summary>Typography</summary>
                            <div class="wbs-fields"><?php foreach (['heading', 'subheading', 'paragraph', 'nav', 'button', 'footer'] as $role): ?><label><?= ucfirst($role) ?> font<select data-key="<?= $role ?>_font" name="theme[<?= $role ?>_font]"><?php foreach ($families as $key => $name): ?><option value="<?= th($key) ?>" <?= $theme[$role . '_font'] === $key ? 'selected' : '' ?>><?= th($name) ?></option><?php endforeach; ?></select></label><label><?= ucfirst($role) ?> weight<select data-key="<?= $role ?>_weight" name="theme[<?= $role ?>_weight]"><?php for ($w = 100; $w <= 900; $w += 100): ?><option <?= $theme[$role . '_weight'] === $w ? 'selected' : '' ?>><?= $w ?></option><?php endfor; ?></select></label><?php endforeach; ?></div>
                        </details><button name="action" value="save">Save settings</button>
                    </form>
                    <div class="wbs-card wbs-font-card">

                        <div class="wbs-font-header">

                            <h2>Upload local font</h2>

                            <a href="https://fonts.google.com/"
                                target="_blank"
                                rel="noopener noreferrer"
                                class="wbs-download-btn">

                                Download Now

                                <svg viewBox="0 0 24 24"
                                    fill="none"
                                    stroke="currentColor"
                                    stroke-width="2"
                                    stroke-linecap="round"
                                    stroke-linejoin="round"
                                    aria-hidden="true">

                                    <path d="M7 17 17 7" />
                                    <path d="M7 7h10v10" />

                                </svg>

                            </a>

                        </div>

                        <p>
                            Download a licensed font from Google Fonts,
                            extract the ZIP and upload an individual font.
                            Save your color and gradient edits before uploading.
                            Uploading a font automatically applies it to all
                            six typography roles at weight 400.
                        </p>

                        <form method="post" enctype="multipart/form-data">

                            <input type="hidden"
                                name="csrf"
                                value="<?= th($_SESSION['theme_csrf']) ?>">

                            <label>
                                Font display name

                                <input
                                    name="font_name"
                                    maxlength="100"
                                    placeholder="Enter font name"
                                    required>
                            </label>

                            <label>
                                Font file (max 2 MB)

                                <input
                                    type="file"
                                    name="font"
                                    accept=".woff2,.woff,.ttf"
                                    required>
                            </label>

                            <button
                                name="action"
                                value="upload"
                                class="wbs-upload-btn">

                                Upload font

                            </button>

                        </form>

                    </div>
                </div>
                <aside class="wbs-preview wbs-card">
                    <h2>Live website preview</h2>
                    <p><small>Illustrative preview · not the published website</small></p>
                    <p id="previewFontStatus" role="status" aria-live="polite" style="font-size:12px;overflow-wrap:anywhere"></p>
                    <div class="wbs-demo" id="demo">
                        <header id="demoNav" style="display:flex;align-items:center;justify-content:space-between;gap:8px"><span>☰</span><strong>AARADHANAI</strong><button id="demoNavButton" style="font-size:10px;padding:7px">Get My Report →</button></header>
                        <section id="demoBody">
                            <div class="swatches"><span id="primary">Primary</span><span id="secondary">Secondary</span></div>
                            <h2 id="demoHeading">Discover your horoscope</h2>
                            <h3 id="demoSub">Traditional Vedic astrology</h3>
                            <p id="demoPara">Explore your birth chart and personal interpretations. உங்கள் ஜாதக பலன்கள்.</p><button id="demoButton">Explore predictions →</button>
                            <div id="demoPopup" style="padding:14px;border-radius:12px;margin-top:12px">
                                <div id="demoHero" style="padding:18px;text-align:center;border-radius:8px"><span id="orbit" style="display:inline-grid;place-items:center;border:2px solid;border-radius:50%;width:55px;height:55px">✧</span>
                                    <p>AARADHANAI</p>
                                </div>
                                <p id="demoLink" style="padding:9px;border-radius:6px;border:1px solid">Privacy Policy →</p>
                            </div>
                        </section>
                        <footer id="demoFooter"><strong id="demoFooterHeading">AARADHANAI</strong>
                            <p>Traditional Vedic astrology</p><span id="demoFooterLink">Privacy Policy · Terms</span>
                        </footer>
                    </div>
                </aside>
            </div>
        </main>
    </div>
    <script>
        (() => {
            const $ = id => document.getElementById(id),
                fields = [...document.querySelectorAll('#themeForm [data-key]')];
            const fonts = {
                system: 'system-ui',
                arial: 'Arial',
                georgia: 'Georgia',
                verdana: 'Verdana',
                times: 'Times New Roman'
            };

            const fontCache = new Map();
            let previewRevision = 0;

            function loadPreviewFont(key) {
                if (fontCache.has(key)) return fontCache.get(key);
                const task = (async () => {
                    const url = new URL(window.location.href);
                    url.hash = '';
                    url.searchParams.set('font', key.slice(5));
                    const response = await fetch(url, {
                        credentials: 'same-origin',
                        cache: 'no-store'
                    });
                    if (!response.ok) throw new Error('HTTP ' + response.status);
                    const bytes = await response.arrayBuffer();
                    const signature = new Uint8Array(bytes.slice(0, 4));
                    const tag = String.fromCharCode(...signature);
                    if (!(tag === 'wOFF' || tag === 'wOF2' || tag === '\x00\x01\x00\x00')) {
                        throw new Error('Server returned non-font data (check login or routing)');
                    }
                    const face = new FontFace('preview_' + key, bytes, {
                        weight: '400',
                        style: 'normal'
                    });
                    await face.load();
                    document.fonts.add(face);
                    return face;
                })();
                fontCache.set(key, task);
                task.catch(() => fontCache.delete(key));
                return task;
            }

            function updateFontStatus(t) {
                const revision = ++previewRevision;
                const keys = [...new Set(['heading', 'subheading', 'paragraph', 'nav', 'button', 'footer']
                    .map(role => t[role + '_font']).filter(key => /^font_[0-9]+$/.test(key)))];
                const status = $('previewFontStatus');
                if (!keys.length) {
                    status.textContent = 'System fonts ready';
                    return;
                }
                status.style.color = '#78716c';
                status.textContent = 'Loading selected fonts…';
                Promise.all(keys.map(async key => {
                    try {
                        await loadPreviewFont(key);
                        return null;
                    } catch (error) {
                        return key + ': ' + error.message;
                    }
                })).then(results => {
                    if (revision !== previewRevision) return;
                    const errors = results.filter(Boolean);
                    status.style.color = errors.length ? '#b91c1c' : '#166534';
                    status.textContent = errors.length ? 'Font preview failed: ' + errors.join('; ') : 'Selected fonts loaded successfully';
                });
            }

            function render() {
                const t = Object.fromEntries(fields.map(e => [e.dataset.key, e.value]));
                updateFontStatus(t);
                for (const e of fields) {
                    const h = document.querySelector('[data-hex="' + e.dataset.key + '"]');
                    if (h) h.textContent = e.value;
                }
                const bg = (k, mid = false) => t[k + '_mode'] === 'solid' ? t[k + '_start'] : `linear-gradient(${Number(t[k+'_angle'])||0}deg,${t[k+'_start']},${mid?t[k+'_middle']+(k==='nav_button'?' 55%':'')+',':''}${t[k+'_end']})`;
                const style = (id, properties) => {
                    const element = $(id);
                    if (!element) return;
                    for (const [key, value] of Object.entries(properties)) {
                        if (value == null) continue;
                        if (key === 'fontFamily' || key === 'fontWeight') {
                            element.style.setProperty(key === 'fontFamily' ? 'font-family' : 'font-weight', String(value), 'important');
                        } else {
                            element.style[key] = value;
                        }
                    }
                };
                const font = k => {
                    const selected = t[k + '_font'] || 'system';
                    const weight = t[k + '_weight'] || '400';
                    const custom = /^font_[0-9]+$/.test(selected);

                    return {
                        fontFamily: custom ? `"preview_${selected}", system-ui, sans-serif` : (fonts[selected] || 'system-ui') + (['georgia', 'times'].includes(selected) ? ', serif' : ', sans-serif'),
                        fontWeight: weight
                    };
                };
                style('demoNav', {
                    background: bg('nav', true),
                    color: t.nav_text,
                    borderBottom: '1px solid ' + t.nav_border,
                    ...font('nav')
                });
                style('demoNavButton', {
                    background: bg('nav_button', true),
                    color: t.nav_button_text,
                    border: '1px solid ' + t.nav_button_border,
                    boxShadow: '0 3px ' + t.nav_button_shadow,
                    ...font('button')
                });
                style('demoBody', {
                    background: t.background,
                    color: t.paragraph,
                    ...font('paragraph')
                });
                style('primary', {
                    background: t.primary
                });
                style('secondary', {
                    background: t.secondary
                });
                style('demoHeading', {
                    color: t.heading,
                    ...font('heading')
                });
                style('demoSub', {
                    color: t.subheading,
                    ...font('subheading')
                });
                style('demoPara', {
                    color: t.paragraph,
                    ...font('paragraph')
                });
                style('demoButton', {
                    background: bg('button'),
                    color: t.button_text,
                    border: '1px solid ' + t.button_border,
                    boxShadow: '0 3px ' + t.button_shadow,
                    ...font('button')
                });
                style('demoPopup', {
                    background: bg('popup'),
                    color: t.popup_text,
                    boxShadow: '0 4px ' + t.popup_shadow,
                    border: '1px solid ' + t.border
                });
                style('demoHero', {
                    background: `radial-gradient(ellipse,${t.popup_hero_start},${t.popup_hero_middle} 65%,${t.popup_hero_end})`,
                    color: t.popup_brand
                });
                style('orbit', {
                    borderColor: t.popup_orbit
                });
                style('demoLink', {
                    background: `linear-gradient(145deg,${t.popup_link_start},${t.popup_link_end})`,
                    borderColor: t.popup_link_border,
                    boxShadow: '0 3px ' + t.popup_link_shadow,
                    color: t.popup_text
                });
                style('demoFooter', {
                    background: bg('footer'),
                    color: t.footer_text,
                    borderTop: '1px solid ' + t.footer_border,
                    ...font('footer')
                });
                style('demoFooterHeading', {
                    color: t.footer_heading
                });
                style('demoFooterLink', {
                    color: t.footer_link
                });
            }
            fields.forEach(e => {
                e.addEventListener('input', render);
                e.addEventListener('change', render);
            });
            render();
        })();
    </script>
</body>

</html>