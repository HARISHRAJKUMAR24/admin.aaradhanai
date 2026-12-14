<?php
require_once __DIR__ . '/config/autoload.php';
requireAdminLogin();
$admin = getAuthenticatedUser();
// Configuration metadata is restricted to super administrators.
if (!isSuperAdmin()) {
    http_response_code(403);
    exit('Access denied');
}
header('Cache-Control: no-store, private');
function aioH($v): string
{
    return htmlspecialchars((string)$v, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}
function aioText($v): string
{
    return is_string($v) ? trim($v) : '';
}

$specs = ['domain' => ['astro_domains', 'ai_config', 'ai_api_key_encrypted', ' WHERE trash_status=0'], 'tool' => ['addon_tools', 'config_json', 'api_key_encrypted', '']];
$bases = ['gemini' => ['https://generativelanguage.googleapis.com/v1beta'], 'openai' => ['https://api.openai.com/v1'], 'anthropic' => ['https://api.anthropic.com/v1'], 'deepseek' => ['https://api.deepseek.com', 'https://api.deepseek.com/v1'], 'groq' => ['https://api.groq.com/openai/v1'], 'mistral' => ['https://api.mistral.ai/v1', 'https://api.mistral.ai/openai/v1'], 'xai' => ['https://api.x.ai/v1'], 'openrouter' => ['https://openrouter.ai/api/v1'], 'together' => ['https://api.together.xyz/v1'], 'perplexity' => ['https://api.perplexity.ai']];
function aioProvider(string $p): string
{
    $p = strtolower(trim($p));
    return ['google' => 'gemini', 'google gemini' => 'gemini', 'chatgpt' => 'openai', 'claude' => 'anthropic', 'grok' => 'xai'][$p] ?? $p;
}
$_SESSION['aio_csrf'] ??= bin2hex(random_bytes(32));
function aioLoad(PDO $db, array $specs, bool $lock = false): array
{
    $out = [];
    foreach ($specs as $kind => [$table, $col, $key, $where]) {
        $q = $db->query("SELECT id,name,$col AS config,$key AS secret FROM $table$where ORDER BY id" . ($lock ? ' FOR UPDATE' : ''));
        foreach ($q as $r) {
            $c = json_decode((string)$r['config'], false);
            if (!is_object($c)) continue;
            $e = $kind === 'tool' ? ($c->engine ?? null) : $c;
            if (!is_object($e) || aioText($e->name ?? '') === '') continue;
            $out[$kind . ':' . $r['id']] = ['kind' => $kind, 'id' => (int)$r['id'], 'service' => $r['name'], 'hint' => aioText($e->name), 'provider_label' => aioText($e->provider ?? ''), 'provider' => aioProvider(aioText($e->provider ?? '')), 'base_url' => rtrim(aioText($e->base_url ?? ''), '/'), 'model' => aioText($e->model ?? ''), 'saved' => !empty($r['secret']), 'version' => hash('sha256', (string)$r['config'] . "\0" . (string)$r['secret']), 'config' => $c];
        }
    }
    return $out;
}
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    header('Content-Type: application/json; charset=utf-8');
    try {
        $in = json_decode(file_get_contents('php://input'), true, 16, JSON_THROW_ON_ERROR);
        if (!is_string($in['csrf'] ?? null) || !hash_equals($_SESSION['aio_csrf'], $in['csrf'])) throw new InvalidArgumentException('Invalid session. Reload the page.');
        if (($in['confirmed'] ?? false) !== true) throw new InvalidArgumentException('Confirmation required.');
        $hint = aioText($in['hint'] ?? '');
        $provider = aioProvider(aioText($in['provider'] ?? ''));
        $base = rtrim(aioText($in['base_url'] ?? ''), '/');
        $model = aioText($in['model'] ?? '');
        $key = aioText($in['api_key'] ?? '');
        if ($hint === '' || !isset($bases[$provider]) || !in_array($base, $bases[$provider], true) || !preg_match('~^[A-Za-z0-9][A-Za-z0-9._:/-]{0,199}$~D', $model)) throw new InvalidArgumentException('Choose a supported provider, matching HTTPS API URL and valid model ID.');
        if (!is_string($in['api_key'] ?? null) || strlen($key) > 4096 || preg_match('/[\x00-\x20\x7f]/', $key)) throw new InvalidArgumentException('Invalid API key.');
        $targets = $in['targets'] ?? null;
        if (!is_array($targets) || !$targets || count($targets) > 2000) throw new InvalidArgumentException('Select services to update.');
        $db->beginTransaction();
        $all = aioLoad($db, $specs, true);
        $matched = array_filter($all, fn($r) => $r['hint'] === $hint);
        foreach ($targets as $id => $version) {
            $r = $matched[$id] ?? null;
            if (!$r || !is_string($version) || !hash_equals($r['version'], $version)) throw new InvalidArgumentException('Configuration changed. Reload and review again.');
            if ($key === '' && (!$r['saved'] || $r['provider'] !== $provider || $r['base_url'] !== $base)) throw new InvalidArgumentException('A new API key is required for missing keys or provider / endpoint changes.');
        }
        $encrypted = $key !== '' ? encryptApiKey($key) : null;
        foreach ($targets as $id => $version) {
            $r = $matched[$id];
            [$table, $col, $secret] = $specs[$r['kind']];
            $c = $r['config'];
            $e = $r['kind'] === 'tool' ? $c->engine : $c;
            $e->provider = $provider;
            $e->base_url = $base;
            $e->model = $model;
            $json = json_encode($c, JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
            $sql = "UPDATE $table SET $col=?" . ($encrypted !== null ? ", $secret=?" : '') . ' WHERE id=?';
            $args = [$json];
            if ($encrypted !== null) $args[] = $encrypted;
            $args[] = $r['id'];
            $db->prepare($sql)->execute($args);
        }
        $db->commit();
        echo json_encode(['success' => true, 'count' => count($targets)]);
    } catch (Throwable $e) {
        if ($db->inTransaction()) $db->rollBack();
        http_response_code(400);
        error_log('AI global edit failed: ' . get_class($e));
        echo json_encode(['success' => false, 'message' => $e instanceof InvalidArgumentException ? $e->getMessage() : 'Update failed. No changes saved.']);
    }
    exit;
}
$globalRows = [];
try {
    foreach (aioLoad($db, $specs) as $id => $r) {
        unset($r['config']);
        $globalRows[$id] = $r;
    }
} catch (Throwable $e) {
    $globalRows = [];
    error_log('AI global overview unavailable');
}

$items = [];
$errors = [];
foreach ([['Astro Domain', 'astro_domains', 'ai_config', 'WHERE trash_status=0', 'edit-astro-domain.php'], ['Addon Tool', 'addon_tools', 'config_json', '', 'edit-addon-tool.php']] as [$source, $table, $column, $where, $edit]) {
    try {
        $q = $db->query("SELECT id,name,publish_status,$column AS config FROM $table $where ORDER BY id DESC");
        while ($r = $q->fetch(PDO::FETCH_ASSOC)) {
            $c = json_decode((string)$r['config'], true);
            $c = $source === 'Addon Tool' ? ($c['engine'] ?? []) : $c;
            if (!is_array($c)) $c = [];
            $items[] = ['hint' => aioText($c['name'] ?? ''), 'provider' => aioText($c['provider'] ?? ''), 'model' => aioText($c['model'] ?? ''), 'service' => $r['name'], 'source' => $source, 'status' => $r['publish_status'], 'url' => $edit . '?id=' . (int)$r['id']];
        }
    } catch (Throwable $e) {
        $errors[] = $source;
        error_log('AI overview query failed: ' . get_class($e));
    }
}
usort($items, static fn($a, $b) => strcasecmp($a['hint'], $b['hint']) ?: strcasecmp($a['service'], $b['service']));
$providers = array_values(array_unique(array_filter(array_column($items, 'provider'))));
natcasesort($providers);
?>
<!doctype html>
<html lang="en">

<head><?php include_once __DIR__ . '/includes/header.php'; ?><title><?= aioH(getPageTitle('AI Overview')) ?></title>
    <style>
        .aio {
            max-width: 1400px;
            margin: auto;
            color: #292524
        }

        .aio-panel {
            background: #fff;
            border: 1px solid #e7e2da;
            border-radius: 16px;
            padding: 20px;
            margin-bottom: 16px
        }

        .aio h1 {
            font-size: 25px;
            font-weight: 750;
            margin: 0 0 5px
        }

        .aio-muted {
            color: #78716c;
            font-size: 13px
        }

        .aio-stats {
            display: grid;
            grid-template-columns: repeat(3, minmax(0, 1fr));
            gap: 12px;
            margin-bottom: 16px
        }

        .aio-stat {
            background: #fff;
            border: 1px solid #e7e2da;
            border-radius: 12px;
            padding: 14px
        }

        .aio-stat strong {
            display: block;
            font-size: 24px;
            color: #92400e
        }

        .aio-filters {
            display: flex;
            flex-wrap: wrap;
            gap: 10px;
            margin-bottom: 16px
        }

        .aio-filters input,
        .aio-filters select {
            min-width: 0;
            border: 1px solid #d6d3d1;
            border-radius: 9px;
            padding: 10px 12px;
            background: white;
            font: inherit;
            font-size: 14px
        }

        .aio-filters input {
            flex: 1 1 240px
        }

        .aio-filters select {
            flex: 1 1 150px
        }

        .aio-btn {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            border: 1px solid #92400e;
            border-radius: 8px;
            padding: 7px 12px;
            color: #92400e;
            font-size: 13px;
            font-weight: 650;
            text-decoration: none;
            white-space: nowrap;
            background: #fff;
            cursor: pointer
        }

        .aio-btn:hover {
            background: #fff7ed
        }

        .aio-scroll {
            overflow-x: auto
        }

        .aio table {
            width: 100%;
            border-collapse: collapse;
            min-width: 740px;
            table-layout: fixed
        }

        .aio th,
        .aio td {
            text-align: left;
            padding: 13px 10px;
            border-bottom: 1px solid #eeeae4;
            vertical-align: middle;
            overflow-wrap: anywhere;
            font-size: 13px
        }

        .aio th {
            background: #f8f6f2;
            color: #57534e;
            font-size: 12px
        }

        .aio-hint {
            font-weight: 700;
            color: #92400e
        }

        .aio-model {
            font-family: monospace;
            font-size: 12px
        }

        .aio tr[hidden] {
            display: none !important
        }

        .aio-empty {
            text-align: center;
            padding: 24px;
            color: #78716c
        }

        .aio-count {
            margin: 0 0 10px;
            font-size: 13px;
            color: #78716c
        }

        @media(max-width:600px) {
            .aio-panel {
                padding: 12px
            }

            .aio-stat {
                padding: 10px
            }

            .aio-stat strong {
                font-size: 20px
            }

            .aio-stat .aio-muted {
                font-size: 11px
            }

            .aio-filters select {
                flex-basis: 120px
            }
        }

        .aio-dialog {
            width: min(680px, calc(100% - 24px));
            max-height: 90dvh;
            overflow: auto;
            margin: auto;
            padding: 22px;
            border: 1px solid #e7e2da;
            border-radius: 16px;
            background: white;
            color: #292524
        }

        .aio-dialog::backdrop {
            background: #0008
        }

        .aio-dialog label {
            display: block;
            font-size: 13px;
            font-weight: 650;
            margin: 12px 0
        }

        .aio-dialog input:not([type=checkbox]),
        .aio-dialog select {
            display: block;
            width: 100%;
            border: 1px solid #d6d3d1;
            border-radius: 8px;
            padding: 10px;
            margin-top: 5px;
            font: inherit
        }

        .aio-dialog .aio-targets {
            max-height: 180px;
            overflow: auto;
            border: 1px solid #e7e2da;
            padding: 8px;
            border-radius: 8px
        }

        .aio-targets label {
            display: flex;
            gap: 8px;
            align-items: center;
            margin: 8px
        }

        .aio-actions {
            display: flex;
            justify-content: flex-end;
            gap: 8px;
            flex-wrap: wrap;
            margin-top: 16px
        }

        .aio-primary {
            background: #92400e;
            color: white
        }

        .aio-primary:hover,
        .aio-primary:focus-visible {
            background: #f4e5d4;
            color: #171717 !important
        }

        .aio-dialog input,
        .aio-dialog select {
            color: #171717;
            background: #fff
        }

        .aio-dialog #gBase {
            appearance: none;
            background-image: none
        }

        .aio-btn:disabled {
            opacity: .5;
            cursor: not-allowed
        }

        .aio-dialog h2 {
            font-size: 20px;
            font-weight: 750
        }

        .aio-dialog p {
            margin: 8px 0
        }

        .aio-error {
            color: #b91c1c;
            font-size: 13px;
            white-space: pre-wrap
        }

        .aio-picker {
            position: relative;
            min-width: 0;
            flex: 1 1 150px
        }

        .aio-picker-trigger {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 10px;
            width: 100%;
            min-height: 42px;
            padding: 10px 12px;
            border: 1px solid #d6d3d1;
            border-radius: 9px;
            background: #fff;
            color: #292524;
            text-align: left;
            font-size: 14px;
            cursor: pointer
        }

        .aio-picker-trigger span {
            overflow-wrap: anywhere;
            min-width: 0
        }

        .aio-picker-trigger:focus-visible {
            outline: 2px solid #92400e;
            outline-offset: 2px
        }

        .aio-picker-menu {
            position: relative;
            margin-top: 5px;
            padding: 8px;
            border: 1px solid #e7e2da;
            border-radius: 10px;
            background: #fff;
            box-shadow: 0 8px 24px #29252414
        }

        .aio-picker-menu[hidden],
        .aio-picker select[hidden] {
            display: none !important
        }

        .aio-picker-menu input {
            width: 100%;
            box-sizing: border-box;
            margin: 0 0 6px !important;
            min-height: 38px
        }

        .aio-picker-options {
            max-height: 190px;
            overflow: auto;
            display: grid;
            gap: 3px
        }

        .aio-picker-option {
            width: 100%;
            padding: 9px 10px;
            text-align: left;
            border: 0;
            border-radius: 6px;
            background: white;
            color: #292524;
            font-size: 13px;
            overflow-wrap: anywhere;
            cursor: pointer
        }

        .aio-picker-option:hover,
        .aio-picker-option:focus-visible,
        .aio-picker-option[aria-pressed=true] {
            background: #f8ede1;
            color: #171717
        }

        .aio-picker-empty {
            padding: 10px;
            color: #78716c;
            font-size: 13px
        }

        .aio-dialog .aio-targets {
            max-height: 210px
        }

        .aio-dialog .aio-targets label {
            padding: 8px;
            margin: 0;
            border-bottom: 1px solid #f0ece6;
            overflow-wrap: anywhere
        }

        .aio-target-toolbar {
            display: flex;
            gap: 8px;
            flex-wrap: wrap;
            align-items: center;
            margin: 8px 0
        }

        .aio-target-toolbar input {
            flex: 1 1 180px;
            width: auto !important;
            margin: 0 !important
        }

        .aio-dialog {
            box-sizing: border-box
        }

        .aio-dialog .aio-actions {
            position: sticky;
            bottom: -22px;
            background: white;
            padding: 12px 0;
            z-index: 2
        }

        .aio-targets label[hidden],
        #gAssociated[hidden],
        #gNoResults[hidden],
        #gTargets[hidden] {
            display: none !important
        }
    </style>
