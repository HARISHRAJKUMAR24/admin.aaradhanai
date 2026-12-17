<?php
require_once __DIR__ . '/config/autoload.php';
requireAdminLogin();
require_once __DIR__ . '/tool-security.php';
if (!isSuperAdmin() && !canAccessPage('addon-tools')) {
    http_response_code(403);
    exit('Access denied');
}
$page = 'addon-tools';
$title = 'Tools Builder';
header('Cache-Control: no-store');
function tbH($v)
{
    return htmlspecialchars((string)$v, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}
// Icon configuration is stored in dedicated addon_tools columns.
function tbCleanIcon($icon): array
{
    if (!is_array($icon)) throw new RuntimeException('Invalid icon configuration.');
    $type = $icon['type'] ?? 'none';
    $v = $icon['value'] ?? '';
    if (!is_string($type) || !is_string($v) || strlen($v) > 65535) throw new RuntimeException('Invalid icon.');
    $v = trim($v);
    if ($type === 'none' || $v === '') return ['type' => 'none', 'value' => ''];
    if ($type === 'bootstrap') {
        if (preg_match('/^<i class="bi (bi-[a-z0-9-]{1,80})"><\/i>$/D', $v, $m)) $v = $m[1];
        $v = preg_replace('/^bi /', '', $v);
        if (!preg_match('/^bi-[a-z0-9-]{1,80}$/D', $v)) throw new RuntimeException('Enter a Bootstrap icon class such as bi-stars.');
    } elseif ($type === 'unicode') {
        if (!preg_match('/^(?:U\+|\\\\u|\\\\|&#x)?([a-fA-F0-9]{4});?$/D', $v, $m) || hexdec($m[1]) < 0xE000 || hexdec($m[1]) > 0xF8FF) throw new RuntimeException('Enter a Bootstrap private-use code point, such as U+F79C.');
        $v = strtoupper($m[1]);
    } elseif ($type === 'url') {
        $u = parse_url($v);
        if (!filter_var($v, FILTER_VALIDATE_URL) || ($u['scheme'] ?? '') !== 'https' || !isset($u['host']) || isset($u['user']) || isset($u['pass']) || !preg_match('/\.svg$/i', $u['path'] ?? '') || strlen($v) > 2048) throw new RuntimeException('Use an HTTPS SVG image URL.');
    } elseif ($type === 'svg') {
        if (!class_exists('DOMDocument')) throw new RuntimeException('PHP DOM extension is required for SVG validation.');
        if (preg_match('/<!|<\?|&/', $v)) throw new RuntimeException('SVG declarations and entities are not allowed.');
        $doc = new DOMDocument();
        $prev = libxml_use_internal_errors(true);
        try {
            $ok = $doc->loadXML($v, LIBXML_NONET);
        } finally {
            libxml_clear_errors();
            libxml_use_internal_errors($prev);
        }
        if (!$ok || $doc->documentElement->localName !== 'svg') throw new RuntimeException('Invalid SVG.');
        $tags = ['svg', 'g', 'path', 'circle', 'ellipse', 'rect', 'line', 'polyline', 'polygon'];
        $attrs = ['viewBox', 'width', 'height', 'x', 'y', 'x1', 'x2', 'y1', 'y2', 'cx', 'cy', 'r', 'rx', 'ry', 'd', 'points', 'fill', 'stroke', 'stroke-width', 'stroke-linecap', 'stroke-linejoin', 'fill-rule', 'clip-rule', 'opacity', 'fill-opacity', 'stroke-opacity', 'transform', 'class'];
        foreach ($doc->getElementsByTagName('*') as $node) {
            if (!in_array($node->localName, $tags, true) || $node->namespaceURI !== 'http://www.w3.org/2000/svg') throw new RuntimeException('Unsupported SVG element.');
            foreach (iterator_to_array($node->attributes) as $a) {
                if ($a->namespaceURI || !in_array($a->name, $attrs, true) || strlen($a->value) > 32000 || !preg_match('/^[a-zA-Z0-9 #.,+%()\-\s]*$/D', $a->value) || preg_match('/url|javascript|data:|expression/i', $a->value)) throw new RuntimeException('Unsupported SVG attribute.');
                if (in_array($a->name, ['fill', 'stroke'], true) && !preg_match('/^(?:none|currentColor|#[0-9a-fA-F]{3,8}|[a-zA-Z]{1,20})$/D', $a->value)) throw new RuntimeException('Unsupported SVG colour.');
            }
        }
        $v = $doc->saveXML($doc->documentElement);
    } else throw new RuntimeException('Unsupported icon type.');
    return ['type' => $type, 'value' => $v];
}
$mode = $tbMode ?? 'list';
$id = filter_var($_GET['id'] ?? 0, FILTER_VALIDATE_INT);
$error = '';
$newImage = null;
$defaults = ['languages' => ['ta', 'en', 'hi'], 'form_config' => [['key' => 'dob', 'type' => 'date', 'label' => 'Date of birth', 'required' => true]], 'form_design' => ['title' => 'Find your lucky number', 'buttonText' => 'Calculate', 'color' => '#641d2c'], 'engine' => ['mode' => 'ai', 'provider' => 'Gemini', 'model' => '', 'system_prompt' => ''], 'output_schema' => ['number' => 'number', 'description' => 'string'], 'output_design' => ['title' => 'Your result', 'color' => '#641d2c', 'blocks' => [['type' => 'number', 'label' => 'Lucky number', 'key' => 'number'], ['type' => 'text', 'label' => 'Interpretation', 'key' => 'description']]], 'sample_output' => ['number' => 6, 'description' => 'Traditional numerology interpretation.'], 'interconnect' => ['heading' => 'Explore more', 'subheading' => '', 'domain_ids' => [], 'tool_ids' => []]];
$r = ['meta_title' => '', 'meta_description' => '', 'meta_keywords' => '', 'icon_type' => 'none', 'icon_value' => null, 'ask_mobile' => 0, 'mobile_preview_seconds' => 20, 'name' => '', 'slug' => '', 'main_image' => '', 'short_description' => '', 'description' => '', 'terms_conditions' => '', 'mrp' => '0', 'actual_price' => '0', 'is_free' => 1, 'status' => 1, 'publish_status' => 'draft', 'publish_from' => '', 'publish_to' => '', 'config_json' => json_encode($defaults)];
try {
    if ($mode === 'edit') {
        $q = $db->prepare('SELECT * FROM addon_tools WHERE id=?');
        $q->execute([$id]);
        $r = $q->fetch(PDO::FETCH_ASSOC);
        if (!$r) {
            http_response_code(404);
            exit('Tool not found');
        }
    }
    if ($mode === 'list' && $_SERVER['REQUEST_METHOD'] === 'POST') {
        if (!verifyCsrfToken($_POST['csrf'] ?? null) || ($_POST['action'] ?? '') !== 'sort_tools') throw new RuntimeException('Invalid request.');
        $ids = json_decode($_POST['order'] ?? '', true, 8, JSON_THROW_ON_ERROR);
        if (!is_array($ids) || !array_is_list($ids) || !$ids || count($ids) > 10000) throw new RuntimeException('Invalid order.');
        foreach ($ids as $v) if (!is_int($v) || $v < 1) throw new RuntimeException('Invalid tool ID.');
        $db->beginTransaction();
        try {
            $actual = array_map('intval', $db->query('SELECT id FROM addon_tools ORDER BY id FOR UPDATE')->fetchAll(PDO::FETCH_COLUMN));
            $check = $ids;
            sort($check, SORT_NUMERIC);
            if ($check !== $actual) throw new RuntimeException('Tool list changed. Reload and try again.');
            $q = $db->prepare('UPDATE addon_tools SET sort_order=? WHERE id=?');
            foreach ($ids as $i => $v) $q->execute([$i + 1, $v]);
            $db->commit();
        } catch (Throwable $e) {
            if ($db->inTransaction()) $db->rollBack();
            throw $e;
        }
        header('Location: addon-tools.php?saved_order=1', true, 303);
        exit;
    }
    $oldImage = $r['main_image'];
    $oldConfig = json_decode($r['config_json'], true) ?: [];
    $keySaved = !empty($r['api_key_encrypted']);
    $r['api_key_encrypted'] = $r['api_key_encrypted'] ?? null;

    if ($_SERVER['REQUEST_METHOD'] === 'POST' && $mode !== 'list') {
        if (!verifyCsrfToken($_POST['csrf'] ?? null)) throw new RuntimeException('Invalid or expired request.');
        foreach (['name', 'slug', 'short_description', 'description', 'terms_conditions', 'publish_status', 'config_json'] as $k) {
            if (!is_string($_POST[$k] ?? null)) throw new RuntimeException('Invalid field');
            $r[$k] = trim($_POST[$k]);
        }
        foreach (['meta_title' => 255, 'meta_description' => 500, 'meta_keywords' => 1000] as $key => $limit) {
            $value = $_POST[$key] ?? ($r[$key] ?? '');
            if (!is_string($value) || !mb_check_encoding($value, 'UTF-8')) throw new RuntimeException('Invalid SEO field.');
            $value = trim($value);
            if (mb_strlen($value, 'UTF-8') > $limit || preg_match('/[<>\x00-\x08\x0B\x0C\x0E-\x1F\x7F]/u', html_entity_decode($value, ENT_QUOTES | ENT_HTML5, 'UTF-8'))) throw new RuntimeException('SEO fields must contain plain text within the character limit.');
            $r[$key] = $value === '' ? null : $value;
        }
        $duration = filter_var($_POST['mobile_preview_seconds'] ?? 20, FILTER_VALIDATE_INT, ['options' => ['min_range' => 0, 'max_range' => 3600]]);
        if ($duration === false) throw new RuntimeException('Invalid preview duration');
        $r['mobile_preview_seconds'] = $duration;
        $r['ask_mobile'] = isset($_POST['ask_mobile']) ? 1 : 0;
        $r['is_free'] = 1;
        $r['mrp'] = $r['actual_price'] = '0';
        $r['status'] = 1;
        if (!$r['name'] || mb_strlen($r['name']) > 150 || !preg_match('/^[a-z0-9]+(?:-[a-z0-9]+)*$/D', $r['slug']) || strlen($r['slug']) > 150) throw new RuntimeException('Enter a valid name and slug.');
        if (mb_strlen($r['short_description']) > 255) throw new RuntimeException('Short description is too long.');
        if (isset($_POST['remove_image'])) $r['main_image'] = '';
        $upload = $_FILES['main_image_file'] ?? null;
        if ($upload && $upload['error'] !== UPLOAD_ERR_NO_FILE) {
            if ($upload['error'] !== UPLOAD_ERR_OK || $upload['size'] > 3145728 || !is_uploaded_file($upload['tmp_name'])) throw new RuntimeException('Choose an image up to 3 MB.');
            $mime = (new finfo(FILEINFO_MIME_TYPE))->file($upload['tmp_name']);
            $ext = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp'][$mime] ?? null;
            $dim = @getimagesize($upload['tmp_name']);
            if (!$ext || !$dim || $dim[0] * $dim[1] > 20000000) throw new RuntimeException('Invalid image.');
            $dir = __DIR__ . '/uploads/addon-tools';
            if (!is_dir($dir) && !mkdir($dir, 0755, true)) throw new RuntimeException('Upload folder unavailable.');
            $rel = 'uploads/addon-tools/' . bin2hex(random_bytes(20)) . '.' . $ext;
            $newImage = __DIR__ . '/' . $rel;
            if (!move_uploaded_file($upload['tmp_name'], $newImage)) throw new RuntimeException('Upload failed.');
            $r['main_image'] = $rel;
        }

        if (!in_array($r['publish_status'], ['draft', 'published'], true)) throw new RuntimeException('Invalid publication status.');
        $r['publish_from'] = $r['publish_to'] = null;
        if (strlen($r['config_json']) > 262144) throw new RuntimeException('Configuration too large.');
        $rawConfig = json_decode($r['config_json'], true, 32, JSON_THROW_ON_ERROR);
        $hint = $rawConfig['engine']['name'] ?? '';
        if (!is_string($hint) || trim($hint) === '' || mb_strlen(trim($hint)) > 150 || preg_match('/[<>\x00-\x1f\x7f]/u', $hint)) throw new RuntimeException('Enter a valid AI Configuration Name (maximum 150 characters).');
        $c = tbValidateConfig($rawConfig);
        $c['engine']['name'] = trim($hint);
        foreach (array_keys($defaults) as $k) if (!isset($c[$k]) || !is_array($c[$k])) throw new RuntimeException('Missing configuration: ' . $k);
        if (!in_array($c['engine']['mode'] ?? '', ['ai'], true)) throw new RuntimeException('Invalid engine mode.');
        $keys = [];
        foreach ($c['form_config'] as $f) {
            $k = $f['key'] ?? '';
            if (!is_string($k) || !preg_match('/^[a-z][a-z0-9_]{0,63}$/D', $k) || isset($keys[$k]) || !in_array($f['type'] ?? '', ['text', 'textarea', 'date', 'time', 'number', 'select', 'radio', 'location', 'checkbox'], true)) throw new RuntimeException('Invalid or duplicate form field.');
            $keys[$k] = 1;
        }
        if (empty($c['output_design']['blocks']) || !is_array($c['output_design']['blocks'])) throw new RuntimeException('Output design requires result blocks.');
        foreach ($c['output_design']['blocks'] as $b) {
            if (!in_array($b['type'] ?? '', ['number', 'text', 'heading', 'list', 'table', 'status', 'cards'], true)) throw new RuntimeException('Unsupported result block.');
            if (isset($b['key']) && !array_key_exists($b['key'], $c['output_schema'])) throw new RuntimeException('Unknown result key.');
        }
        $icon = tbCleanIcon(['type' => $_POST['icon_type'] ?? null, 'value' => $_POST['icon_value'] ?? null]);
        $r['icon_type'] = $icon['type'];
        $r['icon_value'] = $icon['type'] === 'none' ? null : $icon['value'];
        unset($c['icon']);
        $c['engine']['mode'] = 'ai';
        $engine = $c['engine'];
        foreach (['provider', 'base_url', 'model', 'system_prompt'] as $k) if (!is_string($engine[$k] ?? null)) throw new RuntimeException('Invalid AI configuration.');
        $c['engine'] = array_intersect_key($engine, array_flip(['mode', 'name', 'provider', 'base_url', 'model', 'system_prompt']));
        $apiKey = $_POST['tool_api_key'] ?? '';
        if (!is_string($apiKey) || strlen($apiKey) > 4096 || preg_match('/[\x00-\x20\x7f]/', trim($apiKey))) throw new RuntimeException('Invalid API key.');
        $apiKey = trim($apiKey);
        if ($apiKey !== '') $r['api_key_encrypted'] = encryptApiKey($apiKey);
        elseif ($keySaved && (strcasecmp($oldConfig['engine']['provider'] ?? '', $engine['provider']) !== 0 || rtrim($oldConfig['engine']['base_url'] ?? '', '/') !== rtrim($engine['base_url'], '/'))) throw new RuntimeException('Enter a new API key when changing provider or endpoint.');

        foreach (['domain_ids' => 'astro_domains', 'tool_ids' => 'addon_tools'] as $key => $table) {
            $ids = $c['interconnect'][$key] ?? [];
            if (!is_array($ids) || count($ids) > 100) throw new RuntimeException('Maximum 100 related items per group.');
            $clean = [];
            foreach ($ids as $v) {
                if (!is_int($v) || $v < 1 || ($key === 'tool_ids' && $v === (int)$id)) throw new RuntimeException('Invalid related item.');
                $clean[$v] = $v;
            }
            if ($clean) {
                $q = $db->prepare('SELECT id FROM ' . $table . ' WHERE id IN (' . implode(',', array_fill(0, count($clean), '?')) . ')' . ($key === 'domain_ids' ? ' AND trash_status=0' : ''));
                $q->execute(array_values($clean));
                if (count($q->fetchAll(PDO::FETCH_COLUMN)) !== count($clean)) throw new RuntimeException('Related item no longer available.');
            }
            $c['interconnect'][$key] = array_values($clean);
        }
        foreach (['heading', 'subheading'] as $key) {
            if (!is_string($c['interconnect'][$key] ?? null) || mb_strlen($c['interconnect'][$key]) > 500) throw new RuntimeException('Invalid related section text.');
        }
        $r['config_json'] = json_encode($c, JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE);
        $cols = ['meta_title', 'meta_description', 'meta_keywords', 'name', 'slug', 'main_image', 'short_description', 'description', 'terms_conditions', 'mrp', 'actual_price', 'is_free', 'status', 'publish_status', 'publish_from', 'publish_to', 'config_json', 'ask_mobile', 'mobile_preview_seconds', 'api_key_encrypted', 'icon_type', 'icon_value'];
        $vals = array_map(fn($k) => $r[$k], $cols);
        if ($mode === 'edit') {
            $q = $db->prepare('UPDATE addon_tools SET ' . implode(',', array_map(fn($k) => "`$k`=?", $cols)) . ' WHERE id=?');
            $vals[] = $id;
        } else {
            $q = $db->prepare('INSERT INTO addon_tools (`' . implode('`,`', $cols) . '`) VALUES (' . implode(',', array_fill(0, count($cols), '?')) . ')');
        }
        $q->execute($vals);
        $newImage = null;
        $savedId = $mode === 'edit' ? (int)$id : (int)$db->lastInsertId();
        if ($oldImage !== $r['main_image'] && preg_match('~^uploads/addon-tools/[a-f0-9]{40}\.(jpg|png|webp)$~D', $oldImage)) {
            try {
                $check = $db->prepare('SELECT COUNT(*) FROM addon_tools WHERE main_image=?');
                $check->execute([$oldImage]);
                if (!(int)$check->fetchColumn() && is_file(__DIR__ . '/' . $oldImage)) @unlink(__DIR__ . '/' . $oldImage);
            } catch (Throwable $ignored) {
                error_log('Tool image cleanup failed');
            }
        }
        header('Location: edit-addon-tool.php?id=' . $savedId . '&saved=1', true, 303);
        exit;
    }
    $rows = $db->query('SELECT id,name,slug,is_free,actual_price,status,publish_status FROM addon_tools ORDER BY (sort_order=0), sort_order, id DESC')->fetchAll(PDO::FETCH_ASSOC);
    $domains = $db->query('SELECT id,name FROM astro_domains WHERE trash_status=0 ORDER BY name')->fetchAll(PDO::FETCH_ASSOC);
} catch (Throwable $e) {
    if ($newImage && is_file($newImage)) {
        unlink($newImage);
        $r["main_image"] = $oldImage ?? "";
    }
    $error = $e instanceof PDOException ? 'Database operation failed. Check migration and duplicate slug.' : $e->getMessage();
    $rows = $rows ?? [];
    $domains = $domains ?? [];
}
// Never render legacy credential references or encrypted keys into the browser.
if (isset($r['config_json'])) {
    $safe = json_decode($r['config_json'], true);
    if (is_array($safe) && is_array($safe['engine'] ?? null)) {
        unset($safe['icon']);
        $safe['icon'] = ['type' => $r['icon_type'] ?? 'none', 'value' => $r['icon_value'] ?? ''];
        $safe['engine'] = array_intersect_key($safe['engine'], array_flip(['mode', 'name', 'provider', 'base_url', 'model', 'system_prompt']));
        $r['config_json'] = json_encode($safe, JSON_UNESCAPED_UNICODE);
    }
}

$stats = [
    'total' => count($rows),
    'published' => 0,
    'draft' => 0,
    'scheduled' => 0,
];
foreach ($rows as $rowItem) {
    $st = $rowItem['publish_status'] ?? 'draft';
    if ($st === 'published') $stats['published']++;
    elseif ($st === 'scheduled') $stats['scheduled']++;
    else $stats['draft']++;
}
?>
<!doctype html>
<html lang="en">

<head><?php include __DIR__ . '/includes/header.php'; ?><style>
        .tb {
            --wine: #641d2c;
            --gold: #b58b48;
            --accent: #9a4a12;
            --accent-hover: #7c3a0d;
            --ink: #241f24;
            --muted: #6e6568;
            --line: #e7dfd4;
            --soft: #faf8f4;
            color: var(--ink);
            max-width: 1460px;
            margin: auto;
            font: 14.5px/1.55 system-ui, -apple-system, sans-serif
        }

        .tb * {
            box-sizing: border-box
        }

        .tb-hero {
            background: linear-gradient(135deg, #fffdf9 0%, #fbf5ea 100%);
            color: var(--ink);
            border: 1px solid var(--line);
            border-radius: 20px;
            padding: 24px 28px;
            margin-bottom: 18px;
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 16px;
            flex-wrap: wrap;
            box-shadow: 0 4px 18px rgba(41, 35, 42, 0.04)
        }

        .tb-hero-kicker {
            color: var(--accent);
            font-size: 11.5px;
            font-weight: 700;
            letter-spacing: 1.8px;
            text-transform: uppercase;
            margin-bottom: 4px
        }

        .tb h1 {
            font-size: 26px;
            font-weight: 800;
            letter-spacing: -0.02em;
            margin: 0
        }

        .tb-hero p {
            margin: 6px 0 0;
            color: var(--muted);
            font-size: 14px
        }

        .tb h2 {
            font-size: 17px;
            font-weight: 750;
            letter-spacing: -0.01em;
            margin: 0 0 12px;
            color: var(--ink)
        }

        .tb small {
            color: var(--muted);
            font-size: 12.5px
        }

        /* Top Stats Cards */
        .tb-stats {
            display: grid;
            grid-template-columns: repeat(4, minmax(0, 1fr));
            gap: 14px;
            margin-bottom: 18px
        }

        .tb-stat-card {
            background: #fff;
            border: 1px solid var(--line);
            border-radius: 16px;
            padding: 18px 20px;
            box-shadow: 0 2px 10px rgba(41, 35, 42, 0.03);
            display: flex;
            flex-direction: column;
            gap: 6px
        }

        .tb-stat-label {
            font-size: 12px;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: .05em;
            color: var(--muted)
        }

        .tb-stat-value {
            font-size: 28px;
            font-weight: 800;
            line-height: 1.1;
            color: var(--ink)
        }

        .tb-stat-sub {
            font-size: 12px;
            color: var(--muted)
        }

        .tb-stat-card.is-published {
            border-color: #cde8d5;
            background: linear-gradient(180deg, #ffffff 0%, #f5fbf7 100%)
        }

        .tb-stat-card.is-published .tb-stat-value {
            color: #166534
        }

        .tb-stat-card.is-unpublished {
            border-color: #e6dfd5;
            background: linear-gradient(180deg, #ffffff 0%, #faf8f5 100%)
        }

        .tb-stat-card.is-unpublished .tb-stat-value {
            color: #57534e
        }

        .tb-stat-card.is-scheduled {
            border-color: #f3d69b;
            background: linear-gradient(180deg, #ffffff 0%, #fffbf0 100%)
        }

        .tb-stat-card.is-scheduled .tb-stat-value {
            color: #92400e
        }

        .tb-card {
            background: #fff;
            border: 1px solid var(--line);
            border-radius: 16px;
            padding: 22px;
            margin-bottom: 18px;
            box-shadow: 0 2px 10px rgba(41, 35, 42, 0.03)
        }

        .tb-grid {
            display: grid;
            grid-template-columns: repeat(2, minmax(0, 1fr));
            gap: 16px
        }

        .tb label {
            display: block;
            font-weight: 600;
            font-size: 13.5px;
            color: var(--ink);
            margin-bottom: 8px
        }

        .tb input:not([type=checkbox]),
        .tb select,
        .tb textarea {
            display: block;
            width: 100%;
            border: 1px solid #d9d0c3;
            border-radius: 10px;
            padding: 10px 12px;
            background: #fff;
            color: var(--ink);
            margin-top: 6px;
            font-size: 14px;
            transition: border-color .15s, box-shadow .15s
        }

        .tb textarea {
            min-height: 92px;
            resize: vertical
        }

        .tb textarea.code {
            font: 13px/1.6 ui-monospace, SFMono-Regular, Consolas, monospace;
            min-height: 190px
        }

        .tb button,
        .tb a.btn {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 7px;
            background: var(--accent);
            color: #fff;
            border: 1px solid transparent;
            border-radius: 10px;
            padding: 10px 16px;
            cursor: pointer;
            text-decoration: none;
            font-weight: 650;
            font-size: 13.5px;
            line-height: 1.2;
            transition: background .15s, border-color .15s, transform .12s
        }

        .tb button:hover,
        .tb a.btn:hover {
            background: var(--accent-hover)
        }

        .tb button:active,
        .tb a.btn:active {
            transform: translateY(1px)
        }

        .tb .secondary {
            background: #f6efe3;
            color: #5a2b10;
            border-color: #e6d6bc
        }

        .tb .secondary:hover {
            background: #efe3cf
        }

        .tb-badge {
            display: inline-block;
            padding: 3px 9px;
            border-radius: 999px;
            font-size: 12px;
            font-weight: 700
        }

        .tb-badge.published {
            background: #dcfce7;
            color: #166534
        }

        .tb-badge.draft {
            background: #f5f5f4;
            color: #57534e
        }

        .tb-badge.scheduled {
            background: #fef3c7;
            color: #92400e
        }

        .tb table {
            width: 100%;
            border-collapse: collapse;
            text-align: left
        }

        .tb th,
        .tb td {
            padding: 14px 12px;
            border-bottom: 1px solid #efeae2;
            vertical-align: middle
        }

        .tb th {
            font-size: 12px;
            text-transform: uppercase;
            letter-spacing: .04em;
            color: var(--muted);
            background: var(--soft)
        }

        .tb-layout {
            display: grid;
            grid-template-columns: minmax(0, 1.15fr) minmax(0, 0.95fr);
            gap: 20px;
            align-items: start
        }

        .tb-layout.tb-single {
            grid-template-columns: minmax(0, 1fr)
        }

        .tb-layout>div,
        .tb-preview {
            min-width: 0
        }

        .tb-preview .tb-card {
            overflow: hidden
        }

        .tb-result {
            border: 1px solid #e6d5b9;
            background: #fffdf9;
            border-radius: 12px;
            padding: 15px;
            margin: 10px 0;
            overflow-wrap: anywhere
        }

        .tb-result strong {
            display: block
        }

        .tb-result pre {
            font: inherit;
            margin: 0;
            white-space: pre-wrap;
            overflow-wrap: anywhere
        }

        .tb-number {
            font-weight: 800
        }

        .tb-error {
            padding: 14px 16px;
            background: #fff2ef;
            border: 1px solid #f7c5ba;
            color: #9b2424;
            border-radius: 12px;
            margin-bottom: 16px;
            font-weight: 500
        }

        .tb-actions {
            display: flex;
            gap: 10px;
            flex-wrap: wrap;
            align-items: center;
            margin-top: 14px
        }

        .tb-scroll {
            overflow-x: auto
        }

        .tb input:focus,
        .tb textarea:focus,
        .tb select:focus,
        .tb button:focus-visible,
        .tb a.btn:focus-visible {
            outline: 2px solid var(--gold);
            outline-offset: 2px;
            border-color: var(--gold)
        }

        .tb-tabs {
            display: flex;
            flex-wrap: wrap;
            gap: 6px;
            background: #fff;
            border: 1px solid var(--line);
            border-radius: 16px;
            padding: 8px;
            margin-bottom: 18px;
            box-shadow: 0 2px 8px rgba(41, 35, 42, 0.03)
        }

        .tb-tabs button {
            background: transparent;
            color: #57534e;
            border-color: transparent;
            font-size: 13px;
            padding: 10px 15px;
            border-radius: 11px
        }

        .tb-tabs button:hover {
            background: #faf5eb;
            color: #292524
        }

        .tb-tabs button[aria-pressed=true] {
            background: var(--accent);
            color: #fff
        }

        .tb-upload {
            border: 2px dashed #d6cfc4;
            border-radius: 14px;
            padding: 20px;
            margin: 18px 0;
            background: var(--soft)
        }

        .tb-upload img {
            max-height: 180px;
            max-width: 100%;
            object-fit: contain;
            margin: 12px auto;
            border-radius: 10px;
            display: block
        }

        .tb-icon-card {
            border: 1px solid var(--line);
            border-radius: 14px;
            padding: 18px;
            margin: 18px 0;
            background: var(--soft)
        }

        .tb-icon-card textarea {
            font: 13px/1.6 ui-monospace, SFMono-Regular, Consolas, monospace;
            min-height: 110px
        }

        .tb-grid>label:has(input[type=checkbox]) {
            display: flex;
            align-items: center;
            gap: 10px;
            border: 1px solid var(--line);
            border-radius: 12px;
            padding: 14px 16px;
            background: var(--soft);
            margin: 0
        }

        .tb input[type=checkbox] {
            accent-color: var(--accent);
            width: 18px;
            height: 18px;
            margin: 0;
            flex-shrink: 0
        }

        .tb-schedule {
            grid-column: 1 / -1;
            border: 1px solid #f1d39a;
            background: #fffbeb;
            border-radius: 14px;
            padding: 18px
        }

        .tb-schedule-head {
            display: flex;
            justify-content: space-between;
            align-items: center;
            gap: 10px;
            margin-bottom: 14px;
            flex-wrap: wrap
        }

        .tb-schedule-head strong {
            color: #78350f
        }

        .tb-schedule-head span {
            font-size: 12px;
            color: #92400e;
            font-weight: 600
        }

        .tb-schedule small {
            display: block;
            margin-top: 12px;
            color: #78716c
        }

        .tb-schedule input {
            background: #fff
        }

        .tb-related {
            display: grid;
            grid-template-columns: repeat(2, minmax(0, 1fr));
            gap: 10px;
            margin: 14px 0
        }

        .tb .tb-related label {
            display: flex;
            align-items: center;
            gap: 12px;
            border: 1px solid #e4e0da;
            border-radius: 12px;
            padding: 13px 14px;
            font-weight: 500;
            margin: 0;
            cursor: pointer;
            overflow-wrap: anywhere;
            background: #fff
        }

        .tb-related label:has(input:checked) {
            background: #fffbf2;
            border-color: #d8b57b
        }

        .tb-related-group {
            margin-top: 22px;
            border-top: 1px solid #eee;
            padding-top: 18px
        }

        .tb-related-count {
            color: #92400e;
            margin-top: 10px;
            font-weight: 600;
            font-size: 13px
        }

        /* AI Assistant Box */
        .tb-ai-box {
            margin-top: 18px;
            border: 1px solid #ead8b7;
            background: linear-gradient(180deg, #fffdf8 0%, #fdf7ec 100%);
            border-radius: 14px;
            padding: 16px
        }

        .tb-ai-top {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 10px;
            flex-wrap: wrap;
            margin-bottom: 10px
        }

        .tb-ai-title {
            display: flex;
            align-items: center;
            gap: 8px;
            font-weight: 750;
            color: #5a2b10;
            font-size: 14px
        }

        .tb-ai-badge {
            font-size: 11px;
            font-weight: 700;
            background: #fef3c7;
            color: #92400e;
            border: 1px solid #f3d28e;
            padding: 2px 8px;
            border-radius: 999px
        }

        .tb-ai-links {
            display: flex;
            gap: 8px;
            flex-wrap: wrap
        }

        .tb-ai-links a {
            font-size: 12px;
            font-weight: 600;
            color: #7c3a0d;
            background: #fff;
            border: 1px solid #e5d4b5;
            padding: 5px 10px;
            border-radius: 8px;
            text-decoration: none
        }

        .tb-ai-links a:hover {
            background: #fef3c7
        }

        .tb textarea.tb-ai-prompt {
            font: 12.5px/1.6 ui-monospace, SFMono-Regular, Consolas, monospace;
            min-height: 155px;
            background: #fff;
            color: #292524;
            border-color: #dec9a4
        }

        .tb-ai-feedback {
            font-size: 12.5px;
            font-weight: 600;
            color: #166534;
            margin-top: 8px
        }

        .tb-ai-feedback.err {
            color: #9b2424
        }

        .tb-json-dialog {
            width: min(92vw, 820px);
            max-height: 90vh;
            border: 1px solid var(--line);
            border-radius: 16px;
            padding: 22px;
            margin: auto;
            background: #fff;
            color: #292524;
            box-shadow: 0 20px 50px rgba(0, 0, 0, 0.22)
        }

        .tb-json-dialog::backdrop {
            background: rgba(24, 20, 18, 0.55)
        }

        .tb-json-dialog textarea {
            width: 100%;
            min-height: 290px;
            font: 12.5px/1.55 ui-monospace, SFMono-Regular, Consolas, monospace;
            border: 1px solid #d6cfc4;
            border-radius: 10px;
            padding: 12px;
            background: #faf9f6;
            color: #1f242d
        }

        .tb-json-dialog p {
            margin: 6px 0 12px;
            color: var(--muted);
            font-size: 13px
        }

        #tbDesignHeader {
            margin-bottom: 18px
        }

        #tbDesignHeader p {
            color: var(--muted);
            margin: 6px 0 12px
        }

        #tbMessage {
            margin-top: 10px;
            font-weight: 600;
            font-size: 13px;
            color: #166534
        }

        .tb-motion-part {
            transform-box: fill-box;
            transform-origin: center;
            animation-duration: var(--tb-motion-duration, 3500ms);
            animation-iteration-count: var(--tb-motion-loop, infinite);
            animation-timing-function: ease-in-out;
            animation-fill-mode: both
        }

        .tb-motion-float {
            animation-name: tbMotionFloat
        }

        .tb-motion-rotate {
            animation-name: tbMotionRotate
        }

        .tb-motion-orbit {
            animation-name: tbMotionOrbit;
            animation-timing-function: linear
        }

        .tb-motion-shadow {
            animation-name: tbMotionShadow
        }

        .tb-motion-sparkle {
            animation-name: tbMotionSparkle
        }

        @keyframes tbMotionFloat {

            0%,
            100% {
                transform: translateY(0)
            }

            50% {
                transform: translateY(-12px)
            }
        }

        @keyframes tbMotionRotate {

            0%,
            100% {
                transform: perspective(400px) rotateY(-18deg)
            }

            50% {
                transform: perspective(400px) rotateY(18deg)
            }
        }

        @keyframes tbMotionOrbit {
            to {
                transform: rotate(360deg)
            }
        }

        @keyframes tbMotionShadow {

            0%,
            100% {
                transform: scaleX(1);
                opacity: .85
            }

            50% {
                transform: scaleX(.72);
                opacity: .4
            }
        }

        @keyframes tbMotionSparkle {

            0%,
            100% {
                opacity: 1
            }

            50% {
                opacity: .2
            }
        }

        @media(prefers-reduced-motion:reduce) {
            .tb-motion-part {
                animation: none !important
            }
        }

        @media(max-width:1000px) {
            .tb-stats {
                grid-template-columns: repeat(2, minmax(0, 1fr))
            }

            .tb-layout,
            .tb-grid {
                grid-template-columns: 1fr
            }
        }

        @media(max-width:650px) {
            .tb-stats {
                grid-template-columns: 1fr
            }

            .tb-related {
                grid-template-columns: 1fr
            }

            .tb-card,
            .tb-hero {
                padding: 16px;
                border-radius: 14px
            }

            .tb h1 {
                font-size: 22px
            }

            .tb-tabs {
                padding: 6px;
                gap: 4px
            }

            .tb-tabs button {
                flex: 1 1 auto;
                padding: 9px 11px;
                font-size: 12px
            }

            .tb-json-dialog textarea {
                min-height: 220px
            }
        }

        .tb [hidden],
        .tb .tb-card[hidden],
        .tb [data-panel][hidden] {
            display: none !important
        }

        #tbDeviceControls {
            display: flex;
            gap: 8px;
            flex-wrap: wrap;
            margin: 0 0 16px
        }

        #tbDeviceControls button {
            background: #fff;
            color: #57534e;
            border: 1px solid #e7dfd4
        }

        #tbDeviceControls button[aria-pressed=true] {
            background: var(--accent);
            color: white;
            border-color: var(--accent)
        }

        .tb-json-actions {
            display: flex;
            gap: 8px;
            flex-wrap: wrap;
            margin-top: 10px
        }

        @media(min-width:1001px) {
            #tbLayout.tb-form-active>div:first-child {
                position: static;
                max-height: none;
                overflow: visible;
                padding-right: 0
            }

            #tbLayout.tb-form-active>.tb-preview {
                position: sticky;
                top: 16px;
                align-self: start;
                max-height: calc(100dvh - 120px);
                overflow-y: auto;
                scrollbar-width: thin
            }
        }

        .tb .tb-add-field-row {
            display: flex;
            align-items: flex-end;
            gap: 10px;
            margin-bottom: 16px
        }

        .tb .tb-add-field-row label {
            flex: 1;
            min-width: 0;
            margin: 0
        }

        .tb .tb-add-field-row button {
            flex: 0 0 auto;
            min-height: 42px;
            padding: 10px 16px
        }

        .tb .tb-json-actions {
            display: flex;
            gap: 8px;
            flex-wrap: wrap;
            margin-top: 10px
        }


        /* Responsive studio presentation only */
        .tb {
            container-type: inline-size;
            max-width: 1500px
        }

        .tb-stats {
            grid-template-columns: repeat(3, minmax(0, 1fr))
        }

        .tb-hero,
        .tb-card {
            box-shadow: 0 2px 12px #39241508
        }

        .tb .btn,
        .tb button {
            white-space: normal;
            min-height: 40px;
            text-align: center
        }

        .tb .secondary {
            background: #fff;
            color: #794014;
            border: 1px solid #e2d4c1
        }

        .tb-row-actions {
            display: flex;
            gap: 8px;
            flex-wrap: wrap;
            justify-content: flex-start
        }

        .tb-row-actions .btn {
            white-space: nowrap;
            min-height: 38px;
            padding: 8px 14px
        }

        .tb-tool-list td:first-child {
            width: auto;
            overflow-wrap: normal
        }

        .tb-tool-list td:last-child {
            width: 30%
        }

        .tb-tool-list td small {
            display: inline-block;
            margin-top: 4px;
            overflow-wrap: anywhere
        }

        .tb-save-actions {
            padding: 16px;
            background: #fff;
            border: 1px solid var(--line);
            border-radius: 14px;
            margin-bottom: 20px
        }

        .tb-save-actions>* {
            flex: 1 1 130px
        }

        .tb-tabs {
            overflow-x: auto
        }

        .tb input,
        .tb select,
        .tb textarea {
            min-width: 0;
            max-width: 100%
        }

        @container (max-width:900px) {

            .tb-layout,
            .tb-grid {
                grid-template-columns: minmax(0, 1fr)
            }

            #tbLayout.tb-form-active>.tb-preview {
                position: static;
                max-height: none;
                overflow: visible
            }
        }

        @container (max-width:560px) {
            .tb-stats {
                grid-template-columns: repeat(3, minmax(0, 1fr));
                gap: 6px
            }

            .tb-stat-card {
                padding: 10px 8px;
                min-width: 0
            }

            .tb-stat-label {
                font-size: 11px;
                overflow-wrap: anywhere
            }

            .tb-stat-sub {
                display: none
            }

            .tb-stat-value {
                font-size: 24px
            }

            .tb-hero {
                padding: 16px;
                gap: 12px
            }

            .tb-hero>.tb-actions {
                width: 100%
            }

            .tb-hero>.tb-actions>* {
                flex: 1 1 100px
            }

            .tb-tool-list table,
            .tb-tool-list tbody {
                display: block;
                width: 100%
            }

            .tb-tool-list thead {
                position: absolute;
                width: 1px;
                height: 1px;
                overflow: hidden;
                clip-path: inset(50%)
            }

            .tb-tool-list tr {
                display: grid;
                grid-template-columns: minmax(0, 1fr) auto;
                gap: 10px;
                padding: 14px 0;
                border-bottom: 1px solid var(--line);
                align-items: start
            }

            .tb-tool-list td,
            .tb-tool-list td:first-child,
            .tb-tool-list td:last-child {
                display: block;
                width: auto;
                padding: 0;
                border: 0;
                min-width: 0
            }

            .tb-tool-list td:last-child {
                grid-column: 1/-1
            }

            .tb-row-actions .btn {
                flex: 1 1 0
            }

            .tb-save-actions {
                gap: 8px;
                padding: 12px
            }

            .tb-save-actions>button {
                flex-basis: 100%
            }

            .tb .tb-add-field-row {
                flex-wrap: wrap
            }

            .tb .tb-add-field-row label {
                flex-basis: 100%
            }
        }

        .tb-seo-layout {
            display: grid;
            grid-template-columns: minmax(0, 1.1fr) minmax(0, 1fr);
            gap: 24px;
            align-items: start;
        }

        .tb-seo-fields,
        .tb-seo-preview {
            min-width: 0;
        }

        .tb-seo-fields label {
            margin-bottom: 18px;
        }

        .tb-seo-fields label:last-child {
            margin-bottom: 0;
        }

        .tb-seo-preview {
            border: 1px solid var(--line);
            border-radius: 16px;
            padding: 22px;
            background: var(--soft);
            overflow-wrap: anywhere;
            position: sticky;
            top: 20px;
        }

        .tb-seo-preview h2 {
            font-size: 20px;
            line-height: 1.4;
            font-weight: 600;
        }

        @container (max-width:760px) {
            .tb-seo-layout {
                grid-template-columns: minmax(0, 1fr);
                gap: 16px;
            }

            .tb-seo-preview {
                position: static;
            }
        }

        @media(max-width:900px) {
            .tb-seo-layout {
                grid-template-columns: minmax(0, 1fr);
                gap: 16px;
            }

            .tb-seo-preview {
                position: static;
            }
        }
    </style>

    <style>
        .tb .tb-json-actions {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(min(100%, 140px), 1fr));
            gap: 10px;
            margin: 14px 0 0;
            align-items: stretch
        }

        .tb .tb-json-actions button {
            width: 100%;
            min-width: 0;
            min-height: 44px;
            padding: 10px 12px;
            white-space: normal;
            text-align: center;
            font-size: 13px;
            border-radius: 10px;
            line-height: 1.3
        }

        .tb .tb-json-actions .secondary {
            background: #fff;
            color: #63370f;
            border: 1px solid #ded2c0
        }

        .tb .tb-json-actions .secondary:hover {
            background: #faf4e9
        }

        .tb .tb-json-actions .tb-json-primary {
            background: var(--accent);
            color: white
        }

        .tb .tb-json-status {
            margin: 10px 0 0;
            font-size: 13px;
            overflow-wrap: anywhere;
            color: var(--muted)
        }

        .tb .tb-json-status:empty {
            display: none
        }

        .tb .tb-json-status[data-state=error] {
            color: #b42318
        }

        .tb .tb-json-status[data-state=success] {
            color: #166534
        }
    </style>
