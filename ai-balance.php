<?php
require_once __DIR__ . '/config/autoload.php';
requireAdminLogin();
$admin = getAuthenticatedAdmin();
if (session_status() !== PHP_SESSION_ACTIVE) session_start();
$_SESSION['ai_balance_csrf'] ??= bin2hex(random_bytes(32));
header('Cache-Control: no-store');
function abEsc($v): string
{
    return htmlspecialchars((string)$v, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}
function abBalance(array $row): array
{
    $ai = json_decode($row['ai_config'], true) ?: [];
    $host = strtolower((string)parse_url($ai['base_url'] ?? '', PHP_URL_HOST));
    if ($host === 'generativelanguage.googleapis.com') return ['Unavailable', 'Gemini generation keys do not expose the billing credit balance.'];
    $url = match ($host) {
        'api.deepseek.com' => 'https://api.deepseek.com/user/balance',
        'openrouter.ai' => 'https://openrouter.ai/api/v1/credits',
        default => null
    };
    if (!$url) return ['Unavailable', 'No supported balance endpoint for this saved API configuration.'];
    if (empty($row['ai_api_key_encrypted'])) return ['Not configured', 'Save an API key first.'];
    try {
        $key = decryptAstroApiKey($row['ai_api_key_encrypted']);
        $ch = curl_init($url);
        curl_setopt_array($ch, [CURLOPT_RETURNTRANSFER => true, CURLOPT_HTTPHEADER => ['Authorization: Bearer ' . $key, 'Accept: application/json'], CURLOPT_CONNECTTIMEOUT => 5, CURLOPT_TIMEOUT => 10, CURLOPT_FOLLOWLOCATION => false, CURLOPT_SSL_VERIFYPEER => true, CURLOPT_SSL_VERIFYHOST => 2, CURLOPT_PROTOCOLS => CURLPROTO_HTTPS]);
        $body = curl_exec($ch);
        $status = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);
        unset($key);
        if ($status === 401 || $status === 403) return ['Unavailable', 'Saved key does not have balance access. OpenRouter may require a management key.'];
        if ($status !== 200 || !is_string($body)) throw new RuntimeException('Balance request failed');
        $data = json_decode($body, true, 32, JSON_THROW_ON_ERROR);
        if ($host === 'api.deepseek.com') {
            $lines = [];
            foreach ($data['balance_infos'] ?? [] as $b) {
                if (!is_numeric($b['total_balance'] ?? null)) continue;
                $lines[] = ($b['currency'] ?? '') . ' ' . $b['total_balance'] . ' (granted: ' . ($b['granted_balance'] ?? 'N/A') . ', topped up: ' . ($b['topped_up_balance'] ?? 'N/A') . ')';
            }
            if (!$lines) throw new RuntimeException('Missing balance');
            return ['Live balance', implode(' | ', $lines)];
        }
        $d = $data['data'] ?? [];
        if (!is_numeric($d['total_credits'] ?? null) || !is_numeric($d['total_usage'] ?? null)) throw new RuntimeException('Missing credits');
        return ['Live balance', 'USD ' . number_format($d['total_credits'] - $d['total_usage'], 4) . ' remaining · Total: $' . $d['total_credits'] . ' · Used: $' . $d['total_usage']];
    } catch (Throwable $e) {
        error_log('AI balance check failed; domain ID=' . (int)$row['id'] . '; type=' . get_class($e));
        return ['Unavailable', 'Balance could not be retrieved at this time.'];
    }
}
$rows = $db->query('SELECT id, name, ai_config, ai_api_key_encrypted, status, publish_status FROM astro_domains ORDER BY id DESC')->fetchAll(PDO::FETCH_ASSOC);
$results = [];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!is_string($_POST['csrf'] ?? null) || !hash_equals($_SESSION['ai_balance_csrf'], $_POST['csrf'])) {
        http_response_code(403);
        exit('Invalid security token.');
    }
    $id = filter_var($_POST['id'] ?? '', FILTER_VALIDATE_INT);
    foreach ($rows as $row) if ((int)$row['id'] === $id) {
        $results[$id] = abBalance($row);
        break;
    }
}
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <?php include __DIR__ . '/includes/header.php'; ?>
    <title><?= abEsc(getPageTitle('AI Credit Balance')) ?></title>
    <style>
        .ab-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(min(100%, 320px), 1fr));
            gap: 18px
        }

        .ab-card {
            background: white;
            border: 1px solid #e7e0d6;
            border-radius: 14px;
            padding: 22px;
            min-width: 0;
            overflow-wrap: anywhere
        }

        .ab-card dt {
            font-size: 12px;
            color: #78716c;
            margin-top: 12px
        }

        .ab-card dd {
            font-size: 14px;
            margin: 3px 0
        }

        .ab-result {
            background: #faf7f1;
            border-radius: 10px;
            padding: 14px;
            margin: 16px 0
        }

        .ab-btn {
            background: #b45309;
            color: white;
            padding: 10px 16px;
            border-radius: 9px;
            font-weight: 600;
            width: 100%
        }
    </style>
