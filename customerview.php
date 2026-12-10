<?php
require_once __DIR__ . '/config/autoload.php';
requireAdminLogin();

if (!isSuperAdmin() && !canAccessPage('customerview')) {
    http_response_code(403);
    exit('Access Denied.');
}

$page = 'customerview';
$title = 'Customer Details';
header('Cache-Control: no-store');

function cvH($v): string
{
    return htmlspecialchars((string)$v, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function cvDate($v): string
{
    $t = $v ? strtotime($v) : false;
    return $t === false ? 'Not available' : date('d M Y, h:i A', $t);
}

function cvDelivery($seconds): string
{
    if ($seconds === null) return 'Not recorded';
    $n = (int)$seconds;
    if ($n === 0) return 'Instant Report';
    $parts = [];
    foreach ([86400 => 'day', 3600 => 'hour', 60 => 'minute', 1 => 'second'] as $unit => $label) {
        $count = intdiv($n, $unit);
        if ($count > 0) $parts[] = $count . ' ' . $label . ($count === 1 ? '' : 's');
        $n %= $unit;
    }
    return implode(' ', $parts);
}

$cvId = filter_var($_GET['id'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
$cvCustomer = null;
$cvRows = [];
$cvError = false;

try {
    if ($cvId) {
        $stmt = $db->prepare('SELECT id,name,mobile,email,status,created_at,last_login FROM customers WHERE id=?');
        $stmt->execute([$cvId]);
        $cvCustomer = $stmt->fetch(PDO::FETCH_ASSOC) ?: null;

        if ($cvCustomer) {
            $stmt = $db->prepare(
                "SELECT r.id,r.input_json,r.payment_status,r.amount_paise,r.language_code,
                r.created_at,r.ai_error_status,r.ai_retry_after,r.ai_job_context,
                d.name AS domain,d.topics_config,
                rt.delivery_seconds,
                (SELECT COUNT(*) FROM customer_astro_report_topics t
                 WHERE t.report_id=r.id AND TRIM(t.result)<>'') AS saved_topics
                FROM customer_astro_reports r
                LEFT JOIN astro_domains d ON d.id=r.astro_domain_id
                LEFT JOIN customer_report_times rt ON rt.report_id=r.id AND rt.customer_id=r.customer_id AND rt.astro_domain_id=r.astro_domain_id
                WHERE r.customer_id=? ORDER BY r.id DESC"
            );
            $stmt->execute([$cvId]);
            $cvRows = $stmt->fetchAll(PDO::FETCH_ASSOC);

            $topicStmt = $db->prepare(
                "SELECT topic_hash
                 FROM customer_astro_report_topics
                 WHERE report_id = ?
                 AND TRIM(COALESCE(result, '')) <> ''"
            );

            $cvRows = array_map(static function (array $row) use ($topicStmt): array {
                $topics = [];
                $decoded = json_decode((string)($row['topics_config'] ?? ''), true);
                foreach (is_array($decoded) ? $decoded : [] as $item) {
                    $topic = is_string($item)
                        ? $item
                        : (is_array($item) && ($item['enabled'] ?? true) !== false ? ($item['title'] ?? null) : null);
                    if (is_string($topic) && trim($topic) !== '') {
                        $topics[] = $topic;
                    }
                }
                $expected = array_values(array_unique($topics));

                $topicStmt->execute([(int)$row['id']]);
                $hashes = $topicStmt->fetchAll(PDO::FETCH_COLUMN);
                $missing = array_values(array_filter(
                    $expected,
                    static fn($topic) => !in_array(hash('sha256', $topic), $hashes, true)
                ));

                $row['missing_count'] = count($missing);
                $row['expected_count'] = count($expected);
                $hasFlaggedError = (int)($row['ai_error_status'] ?? 0) === 1;
                $hasStaleJob = !empty($row['ai_job_context'])
                    && !empty($row['created_at'])
                    && (strtotime((string)$row['created_at']) ?: 0) < (time() - 1800);
                $row['has_ai_issue'] = $hasFlaggedError || ($hasStaleJob && $row['missing_count'] > 0) || ($hasFlaggedError && $row['missing_count'] > 0);
                $row['ai_issue_label'] = $hasFlaggedError
                    ? 'AI error'
                    : ($hasStaleJob ? 'Interrupted' : ($row['missing_count'] > 0 ? 'Incomplete' : 'OK'));
                return $row;
            }, $cvRows);
        }
    }
} catch (Throwable $e) {
    error_log('Customer view failed: ' . get_class($e));
    $cvError = true;
}

if ($cvError) {
    http_response_code(500);
} elseif (!$cvCustomer) {
    http_response_code(404);
}

$cvSubmitted = '';
foreach ($cvRows as $cvRow) {
    $v = json_decode((string)($cvRow['input_json'] ?? ''), true);
    if (is_array($v) && is_string($v['name'] ?? null) && trim($v['name']) !== '') {
        $cvSubmitted = trim($v['name']);
        break;
    }
}

$cvAccount = trim((string)($cvCustomer['name'] ?? ''));
$cvName = $cvAccount !== '' ? $cvAccount : ($cvSubmitted !== '' ? $cvSubmitted : 'Customer #' . (int)$cvId);
$cvPaid = array_filter($cvRows, static fn($r) => ($r['payment_status'] ?? '') === 'paid');
$cvPending = array_filter($cvRows, static fn($r) => ($r['payment_status'] ?? '') === 'pending');
$cvAiErrorCount = count(array_filter($cvRows, static fn($r) => !empty($r['has_ai_issue'])));
$cvFirstReworkId = 0;
foreach ($cvRows as $cvRow) {
    if (!empty($cvRow['has_ai_issue'])) {
        $cvFirstReworkId = (int)($cvRow['id'] ?? 0);
        break;
    }
}
$cvPaidPaise = array_sum(array_map(static fn($r) => (int)($r['amount_paise'] ?? 0), $cvPaid));
$cvLang = [
    'ta' => 'Tamil',
    'en' => 'English',
    'gu' => 'Gujarati',
    'hi' => 'Hindi',
    'te' => 'Telugu',
    'ml' => 'Malayalam',
    'ur' => 'Urdu',
    'kn' => 'Kannada',
    'bn' => 'Bengali',
    'mr' => 'Marathi',
    'pa' => 'Punjabi',
    'or' => 'Odia',
    'as' => 'Assamese',
    'sa' => 'Sanskrit',
];
?>
<!doctype html>
<html lang="en">

<head>
    <?php include __DIR__ . '/includes/header.php'; ?>
    <title><?= getPageTitle('Customer Details') ?></title>
    <style>
        .cu {
            max-width: 1360px;
            margin: 0 auto;
            color: #292524;
            font-size: 13.5px;
        }

        .cu * {
            box-sizing: border-box;
        }

        .cu-kicker {
            font-size: 10.5px;
            font-weight: 700;
            letter-spacing: 1.4px;
            color: #a16207;
            margin-bottom: 3px;
        }

        .cu h1 {
            font-size: 22px;
            line-height: 1.2;
            font-weight: 700;
            letter-spacing: -0.4px;
            margin: 0;
        }

        .cu h2 {
            font-size: 16px;
            line-height: 1.25;
            font-weight: 700;
            margin: 0;
            color: #1c1917;
        }

        .cu-muted {
            color: #78716c;
            font-size: 11.5px;
        }

        .cu-head {
            display: flex;
            justify-content: space-between;
            align-items: center;
            gap: 12px;
            flex-wrap: wrap;
            margin-bottom: 16px;
        }

        .cu-stats {
            display: grid;
            grid-template-columns: repeat(4, minmax(0, 1fr));
            gap: 10px;
            margin-bottom: 14px;
        }

        .cu-stat,
        .cu-panel {
            background: #fff;
            border: 1px solid #e7e5e4;
            border-radius: 12px;
            box-shadow: 0 2px 8px rgba(41, 37, 36, 0.04);
        }

        .cu-stat {
            padding: 13px 15px;
        }

        .cu-stat span {
            display: block;
            color: #78716c;
            font-size: 12px;
            font-weight: 500;
        }

        .cu-stat strong {
            display: block;
            font-size: 20px;
            line-height: 1.3;
            font-weight: 700;
            margin-top: 2px;
            color: #1c1917;
        }

        .cu-toolbar {
            padding: 12px 14px;
            border-bottom: 1px solid #f0eeeb;
            display: flex;
            gap: 10px;
            flex-wrap: wrap;
            align-items: end;
        }

        .cu-toolbar-head {
            flex: 1 1 100%;
            margin-bottom: 2px;
        }

        .cu-field {
            display: grid;
            gap: 4px;
            min-width: 140px;
        }

        .cu-field label {
            font-size: 11.5px;
            font-weight: 600;
            color: #57534e;
        }

        .cu-field input,
        .cu-field select {
            width: 100%;
            height: 36px;
            border: 1px solid #d6d3d1;
            border-radius: 8px;
            background: #fff;
            padding: 0 10px;
            font-size: 13px;
            color: #292524;
        }

        .cu-field input:focus,
        .cu-field select:focus {
            outline: 2px solid #d97706;
            outline-offset: 1px;
            border-color: #d97706;
        }

        .cu-btn {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 6px;
            height: 36px;
            border: 1px solid #e7e5e4;
            border-radius: 8px;
            padding: 0 12px;
            background: #fff;
            font-size: 12.5px;
            font-weight: 600;
            color: #292524;
            cursor: pointer;
            text-decoration: none;
            white-space: nowrap;
        }

        .cu-btn:hover {
            background: #faf5eb;
        }

        .cu-btn:disabled {
            opacity: 0.45;
            cursor: default;
        }

        .cu-btn-sm {
            height: 31px;
            padding: 0 10px;
            font-size: 12px;
        }

        .cu-primary {
            background: #92400e;
            color: #fff;
            border-color: #92400e;
        }

        .cu-primary:hover {
            background: #78350f;
            color: #fff;
        }

        .cu-rework {
            background: #15803d;
            color: #fff;
            border-color: #15803d;
        }

        .cu-rework:hover {
            background: #166534;
            color: #fff;
        }

        .cu-actions {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            flex-wrap: nowrap;
        }

        .cu-tablewrap {
            overflow-x: auto;
        }

        .cu table {
            width: 100%;
            border-collapse: collapse;
            text-align: left;
        }

        .cu th {
            background: #faf9f7;
            color: #78716c;
            font-size: 10.5px;
            text-transform: uppercase;
            letter-spacing: 0.6px;
            padding: 10px 14px;
            white-space: nowrap;
            border-bottom: 1px solid #f0eeeb;
        }

        .cu td {
            padding: 11px 14px;
            border-top: 1px solid #f5f3f0;
            vertical-align: middle;
        }

        .cu td:not(:last-child) {
            overflow-wrap: anywhere;
        }

        .cu td:last-child {
            white-space: nowrap;
        }

        .cu tr:hover td {
            background: #fdfbf7;
        }

        .cu-foot {
            padding: 11px 14px;
            border-top: 1px solid #f0eeeb;
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 10px;
            flex-wrap: wrap;
        }

        .cu-empty {
            text-align: center;
            padding: 28px 14px;
            color: #78716c;
            font-size: 13px;
        }

        .cu [hidden] {
            display: none !important;
        }

        .cp-card {
            background: #fff;
            border: 1px solid #e7e5e4;
            border-radius: 12px;
            padding: 16px;
            margin-bottom: 14px;
            box-shadow: 0 2px 8px rgba(41, 37, 36, 0.04);
            min-width: 0;
        }

        .cp-head {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 12px;
            flex-wrap: wrap;
        }

        .cp-identity {
            display: flex;
            align-items: center;
            gap: 12px;
            min-width: 0;
            flex: 1;
        }

        .cp-avatar {
            width: 40px;
            height: 40px;
            flex: none;
            display: grid;
            place-items: center;
            border-radius: 10px;
            background: #fef3c7;
            color: #92400e;
            border: 1px solid #fde68a;
        }

        .cp-avatar svg {
            width: 20px;
            height: 20px;
        }

        .cp-name-row {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            flex-wrap: wrap;
        }

        .cp-name {
            font-size: 17px;
            line-height: 1.25;
            font-weight: 700;
            color: #1c1917;
            margin: 0;
            overflow-wrap: anywhere;
        }

        .cu-rework-badge {
            display: inline-flex;
            align-items: center;
            gap: 5px;
            padding: 2px 8px;
            border-radius: 999px;
            font-size: 10.5px;
            font-weight: 700;
            letter-spacing: 0.2px;
            color: #fff;
            background: #15803d;
            border: 1px solid #16a34a;
            text-decoration: none;
            white-space: nowrap;
            box-shadow: 0 0 0 0 rgba(21, 128, 61, 0.55);
            animation: cuBadgeWave 2s infinite;
        }

        .cu-rework-badge:hover {
            background: #166534;
            color: #fff;
        }

        .cu-rework-dot {
            width: 6px;
            height: 6px;
            border-radius: 999px;
            background: #bbf7d0;
            flex: none;
            animation: cuDotPulse 1.4s infinite;
        }

        @keyframes cuBadgeWave {
            0% {
                box-shadow: 0 0 0 0 rgba(21, 128, 61, 0.55);
            }
            70% {
                box-shadow: 0 0 0 7px rgba(21, 128, 61, 0);
            }
            100% {
                box-shadow: 0 0 0 0 rgba(21, 128, 61, 0);
            }
        }

        @keyframes cuDotPulse {
            0%, 100% {
                opacity: 1;
                transform: scale(1);
            }
            50% {
                opacity: 0.45;
                transform: scale(0.75);
            }
        }

        @media (prefers-reduced-motion: reduce) {
            .cu-rework-badge,
            .cu-rework-dot {
                animation: none;
            }
        }

        .cp-grid {
            display: grid;
            grid-template-columns: repeat(3, minmax(0, 1fr));
            gap: 10px;
            margin-top: 14px;
        }

        .cp-field {
            padding: 10px 12px;
            background: #faf9f7;
            border: 1px solid #f0eeeb;
            border-radius: 9px;
            min-width: 0;
            overflow-wrap: anywhere;
        }

        .cp-field strong {
            display: block;
            margin-top: 3px;
            font-size: 13px;
            line-height: 1.35;
            color: #1c1917;
        }

        .cp-pill {
            display: inline-flex;
            align-items: center;
            border-radius: 999px;
            padding: 3px 9px;
            font-size: 11px;
            font-weight: 600;
            background: #fef3c7;
            color: #92400e;
            white-space: nowrap;
        }

        .cp-pill.good {
            background: #ecfdf3;
            color: #166534;
        }

        .cp-pill.off {
            background: #fef2f2;
            color: #991b1b;
        }

        .cu-ai-err {
            color: #991b1b;
            font-weight: 650;
        }

        @media (max-width: 960px) {
            .cu-stats {
                grid-template-columns: repeat(2, minmax(0, 1fr));
            }

            .cp-grid {
                grid-template-columns: repeat(2, minmax(0, 1fr));
            }
        }

        @media (max-width: 640px) {
            .cu h1 {
                font-size: 19px;
            }

            .cu-stat {
                padding: 11px 12px;
            }

            .cu-stat strong {
                font-size: 18px;
            }

            .cp-card {
                padding: 13px;
            }

            .cp-grid {
                grid-template-columns: minmax(0, 1fr);
                gap: 8px;
            }

            .cu-toolbar {
                padding: 10px 12px;
                gap: 8px;
            }

            .cu-field {
                flex: 1 1 130px;
                min-width: 0;
            }

            .cu table,
            .cu tbody {
                display: block;
            }

            .cu thead {
                display: none;
            }

            .cu tr {
                display: grid;
                grid-template-columns: repeat(2, minmax(0, 1fr));
                gap: 8px 10px;
                padding: 12px;
                border-top: 1px solid #e7e5e4;
            }

            .cu tr:first-child {
                border-top: 0;
            }

            .cu td {
                display: block;
                padding: 0;
                border: 0;
                min-width: 0;
            }

            .cu td:last-child {
                white-space: normal;
            }

            .cu td:first-child,
            .cu td:last-child {
                grid-column: 1 / -1;
            }

            .cu td:not(:first-child):not(:last-child)::before {
                content: attr(data-label);
                display: block;
                font-size: 10.5px;
                font-weight: 600;
                color: #78716c;
                margin-bottom: 2px;
            }

            .cu td:last-child {
                padding-top: 4px;
            }

            .cu-actions {
                display: flex;
                flex-wrap: wrap;
                gap: 6px;
                width: 100%;
            }

            .cu-actions .cu-btn {
                flex: 1 1 0;
            }
        }
    </style>
</head>

<body class="h-screen overflow-hidden flex bg-[#f6f4f0] text-[#1f242d]">
    <div id="sidebarOverlay" class="fixed inset-0 bg-black/50 z-30 hidden lg:hidden"></div>
    <?php include __DIR__ . '/includes/sidebar.php'; ?>
    <div class="flex-1 h-screen flex flex-col min-w-0 overflow-hidden">
        <?php include __DIR__ . '/includes/topbar.php'; ?>
        <main class="flex-1 overflow-y-auto p-3.5 sm:p-5">
            <section class="cu">
                <header class="cu-head">
                    <div>
                        <div class="cu-kicker">AARADHANAI / CUSTOMER MANAGEMENT</div>
                        <h1>Customer Details</h1>
                    </div>
                    <a class="cu-btn cu-btn-sm" href="<?= cvH(adminUrl('customers')) ?>">← Back to customers</a>
                </header>

                <?php if ($cvError || !$cvCustomer): ?>
                    <div class="cp-card cu-empty" role="alert">
                        <?= $cvError ? 'Unable to load customer. Please check the server log.' : 'Customer not found.' ?>
                    </div>
                <?php else: ?>
                    <section class="cp-card">
                        <div class="cp-head">
                            <div class="cp-identity">
                                <div class="cp-avatar" aria-hidden="true">
                                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                        <path d="M20 21a8 8 0 0 0-16 0" />
                                        <circle cx="12" cy="7" r="4" />
                                    </svg>
                                </div>
                                <div style="min-width:0">
                                    <div class="cp-name-row">
                                        <h2 class="cp-name"><?= cvH($cvName) ?></h2>
                                        <?php if ($cvAiErrorCount > 0 && $cvFirstReworkId > 0): ?>
                                            <a class="cu-rework-badge"
                                               href="<?= cvH(adminUrl('ai-rework') . '?id=' . $cvFirstReworkId) ?>"
                                               title="<?= cvH($cvAiErrorCount . ' report(s) need AI rework') ?>">
                                                <span class="cu-rework-dot" aria-hidden="true"></span>
                                                <span>Rework<?= $cvAiErrorCount > 1 ? ' (' . $cvAiErrorCount . ')' : '' ?></span>
                                            </a>
                                        <?php endif; ?>
                                    </div>
                                    <div class="cu-muted">
                                        Customer #<?= (int)$cvId ?>
                                        <?= ($cvAccount === '' && $cvSubmitted !== '') ? ' · Name from latest report' : '' ?>
                                    </div>
                                </div>
                            </div>
                            <span class="cp-pill <?= (int)$cvCustomer['status'] === 1 ? 'good' : 'off' ?>">
                                <?= (int)$cvCustomer['status'] === 1 ? 'Active' : 'Inactive' ?>
                            </span>
                        </div>

                        <div class="cp-grid">
                            <?php
                            $cvFields = [
                                'Account name' => $cvAccount !== '' ? $cvAccount : 'Not provided',
                                'Submitted name' => $cvSubmitted !== '' ? $cvSubmitted : 'Not provided',
                                'Mobile number' => trim((string)($cvCustomer['mobile'] ?? '')) ?: 'Not provided',
                                'Email address' => trim((string)($cvCustomer['email'] ?? '')) ?: 'Not provided',
                                'Registered on' => cvDate($cvCustomer['created_at'] ?? null),
                                'Last login' => cvDate($cvCustomer['last_login'] ?? null),
                            ];
                            foreach ($cvFields as $cvLabel => $cvValue):
                            ?>
                                <div class="cp-field">
                                    <span class="cu-muted"><?= cvH($cvLabel) ?></span>
                                    <strong><?= cvH($cvValue) ?></strong>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    </section>

                    <div class="cu-stats">
                        <?php
                        $cvStats = [
                            'Total reports' => number_format(count($cvRows)),
                            'Paid reports' => number_format(count($cvPaid)),
                            'AI errors' => number_format($cvAiErrorCount),
                            'Recorded paid amount' => '₹' . number_format((int)$cvPaidPaise / 100, 2),
                        ];
                        foreach ($cvStats as $cvLabel => $cvValue):
                        ?>
                            <div class="cu-stat">
                                <span><?= cvH($cvLabel) ?></span>
                                <strong><?= cvH($cvValue) ?></strong>
                            </div>
                        <?php endforeach; ?>
                    </div>

                    <section class="cu-panel">
                        <div class="cu-toolbar">
                            <div class="cu-toolbar-head">
                                <h2>Report history</h2>
                                <p class="cu-muted">All saved reports, regardless of payment.</p>
                            </div>
                            <div class="cu-field" style="flex:2 1 210px">
                                <label for="cvSearch">Search reports</label>
                                <input id="cvSearch" type="search" placeholder="Report ID, service or language" autocomplete="off">
                            </div>
                            <div class="cu-field">
                                <label for="cvPayment">Payment status</label>
                                <select id="cvPayment">
                                    <option value="">All payments</option>
                                    <option value="paid">Paid</option>
                                    <option value="pending">Pending</option>
                                    <option value="free">Free</option>
                                </select>
                            </div>
                            <div class="cu-field">
                                <label for="cvAiFilter">AI status</label>
                                <select id="cvAiFilter">
                                    <option value="">All reports</option>
                                    <option value="1">AI errors only</option>
                                    <option value="0">Normal only</option>
                                </select>
                            </div>
                            <button class="cu-btn cu-btn-sm" id="cvReset" type="button">Reset filters</button>
                        </div>

                        <div class="cu-tablewrap">
                            <table>
                                <thead>
                                    <tr>
                                        <th>Report</th>
                                        <th>Service</th>
                                        <th>Language</th>
                                        <th>Delivery time</th>
                                        <th>Payment</th>
                                        <th>Amount</th>
                                        <th>Saved topics</th>
                                        <th>AI status</th>
                                        <th>Created</th>
                                        <th>Action</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($cvRows as $cvItem):
                                        $cvPayStatus = (string)($cvItem['payment_status'] ?? 'pending');
                                        $cvLangLabel = $cvLang[$cvItem['language_code']] ?? (string)($cvItem['language_code'] ?? '');
                                        $cvDomainLabel = trim((string)($cvItem['domain'] ?? '')) ?: 'Unavailable service';
                                        $cvHasAiIssue = !empty($cvItem['has_ai_issue']);
                                        $cvSavedCount = (int)($cvItem['saved_topics'] ?? 0);
                                        $cvMissingCount = (int)($cvItem['missing_count'] ?? 0);
                                    ?>
                                        <tr data-cv-row
                                            data-payment="<?= cvH($cvPayStatus) ?>"
                                            data-ai-issue="<?= $cvHasAiIssue ? '1' : '0' ?>"
                                            data-search="<?= cvH(implode(' ', [$cvItem['id'], $cvDomainLabel, $cvLangLabel, $cvItem['ai_issue_label'] ?? ''])) ?>">
                                            <td><strong>#<?= (int)$cvItem['id'] ?></strong></td>
                                            <td data-label="Service"><?= cvH($cvDomainLabel) ?></td>
                                            <td data-label="Language"><?= cvH($cvLangLabel) ?></td>
                                            <td data-label="Delivery time"><strong><?= cvH(cvDelivery($cvItem['delivery_seconds'])) ?></strong></td>
                                            <td data-label="Payment">
                                                <span class="cp-pill <?= in_array($cvPayStatus, ['paid', 'free'], true) ? 'good' : '' ?>">
                                                    <?= cvH(ucfirst($cvPayStatus)) ?>
                                                </span>
                                            </td>
                                            <td data-label="Amount"><?= cvH('₹' . number_format((int)($cvItem['amount_paise'] ?? 0) / 100, 2)) ?></td>
                                            <td data-label="Saved topics"><?= $cvSavedCount ?></td>
                                            <td data-label="AI status">
                                                <?php if ($cvHasAiIssue): ?>
                                                    <span class="cp-pill off"><?= cvH((string)$cvItem['ai_issue_label']) ?></span>
                                                    <?php if ($cvMissingCount > 0): ?>
                                                        <div class="cu-muted cu-ai-err"><?= $cvMissingCount ?> missing</div>
                                                    <?php endif; ?>
                                                <?php else: ?>
                                                    <span class="cu-muted">Normal</span>
                                                <?php endif; ?>
                                            </td>
                                            <td data-label="Created"><?= cvH(cvDate($cvItem['created_at'] ?? null)) ?></td>
                                            <td>
                                                <div class="cu-actions">
                                                    <a class="cu-btn cu-btn-sm cu-primary" href="<?= cvH(adminUrl('data-view') . '?id=' . (int)$cvItem['id']) ?>">View report</a>
                                                    <?php if ($cvHasAiIssue): ?>
                                                        <a class="cu-btn cu-btn-sm cu-rework" href="<?= cvH(adminUrl('ai-rework') . '?id=' . (int)$cvItem['id']) ?>">Rework</a>
                                                    <?php endif; ?>
                                                </div>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>

                        <p class="cu-empty" id="cvEmpty" hidden>No matching reports.</p>
                        <div class="cu-foot">
                            <span id="cvCount" aria-live="polite" class="cu-muted"></span>
                            <div style="display:flex;gap:6px;align-items:center">
                                <button type="button" class="cu-btn cu-btn-sm" id="cvPrev">Previous</button>
                                <span id="cvPage" class="cu-muted"></span>
                                <button type="button" class="cu-btn cu-btn-sm" id="cvNext">Next</button>
                            </div>
                        </div>
                    </section>
                <?php endif; ?>
            </section>
        </main>
    </div>

    <script>
        (() => {
            const $ = id => document.getElementById(id);
            if (!$('cvSearch')) return;

            const rows = [...document.querySelectorAll('[data-cv-row]')];
            let page = 1;
            const size = 15;

            function render() {
                const q = $('cvSearch').value.trim().toLocaleLowerCase(),
                    p = $('cvPayment').value,
                    a = $('cvAiFilter').value;

                const matches = rows.filter(r =>
                    (!q || r.dataset.search.toLocaleLowerCase().includes(q)) &&
                    (!p || r.dataset.payment === p) &&
                    (!a || r.dataset.aiIssue === a)
                );

                const pages = Math.max(1, Math.ceil(matches.length / size));
                page = Math.min(pages, Math.max(1, page));

                rows.forEach(r => r.hidden = true);
                matches.slice((page - 1) * size, page * size).forEach(r => r.hidden = false);

                $('cvEmpty').hidden = matches.length !== 0;
                $('cvCount').textContent = matches.length ?
                    `Showing ${(page - 1) * size + 1}–${Math.min(page * size, matches.length)} of ${matches.length} reports` :
                    '0 matching reports';
                $('cvPage').textContent = `${page} / ${pages}`;
                $('cvPrev').disabled = page === 1;
                $('cvNext').disabled = page === pages;
            }

            ['cvSearch', 'cvPayment', 'cvAiFilter'].forEach(id => {
                $(id).addEventListener(id === 'cvSearch' ? 'input' : 'change', () => {
                    page = 1;
                    render();
                });
            });
            $('cvReset').onclick = () => {
                $('cvSearch').value = '';
                $('cvPayment').value = '';
                $('cvAiFilter').value = '';
                page = 1;
                render();
            };
            $('cvPrev').onclick = () => {
                page--;
                render();
            };
            $('cvNext').onclick = () => {
                page++;
                render();
            };

            render();
        })();
    </script>
</body>

</html>