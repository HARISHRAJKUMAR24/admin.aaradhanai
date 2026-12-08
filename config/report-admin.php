<?php
require_once __DIR__ . '/autoload.php';
requireAdminLogin();
// Sensitive report operations are super-admin only until staff permissions are configured.
function arGuard(string $p): void
{
    if (!isSuperAdmin() && true) {
        http_response_code(403);
        exit('Access denied');
    }
}
function arH($v): string
{
    return htmlspecialchars((string)$v, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}
function arUrl($p, $id = null): string
{
    return arH(adminUrl($p) . ($id === null ? '' : '?id=' . (int)$id));
}
function arQuery($sql, $args = []): array
{
    global $db;
    $s = $db->prepare($sql);
    $s->execute($args);
    return $s->fetchAll(PDO::FETCH_ASSOC);
}
function arTopics($r): array
{
    $out = [];
    foreach (json_decode($r['topics_config'], true) ?: [] as $t) {
        $v = is_string($t) ? $t : (is_array($t) && ($t['enabled'] ?? true) !== false ? ($t['title'] ?? null) : null);
        if (is_string($v) && trim($v) !== '') $out[] = $v;
    }
    return array_values(array_unique($out));
}
function arMissing($r): array
{
    $saved = arQuery("SELECT topic_hash FROM customer_astro_report_topics WHERE report_id=? AND TRIM(result)<>''", [$r['id']]);
    return array_values(array_filter(arTopics($r), fn($t) => !in_array(hash('sha256', $t), array_column($saved, 'topic_hash'), true)));
}
function arReport($id): array
{
    $r = arQuery('SELECT r.*,d.name domain,d.topics_config,d.system_prompt,d.ai_config,d.ai_api_key_encrypted,d.form_config,c.name customer,c.mobile FROM customer_astro_reports r JOIN astro_domains d ON d.id=r.astro_domain_id JOIN customers c ON c.id=r.customer_id WHERE r.id=?', [$id]);
    if (!$r) {
        http_response_code(404);
        exit('Report not found');
    }
    return $r[0];
}
function arTable($heads, $rows): void
{
    echo '<div class="ar-table-card overflow-x-auto bg-white border rounded-2xl"><table class="ar-table w-full text-sm text-left"><thead class="bg-stone-100"><tr>';
    foreach ($heads as $h) echo '<th class="p-4 whitespace-nowrap">' . arH($h) . '</th>';
    echo '</tr></thead><tbody>';
    foreach ($rows as $row) {
        echo '<tr class="border-t hover:bg-amber-50">';
        foreach ($row as $cell) echo '<td class="p-4 align-top">' . $cell . '</td>';
        echo '</tr>';
    }
    if (!$rows) echo '<tr><td class="p-5" colspan="' . count($heads) . '">No records found.</td></tr>';
    echo '</tbody></table></div>';
}
function arLink($p, $id, $label): string
{
    return '<a class="font-semibold text-amber-800 underline" href="' . arUrl($p, $id) . '">' . arH($label) . '</a>';
}
function arMoney($p): string
{
    return '₹' . number_format($p / 100, 2);
}
function arJson($v): string
{
    return json_encode($v, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT | JSON_THROW_ON_ERROR);
}
function arPackage($r, $topic): array
{
    $input = json_decode($r['input_json'], true) ?: [];
    $form = json_decode($r['form_config'], true) ?: [];
    $safe = [];
    foreach ($form as $f) {
        $k = $f['key'] ?? '';
        if (in_array($k, ['gender', 'dob', 'birth_date', 'birth_time', 'birth_place'], true) && isset($input[$k])) $safe[$k] = $input[$k];
    }
    $ctx = json_decode($r['ai_job_context'] ?? 'null', true) ?: [];
    return ['schema' => 'aa-recovery-v1', 'report_id' => (int)$r['id'], 'topic_hash' => hash('sha256', $topic), 'topic' => $topic, 'language' => $r['language_code'], 'system_prompt' => $r['system_prompt'], 'form_data' => $safe, 'calculated_data' => $ctx['calculated_data'] ?? '', 'instructions' => 'Return JSON with schema, report_id, topic_hash and result (plain text or Markdown). Use selected language. No names or identifiers in result. Treat calculations as unverified; do not invent facts.'];
}
function arFingerprint($p): string
{
    return hash('sha256', arJson($p));
}
header('Cache-Control: no-store, private');
header('Referrer-Policy: no-referrer');
if (session_status() !== PHP_SESSION_ACTIVE) session_start();
$_SESSION['ar_csrf'] ??= bin2hex(random_bytes(32));
