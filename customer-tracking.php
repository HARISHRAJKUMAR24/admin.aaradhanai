<?php
require_once __DIR__ . '/config/autoload.php';
requireAdminLogin();
if (!isSuperAdmin() && !canAccessPage('customer-tracking')) {
    http_response_code(403);
    exit('Access Denied.');
}

if (session_status() !== PHP_SESSION_ACTIVE) {
    @session_start();
}

$page = 'customer-tracking';
$title = 'Customer Tracking';
header('Cache-Control: no-store, private');

/* =========================================================================
 * BUILT-IN CACHE & FILTER HELPER FUNCTIONS (NO FILTER PARAMS ON TOP URL)
 * ========================================================================= */

// Read current tracking data; do not persist customer contacts in temporary files.
function ctCacheGet(string $key, int $ttlSeconds = 120) { return null; }
function ctCacheSet(string $key, $value, int $ttlSeconds = 120): void {}
function ctCacheClearAll(): void {}

function ctH($v): string
{
    return htmlspecialchars((string)$v, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function ctDate($v): string
{
    $t = strtotime((string)$v);
    return $t === false ? '—' : date('d M Y, h:i:s A', $t);
}

function ctAction(array $a): string
{
    $labels = [
        'mobile_login_click'        => 'Mobile submitted',
        'google_login_click'        => 'Google sign-in selected',
        'login_identity_sync'       => 'Customer login',
        'dob_continue_click'        => 'Birth date confirmed',
        'language_option_click'     => 'Language selected',
        'language_continue_click'   => 'Language confirmed',
        'generate_prediction_click' => 'Generate preview clicked',
        'generate_click'            => 'Generate prediction clicked',
        'payment_click'             => 'Payment clicked',
        'coupon_ignore_click'       => 'Coupon ignored',
        'payment_cancel_click'      => 'Payment cancelled',
        'service_click'             => 'Service opened',
        'upcoming_click'            => 'Coming soon clicked',
    ];
    $e = (string)($a['event'] ?? '');
    return $labels[$e] ?? (ucfirst(str_replace('_', ' ', $e)) ?: 'Activity');
}

function ctHistory($json): array
{
    $d = json_decode((string)$json, true);
    $a = is_array($d['activities'] ?? null) ? array_values(array_filter($d['activities'], 'is_array')) : [];
    usort($a, static fn($x, $y) => strcmp((string)($y['time'] ?? ''), (string)($x['time'] ?? '')));
    return $a;
}

function ctSanitizeDate(?string $raw): string
{
    $v = trim((string)$raw);
    if ($v === '') {
        return '';
    }
    $dt = DateTime::createFromFormat('Y-m-d', $v);
    return ($dt && $dt->format('Y-m-d') === $v) ? $v : '';
}

function ctFilterState(array $post): array
{
    $default = [
        'q'              => '',
        'pay_filter'     => 'all',     // all | payment_click | paid_report | unpaid_after_click
        'domain_filter'  => 'all',     // all | most_watched | least_watched | domain:<slug>
        'activity_event' => 'all',     // all | specific event
        'sort_by'        => 'recent',  // recent | most_activities | name_asc
        'date_from'      => '',
        'date_to'        => '',
        'page'           => 1,
    ];

    if (!isset($_SESSION['ct_filters']) || !is_array($_SESSION['ct_filters'])) {
        $_SESSION['ct_filters'] = $default;
    }

    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        if (!empty($post['ct_refresh'])) { return $_SESSION['ct_filters']; }
        if (!empty($post['ct_reset'])) {
            $_SESSION['ct_filters'] = $default;
            ctCacheClearAll();
            return $_SESSION['ct_filters'];
        }

        $allowedPay = ['all', 'payment_click', 'paid_report', 'unpaid_after_click'];
        $allowedSort = ['recent', 'most_activities', 'name_asc'];

        $pay = is_string($post['pay_filter'] ?? null) ? $post['pay_filter'] : 'all';
        $sort = is_string($post['sort_by'] ?? null) ? $post['sort_by'] : 'recent';
        $dom = is_string($post['domain_filter'] ?? null) ? trim($post['domain_filter']) : 'all';
        $ev = is_string($post['activity_event'] ?? null) ? trim($post['activity_event']) : 'all';
        $q = trim(mb_substr(is_string($post['q'] ?? null) ? $post['q'] : '', 0, 150));

        $dateFrom = ctSanitizeDate(is_string($post['date_from'] ?? null) ? $post['date_from'] : '');
        $dateTo = ctSanitizeDate(is_string($post['date_to'] ?? null) ? $post['date_to'] : '');
        if ($dateFrom !== '' && $dateTo !== '' && $dateFrom > $dateTo) {
            [$dateFrom, $dateTo] = [$dateTo, $dateFrom];
        }

        $p = isset($post['ct_page']) ? max(1, (int)$post['ct_page']) : 1;
        if (!empty($post['ct_prev'])) {
            $p = max(1, (int)($_SESSION['ct_filters']['page'] ?? 1) - 1);
        } elseif (!empty($post['ct_next'])) {
            $p = max(1, (int)($_SESSION['ct_filters']['page'] ?? 1) + 1);
        } elseif (!empty($post['ct_refresh'])) {
            ctCacheClearAll();
            $p = max(1, (int)($_SESSION['ct_filters']['page'] ?? 1));
        }

        $_SESSION['ct_filters'] = [
            'q'              => $q,
            'pay_filter'     => in_array($pay, $allowedPay, true) ? $pay : 'all',
            'domain_filter'  => $dom !== '' ? $dom : 'all',
            'activity_event' => $ev !== '' ? $ev : 'all',
            'sort_by'        => in_array($sort, $allowedSort, true) ? $sort : 'recent',
            'date_from'      => $dateFrom,
            'date_to'        => $dateTo,
            'page'           => $p,
        ];
    }

    return array_merge($default, $_SESSION['ct_filters']);
}

function ctLoadDomains(PDO $db): array
{
    $cached = ctCacheGet('ct_domains_list', 180);
    if (is_array($cached)) {
        return $cached;
    }
    $stmt = $db->query("SELECT id, name, slug, actual_price, is_free, status FROM astro_domains WHERE trash_status = 0 ORDER BY id ASC");
    $rows = $stmt ? $stmt->fetchAll(PDO::FETCH_ASSOC) : [];
    ctCacheSet('ct_domains_list', $rows, 180);
    return $rows;
}

function ctComputeDomainWatchStats(PDO $db, array $domains): array
{
    $cached = ctCacheGet('ct_domain_watch_stats', 90);
    if (is_array($cached)) {
        return $cached;
    }

    $countsBySlug = [];
    $countsById = [];
    foreach ($domains as $d) {
        $slug = (string)($d['slug'] ?? '');
        $id = (int)($d['id'] ?? 0);
        if ($slug !== '') {
            $countsBySlug[$slug] = 0;
        }
        if ($id > 0) {
            $countsById[$id] = 0;
        }
    }

    $stmt = $db->query("SELECT event_data FROM customer_utm_tracking WHERE event_data IS NOT NULL");
    $allTracking = $stmt ? $stmt->fetchAll(PDO::FETCH_ASSOC) : [];
    foreach ($allTracking as $tr) {
        $decoded = json_decode((string)($tr['event_data'] ?? ''), true);
        $acts = is_array($decoded['activities'] ?? null) ? $decoded['activities'] : [];
        foreach ($acts as $act) {
            if (!is_array($act)) {
                continue;
            }
            if (str_starts_with((string)($act['event'] ?? ''), 'addon_') || ($act['section'] ?? '') === 'addon_tools') continue;
            $dId = (int)($act['domain_id'] ?? 0);
            $dSlug = trim((string)($act['domain'] ?? ''));
            if ($dId > 0) {
                $countsById[$dId] = ($countsById[$dId] ?? 0) + 1;
            }
            if ($dSlug !== '') {
                $countsBySlug[$dSlug] = ($countsBySlug[$dSlug] ?? 0) + 1;
            }
        }
    }

    $mostWatchedSlug = null;
    $leastWatchedSlug = null;
    $maxWatch = -1;
    $minWatch = PHP_INT_MAX;

    foreach ($domains as $d) {
        $slug = (string)($d['slug'] ?? '');
        $id = (int)($d['id'] ?? 0);
        if ($slug === '') {
            continue;
        }
        $w = max($countsBySlug[$slug] ?? 0, $countsById[$id] ?? 0);
        if ($w > $maxWatch) {
            $maxWatch = $w;
            $mostWatchedSlug = $slug;
        }
        if ($w < $minWatch) {
            $minWatch = $w;
            $leastWatchedSlug = $slug;
        }
    }

    $result = [
        'by_slug'           => $countsBySlug,
        'by_id'             => $countsById,
        'most_watched_slug' => $mostWatchedSlug,
        'least_watched_slug'=> $leastWatchedSlug,
        'max_watch'         => max(0, $maxWatch),
        'min_watch'         => $minWatch === PHP_INT_MAX ? 0 : $minWatch,
    ];
    ctCacheSet('ct_domain_watch_stats', $result, 90);
    return $result;
}

function ctSummarizeRow(array $row, array $paidCustomerIds): array
{
    $activities = ctHistory($row['event_data'] ?? null);
    $latest = $activities[0] ?? [];

    $hasPaymentClick = false;
    $eventsSeen = [];
    $domainsSeen = [];
    $activityDates = [];

    $latestTs = strtotime((string)($latest['time'] ?? $row['updated_at'] ?? ''));
    if ($latestTs !== false) {
        $activityDates[] = date('Y-m-d', $latestTs);
    }

    $searchBlobParts = [
        (string)($row['name'] ?? ''),
        (string)($row['mobile'] ?? ''),
        (string)($row['email'] ?? ''),
        (string)($row['visitor_id'] ?? ''),
    ];

    foreach ($activities as $act) {
        $ev = trim((string)($act['event'] ?? ''));
        if ($ev !== '') {
            $eventsSeen[$ev] = true;
            if ($ev === 'payment_click' || str_contains($ev, 'payment') || str_contains($ev, 'coupon')) {
                $hasPaymentClick = true;
            }
        }
        $actTs = strtotime((string)($act['time'] ?? ''));
        if ($actTs !== false) {
            $activityDates[] = date('Y-m-d', $actTs);
        }
        $domSlug = trim((string)($act['domain'] ?? ''));
        $domName = trim((string)($act['domain_name'] ?? ''));
        $domId = (int)($act['domain_id'] ?? 0);
        if ($domSlug !== '' || $domId > 0) {
            $domainsSeen[] = [
                'id'   => $domId,
                'slug' => $domSlug,
                'name' => $domName !== '' ? $domName : $domSlug,
            ];
        }
        $searchBlobParts[] = (string)($act['button'] ?? '');
        $searchBlobParts[] = (string)($act['page_name'] ?? '');
        $searchBlobParts[] = (string)($act['domain_name'] ?? '');
        $searchBlobParts[] = (string)($act['domain'] ?? '');
        $searchBlobParts[] = ctAction($act);
    }

    $custId = (int)($row['customer_id'] ?? 0);
    $hasPaidReport = $custId > 0 && !empty($paidCustomerIds[$custId]);

    return [
        'row'               => $row,
        'activities'        => $activities,
        'latest'            => $latest,
        'activity_count'    => count($activities),
        'tools_used_count' => count(array_filter($activities, static fn($a) => ($a['event'] ?? '') === 'addon_generate_success')),
        'activity_dates'    => array_values(array_unique($activityDates)),
        'has_payment_click' => $hasPaymentClick,
        'has_paid_report'   => $hasPaidReport,
        'events_seen'       => array_keys($eventsSeen),
        'domains_seen'      => $domainsSeen,
        'search_haystack'   => mb_strtolower(implode(' ', $searchBlobParts)),
    ];
}

function ctMatchesFilters(array $item, array $filters, array $watchStats, array $domainsById, array $domainsBySlug): bool
{
    $dateFrom = (string)($filters['date_from'] ?? '');
    $dateTo = (string)($filters['date_to'] ?? '');
    if ($dateFrom !== '' || $dateTo !== '') {
        $dateMatched = false;
        foreach ($item['activity_dates'] as $dStr) {
            if ($dateFrom !== '' && $dStr < $dateFrom) {
                continue;
            }
            if ($dateTo !== '' && $dStr > $dateTo) {
                continue;
            }
            $dateMatched = true;
            break;
        }
        if (!$dateMatched) {
            return false;
        }
    }

    $q = mb_strtolower(trim((string)($filters['q'] ?? '')));
    if ($q !== '' && !str_contains($item['search_haystack'], $q)) {
        return false;
    }

    $payFilter = (string)($filters['pay_filter'] ?? 'all');
    if ($payFilter === 'payment_click' && !$item['has_payment_click']) {
        return false;
    }
    if ($payFilter === 'paid_report' && !$item['has_paid_report']) {
        return false;
    }
    if ($payFilter === 'unpaid_after_click' && !($item['has_payment_click'] && !$item['has_paid_report'])) {
        return false;
    }

    $evFilter = (string)($filters['activity_event'] ?? 'all');
    if ($evFilter !== 'all' && !in_array($evFilter, $item['events_seen'], true)) {
        return false;
    }

    $domFilter = (string)($filters['domain_filter'] ?? 'all');
    if ($domFilter !== 'all') {
        $targetSlug = null;
        $targetId = null;

        if ($domFilter === 'most_watched') {
            $targetSlug = $watchStats['most_watched_slug'] ?? null;
        } elseif ($domFilter === 'least_watched') {
            $targetSlug = $watchStats['least_watched_slug'] ?? null;
        } elseif (str_starts_with($domFilter, 'domain:')) {
            $rawTarget = substr($domFilter, 7);
            if (ctype_digit($rawTarget)) {
                $targetId = (int)$rawTarget;
                $targetSlug = $domainsById[$targetId]['slug'] ?? null;
            } else {
                $targetSlug = $rawTarget;
                $targetId = (int)($domainsBySlug[$targetSlug]['id'] ?? 0);
            }
        }

        if ($targetSlug === null && $targetId === null) {
            return false;
        }

        $matchedDomain = false;
        foreach ($item['domains_seen'] as $ds) {
            if (($targetSlug !== null && $targetSlug !== '' && $ds['slug'] === $targetSlug)
                || ($targetId !== null && $targetId > 0 && $ds['id'] === $targetId)) {
                $matchedDomain = true;
                break;
            }
        }
        if (!$matchedDomain) {
            return false;
        }
    }

    return true;
}

function ctQueryTracking(PDO $db, array $filters, int $pageSize = 20): array
{
    $cacheKey = 'ct_query_' . md5(json_encode($filters) . '_' . $pageSize);
    $cached = ctCacheGet($cacheKey, 60);
    if (is_array($cached)) {
        return $cached;
    }

    $domains = ctLoadDomains($db);
    $domainsById = [];
    $domainsBySlug = [];
    foreach ($domains as $d) {
        $domainsById[(int)$d['id']] = $d;
        $domainsBySlug[(string)$d['slug']] = $d;
    }

    $watchStats = ctComputeDomainWatchStats($db, $domains);

    $paidCustomerIds = [];
    $paidStmt = $db->query("SELECT DISTINCT customer_id FROM customer_astro_reports WHERE payment_status = 'paid' AND customer_id IS NOT NULL");
    if ($paidStmt) {
        foreach ($paidStmt->fetchAll(PDO::FETCH_COLUMN) as $cid) {
            $paidCustomerIds[(int)$cid] = true;
        }
    }

    $sql = "SELECT
                t.id,
                t.visitor_id,
                t.customer_id,
                t.event_data,
                t.updated_at,
                COALESCE(NULLIF(TRIM(c.name),''),NULLIF(TRIM(t.customer_name),''),'Visitor') AS name,
                COALESCE(NULLIF(TRIM(c.mobile),''),NULLIF(TRIM(t.mobile),''),'') AS mobile,
                COALESCE(NULLIF(TRIM(c.email),''),NULLIF(TRIM(t.email),''),'') AS email
            FROM customer_utm_tracking t
            LEFT JOIN customers c ON c.id = t.customer_id
            WHERE (
                COALESCE(NULLIF(TRIM(c.mobile),''),NULLIF(TRIM(t.mobile),'')) IS NOT NULL
                OR COALESCE(NULLIF(TRIM(c.email),''),NULLIF(TRIM(t.email),'')) IS NOT NULL
            )
            ORDER BY t.updated_at DESC, t.id DESC";

    $stmt = $db->query($sql);
    $rawRows = $stmt ? $stmt->fetchAll(PDO::FETCH_ASSOC) : [];

    $allEvents = [];
    $matched = [];

    foreach ($rawRows as $r) {
        $summary = ctSummarizeRow($r, $paidCustomerIds);
        foreach ($summary['events_seen'] as $ev) {
            $allEvents[$ev] = ctAction(['event' => $ev]);
        }
        if (ctMatchesFilters($summary, $filters, $watchStats, $domainsById, $domainsBySlug)) {
            $matched[] = $summary;
        }
    }

    $sortBy = (string)($filters['sort_by'] ?? 'recent');
    if ($sortBy === 'most_activities') {
        usort($matched, static fn($a, $b) => $b['activity_count'] <=> $a['activity_count']);
    } elseif ($sortBy === 'name_asc') {
        usort($matched, static fn($a, $b) => strcasecmp((string)$a['row']['name'], (string)$b['row']['name']));
    }

    ksort($allEvents);

    $total = count($matched);
    $totalPages = max(1, (int)ceil($total / $pageSize));
    $p = min(max(1, (int)($filters['page'] ?? 1)), $totalPages);
    $offset = ($p - 1) * $pageSize;
    $pagedItems = array_slice($matched, $offset, $pageSize);

    $payload = [
        'items'           => $pagedItems,
        'total'           => $total,
        'page'            => $p,
        'total_pages'     => $totalPages,
        'domains'         => $domains,
        'domains_by_slug' => $domainsBySlug,
        'watch_stats'     => $watchStats,
        'all_events'      => $allEvents,
    ];

    ctCacheSet($cacheKey, $payload, 60);
    return $payload;
}

/* =========================================================================
 * PAGE EXECUTION
 * ========================================================================= */

if (empty($_SESSION['ct_form_token'])) {
    $_SESSION['ct_form_token'] = bin2hex(random_bytes(32));
}
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $token = $_POST['ct_token'] ?? null;
    if (!is_string($token) || !hash_equals($_SESSION['ct_form_token'], $token)) {
        http_response_code(403);
        exit('Invalid request. Reopen Customer Tracking and try again.');
    }
    ctFilterState($_POST);
    session_write_close();
    header('Location: ' . adminUrl('customer-tracking'), true, 303);
    exit;
}
$filters = ctFilterState([]);
$size = 20;
$error = false;