</head>

<body class="h-screen overflow-hidden flex bg-[#f6f4f0]"><?php include __DIR__ . '/includes/sidebar.php'; ?><div class="flex-1 min-w-0 flex flex-col overflow-hidden"><?php include __DIR__ . '/includes/topbar.php'; ?><main class="flex-1 overflow-y-auto p-4 sm:p-7">
            <div class="tb">
                <div class="tb-hero">
                    <div>
                        <div class="tb-hero-kicker">AARADHANAI · TOOLS STUDIO</div>
                        <h1><?= $mode === 'list' ? 'Tools Builder' : ($mode === 'edit' ? 'Edit tool' : 'Create tool') ?></h1>
                        <p>Build instant tools with independent forms, calculation settings and result layouts.</p>
                    </div>
                    <div class="tb-actions" style="margin-top:0">
                        <?php if ($mode === 'list'): ?>
                            <a class="btn" href="add-addon-tool.php">+ Create tool</a>
                        <?php else: ?>
                            <button type="button" class="secondary" id="tbOpenPasteJson">Paste AI JSON</button>
                            <a class="btn" href="add-addon-tool.php">+ Create tool</a>
                            <a class="btn secondary" href="addon-tools.php">All tools</a>
                        <?php endif; ?>
                    </div>
                </div>

                <?php if ($error): ?><div class="tb-error" id="tbError" role="alert"><strong>NOT SAVED &mdash; the customer page was not changed.</strong><br><?= tbH($error) ?></div><?php elseif (!empty($_GET['saved'])): ?><div id="tbSavedOk" role="status" style="background:#e8f6ea;border:1px solid #7bc58a;color:#14532d;border-radius:12px;padding:12px 16px;margin:0 0 14px;font-weight:600">&#10004; Saved. The customer page now uses this configuration (refresh it to see the change).</div><?php endif; ?>

                <div class="tb-stats" aria-label="Tools summary">
                    <div class="tb-stat-card">
                        <span class="tb-stat-label">Total Tools</span>
                        <span class="tb-stat-value"><?= (int)$stats['total'] ?></span>
                        <span class="tb-stat-sub">All configured addon tools</span>
                    </div>
                    <div class="tb-stat-card is-published">
                        <span class="tb-stat-label">Published</span>
                        <span class="tb-stat-value"><?= (int)$stats['published'] ?></span>
                        <span class="tb-stat-sub">Live and available</span>
                    </div>
                    <div class="tb-stat-card is-unpublished">
                        <span class="tb-stat-label">Unpublished (Draft)</span>
                        <span class="tb-stat-value"><?= (int)$stats['draft'] ?></span>
                        <span class="tb-stat-sub">Saved as draft</span>
                    </div>

                </div>

                <?php if ($mode === 'list'): ?><div class="tb-card">
                        <style>
                            .tb-list-toolbar {
                                display: flex;
                                align-items: center;
                                gap: 8px;
                                flex-wrap: wrap;
                                margin-bottom: 12px
                            }

                            .tb .tb-list-toolbar input,
                            .tb .tb-list-toolbar select {
                                width: auto;
                                margin: 0;
                                padding: 8px 11px;
                                font-size: 13px
                            }

                            .tb .tb-list-toolbar input {
                                flex: 1;
                                min-width: 180px;
                                max-width: 300px
                            }

                            .tb .tb-list-toolbar button,
                            .tb .tb-orderbar button,
                            .tb .tb-row-actions a {
                                padding: 7px 11px;
                                font-size: 12px;
                                border-radius: 7px
                            }

                            .tb-orderbar {
                                display: flex;
                                align-items: center;
                                gap: 10px;
                                flex-wrap: wrap;
                                margin: 0 0 12px
                            }

                            .tb .tb-orderbar button:disabled,
                            .tb .tb-sort-cell button:disabled {
                                opacity: .4;
                                cursor: not-allowed
                            }

                            .tb .tb-tool-list table {
                                min-width: 640px
                            }

                            .tb .tb-tool-list td,
                            .tb .tb-tool-list th {
                                padding: 10px 12px
                            }

                            .tb .tb-sort-cell {
                                display: flex;
                                align-items: center;
                                gap: 5px;
                                white-space: nowrap
                            }

                            .tb .tb-sort-cell button {
                                padding: 0;
                                width: 28px;
                                height: 28px;
                                border-radius: 6px;
                                font-size: 13px;
                                background: white;
                                color: #79502e;
                                border: 1px solid var(--line)
                            }

                            .tb .tb-grip {
                                cursor: grab
                            }

                            .tb .tb-rank {
                                min-width: 22px;
                                text-align: center;
                                font-size: 12px;
                                color: var(--muted)
                            }

                            .tb .tb-tool-list tr:hover td {
                                background: #fcfaf6
                            }

                            .tb .tb-tool-list tr[hidden] {
                                display: none !important
                            }

                            .tb .tb-tool-list tr.tb-dragging {
                                opacity: .45
                            }

                            .tb .tb-tool-list tr.tb-drop td {
                                border-top: 2px solid var(--gold)
                            }

                            .tb .tb-row-actions {
                                display: flex;
                                gap: 6px;
                                white-space: nowrap
                            }

                            .tb .tb-tool-list small {
                                font-size: 11px
                            }

                            .tb .tb-tool-list strong.tb-tool-name {
                                font-size: 13px
                            }

                            .tb .tb-list-count {
                                margin-left: auto;
                                white-space: nowrap
                            }

                            .tb .tb-tool-list .tb-badge {
                                font-size: 11px
                            }

                            .tb .tb-list-empty {
                                text-align: center;
                                padding: 24px;
                                color: var(--muted)
                            }

                            @media(max-width:600px) {
                                .tb .tb-list-toolbar input {
                                    max-width: none;
                                    flex-basis: 100%
                                }

                                .tb .tb-list-count {
                                    margin-left: 0
                                }

                                .tb .tb-card:has(.tb-tool-list) {
                                    padding: 12px
                                }
                            }

                            .tb .tb-tool-list table {
                                width: 100%;
                                min-width: 0;
                                table-layout: fixed
                            }

                            .tb .tb-tool-list .tb-col-order {
                                width: 100px
                            }

                            .tb .tb-tool-list .tb-col-pub {
                                width: 23%
                            }

                            .tb .tb-tool-list .tb-col-action {
                                width: 19%
                            }

                            .tb .tb-tool-list td:first-child,
                            .tb .tb-tool-list th:first-child {
                                width: 100px !important
                            }

                            .tb .tb-tool-list td,
                            .tb .tb-tool-list th {
                                padding: 12px 10px;
                                vertical-align: top
                            }

                            .tb .tb-sort-cell {
                                display: grid;
                                grid-template-columns: 28px 28px;
                                gap: 2px 4px;
                                justify-content: start;
                                align-items: center
                            }

                            .tb .tb-sort-cell button {
                                width: 28px;
                                height: 26px;
                                padding: 0 !important;
                                min-height: 0;
                                border: 0;
                                background: transparent;
                                box-shadow: none;
                                color: #79502e;
                                border-radius: 5px
                            }

                            .tb .tb-sort-cell button:hover:not(:disabled) {
                                background: #f1e8db
                            }

                            .tb .tb-rank {
                                text-align: left;
                                font-size: 14px;
                                color: var(--ink)
                            }

                            .tb .tb-tool-list strong.tb-tool-name {
                                font-size: 14px;
                                line-height: 1.45;
                                overflow-wrap: anywhere
                            }

                            .tb .tb-tool-list small {
                                font-size: 12px;
                                overflow-wrap: anywhere
                            }

                            .tb .tb-row-actions {
                                display: flex;
                                flex-direction: column;
                                align-items: flex-start;
                                gap: 3px;
                                white-space: normal
                            }

                            .tb .tb-row-actions a.btn {
                                padding: 0 !important;
                                min-height: 0;
                                background: transparent !important;
                                border: 0 !important;
                                box-shadow: none;
                                color: var(--accent);
                                font-size: 13px;
                                line-height: 1.5;
                                text-align: left
                            }

                            .tb .tb-row-actions a.btn:last-child {
                                color: var(--muted);
                                font-weight: 500
                            }

                            .tb .tb-row-actions a.btn:hover {
                                text-decoration: underline
                            }

                            .tb .tb-tool-list .tb-badge {
                                background: transparent;
                                padding: 0;
                                font-size: 12px;
                                font-weight: 600
                            }

                            .tb .tb-tool-list .tb-badge.published {
                                color: #15803d
                            }

                            .tb .tb-orderbar {
                                justify-content: space-between;
                                flex-direction: row-reverse
                            }

                            .tb .tb-list-count {
                                margin-left: auto
                            }

                            @media(max-width:600px) {
                                .tb .tb-tool-list .tb-col-order {
                                    width: 66px
                                }

                                .tb .tb-tool-list td:first-child,
                                .tb .tb-tool-list th:first-child {
                                    width: 66px !important
                                }

                                .tb .tb-tool-list .tb-col-pub {
                                    width: 23%
                                }

                                .tb .tb-tool-list .tb-col-action {
                                    width: 20%
                                }

                                .tb .tb-tool-list td,
                                .tb .tb-tool-list th {
                                    padding: 10px 5px
                                }

                                .tb .tb-tool-list th {
                                    font-size: 10px;
                                    letter-spacing: 0
                                }

                                .tb .tb-sort-cell {
                                    grid-template-columns: 24px 24px;
                                    gap: 2px
                                }

                                .tb .tb-sort-cell button {
                                    width: 24px;
                                    height: 30px
                                }

                                .tb .tb-tool-list strong.tb-tool-name {
                                    font-size: 12px
                                }

                                .tb .tb-tool-list small,
                                .tb .tb-tool-list .tb-badge,
                                .tb .tb-row-actions a.btn {
                                    font-size: 11px
                                }

                                .tb .tb-list-toolbar select {
                                    max-width: 100%
                                }

                                .tb .tb-orderbar {
                                    flex-wrap: wrap
                                }

                                .tb .tb-list-count {
                                    margin-left: 0
                                }
                            }

                            /* Compact actions with sufficient room at every viewport. */
                            .tb .tb-tool-list .tb-col-action {
                                width: 150px
                            }

                            .tb .tb-tool-list .tb-col-pub {
                                width: 130px
                            }

                            .tb .tb-row-actions {
                                display: flex;
                                flex-direction: row;
                                flex-wrap: wrap;
                                align-items: center;
                                gap: 6px;
                                min-width: 0
                            }

                            .tb .tb-row-actions a.btn,
                            .tb .tb-row-actions a.btn:last-child {
                                display: inline-flex !important;
                                position: static !important;
                                float: none !important;
                                transform: none !important;
                                box-sizing: border-box;
                                flex: 0 0 auto;
                                width: auto;
                                min-height: 34px;
                                height: auto;
                                margin: 0 !important;
                                padding: 7px 10px !important;
                                line-height: 1.3 !important;
                                white-space: nowrap;
                                font-size: 12px;
                                font-weight: 650;
                                border: 1px solid var(--accent) !important;
                                border-radius: 7px;
                                background: var(--accent) !important;
                                color: #fff !important;
                                text-decoration: none !important
                            }

                            .tb .tb-row-actions a.btn:last-child {
                                background: #fff !important;
                                color: var(--accent) !important;
                                border-color: #d9c4a8 !important
                            }

                            .tb .tb-row-actions a.btn:hover {
                                filter: brightness(.94)
                            }

                            @media(max-width:800px) {
                                .tb .tb-tool-list .tb-col-action {
                                    width: 100px
                                }

                                .tb .tb-tool-list .tb-col-pub {
                                    width: 100px
                                }

                                .tb .tb-row-actions {
                                    flex-direction: column;
                                    align-items: stretch
                                }

                                .tb .tb-row-actions a.btn,
                                .tb .tb-row-actions a.btn:last-child {
                                    width: 100%;
                                    min-height: 36px;
                                    padding: 7px 4px !important
                                }
                            }

                            @media(max-width:600px) {
                                .tb .tb-tool-list table {
                                    min-width: 0
                                }

                                .tb .tb-tool-list .tb-col-action {
                                    width: 82px
                                }

                                .tb .tb-tool-list .tb-col-pub {
                                    width: 76px
                                }

                                .tb .tb-row-actions a.btn,
                                .tb .tb-row-actions a.btn:last-child {
                                    font-size: 11px;
                                    min-height: 36px
                                }

                                .tb .tb-tool-list .tb-badge {
                                    font-size: 10px;
                                    white-space: normal;
                                    overflow-wrap: anywhere
                                }
                            }

                            @media(max-width:360px) {
                                .tb .tb-tool-list table {
                                    min-width: 310px
                                }
                            }
                        </style>
                        <div class="tb-list-toolbar"><input id="tbSearch" aria-label="Search tools" placeholder="Search name or slug..."><select id="tbPublishFilter" aria-label="Publication status">
                                <option value="">All Publication</option>
                                <option value="published">Published</option>
                                <option value="unpublished">Unpublished (Draft)</option>
                            </select><button type="button" class="secondary" id="tbResetFilter">Reset</button><small class="tb-list-count">Showing <strong id="tbVisibleCount"><?= count($rows) ?></strong> of <?= count($rows) ?> tools</small></div>
                        <?php if (isset($_GET['saved_order'])): ?><p role="status">Display order saved.</p><?php endif; ?>
                        <form method="post" id="tbSortForm" class="tb-orderbar"><input type="hidden" name="csrf" value="<?= tbH(generateCsrfToken()) ?>"><input type="hidden" name="action" value="sort_tools"><input type="hidden" name="order" id="tbOrder"><button type="submit" id="tbSaveOrder" disabled>Save Order</button><small id="tbSortNote" role="status">Drag or use arrows to reorder.</small></form>
                        <div class="tb-scroll tb-tool-list">
                            <table>
                                <colgroup>
                                    <col class="tb-col-order">
                                    <col class="tb-col-tool">
                                    <col class="tb-col-pub">
                                    <col class="tb-col-action">
                                </colgroup>
                                <thead>
                                    <tr>
                                        <th>Order</th>
                                        <th>Tool</th>
                                        <th>Publication</th>
                                        <th>Action</th>
                                    </tr>
                                </thead>
                                <tbody id="tbRows"><?php foreach ($rows as $x): $pub = $x['publish_status'] ?? 'draft'; ?><tr data-id="<?= (int)$x['id'] ?>" data-publish="<?= tbH($pub) ?>" data-search="<?= tbH($x['name'] . ' ' . $x['slug']) ?>">
                                            <td>
                                                <div class="tb-sort-cell"><button type="button" class="tb-grip" draggable="true" aria-label="Drag to reorder">⠿</button><strong class="tb-rank"></strong><button type="button" class="tb-up" aria-label="Move up">↑</button><button type="button" class="tb-down" aria-label="Move down">↓</button></div>
                                            </td>
                                            <td><strong class="tb-tool-name"><?= tbH($x['name']) ?></strong><br><small><?= tbH($x['slug']) ?></small></td>
                                            <td><span class="tb-badge <?= tbH($pub) ?>"><?= tbH(ucfirst($pub)) ?></span></td>
                                            <td>
                                                <div class="tb-row-actions"><a class="btn secondary" href="edit-addon-tool.php?id=<?= (int)$x['id'] ?>">Edit</a><a class="btn secondary" target="_blank" rel="noopener" href="tool-test.php?id=<?= (int)$x['id'] ?>">Test tool ↗</a></div>
                                            </td>
                                        </tr><?php endforeach; ?></tbody>
                            </table>
                            <p id="tbListEmpty" class="tb-list-empty" hidden>No matching tools.</p>
                        </div>
                    </div>
                    <script>
                        (() => {
                            const $ = id => document.getElementById(id),
                                body = $('tbRows'),
                                search = $('tbSearch'),
                                filter = $('tbPublishFilter'),
                                save = $('tbSaveOrder'),
                                form = $('tbSortForm');
                            let drag = null;
                            const rows = () => Array.from(body.rows),
                                order = () => JSON.stringify(rows().map(r => Number(r.dataset.id))),
                                original = order(),
                                filtered = () => !!(search.value.trim() || filter.value);

                            function sync() {
                                let count = 0;
                                const locked = filtered(),
                                    all = rows();
                                all.forEach((r, i) => {
                                    r.querySelector('.tb-rank').textContent = i + 1;
                                    const pub = r.dataset.publish;
                                    r.hidden = !(r.dataset.search.toLowerCase().includes(search.value.trim().toLowerCase()) && (!filter.value || (filter.value === 'published' ? pub === 'published' : pub !== 'published')));
                                    if (!r.hidden) count++;
                                    r.querySelector('.tb-up').disabled = locked || i === 0;
                                    r.querySelector('.tb-down').disabled = locked || i === all.length - 1;
                                    const grip = r.querySelector('.tb-grip');
                                    grip.disabled = locked;
                                    grip.draggable = !locked;
                                });
                                $('tbVisibleCount').textContent = count;
                                $('tbListEmpty').hidden = count !== 0;
                                const dirty = order() !== original;
                                save.disabled = locked || !dirty;
                                $('tbOrder').value = order();
                                $('tbSortNote').textContent = locked ? 'Reset filters to reorder or save.' : dirty ? 'Unsaved order — click Save Order.' : 'Drag or use arrows to reorder.';
                            }

                            function clearDrag() {
                                rows().forEach(r => r.classList.remove('tb-dragging', 'tb-drop'));
                                drag = null;
                            }
                            rows().forEach(r => {
                                r.querySelector('.tb-up').onclick = () => {
                                    if (!filtered() && r.previousElementSibling) {
                                        body.insertBefore(r, r.previousElementSibling);
                                        sync();
                                    }
                                };
                                r.querySelector('.tb-down').onclick = () => {
                                    if (!filtered() && r.nextElementSibling) {
                                        body.insertBefore(r.nextElementSibling, r);
                                        sync();
                                    }
                                };
                                r.querySelector('.tb-grip').ondragstart = e => {
                                    if (filtered()) {
                                        e.preventDefault();
                                        return;
                                    }
                                    drag = r;
                                    r.classList.add('tb-dragging');
                                    e.dataTransfer.effectAllowed = 'move';
                                    e.dataTransfer.setData('text/plain', r.dataset.id);
                                };
                                r.ondragover = e => {
                                    if (drag && !filtered()) {
                                        e.preventDefault();
                                        rows().forEach(x => x.classList.toggle('tb-drop', x === r && x !== drag));
                                    }
                                };
                                r.ondrop = e => {
                                    e.preventDefault();
                                    if (drag && drag !== r && !filtered()) {
                                        const after = rows().indexOf(drag) < rows().indexOf(r);
                                        body.insertBefore(drag, after ? r.nextElementSibling : r);
                                    }
                                    clearDrag();
                                    sync();
                                };
                                r.ondragend = clearDrag;
                            });
                            search.oninput = sync;
                            filter.onchange = sync;
                            $('tbResetFilter').onclick = () => {
                                search.value = '';
                                filter.value = '';
                                sync();
                            };
                            form.onsubmit = e => {
                                if (save.disabled) e.preventDefault();
                            };
                            sync();
                        })();
                    </script>
                <?php else: ?><form method="post" enctype="multipart/form-data" id="tbForm" novalidate><input type="hidden" name="csrf" value="<?= tbH(generateCsrfToken()) ?>">
                        <nav class="tb-tabs" id="tbTabs" aria-label="Tool settings"><?php foreach (['general' => 'General', 'form' => 'Form Builder', 'ai' => 'AI Configuration', 'prompt' => 'System Prompt', 'design' => 'Output Design', 'interconnect' => 'Inter-Connect', 'seo' => 'SEO Settings'] as $k => $v): ?><button type="button" data-tab="<?= $k ?>" aria-pressed="<?= $k === 'general' ? 'true' : 'false' ?>"><?= tbH($v) ?></button><?php endforeach; ?></nav>
                        <div id="tbDesignHeader" class="tb-card" hidden></div>
                        <div class="tb-layout" id="tbLayout">
                            <div>
                                <section class="tb-card" data-panel="general">
                                    <h2>01 · General information</h2>
                                    <div class="tb-grid"><?php foreach (['name' => 'Tool name', 'slug' => 'URL slug', 'short_description' => 'Short description'] as $k => $label): ?><label><?= tbH($label) ?><input name="<?= $k ?>" value="<?= tbH($r[$k]) ?>" <?= $k === 'name' || $k === 'slug' ? 'required' : '' ?>></label><?php endforeach; ?></div>
                                    <div class="tb-upload"><strong>Main image</strong>
                                        <p style="margin:4px 0 0"><small>JPG, PNG or WEBP · Up to 3 MB</small></p><img id="tbImagePreview" <?= empty($r['main_image']) ? 'hidden' : '' ?> src="<?= tbH($r['main_image']) ?>" alt="Tool image"><input type="file" name="main_image_file" id="tbImage" accept="image/jpeg,image/png,image/webp" style="display:none"><input type="checkbox" name="remove_image" id="tbRemoveImage" hidden>
                                        <div class="tb-actions"><button type="button" onclick="document.getElementById('tbImage').click()">Upload / Replace image</button><button type="button" class="secondary" onclick="const n=document.getElementById('tbRemoveImage');n.checked=true;n.dispatchEvent(new Event('change'))">Remove image</button></div><small style="display:block;margin-top:8px">Changes take effect when you save the tool.</small>
                                    </div>
                                    <div class="tb-icon-card">
                                        <h2>Tool icon</h2>
                                        <p style="margin:0 0 10px"><small>Choose an icon format. The main image remains separate.</small></p><label>Icon format<select id="tbIconType" name="icon_type">
                                                <option value="none">No icon</option>
                                                <option value="bootstrap">Bootstrap icon class / Font HTML</option>
                                                <option value="unicode">Bootstrap Unicode / CSS / JavaScript</option>
                                                <option value="svg">SVG code or upload</option>
                                                <option value="url">HTTPS SVG link</option>
                                            </select></label><label id="tbIconLabel">Icon value<textarea id="tbIconValue" name="icon_value" maxlength="65536" placeholder="bi-stars, U+F79C or SVG code"></textarea></label><label id="tbIconUploadLabel">Upload SVG<input type="file" id="tbIconUpload" accept=".svg,image/svg+xml"></label>
                                        <div class="tb-actions"><button type="button" class="secondary" id="tbIconClear">Remove icon</button><a class="btn secondary" href="https://icons.getbootstrap.com/" target="_blank" rel="noopener noreferrer">Browse Bootstrap icons ↗</a></div><small style="display:block;margin-top:8px">SVG is validated on save. No scripts, HTML events or external references inside SVG.</small>
                                    </div><label>Description<textarea name="description"><?= tbH($r['description']) ?></textarea></label><label>Terms and conditions<textarea name="terms_conditions"><?= tbH($r['terms_conditions']) ?></textarea></label>
                                </section>
                                <section class="tb-card" data-panel="general">
                                    <h2>02 · Publication</h2>
                                    <div class="tb-grid"><small style="grid-column:1/-1">All add-on tools are free.</small>
                                        <div class="tb-card" style="grid-column:1/-1;margin:0;background:var(--soft)"><label style="display:flex;align-items:center;gap:12px"><input type="checkbox" name="ask_mobile" value="1" <?= !empty($r['ask_mobile']) ? 'checked' : '' ?>> Require mobile number</label><label>Preview duration (seconds; 60 = one minute)<input type="number" name="mobile_preview_seconds" min="0" max="3600" value="<?= (int)$r['mobile_preview_seconds'] ?>" required></label><small>Require mobile after the result preview expires. Disabled by default. Test numbers are not sent to Gemini or stored.</small></div><label style="grid-column:1/-1">Publication<select name="publish_status" id="tbPublication"><?php foreach (['draft', 'published'] as $s): ?><option value="<?= $s ?>" <?= ($r['publish_status'] === 'published' ? 'published' : 'draft') === $s ? 'selected' : '' ?>><?= $s === 'published' ? 'Publish' : 'Draft' ?></option><?php endforeach; ?></select></label>

                                    </div>
                                </section>
                                <section class="tb-card" data-panel="seo" hidden>
                                    <h2>SEO Settings</h2>
                                    <p><small>Optional search metadata for this tool. Use plain text, not HTML.</small></p>
                                    <div class="tb-seo-layout">
                                        <div class="tb-seo-fields">
                                            <label>Meta Title<input name="meta_title" maxlength="255" value="<?= tbH($r['meta_title'] ?? '') ?>" placeholder="Tool name | AARADHANAI"><small>Recommended 50–60 characters.</small></label>
                                            <label>Meta Description<textarea name="meta_description" maxlength="500" rows="4" placeholder="Describe this tool for search visitors."><?= tbH($r['meta_description'] ?? '') ?></textarea><small>Recommended 150–160 characters.</small></label>
                                            <label>Meta Keywords<textarea name="meta_keywords" maxlength="1000" rows="3" placeholder="Comma-separated keywords"><?= tbH($r['meta_keywords'] ?? '') ?></textarea><small>Optional; Google does not use this field for ranking.</small></label>
                                        </div>
                                        <aside class="tb-seo-preview" aria-label="Search preview">
                                            <small>Illustrative search preview</small>
                                            <p style="margin:8px 0 0">aaradhanai.in</p>
                                            <h2 id="tbSeoTitle" style="color:#2455c3;margin:6px 0"></h2>
                                            <p id="tbSeoDescription" style="margin:0"></p>
                                        </aside>
                                    </div>
                                </section>
                                <section class="tb-card tb-editor-card">
                                    <textarea hidden name="config_json" id="tbConfig"><?= tbH($r['config_json']) ?></textarea>
                                    <div id="tbEditors" data-key-saved="<?= !empty($keySaved) ? '1' : '0' ?>"></div>

                                    <div class="tb-actions"><button type="button" id="tbImport" class="secondary">Import JSON file</button><button type="button" id="tbExport" class="secondary">Export JSON</button><input type="file" id="tbFile" accept=".json" hidden style="display:none"></div>
                                    <p id="tbMessage" role="status"></p>
                                </section>
                                <script type="application/json" id="tbRelated">
                                    <?= json_encode(['domain_ids' => $domains, 'tool_ids' => array_values(array_filter($rows, fn($x) => (int)$x['id'] !== (int)$id))], JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_INVALID_UTF8_SUBSTITUTE) ?>
                                </script>
                                <div class="tb-actions tb-save-actions"><button type="submit">Save tool</button><?php if ($mode === 'edit'): ?><a class="btn secondary" target="_blank" rel="noopener" href="tool-test.php?id=<?= (int)$id ?>">Test tool ↗</a><?php endif; ?><a class="btn secondary" href="addon-tools.php">Back to tools</a></div>
                            </div>
                            <aside class="tb-preview" id="tbPreview" hidden>
                                <section class="tb-card">
                                    <h2>Live form preview</h2>
                                    <div id="tbFormPreview"></div>
                                </section>
                                <section class="tb-card">
                                    <h2>Result design preview</h2><small>Sample data only · no AI request</small>
                                    <div id="tbResult"></div>
                                </section>
                            </aside>
                        </div>
                    </form>

                    <!-- Paste AI JSON Dialog -->
                    <dialog class="tb-json-dialog" id="tbPasteJsonDialog" aria-labelledby="tbPasteJsonTitle">
                        <h2 id="tbPasteJsonTitle">Paste AI-Generated JSON</h2>
                        <p>Paste a full tool <code>config_json</code> object or a partial object (such as <code>form_config</code>, <code>form_design</code>, <code>engine</code>, <code>output_schema</code>, <code>output_design</code>, or <code>sample_output</code>). Missing keys will be merged safely from the current tool configuration.</p>
                        <textarea id="tbPasteJsonInput" spellcheck="false" placeholder='Paste JSON from ChatGPT, Gemini, or Claude here...'></textarea>
                        <div class="tb-actions">
                            <button type="button" id="tbApplyPastedJson">Apply JSON to Tool</button>
                            <button type="button" class="secondary" id="tbFormatPastedJson">Format JSON</button>
                            <button type="button" class="secondary" id="tbClosePasteJson">Cancel</button>
                        </div>
                        <div id="tbPasteJsonStatus" class="tb-ai-feedback" role="status" aria-live="polite" hidden></div>
                    </dialog>

                    <script src="javascripts/tool-form-renderer.js?v=7"></script>
                    <link rel="stylesheet" href="css/tool-effects.css?v=2">
                    <script src="javascripts/tool-effects.js?v=2"></script>
                    <script src="javascripts/addon-tools.js?v=pair-3d-2"></script>
                    <script>
                        (() => {
                            'use strict';

                            const configEl = document.getElementById('tbConfig');


                            const feedbackEl = document.getElementById('tbMessage');
                            const dialogEl = document.getElementById('tbPasteJsonDialog');
                            const pasteInputEl = document.getElementById('tbPasteJsonInput');
                            const pasteStatusEl = document.getElementById('tbPasteJsonStatus');


                            if (!configEl || !dialogEl) return;

                            function getCurrentConfigSafe() {
                                try {
                                    return JSON.parse(configEl.value || '{}');
                                } catch (_) {
                                    return {};
                                }
                            }

                            function showFeedback(el, msg, isError = false) {
                                if (!el) return;
                                el.textContent = msg;
                                el.classList.toggle('err', Boolean(isError));
                                el.hidden = false;
                            }

                            function stripCodeFences(raw) {
                                return raw
                                    .trim()
                                    .replace(/^```(?:json)?\s*/i, '')
                                    .replace(/\s*```$/i, '')
                                    .trim();
                            }

                            function syncConfigValue(nextObj) {
                                configEl.value = JSON.stringify(nextObj);
                                configEl.dispatchEvent(new Event('input', {
                                    bubbles: true
                                }));
                                configEl.dispatchEvent(new Event('change', {
                                    bubbles: true
                                }));
                            }

                            function openPasteDialog() {
                                if (!dialogEl) return;
                                pasteStatusEl.hidden = true;
                                if (!pasteInputEl.value.trim()) {
                                    pasteInputEl.value = JSON.stringify(getCurrentConfigSafe(), null, 2);
                                }
                                if (typeof dialogEl.showModal === 'function') {
                                    dialogEl.showModal();
                                } else {
                                    dialogEl.setAttribute('open', '');
                                }
                                pasteInputEl.focus();
                            }

                            function closePasteDialog() {
                                if (!dialogEl) return;
                                if (typeof dialogEl.close === 'function') {
                                    dialogEl.close();
                                } else {
                                    dialogEl.removeAttribute('open');
                                }
                            }

                            document.getElementById('tbOpenPasteJson')?.addEventListener('click', openPasteDialog);
                            document.getElementById('tbClosePasteJson')?.addEventListener('click', closePasteDialog);

                            document.getElementById('tbFormatPastedJson')?.addEventListener('click', () => {
                                try {
                                    const parsed = JSON.parse(stripCodeFences(pasteInputEl.value));
                                    pasteInputEl.value = JSON.stringify(parsed, null, 2);
                                    showFeedback(pasteStatusEl, 'JSON formatted cleanly.', false);
                                } catch (err) {
                                    showFeedback(pasteStatusEl, 'Invalid JSON: ' + err.message, true);
                                }
                            });

                            document.getElementById('tbApplyPastedJson')?.addEventListener('click', () => {
                                try {
                                    const parsed = JSON.parse(stripCodeFences(pasteInputEl.value));
                                    if (!parsed || typeof parsed !== 'object' || Array.isArray(parsed)) {
                                        throw new Error('Root JSON must be an object.');
                                    }
                                    const current = getCurrentConfigSafe();
                                    const merged = {
                                        ...current,
                                        ...parsed,
                                        engine: {
                                            ...(current.engine || {}),
                                            ...(parsed.engine || {}),
                                            mode: 'ai'
                                        },
                                        form_design: {
                                            ...(current.form_design || {}),
                                            ...(parsed.form_design || {})
                                        },
                                        output_design: {
                                            ...(current.output_design || {}),
                                            ...(parsed.output_design || {})
                                        },
                                        interconnect: {
                                            ...(current.interconnect || {}),
                                            ...(parsed.interconnect || {})
                                        }
                                    };
                                    delete merged.general;
                                    const seo = parsed.general;
                                    if (seo && typeof seo === 'object') {
                                        for (const key of ['meta_title', 'meta_description', 'meta_keywords']) {
                                            if (Object.hasOwn(seo, key) && typeof seo[key] !== 'string') throw new Error('Invalid SEO field: ' + key);
                                        }
                                    }
                                    syncConfigValue(merged);
                                    if (seo && typeof seo === 'object') {
                                        for (const key of ['meta_title', 'meta_description', 'meta_keywords']) {
                                            if (Object.hasOwn(seo, key)) {
                                                const field = document.getElementById('tbForm').elements.namedItem(key);
                                                field.value = seo[key];
                                                field.dispatchEvent(new Event('input', {
                                                    bubbles: true
                                                }));
                                            }
                                        }
                                    }
                                    closePasteDialog();
                                    showFeedback(feedbackEl, 'AI JSON applied to configuration. Review preview and click Save tool.', false);
                                } catch (err) {
                                    showFeedback(pasteStatusEl, 'Could not apply JSON: ' + err.message, true);
                                }
                            });

                        })();
                    </script>
                <?php endif; ?>
            </div>
        </main>
    </div>
</body>

</html>