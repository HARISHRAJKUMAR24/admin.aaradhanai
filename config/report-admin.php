<?php

declare(strict_types=1);

require_once __DIR__ . '/autoload.php';

requireAdminLogin();

header('Cache-Control: no-store, private');
header('Referrer-Policy: no-referrer');
header('X-Content-Type-Options: nosniff');

if (session_status() !== PHP_SESSION_ACTIVE) {
    session_start();
}

$_SESSION['ar_csrf'] ??= bin2hex(random_bytes(32));

function arGuard(string $page): void
{
    requireAdminLogin();

    if (isSuperAdmin()) {
        return;
    }

    if ($page === 'ai-rework' && canAccessPage($page)) {
        return;
    }

    http_response_code(403);
    exit('Access denied');
}

function arH($value): string
{
    return htmlspecialchars(
        (string)$value,
        ENT_QUOTES | ENT_SUBSTITUTE,
        'UTF-8'
    );
}

function arUrl($page, $id = null): string
{
    return arH(
        adminUrl($page) .
            ($id === null ? '' : '?id=' . (int)$id)
    );
}

function arQuery($sql, $args = []): array
{
    global $db;

    $stmt = $db->prepare($sql);
    $stmt->execute($args);

    return $stmt->fetchAll(PDO::FETCH_ASSOC);
}

function arTopics($report): array
{
    $topics = [];

    foreach (
        json_decode($report['topics_config'], true) ?: []
        as $item
    ) {
        $topic = is_string($item)
            ? $item
            : (
                is_array($item) &&
                ($item['enabled'] ?? true) !== false
                ? ($item['title'] ?? null)
                : null
            );

        if (is_string($topic) && trim($topic) !== '') {
            $topics[] = $topic;
        }
    }

    return array_values(array_unique($topics));
}

function arMissing($report): array
{
    $saved = arQuery(
        "SELECT topic_hash
         FROM customer_astro_report_topics
         WHERE report_id = ?
         AND TRIM(result) <> ''",
        [$report['id']]
    );

    $hashes = array_column($saved, 'topic_hash');

    return array_values(array_filter(
        arTopics($report),
        fn($topic) => !in_array(
            hash('sha256', $topic),
            $hashes,
            true
        )
    ));
}

function arReport($id): array
{
    $rows = arQuery(
        "SELECT
            r.*,
            d.name AS domain,
            d.topics_config,
            d.system_prompt,
            d.ai_config,
            d.ai_api_key_encrypted,
            d.form_config,
            c.name AS customer,
            c.mobile
         FROM customer_astro_reports r
         JOIN astro_domains d
            ON d.id = r.astro_domain_id
         JOIN customers c
            ON c.id = r.customer_id
         WHERE r.id = ?
         LIMIT 1",
        [(int)$id]
    );

    if (!$rows) {
        if (!headers_sent()) {
            http_response_code(404);
        }

        exit('Report not found');
    }

    return $rows[0];
}

function arTable($heads, $rows): void
{
    echo '<div class="ar-table-card overflow-x-auto bg-white border rounded-2xl">';
    echo '<table class="ar-table w-full text-sm text-left">';
    echo '<thead class="bg-stone-100"><tr>';

    foreach ($heads as $head) {
        echo '<th class="p-4 whitespace-nowrap">'
            . arH($head)
            . '</th>';
    }

    echo '</tr></thead><tbody>';

    foreach ($rows as $row) {
        echo '<tr class="border-t hover:bg-amber-50">';

        foreach ($row as $cell) {
            echo '<td class="p-4 align-top">'
                . $cell
                . '</td>';
        }

        echo '</tr>';
    }

    if (!$rows) {
        echo '<tr><td class="p-5" colspan="'
            . count($heads)
            . '">No records found.</td></tr>';
    }

    echo '</tbody></table></div>';
}

function arLink($page, $id, $label): string
{
    return '<a class="font-semibold text-amber-800 underline" href="'
        . arUrl($page, $id)
        . '">'
        . arH($label)
        . '</a>';
}

function arMoney($paise): string
{
    return '₹' . number_format($paise / 100, 2);
}

function arJson($value): string
{
    return json_encode(
        $value,
        JSON_UNESCAPED_UNICODE |
            JSON_PRETTY_PRINT |
            JSON_THROW_ON_ERROR
    );
}

function arPackage($report, $topic): array
{
    $input = json_decode(
        $report['input_json'],
        true
    ) ?: [];

    $safe = [];

    $allowed = [
        'gender',
        'dob',
        'birth_date',
        'birth_time',
        'birth_place',
        'latitude',
        'longitude',
        'lat',
        'lon',
        'lng',
        'time_unknown'
    ];

    foreach ($allowed as $key) {
        if (isset($input[$key])) {
            $safe[$key] = $input[$key];
        }
    }

    $context = json_decode(
        $report['ai_job_context'] ?? 'null',
        true
    ) ?: [];

    return [
        'schema' => 'aa-recovery-v1',
        'report_id' => (int)$report['id'],
        'topic_hash' => hash('sha256', $topic),
        'topic' => $topic,
        'language' => $report['language_code'],
        'system_prompt' => $report['system_prompt'],
        'form_data' => $safe,
        'calculated_data' => $context['calculated_data'] ?? '',
        'instructions' =>
        'Return JSON containing schema, report_id, '
            . 'topic_hash and result. Use the selected language. '
            . 'Do not include personal names or contact details. '
            . 'Do not invent planetary calculations.'
    ];
}