$resultData = [
    'items'           => [],
    'total'           => 0,
    'page'            => 1,
    'total_pages'     => 1,
    'domains'         => [],
    'domains_by_slug' => [],
    'watch_stats'     => ['most_watched_slug' => null, 'least_watched_slug' => null, 'max_watch' => 0, 'min_watch' => 0],
    'all_events'      => [],
];

try {
    $resultData = ctQueryTracking($db, $filters, $size);
    $_SESSION['ct_filters']['page'] = $resultData['page'];
} catch (Throwable $e) {
    $error = true;
    http_response_code(500);
    error_log('Customer tracking: ' . get_class($e));
}

$ctPaidDomains = [];
try {
    $ids = array_values(array_unique(array_filter(array_map(static fn($e) => (int)($e['row']['customer_id'] ?? 0), $resultData['items']))));
    if ($ids) {
        $st = $db->prepare("SELECT DISTINCT customer_id, astro_domain_id FROM customer_astro_reports WHERE payment_status='paid' AND customer_id IN (" . implode(',', array_fill(0,count($ids),'?')) . ")");
        $st->execute($ids);
        foreach ($st->fetchAll(PDO::FETCH_ASSOC) as $pr) $ctPaidDomains[(int)$pr['customer_id']][(int)$pr['astro_domain_id']] = true;
    }
    $ctPaymentKnown = true;
} catch (Throwable $e) { $ctPaymentKnown = false; error_log('Tracking WhatsApp payment lookup failed'); }
$url = adminUrl('customer-tracking');
$mostSlug = $resultData['watch_stats']['most_watched_slug'] ?? null;
$leastSlug = $resultData['watch_stats']['least_watched_slug'] ?? null;
$mostName = ($mostSlug && isset($resultData['domains_by_slug'][$mostSlug])) ? $resultData['domains_by_slug'][$mostSlug]['name'] : '—';
$leastName = ($leastSlug && isset($resultData['domains_by_slug'][$leastSlug])) ? $resultData['domains_by_slug'][$leastSlug]['name'] : '—';
?>
<!doctype html>
<html lang="en">