</head>

<body class="h-screen overflow-hidden flex bg-[#f6f4f0] text-[#1f242d]">
    <div id="sidebarOverlay" class="fixed inset-0 bg-black/50 z-30 hidden lg:hidden"></div><?php include_once __DIR__ . '/includes/sidebar.php'; ?><div class="flex-1 h-screen flex flex-col min-w-0 overflow-hidden"><?php include_once __DIR__ . '/includes/topbar.php'; ?><main class="flex-1 overflow-y-auto custom-scroll p-4 sm:p-6 lg:p-8">
            <div class="aio">
                <section class="aio-panel">
                    <div style="display:flex;justify-content:space-between;align-items:center;gap:12px;flex-wrap:wrap">
                        <h1>AI Overview</h1><button class="aio-btn aio-primary" id="aioGlobal" type="button" <?= !$globalRows ? "disabled" : "" ?>>Global Edit</button>
                    </div>
                    <p class="aio-muted">View saved AI configuration names, providers and models across your services.</p>
                </section>
                <div class="aio-stats"><?php foreach (['Total configurations' => count($items), 'Astro Domains' => count(array_filter($items, fn($x) => $x['source'] === 'Astro Domain')), 'Addon Tools' => count(array_filter($items, fn($x) => $x['source'] === 'Addon Tool'))] as $label => $n): ?><div class="aio-stat"><span class="aio-muted"><?= aioH($label) ?></span><strong><?= $n ?></strong></div><?php endforeach; ?></div>
                <section class="aio-panel"><?php if ($errors): ?><p role="alert">Unable to load: <?= aioH(implode(', ', $errors)) ?>. Other results may be incomplete.</p><?php endif; ?><div class="aio-filters"><input id="aioSearch" type="search" placeholder="Search hint, service, provider or model" aria-label="Search configurations"><select id="aioSource" aria-label="Source">
                            <option value="">All sources</option>
                            <option>Astro Domain</option>
                            <option>Addon Tool</option>
                        </select><select id="aioProvider" aria-label="Provider">
                            <option value="">All providers</option><?php foreach ($providers as $p): ?><option><?= aioH($p) ?></option><?php endforeach; ?>
                        </select><button type="button" class="aio-btn" id="aioReset">Reset</button></div>
                    <p class="aio-count" id="aioCount" aria-live="polite"></p>
                    <div class="aio-scroll">
                        <table>
                            <colgroup>
                                <col style="width:24%">
                                <col style="width:15%">
                                <col style="width:23%">
                                <col style="width:28%">
                                <col style="width:10%">
                            </colgroup>
                            <thead>
                                <tr>
                                    <th>Configuration Name / Hint</th>
                                    <th>AI Provider</th>
                                    <th>Model ID</th>
                                    <th>Service</th>
                                    <th>Action</th>
                                </tr>
                            </thead>
                            <tbody id="aioRows"><?php foreach ($items as $x): ?><tr data-source="<?= aioH($x['source']) ?>" data-provider="<?= aioH($x['provider']) ?>">
                                        <td class="aio-hint"><?= aioH($x['hint'] ?: 'Not set') ?></td>
                                        <td><?= aioH($x['provider'] ?: 'Not set') ?></td>
                                        <td class="aio-model"><?= aioH($x['model'] ?: 'Not set') ?></td>
                                        <td><strong><?= aioH($x['service']) ?></strong><br><span class="aio-muted"><?= aioH($x['source'] . ' · ' . $x['status']) ?></span></td>
                                        <td><a class="aio-btn" href="<?= aioH($x['url']) ?>">Edit</a></td>
                                    </tr><?php endforeach; ?></tbody>
                        </table>
                    </div>
                    <p id="aioEmpty" class="aio-empty" hidden>No matching configurations.</p>
                </section>
            </div>
        </main>
    </div>
    <dialog class="aio-dialog" id="aioEdit">
        <form id="aioEditForm">
            <h2>Global AI Configuration</h2>
            <p class="aio-muted">Choose a hint to select all matching services. Uncheck any service to exclude it.</p><label for="gSource">Service Type</label><select id="gSource">
                <option value="">All services</option>
                <option value="domain">Astro Domains</option>
                <option value="tool">Addon Tools</option>
            </select><label for="gHint">Configuration Name / Hint</label><select id="gHint" required></select>
            <section id="gAssociated" hidden>
                <div class="aio-target-toolbar"><input id="gTargetSearch" type="search" placeholder="Search associated services" aria-label="Search associated services"><button type="button" class="aio-btn" id="gSelectAll">Select all</button><button type="button" class="aio-btn" id="gClearAll">Clear</button></div>
                <div class="aio-targets" id="gTargets"></div>
                <p class="aio-muted" id="gNoResults" hidden>No matching services.</p>
                <p class="aio-muted" id="gInfo"></p>
            </section><label>AI Provider<input id="gProvider" type="text" required maxlength="50" autocomplete="off" placeholder="Enter AI provider"></label><label>API Base URL<input id="gBase" type="url" required maxlength="2048" autocomplete="off" placeholder="https://api.example.com/v1"></label><label>Model ID<input id="gModel" required maxlength="200"></label><label>API Key<input id="gKey" type="password" autocomplete="new-password" maxlength="4096" placeholder="Leave blank to retain existing keys"></label>
            <p class="aio-muted">Keys are encrypted on save. A new key is required if any selected service changes provider or endpoint, or has no saved key.</p>
            <p class="aio-error" id="gError" role="alert"></p>
            <div class="aio-actions"><button type="button" class="aio-btn" id="gCancel">Cancel</button><button class="aio-btn aio-primary" type="submit">Review changes</button></div>
        </form>
    </dialog>
    <dialog class="aio-dialog" id="aioConfirm">
        <h2>Confirm global update</h2>
        <p>This will replace AI settings for the selected services. Existing reports and prompts are not changed.</p>
        <div id="gReview" style="white-space:pre-wrap;overflow-wrap:anywhere;max-height:45vh;overflow:auto"></div><label><input type="checkbox" id="gAgree"> I confirm these changes.</label>
        <p class="aio-error" id="gSaveError" role="alert"></p>
        <div class="aio-actions"><button class="aio-btn" id="gBack" type="button">Back</button><button class="aio-btn aio-primary" id="gSave" type="button" disabled>Confirm &amp; Save</button></div>
    </dialog>
    <script type="application/json" id="gData">
        <?= json_encode(['rows' => $globalRows, 'bases' => $bases, 'csrf' => $_SESSION['aio_csrf']], JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_INVALID_UTF8_SUBSTITUTE) ?>
    </script>
    <script src="javascripts/main.js"></script>
    <script>
        (() => {
            const $ = id => document.getElementById(id),
                s = $('aioSearch'),
                t = $('aioSource'),
                p = $('aioProvider'),
                rows = [...$('aioRows').rows];

            function filter() {
                let n = 0;
                for (const r of rows) {
                    r.hidden = !(r.textContent.toLowerCase().includes(s.value.trim().toLowerCase()) && (!t.value || r.dataset.source === t.value) && (!p.value || r.dataset.provider === p.value));
                    if (!r.hidden) n++;
                }
                $('aioCount').textContent = `Showing ${n} of ${rows.length} configurations`;
                $('aioEmpty').hidden = n !== 0;
            }
            s.addEventListener('input', filter);
            t.addEventListener('change', filter);
            p.addEventListener('change', filter);
            $('aioReset').onclick = () => {
                s.value = t.value = p.value = '';
                filter();
            };
            filter();
        })();
    </script>
    <script>
        (() => {
            const $ = id => document.getElementById(id),
                d = JSON.parse($('gData').textContent),
                rows = Object.entries(d.rows),
                edit = $('aioEdit'),
                confirm = $('aioConfirm');
            let payload = null,
                busy = false;

            function refreshHints() {
                const old = $('gHint').value,
                    source = $('gSource').value,
                    hints = [...new Set(rows.filter(([, r]) => !source || r.kind === source).map(([, r]) => r.hint))].sort();
                $('gHint').replaceChildren(new Option('Choose configuration', ''));
                for (const h of hints) $('gHint').add(new Option(h, h));
                $('gHint').value = hints.includes(old) ? old : '';
            }

            function normalizeProvider(v) {
                v = v.trim().toLowerCase();
                return ({
                    google: 'gemini',
                    'google gemini': 'gemini',
                    chatgpt: 'openai',
                    claude: 'anthropic',
                    grok: 'xai'
                })[v] || v;
            }

            function selected() {
                return [...$('gTargets').querySelectorAll('input:checked')].map(n => [n.value, d.rows[n.value]]);
            }

            function info() {
                $('gInfo').textContent = selected().length + ' services selected';
            }

            function group() {
                const a = rows.filter(([, r]) => r.hint === $('gHint').value && (!$('gSource').value || r.kind === $('gSource').value));
                $('gAssociated').hidden = a.length === 0;
                $('gTargets').replaceChildren();
                for (const [id, r] of a) {
                    const l = document.createElement('label'),
                        n = document.createElement('input');
                    n.type = 'checkbox';
                    n.value = id;
                    n.checked = true;
                    n.onchange = info;
                    l.append(n, document.createTextNode(r.service + ' · ' + (r.kind === 'tool' ? 'Addon Tool' : 'Astro Domain')));
                    $('gTargets').append(l);
                }
                for (const [field, id] of [
                        ['provider', 'gProvider'],
                        ['base_url', 'gBase'],
                        ['model', 'gModel']
                    ]) {
                    const v = [...new Set(a.map(([, r]) => field === 'provider' ? (r.provider_label || r.provider) : r[field]))];
                    $(id).value = v.length === 1 ? v[0] : '';
                    $(id).placeholder = v.length > 1 ? 'Multiple saved values — enter a common value' : (field === 'provider' ? 'Enter AI provider' : 'Enter ' + (field === 'model' ? 'Model ID' : 'API Base URL'));
                }
                $('gKey').value = '';
                $('gError').textContent = '';
                info();
            }
            $('aioGlobal').onclick = () => {
                refreshHints();
                group();
                edit.showModal();
            };
            $('gHint').onchange = group;
            $('gSource').onchange = () => {
                refreshHints();
                group();
            };
            $('gCancel').onclick = () => edit.close();
            edit.addEventListener('close', () => {
                $('gKey').value = '';
            });
            $('aioEditForm').onsubmit = e => {
                e.preventDefault();
                const a = selected(),
                    provider = normalizeProvider($('gProvider').value),
                    base = $('gBase').value.trim().replace(/\/+$/, ''),
                    model = $('gModel').value.trim(),
                    key = $('gKey').value.trim();
                if (!a.length || !(d.bases[provider] || []).includes(base) || !model || (!key && a.some(([, r]) => !r.saved || r.provider !== provider || r.base_url !== base))) {
                    $('gError').textContent = 'Select services, enter a matching provider URL and model, and supply a new key if required.';
                    return;
                }
                payload = {
                    csrf: d.csrf,
                    hint: $('gHint').value,
                    provider,
                    base_url: base,
                    model,
                    api_key: key,
                    targets: Object.fromEntries(a.map(([id, r]) => [id, r.version])),
                    confirmed: true
                };
                $('gReview').textContent = 'Hint: ' + payload.hint + '\nProvider: ' + provider + '\nAPI URL: ' + base + '\nModel: ' + model + '\nAPI key: ' + (key ? 'Replace for all selected' : 'Keep each existing key') + '\n\nAffected services (' + a.length + '):\n' + a.map(([, r]) => r.service + ' · ' + r.kind + '\n  ' + (r.provider || 'Not set') + ' / ' + (r.model || 'Not set')).join('\n');
                $('gAgree').checked = false;
                $('gSave').disabled = true;
                $('gSaveError').textContent = '';
                confirm.showModal();
            };
            $('gAgree').onchange = () => {
                $('gSave').disabled = !$('gAgree').checked || busy;
            };
            $('gBack').onclick = () => {
                if (!busy) {
                    payload = null;
                    confirm.close();
                }
            };
            confirm.addEventListener('cancel', e => {
                if (busy) e.preventDefault();
                else payload = null;
            });
            $('gSave').onclick = async () => {
                if (busy || !payload || !$('gAgree').checked) return;
                busy = true;
                $('gSave').disabled = $('gBack').disabled = true;
                try {
                    const res = await fetch(location.pathname, {
                            method: 'POST',
                            credentials: 'same-origin',
                            headers: {
                                'Content-Type': 'application/json'
                            },
                            body: JSON.stringify(payload)
                        }),
                        j = await res.json();
                    if (!res.ok || !j.success) throw Error(j.message || 'Update failed');
                    payload = null;
                    $('gKey').value = '';
                    alert(j.count + ' services updated successfully.');
                    location.reload();
                } catch (e) {
                    $('gSaveError').textContent = e.message;
                } finally {
                    busy = false;
                    $('gBack').disabled = false;
                    $('gSave').disabled = !$('gAgree').checked;
                }
            };
        })();
    </script>

    <script>
        (() => {
            const pickers = [];
            for (const id of ['aioSource', 'aioProvider', 'gSource', 'gHint']) {
                const select = document.getElementById(id);
                if (!select) continue;
                const wrap = document.createElement('div');
                wrap.className = 'aio-picker';
                select.before(wrap);
                wrap.append(select);
                const trigger = document.createElement('button');
                trigger.type = 'button';
                trigger.className = 'aio-picker-trigger';
                trigger.setAttribute('aria-expanded', 'false');
                trigger.setAttribute('aria-label', select.getAttribute('aria-label') || document.querySelector('label[for="' + id + '"]')?.textContent || id);
                const title = document.createElement('span'),
                    arrow = document.createElement('span');
                arrow.textContent = '▾';
                arrow.setAttribute('aria-hidden', 'true');
                trigger.append(title, arrow);
                const menu = document.createElement('div');
                menu.className = 'aio-picker-menu';
                menu.hidden = true;
                menu.id = id + 'Menu';
                trigger.setAttribute('aria-controls', menu.id);
                const search = document.createElement('input');
                search.type = 'search';
                search.placeholder = 'Search options...';
                search.setAttribute('aria-label', 'Search dropdown options');
                search.autocomplete = 'off';
                const options = document.createElement('div');
                options.className = 'aio-picker-options';
                menu.append(search, options);
                wrap.append(trigger, menu);
                select.hidden = true;

                function sync() {
                    title.textContent = select.selectedOptions[0]?.textContent || 'Choose configuration';
                }

                function close() {
                    menu.hidden = true;
                    trigger.setAttribute('aria-expanded', 'false');
                }

                function draw() {
                    options.replaceChildren();
                    const q = search.value.trim().toLowerCase();
                    for (const o of select.options) {
                        if (o.disabled || !o.textContent.toLowerCase().includes(q)) continue;
                        const b = document.createElement('button');
                        b.type = 'button';
                        b.className = 'aio-picker-option';
                        b.textContent = o.textContent;
                        b.setAttribute('aria-pressed', String(o.value === select.value));
                        b.onclick = () => {
                            select.value = o.value;
                            select.dispatchEvent(new Event('change', {
                                bubbles: true
                            }));
                            sync();
                            close();
                            trigger.focus();
                        };
                        options.append(b);
                    }
                    if (!options.children.length) {
                        const e = document.createElement('div');
                        e.className = 'aio-picker-empty';
                        e.textContent = 'No matching options';
                        options.append(e);
                    }
                }
                trigger.onclick = () => {
                    if (!menu.hidden) {
                        close();
                        return;
                    }
                    pickers.forEach(p => p.close());
                    menu.hidden = false;
                    trigger.setAttribute('aria-expanded', 'true');
                    search.value = '';
                    draw();
                    search.focus();
                };
                search.addEventListener('input', draw);
                wrap.addEventListener('keydown', e => {
                    if (e.key === 'Escape' && !menu.hidden) {
                        e.preventDefault();
                        e.stopPropagation();
                        close();
                        trigger.focus();
                    }
                    if (e.key === 'ArrowDown' && e.target === search) {
                        e.preventDefault();
                        options.querySelector('button')?.focus();
                    }
                });
                select.addEventListener('change', sync);
                new MutationObserver(() => {
                    sync();
                    if (!menu.hidden) draw();
                }).observe(select, {
                    childList: true,
                    subtree: true
                });
                select.addEventListener('invalid', e => {
                    e.preventDefault();
                    trigger.focus();
                    if (menu.hidden) trigger.click();
                });
                pickers.push({
                    close,
                    sync,
                    wrap
                });
                sync();
            }
            document.addEventListener('click', e => pickers.forEach(p => {
                if (!p.wrap.contains(e.target)) p.close();
            }));
            for (const id of ['aioReset', 'aioGlobal', 'gSource']) document.getElementById(id)?.addEventListener(id === 'gSource' ? 'change' : 'click', () => queueMicrotask(() => pickers.forEach(p => p.sync())));
            const target = document.getElementById('gTargets'),
                search = document.getElementById('gTargetSearch');

            function filterTargets() {
                const q = search.value.trim().toLowerCase();
                let visible = 0;
                for (const l of target.querySelectorAll('label')) {
                    l.hidden = !l.textContent.toLowerCase().includes(q);
                    if (!l.hidden) visible++;
                }
                target.hidden = visible === 0;
                document.getElementById('gNoResults').hidden = visible !== 0 || !target.children.length;
            }
            search.addEventListener('input', filterTargets);
            new MutationObserver(() => {
                search.value = '';
                filterTargets();
            }).observe(target, {
                childList: true
            });
            for (const [id, checked] of [
                    ['gSelectAll', true],
                    ['gClearAll', false]
                ]) document.getElementById(id).onclick = () => {
                for (const n of target.querySelectorAll('input[type=checkbox]')) {
                    n.checked = checked;
                    n.dispatchEvent(new Event('change'));
                }
            };
        })();
    </script>
</body>

</html>