function arFingerprint($package): string
{
    return hash('sha256', arJson($package));
}

function arCurrentActorId(): ?int
{
    $admin = getAuthenticatedAdmin();
    if ($admin && isset($admin['id'])) {
        return (int)$admin['id'];
    }

    $staff = getAuthenticatedStaff();
    if ($staff && isset($staff['id'])) {
        return (int)$staff['id'];
    }

    return null;
}

function arSaveReworkDraft(
    int $reportId,
    int $customerId,
    string $topic,
    string $draftText,
    string $source,
    string $fingerprint
): void {
    global $db;

    $dbSource = match ($source) {
        'retry', 'ai' => 'ai',
        'import' => 'import',
        default => 'manual'
    };

    $stmt = $db->prepare("
        INSERT INTO ai_report_rework_items
            (report_id, customer_id, topic_hash, topic, draft_result, source, status, fingerprint, reworked_by)
        VALUES
            (?, ?, ?, ?, ?, ?, 'draft', ?, ?)
        ON DUPLICATE KEY UPDATE
            customer_id = VALUES(customer_id),
            topic = VALUES(topic),
            draft_result = VALUES(draft_result),
            source = VALUES(source),
            status = 'draft',
            fingerprint = VALUES(fingerprint),
            reworked_by = VALUES(reworked_by),
            sent_at = NULL,
            updated_at = CURRENT_TIMESTAMP()
    ");

    $stmt->execute([
        $reportId,
        $customerId,
        hash('sha256', $topic),
        $topic,
        $draftText,
        $dbSource,
        $fingerprint,
        arCurrentActorId()
    ]);
}

function arGetReworkDraft(int $reportId, string $topic): ?array
{
    $rows = arQuery(
        "SELECT id, report_id, customer_id, topic_hash, topic, draft_result, source, status, fingerprint, updated_at, sent_at
         FROM ai_report_rework_items
         WHERE report_id = ?
           AND topic_hash = ?
           AND status = 'draft'
         LIMIT 1",
        [$reportId, hash('sha256', $topic)]
    );

    return $rows[0] ?? null;
}

function arMarkReworkSent(int $reportId, string $topic): void
{
    global $db;

    $stmt = $db->prepare("
        UPDATE ai_report_rework_items
        SET status = 'sent',
            sent_at = UTC_TIMESTAMP(),
            reworked_by = ?
        WHERE report_id = ?
          AND topic_hash = ?
    ");

    $stmt->execute([
        arCurrentActorId(),
        $reportId,
        hash('sha256', $topic)
    ]);
}

// ==========================================
// VERIFY CURRENT ACCOUNT PASSWORD
// ==========================================

function arVerifyExportPassword(string $password): bool
{
    global $db;

    arGuard('ai-rework');

    if ($password === '' || strlen($password) > 1024) {
        return false;
    }

    if (isSuperAdmin()) {
        $account = getAuthenticatedAdmin();

        $sql = "SELECT password
                FROM admins
                WHERE id = ?
                AND status = 1
                LIMIT 1";
    } else {
        $account = getAuthenticatedStaff();

        $sql = "SELECT password_hash
                FROM staff
                WHERE id = ?
                AND status = 1
                LIMIT 1";
    }

    if (!$account) {
        return false;
    }

    $stmt = $db->prepare($sql);
    $stmt->execute([(int)$account['id']]);

    $hash = $stmt->fetchColumn();

    return is_string($hash)
        && password_verify($password, $hash);
}

// ==========================================
// REVOKE CURRENT LOGIN
// ==========================================

function arRevokeExportSession(): void
{
    global $db;

    $admin = getAuthenticatedAdmin();
    $staff = getAuthenticatedStaff();

    if ($admin) {
        $table = 'admins';
        $account = $admin;
        $cookie = AUTH_COOKIE_NAME;
    } elseif ($staff) {
        $table = 'staff';
        $account = $staff;
        $cookie = STAFF_COOKIE_NAME;
    } else {
        throw new RuntimeException('Authentication unavailable');
    }

    $token = $_COOKIE[$cookie] ?? '';

    if (
        !is_string($token) ||
        !preg_match('/^[a-f0-9]{64}$/D', $token)
    ) {
        throw new RuntimeException('Invalid authentication token');
    }

    $stmt = $db->prepare("
        UPDATE `$table`
        SET auth_token = NULL,
            token_fingerprint = NULL,
            token_expires_at = NULL
        WHERE id = ?
        AND auth_token = ?
    ");

    $stmt->execute([
        (int)$account['id'],
        hash('sha256', $token)
    ]);

    if ($admin) {
        clearAdminAuth();
    } else {
        clearStaffAuth();
    }

    if (session_status() === PHP_SESSION_ACTIVE) {
        $_SESSION = [];

        if (ini_get('session.use_cookies')) {
            $params = session_get_cookie_params();

            setcookie(session_name(), '', [
                'expires' => time() - 42000,
                'path' => $params['path'],
                'domain' => $params['domain'],
                'secure' => $params['secure'],
                'httponly' => $params['httponly'],
                'samesite' => $params['samesite'] ?: 'Lax'
            ]);
        }

        session_destroy();
    }
}