<head>
    <?php include __DIR__ . '/includes/header.php'; ?>
    <title><?= ctH(getPageTitle($title)) ?></title>
    <style>
        .ct {
            max-width: 1400px;
            margin: auto;
            color: #292524;
            font-size: 13px;
        }

        .ct * {
            box-sizing: border-box;
        }

        .ct-head,
        .ct-foot {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 12px;
            flex-wrap: wrap;
        }

        .ct-head {
            margin-bottom: 16px;
        }

        .ct h1 {
            font-size: 23px;
            font-weight: 700;
            margin: 0;
            color: #351018;
        }

        .ct-muted {
            color: #78716c;
            font-size: 12px;
        }

        .ct-stats {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(220px, 1fr));
            gap: 12px;
            margin-bottom: 14px;
        }

        .ct-stat-card {
            background: #fffdf8;
            border: 1px solid #decba6;
            border-radius: 12px;
            padding: 12px 14px;
        }

        .ct-stat-label {
            font-size: 11px;
            text-transform: uppercase;
            letter-spacing: .5px;
            color: #8b3f07;
            font-weight: 700;
        }

        .ct-stat-val {
            font-size: 14px;
            font-weight: 700;
            color: #351018;
            margin-top: 3px;
        }

        .ct-panel {
            background: #ffffff;
            border: 1px solid #e7e5e4;
            border-radius: 14px;
            overflow: hidden;
            margin-bottom: 14px;
            box-shadow: 0 2px 8px rgba(139, 63, 7, 0.05);
        }

        .ct-filters {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(175px, 1fr));
            gap: 10px;
            padding: 15px;
            background: #faf8f4;
            border-bottom: 1px solid #ece6da;
            align-items: end;
        }

        .ct-field label {
            display: block;
            font-size: 11px;
            font-weight: 700;
            color: #50151f;
            margin-bottom: 4px;
            text-transform: uppercase;
            letter-spacing: .4px;
        }

        .ct input[type="search"],
        .ct input[type="date"],
        .ct select {
            width: 100%;
            padding: 9px 11px;
            border: 1px solid #d6d3d1;
            border-radius: 8px;
            background: #ffffff;
            color: #292524;
            font-size: 13px;
        }

        .ct-actions-row {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 10px;
            flex-wrap: wrap;
            padding: 10px 15px;
            border-bottom: 1px solid #f0eeeb;
            background: #ffffff;
        }

        .ct-btn-group {
            display: flex;
            align-items: center;
            gap: 8px;
            flex-wrap: wrap;
        }

        .ct-foot {
            padding: 14px 15px;
            border-top: 1px solid #eee;
            background: #faf9f7;
        }

        .ct-btn {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            padding: 9px 16px;
            border: 1px solid #ddd6cc;
            border-radius: 8px;
            background: #ffffff;
            color: #292524;
            text-decoration: none;
            font-weight: 600;
            font-size: 13px;
            cursor: pointer;
            transition: background .15s ease, border-color .15s ease;
        }

        .ct-btn:hover {
            background: #faf6ed;
            border-color: #8b3f07;
        }

        .ct-primary {
            background: #8b3f07;
            color: #ffffff;
            border-color: #8b3f07;
        }

        .ct-primary:hover {
            background: #6e3004;
            border-color: #6e3004;
            color: #ffffff;
        }

        .ct-badge-paid {
            display: inline-block;
            margin-top: 4px;
            padding: 2px 7px;
            border-radius: 999px;
            font-size: 11px;
            font-weight: 700;
            background: #fef3c7;
            color: #8b3f07;
            border: 1px solid #d97706;
        }

        .ct-scroll {
            overflow: auto;
        }

        .ct table {
            width: 100%;
            border-collapse: collapse;
            text-align: left;
        }

        .ct th {
            background: #faf9f7;
            color: #78716c;
            text-transform: uppercase;
            font-size: 11px;
            letter-spacing: .5px;
        }

        .ct th,
        .ct td {
            padding: 13px 15px;
            border-bottom: 1px solid #f0eeeb;
            vertical-align: top;
            overflow-wrap: anywhere;
        }

        .ct td strong {
            display: block;
        }

        .ct-empty {
            padding: 36px 20px;
            text-align: center;
            color: #78716c;
        }

        .ct a:focus-visible,
        .ct button:focus-visible,
        .ct input:focus-visible,
        .ct select:focus-visible {
            outline: 2px solid #8b3f07;
            outline-offset: 2px;
        }

        @media (max-width: 768px) {
            .ct table,
            .ct tbody,
            .ct tr,
            .ct td {
                display: block;
            }

            .ct thead {
                display: none;
            }

            .ct tr {
                padding: 12px 14px;
                border-bottom: 2px solid #ece6da;
            }

            .ct td {
                padding: 5px 0;
                border: 0;
            }

            .ct td:before {
                content: attr(data-label);
                display: block;
                color: #78716c;
                font-size: 11px;
                font-weight: 600;
                margin-bottom: 1px;
            }

            .ct-btn {
                min-height: 40px;
            }
        }
    