</head>

<body class="h-screen overflow-hidden flex bg-[#f6f4f0] text-[#1f242d]">
    <?php include __DIR__ . '/includes/sidebar.php'; ?>
    <div class="flex-1 h-screen flex flex-col min-w-0 overflow-hidden">
        <?php include __DIR__ . '/includes/topbar.php'; ?>
        <main class="flex-1 min-h-0 overflow-y-auto p-4 sm:p-7">
            <h1 class="text-2xl font-bold mb-2">AI Credit Balance</h1>
            <p class="text-sm text-stone-600 mb-6">View balances using saved AI configurations. Account balances may be shared across domains. Unsupported balances are never displayed as zero.</p>
            <div class="ab-grid">
                <?php foreach ($rows as $row): $ai = json_decode($row['ai_config'], true) ?: [];
                    $id = (int)$row['id'];
                    $host = strtolower((string)parse_url($ai['base_url'] ?? '', PHP_URL_HOST));
                    $supported = in_array($host, ['api.deepseek.com', 'openrouter.ai'], true);
                    $result = $results[$id] ?? ($supported ? ['Not checked', 'Click Check balance to retrieve current credits.'] : abBalance($row)); ?>
                    <article class="ab-card">
                        <h2 class="text-lg font-bold"><?= abEsc($row['name']) ?></h2>
                        <dl>
                            <dt>Provider</dt>
                            <dd><?= abEsc($ai['provider'] ?? 'Not configured') ?></dd>
                            <dt>Model</dt>
                            <dd><?= abEsc($ai['model'] ?? 'Not configured') ?></dd>
                            <dt>API key</dt>
                            <dd><?= empty($row['ai_api_key_encrypted']) ? 'Not saved' : 'Saved ••••••••' ?></dd>
                            <dt>Domain status</dt>
                            <dd><?= $row['status'] ? 'Active' : 'Inactive' ?> · <?= abEsc($row['publish_status']) ?></dd>
                        </dl>
                        <div class="ab-result">
                            <div class="text-xs text-stone-600">Current credit balance</div>
                            <div class="font-bold text-lg mt-1"><?= abEsc($result[0]) ?></div>
                            <p class="text-sm mt-2"><?= abEsc($result[1]) ?></p>
                        </div>
                        <?php if ($supported): ?><form method="post"><input type="hidden" name="csrf" value="<?= abEsc($_SESSION['ai_balance_csrf']) ?>"><input type="hidden" name="id" value="<?= $id ?>"><button class="ab-btn" type="submit">Check balance</button></form><?php endif; ?>
                    </article><?php endforeach; ?>
                <?php if (!$rows): ?><p>No Astro Domains configured.</p><?php endif; ?>
            </div>
        </main>
    </div>
</body>

</html>