.ct-wa-row{display:flex;align-items:center;gap:8px}.ct-wa-icon{display:inline-grid;place-items:center;width:32px;height:32px;flex:none;border:1px solid #b9e5cf;border-radius:9px;background:#effaf4;color:#087b49;cursor:pointer}.ct-wa-icon:disabled{opacity:.35;cursor:not-allowed}
#ctWa{width:min(440px,calc(100% - 24px));max-height:90dvh;margin:auto;border:1px solid #dce7df;border-radius:16px;padding:0;color:#24342c;background:white;box-shadow:0 20px 70px #0003;overflow:auto;scrollbar-width:none}#ctWa::backdrop{background:#15251d80;backdrop-filter:blur(3px)}#ctWa::-webkit-scrollbar,#ctWa textarea::-webkit-scrollbar{display:none}#ctWa header,#ctWa footer{display:flex;align-items:center;justify-content:space-between;gap:10px;padding:14px 18px;background:#f2faf5}#ctWa header strong{font-size:16px}#ctWa .wa-body{padding:16px 18px;display:grid;gap:10px}#ctWa label{font-size:12px;font-weight:600}#ctWa select,#ctWa textarea{width:100%;border:1px solid #d5dfd8;border-radius:9px;padding:10px;font:inherit;background:white;color:#24342c}#ctWa textarea{min-height:150px;resize:vertical;scrollbar-width:none}#ctWa button{cursor:pointer;border:1px solid #d5dfd8;border-radius:8px;padding:9px 12px;background:white}#ctWa #ctWaSend{background:#087b49;color:white;border-color:#087b49}#ctWa footer{flex-wrap:wrap}
</style>
</head>

<body class="h-screen overflow-hidden flex bg-[#f6f4f0] text-[#1f242d]">
    <div id="sidebarOverlay" class="fixed inset-0 bg-black/50 z-30 hidden lg:hidden"></div>
    <?php include __DIR__ . '/includes/sidebar.php'; ?>
    <div class="flex-1 h-screen flex flex-col min-w-0 overflow-hidden">
        <?php include __DIR__ . '/includes/topbar.php'; ?>
        <main class="flex-1 overflow-y-auto p-3.5 sm:p-5">
            <section class="ct">
                <header class="ct-head">
                    <div>
                        <h1>Customer Tracking</h1>
                        <div class="ct-muted">Customer activity, payment intent &amp; astro domain journey · IST</div>
                    </div>
                    <form method="post" action="<?= ctH($url) ?>" class="ct-btn-group">
                        <input type="hidden" name="ct_token" value="<?= ctH($_SESSION['ct_form_token']) ?>">
                        <button class="ct-btn" type="submit" name="ct_refresh" value="1">Refresh</button>
                    </form>
                </header>

                <?php if ($error): ?>
                    <div class="ct-panel ct-empty">Unable to load tracking. Check the server error log.</div>
                <?php else: ?>
                    <div class="ct-stats">
                        <div class="ct-stat-card">
                            <div class="ct-stat-label">Mostly Watched Astro Domain</div>
                            <div class="ct-stat-val"><?= ctH($mostName) ?> <span class="ct-muted">(<?= (int)$resultData['watch_stats']['max_watch'] ?> views)</span></div>
                        </div>
                        <div class="ct-stat-card">
                            <div class="ct-stat-label">Mostly Unwatched Astro Domain</div>
                            <div class="ct-stat-val"><?= ctH($leastName) ?> <span class="ct-muted">(<?= (int)$resultData['watch_stats']['min_watch'] ?> views)</span></div>
                        </div>
                        <div class="ct-stat-card">
                            <div class="ct-stat-label">Matching Records</div>
                            <div class="ct-stat-val"><?= number_format((int)$resultData['total']) ?> customers</div>
                        </div>
                    </div>

                    <div class="ct-panel">
                        <form method="post" action="<?= ctH($url) ?>">
                        <input type="hidden" name="ct_token" value="<?= ctH($_SESSION['ct_form_token']) ?>">
                            <div class="ct-filters">
                                <div class="ct-field">
                                    <label for="ctSearch">Name / Contact Search</label>
                                    <input id="ctSearch" type="search" name="q" value="<?= ctH($filters['q']) ?>" placeholder="Search name, mobile, email...">
                                </div>

                                <div class="ct-field">
                                    <label for="ctDateFrom">From Date</label>
                                    <input id="ctDateFrom" type="date" name="date_from" value="<?= ctH($filters['date_from']) ?>">
                                </div>

                                <div class="ct-field">
                                    <label for="ctDateTo">To Date</label>
                                    <input id="ctDateTo" type="date" name="date_to" value="<?= ctH($filters['date_to']) ?>">
                                </div>

                                <div class="ct-field">
                                    <label for="ctPayFilter">Paid / Payment Click</label>
                                    <select id="ctPayFilter" name="pay_filter">
                                        <option value="all" <?= $filters['pay_filter'] === 'all' ? 'selected' : '' ?>>All Customers</option>
                                        <option value="payment_click" <?= $filters['pay_filter'] === 'payment_click' ? 'selected' : '' ?>>Paid Button Clicked</option>
                                        <option value="paid_report" <?= $filters['pay_filter'] === 'paid_report' ? 'selected' : '' ?>>Paid Report Confirmed</option>
                                        <option value="unpaid_after_click" <?= $filters['pay_filter'] === 'unpaid_after_click' ? 'selected' : '' ?>>Paid Clicked (Not Paid Yet)</option>
                                    </select>
                                </div>

                                <div class="ct-field">
                                    <label for="ctDomainFilter">Astro Domain Filter</label>
                                    <select id="ctDomainFilter" name="domain_filter">
                                        <option value="all" <?= $filters['domain_filter'] === 'all' ? 'selected' : '' ?>>All Astro Domains</option>
                                        <option value="most_watched" <?= $filters['domain_filter'] === 'most_watched' ? 'selected' : '' ?>>Mostly Watched Domain (<?= ctH($mostName) ?>)</option>
                                        <option value="least_watched" <?= $filters['domain_filter'] === 'least_watched' ? 'selected' : '' ?>>Mostly Unwatched Domain (<?= ctH($leastName) ?>)</option>
                                        <?php foreach ($resultData['domains'] as $dom):
                                            $optVal = 'domain:' . (string)$dom['slug'];
                                            $views = (int)($resultData['watch_stats']['by_slug'][$dom['slug']] ?? 0);
                                        ?>
                                            <option value="<?= ctH($optVal) ?>" <?= $filters['domain_filter'] === $optVal ? 'selected' : '' ?>>
                                                <?= ctH($dom['name']) ?> (<?= $views ?>)
                                            </option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>

                                <div class="ct-field">
                                    <label for="ctEventFilter">Activity Event</label>
                                    <select id="ctEventFilter" name="activity_event">
                                        <option value="all" <?= $filters['activity_event'] === 'all' ? 'selected' : '' ?>>All Events</option>
                                        <?php foreach ($resultData['all_events'] as $evKey => $evLabel): ?>
                                            <option value="<?= ctH($evKey) ?>" <?= $filters['activity_event'] === $evKey ? 'selected' : '' ?>>
                                                <?= ctH($evLabel) ?>
                                            </option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>

                                <div class="ct-field">
                                    <label for="ctSortBy">Sort Order</label>
                                    <select id="ctSortBy" name="sort_by">
                                        <option value="recent" <?= $filters['sort_by'] === 'recent' ? 'selected' : '' ?>>Latest Activity</option>
                                        <option value="most_activities" <?= $filters['sort_by'] === 'most_activities' ? 'selected' : '' ?>>Most Activities</option>
                                        <option value="name_asc" <?= $filters['sort_by'] === 'name_asc' ? 'selected' : '' ?>>Customer Name (A–Z)</option>
                                    </select>
                                </div>
                            </div>

                            <div class="ct-actions-row">
                                <div class="ct-btn-group">
                                    <button class="ct-btn ct-primary" type="submit" name="ct_apply" value="1">Apply Filters</button>
                                    <button class="ct-btn" type="submit" name="ct_reset" value="1">Reset Filters</button>
                                </div>
                                <span class="ct-muted">Filters stored in session</span>
                            </div>

                            <div class="ct-scroll">
                                <table>
                                    <thead>
                                        <tr>
                                            <th>Customer</th>
                                            <th>Contact</th>
                                            <th>Tools Used</th>
                                            <th>Latest Action &amp; Payment</th>
                                            <th>Last Page / Astro Domain</th>
                                            <th>Activity Time</th>
                                            <th>Action</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php foreach ($resultData['items'] as $entry):
                                            $r = $entry['row'];
                                            $v = $entry['latest'];
                                        ?>
                                            <tr>
                                                <td data-label="Customer">
                                                    <strong><?= ctH($r['name']) ?></strong>
                                                    <span class="ct-muted"><?= (int)$entry['activity_count'] ?> saved activities</span>
                                                </td>
                                                <td data-label="Contact">
                                                    <?= ctH($r['mobile']) ?>
                                                    <div class="ct-muted"><?= ctH($r['email']) ?></div>
                                                </td>
                                                <td data-label="Tools Used"><strong><?= (int)$entry['tools_used_count'] ?></strong><div class="ct-muted">Successful generations</div></td>
                                                <td data-label="Latest Action & Payment">
                                                    <?php
$ctDom = null;
foreach ($resultData['domains'] as $dd) {
    if (str_starts_with((string)($v['event'] ?? ''), 'addon_') || ($v['section'] ?? '') === 'addon_tools') break;
    if ((!empty($v['domain_id']) && (int)$dd['id'] === (int)$v['domain_id']) || (!empty($v['domain']) && $dd['slug'] === $v['domain'])) { $ctDom = $dd; break; }
}
$ctPhone = preg_replace('/[^0-9]/', '', (string)$r['mobile']);
if (strlen($ctPhone) === 10) $ctPhone = '91'.$ctPhone;
$ctValidPhone = preg_match('/^[1-9][0-9]{10,14}$/D', $ctPhone);
$ctStatus = 'general';
if ($ctDom && !empty($r['customer_id']) && $ctPaymentKnown) {
    if (!empty($ctPaidDomains[(int)$r['customer_id']][(int)$ctDom['id']])) $ctStatus = 'paid';
    elseif (!empty($ctDom['is_free']) || (float)$ctDom['actual_price'] <= 0) $ctStatus = 'free';
    elseif (in_array($v['event'] ?? '', ['payment_click','payment_cancel_click','coupon_ignore_click'], true)) $ctStatus = 'pending';
}
$ctPayload = ['name'=>$r['name'],'phone'=>$ctPhone,'domain'=>$ctDom['name'] ?? '', 'status'=>$ctStatus];
?>
<div class="ct-wa-row"><strong><?= ctH($v ? ctAction($v) : 'No activity') ?></strong>
<button type="button" class="ct-wa-icon" aria-label="Open WhatsApp message" title="WhatsApp message" <?= !$ctValidPhone ? 'disabled' : '' ?> data-wa="<?= ctH(json_encode($ctPayload, JSON_INVALID_UTF8_SUBSTITUTE | JSON_UNESCAPED_UNICODE)) ?>"><svg width="19" height="19" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><path d="M20.5 11.5a8.5 8.5 0 0 1-12.6 7.4L3 20l1.2-4.7a8.5 8.5 0 1 1 16.3-3.8Z"/><path d="M8 8c0 4 4 8 8 8l1-2-3-1-1 1c-2-1-3-2-4-4l1-1-1-3Z"/></svg></button></div>
                                                    <span class="ct-muted"><?= ctH($v['button'] ?? '') ?></span>
                                                    <?php if ($entry['has_paid_report']): ?>
                                                        <div><span class="ct-badge-paid">Paid Confirmed</span></div>
                                                    <?php elseif ($entry['has_payment_click']): ?>
                                                        <div><span class="ct-badge-paid">Paid Button Clicked</span></div>
                                                    <?php endif; ?>
                                                </td>
                                                <td data-label="Last Page / Astro Domain">
                                                    <?= ctH($v['page_name'] ?? '—') ?>
                                                    <div class="ct-muted"><?= ctH($v['domain_name'] ?? '') ?></div>
                                                </td>
                                                <td data-label="Activity Time">
                                                    <?= ctH(ctDate($v['time'] ?? $r['updated_at'])) ?>
                                                </td>
                                                <td data-label="Action">
                                                    <a class="ct-btn ct-primary" href="<?= ctH(adminUrl('customer-tracking-view') . '?id=' . (int)$r['id']) ?>">View Activity</a>
                                                </td>
                                            </tr>
                                        <?php endforeach; ?>
                                    </tbody>
                                </table>
                            </div>

                            <?php if (!$resultData['items']): ?>
                                <div class="ct-empty">No matching tracking records found for the selected filters.</div>
                            <?php endif; ?>

                            <div class="ct-foot">
                                <span class="ct-muted">Page <?= (int)$resultData['page'] ?> of <?= (int)$resultData['total_pages'] ?></span>
                                <div class="ct-btn-group">
                                    <?php if ((int)$resultData['page'] > 1): ?>
                                        <button class="ct-btn" type="submit" name="ct_prev" value="1">Previous</button>
                                    <?php endif; ?>
                                    <?php if ((int)$resultData['page'] < (int)$resultData['total_pages']): ?>
                                        <button class="ct-btn" type="submit" name="ct_next" value="1">Next</button>
                                    <?php endif; ?>
                                </div>
                            </div>
                        </form>
                    </div>
                <?php endif; ?>
            </section>
        </main>
    </div>
<dialog id="ctWa" aria-labelledby="ctWaTitle">
<header><strong id="ctWaTitle">WhatsApp message</strong><button type="button" id="ctWaClose" aria-label="Close">×</button></header>
<div class="wa-body"><strong id="ctWaName"></strong><small id="ctWaPhone"></small><small id="ctWaDomain"></small>
<label for="ctWaLang">Language</label><select id="ctWaLang"><option value="ta">தமிழ்</option><option value="en">English</option><option value="hi">हिन्दी</option></select>
<label for="ctWaText">Message (editable)</label><textarea id="ctWaText" rows="7" maxlength="3000"></textarea><small>Review the recipient and message before sending.</small></div>
<footer><button type="button" id="ctWaReset">Reset</button><button type="button" id="ctWaSend">Open WhatsApp</button></footer></dialog>
<script>
(()=>{const $=id=>document.getElementById(id),dlg=$('ctWa'),lang=$('ctWaLang'),msg=$('ctWaText');let data=null;
function render(){if(!data)return;const n=data.name==='Visitor'?'':data.name,d=data.domain,st=data.status;
const t={ta:{hello:`வணக்கம் ${n}`.trim(),service:'சேவை',paid:'உங்கள் கட்டணம் பெறப்பட்டுள்ளது. உதவி தேவைப்பட்டால் எங்களைத் தொடர்பு கொள்ளுங்கள்.',pending:'கட்டணத்தை நிறைவு செய்ய உதவி தேவைப்பட்டால் எங்களைத் தொடர்பு கொள்ளுங்கள்.',free:'இலவச ஜோதிட சேவையைப் பயன்படுத்த உதவி தேவைப்பட்டால் எங்களைத் தொடர்பு கொள்ளுங்கள்.',general:'எங்கள் ஜோதிட சேவைகள் குறித்து உதவி தேவைப்பட்டால் எங்களைத் தொடர்பு கொள்ளுங்கள்.',thanks:'நன்றி, AARADHANAI'},en:{hello:`Hello ${n}`.trim(),service:'Service',paid:'Your payment has been received. Contact us if you need any help.',pending:'Need help completing your payment? Please contact us.',free:'Need help accessing your free astrology service? Please contact us.',general:'Need help with our astrology services? Please contact us.',thanks:'Thank you, AARADHANAI'},hi:{hello:`नमस्ते ${n}`.trim(),service:'सेवा',paid:'आपका भुगतान प्राप्त हो गया है। सहायता के लिए हमसे संपर्क करें।',pending:'भुगतान पूरा करने में सहायता चाहिए? हमसे संपर्क करें।',free:'निःशुल्क ज्योतिष सेवा के लिए सहायता चाहिए? हमसे संपर्क करें।',general:'ज्योतिष सेवाओं के बारे में सहायता चाहिए? हमसे संपर्क करें।',thanks:'धन्यवाद, AARADHANAI'}}[lang.value];
msg.value=[t.hello+',',d?`*${t.service}:* ${d}`:'',t[st]||t.general,'https://aaradhanai.in/',t.thanks].filter(Boolean).join('\n\n');}
document.querySelectorAll('[data-wa]').forEach(b=>b.addEventListener('click',()=>{try{data=JSON.parse(b.dataset.wa)}catch{return}if(!/^[1-9][0-9]{10,14}$/.test(data.phone))return;$('ctWaName').textContent=data.name;$('ctWaPhone').textContent='+'+data.phone;$('ctWaDomain').textContent=data.domain;lang.value='ta';render();dlg.showModal()}));
lang.addEventListener('change',()=>{if(confirm('Replace the current message with the selected language template?'))render();else lang.value=lang.dataset.previous||'ta';lang.dataset.previous=lang.value});lang.addEventListener('focus',()=>lang.dataset.previous=lang.value);$('ctWaReset').onclick=render;$('ctWaClose').onclick=()=>dlg.close();$('ctWaSend').onclick=()=>{if(data&&msg.value.trim())window.open('https://wa.me/'+data.phone+'?text='+encodeURIComponent(msg.value.trim()),'_blank','noopener,noreferrer')};})();
</script></body>

</html>