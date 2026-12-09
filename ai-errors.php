<?php
require_once __DIR__ . '/config/autoload.php';
requireAdminLogin();

if (!isSuperAdmin() && !canAccessPage('ai-errors')) {
    http_response_code(403);
    exit('Access Denied.');
}

$page = 'ai-errors';
$title = 'AI Errors & Missed Reports';
header('Cache-Control: no-store');

function rdH($v): string
{
    return htmlspecialchars((string)$v, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function rdDate($v): string
{
    $t = $v ? strtotime($v) : false;
    return $t === false ? 'Not available' : date('d M Y, h:i A', $t);
}

function rdMoney($v): string
{
    return '₹' . number_format((int)$v / 100, 2);
}

function rdExtractTopics(array $row): array
{
    $topics = [];
    $decoded = json_decode((string)($row['topics_config'] ?? ''), true);

    foreach (is_array($decoded) ? $decoded : [] as $item) {
        $topic = is_string($item)
            ? $item
            : (
                is_array($item) &&
                ($item['enabled'] ?? true) !== false
                ? ($item['title'] ?? null)
                : null
            );

        if (is_string($topic) && trim($topic) !== '') {
            $topics[] = trim($topic);
        }
    }

    return array_values(array_unique($topics));
}

$rdRows = [];
$rdError = false;
$rdPaid = 0;
$rdFree = 0;
$rdRevenue = 0;
$rdPending = 0;
$rdGenerated = 0;
$rdMissingTotal = 0;
$rdLanguages = [
    'en' => 'English',
    'ta' => 'Tamil',
    'hi' => 'Hindi',
    'te' => 'Telugu',
    'ml' => 'Malayalam',
    'kn' => 'Kannada',
    'gu' => 'Gujarati',
    'ur' => 'Urdu',
    'bn' => 'Bengali',
    'mr' => 'Marathi',
    'pa' => 'Punjabi',
    'or' => 'Odia',
    'as' => 'Assamese',
    'sa' => 'Sanskrit',
    'kok' => 'Konkani',
    'mai' => 'Maithili',
    'ne' => 'Nepali',
    'sd' => 'Sindhi',
    'doi' => 'Dogri',
    'ks' => 'Kashmiri',
    'mni' => 'Manipuri',
    'brx' => 'Bodo',
    'sat' => 'Santali',
];

try {
    $stmt = $db->query(
        "SELECT r.id AS report_id,r.id,r.ai_retry_after,r.customer_id,r.payment_status,
        r.subscription_status,r.amount_paise,r.language_code,r.created_at,r.paid_at,
        r.ai_error_status,d.topics_config,r.razorpay_order_id,r.razorpay_payment_id,
        c.name AS account_name,c.mobile,c.email,d.name AS domain_name,
        CASE WHEN JSON_TYPE(JSON_EXTRACT(r.input_json,'$.name'))='STRING'
             THEN JSON_UNQUOTE(JSON_EXTRACT(r.input_json,'$.name')) ELSE NULL END AS submitted_name,
        COALESCE(t.saved_topics,0) AS saved_topics
        FROM customer_astro_reports r
        LEFT JOIN customers c ON c.id=r.customer_id
        LEFT JOIN astro_domains d ON d.id=r.astro_domain_id
        LEFT JOIN (
          SELECT report_id,COUNT(*) AS saved_topics
          FROM customer_astro_report_topics
          WHERE TRIM(result)<>'' GROUP BY report_id
        ) t ON t.report_id=r.id
        WHERE (r.ai_error_status=1 OR (r.ai_job_context IS NOT NULL AND r.created_at < UTC_TIMESTAMP()-INTERVAL 30 MINUTE))
        ORDER BY r.id DESC"
    );
    $rawRows = $stmt->fetchAll(PDO::FETCH_ASSOC);

    $topicStmt = $db->prepare(
        "SELECT topic_hash
         FROM customer_astro_report_topics
         WHERE report_id = ?
         AND TRIM(COALESCE(result, '')) <> ''"
    );

    $rdRows = array_values(array_filter(array_map(static function (array $row) use ($topicStmt): array {
        $expected = rdExtractTopics($row);
        $topicStmt->execute([(int)($row['report_id'] ?? $row['id'] ?? 0)]);
        $hashes = $topicStmt->fetchAll(PDO::FETCH_COLUMN);

        $missing = array_values(array_filter(
            $expected,
            static fn($topic) => !in_array(hash('sha256', $topic), $hashes, true)
        ));

        $row['expected_topics'] = count($expected);
        $row['missing_topics'] = count($missing);
        return $row;
    }, $rawRows), static fn(array $row): bool => ($row['missing_topics'] ?? 0) > 0));

    foreach ($rdRows as $rdItem) {
        $status = (string)($rdItem['payment_status'] ?? '');
        if ($status === 'paid') {
            $rdPaid++;
            $rdRevenue += (int)($rdItem['amount_paise'] ?? 0);
        } elseif ($status === 'free') {
            $rdFree++;
        } else {
            $rdPending++;
        }
        if ((int)($rdItem['saved_topics'] ?? 0) > 0) {
            $rdGenerated++;
        }
        $rdMissingTotal += (int)($rdItem['missing_topics'] ?? 0);
    }
} catch (Throwable $e) {
    $rdError = true;
    error_log('AI errors failed: ' . get_class($e));
}
?>
<!doctype html>
<html lang="en">

<head>
    <?php include __DIR__ . '/includes/header.php'; ?>
    <title><?= getPageTitle('AI Errors & Missed Reports') ?></title>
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

        .cu-field {
            display: grid;
            gap: 4px;
            min-width: 135px;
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

        .cu-person {
            display: flex;
            align-items: center;
            gap: 10px;
            min-width: 165px;
        }

        .cu-avatar {
            width: 32px;
            height: 32px;
            flex: none;
            display: grid;
            place-items: center;
            border-radius: 8px;
            background: #fef3c7;
            color: #92400e;
            border: 1px solid #fde68a;
        }

        .cu-avatar svg {
            width: 16px;
            height: 16px;
        }

        .cu-name {
            font-weight: 650;
            font-size: 13px;
            line-height: 1.25;
            color: #1c1917;
            text-decoration: none;
            overflow-wrap: anywhere;
        }

        .cu-name:hover {
            color: #92400e;
        }

        .cu-pill {
            display: inline-flex;
            align-items: center;
            border-radius: 999px;
            padding: 3px 9px;
            font-size: 11px;
            font-weight: 600;
            background: #f5f5f4;
            color: #57534e;
        }

        .cu-pending {
            background: #fff7ed;
            color: #9a3412;
        }

        .cu-paid {
            background: #ecfdf3;
            color: #166534;
        }

        .cu-free {
            background: #eff6ff;
            color: #1d4ed8;
        }

        .cu-missing {
            color: #991b1b;
            font-weight: 650;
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
            padding: 32px 14px;
            color: #78716c;
            font-size: 13px;
        }

        .cu-note {
            margin-top: 10px;
            line-height: 1.45;
        }

        .cu [hidden] {
            display: none !important;
        }

        @media (max-width: 960px) {
            .cu-stats {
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
                        <div class="cu-kicker">AARADHANAI / REPORT MANAGEMENT</div>
                        <h1>AI Errors &amp; Missed Reports</h1>
                        <p class="cu-muted">Review failed or interrupted predictions and recover missing topics.</p>
                    </div>
                    <a class="cu-btn cu-btn-sm" href="<?= rdH(adminUrl('ai-errors')) ?>">Refresh</a>
                </header>

                <div class="cu-stats">
                    <?php
                    $rdStats = [
                        'Reports needing review' => number_format(count($rdRows)),
                        'Missing topics' => number_format($rdMissingTotal),
                        'Paid reports' => number_format($rdPaid),
                        'Pending payments' => number_format($rdPending),
                    ];
                    foreach ($rdStats as $rdLabel => $rdValue):
                    ?>
                        <div class="cu-stat">
                            <span><?= rdH($rdLabel) ?></span>
                            <strong><?= $rdError ? '—' : rdH($rdValue) ?></strong>
                        </div>
                    <?php endforeach; ?>
                </div>

                <div class="cu-panel">
                    <div class="cu-toolbar">
                        <div class="cu-field" style="flex:2 1 220px">
                            <label for="rdSearch">Search reports</label>
                            <input id="rdSearch" type="search" placeholder="Name, report ID, mobile or payment ID" autocomplete="off">
                        </div>
                        <div class="cu-field">
                            <label for="rdStatus">Payment type</label>
                            <select id="rdStatus">
                                <option value="">All payments</option>
                                <option value="paid">Paid</option>
                                <option value="free">Free</option>
                                <option value="pending">Pending</option>
                            </select>
                        </div>
                        <div class="cu-field">
                            <label for="rdGeneration">Prediction status</label>
                            <select id="rdGeneration">
                                <option value="">All reports</option>
                                <option value="saved">Partially saved</option>
                                <option value="empty">No predictions</option>
                                <option value="error">Flagged AI error</option>
                            </select>
                        </div>
                        <div class="cu-field">
                            <label for="rdFrom">From date</label>
                            <input type="date" id="rdFrom">
                        </div>
                        <div class="cu-field">
                            <label for="rdTo">To date</label>
                            <input type="date" id="rdTo">
                        </div>
                        <button class="cu-btn cu-btn-sm" id="rdReset" type="button">Reset filters</button>
                    </div>

                    <?php if ($rdError): ?>
                        <p class="cu-empty" role="alert">Unable to load reports. Please check the server error log.</p>
                    <?php else: ?>
                        <div class="cu-tablewrap">
                            <table>
                                <thead>
                                    <tr>
                                        <th>Customer</th>
                                        <th>Report / Domain</th>
                                        <th>Payment</th>
                                        <th>Amount</th>
                                        <th>Prediction status</th>
                                        <th>Created date</th>
                                        <th>Action</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($rdRows as $rdItem):
                                        $rdName = trim((string)($rdItem['account_name'] ?? ''));
                                        $rdFallback = $rdName === '' && trim((string)($rdItem['submitted_name'] ?? '')) !== '';
                                        if ($rdFallback) {
                                            $rdName = trim((string)$rdItem['submitted_name']);
                                        }
                                        if ($rdName === '') {
                                            $rdName = 'Customer #' . (int)($rdItem['customer_id'] ?? 0);
                                        }
                                        $rdWhen = (string)($rdItem['created_at'] ?? '');
                                        $rdLang = $rdLanguages[$rdItem['language_code']] ?? (string)($rdItem['language_code'] ?? '');
                                        $rdDomain = trim((string)($rdItem['domain_name'] ?? '')) ?: 'Unavailable domain';
                                        $rdPayStatus = (string)($rdItem['payment_status'] ?? 'pending');
                                        $rdSavedCount = (int)($rdItem['saved_topics'] ?? 0);
                                        $rdHasError = (int)($rdItem['ai_error_status'] ?? 0) === 1;
                                        $rdContact = trim((string)($rdItem['mobile'] ?? '')) ?: (trim((string)($rdItem['email'] ?? '')) ?: 'No contact');
                                    ?>
                                        <tr data-subscription
                                            data-generation="<?= $rdSavedCount > 0 ? 'saved' : 'empty' ?>"
                                            data-error="<?= $rdHasError ? '1' : '0' ?>"
                                            data-status="<?= rdH($rdPayStatus) ?>"
                                            data-date="<?= rdH(substr($rdWhen, 0, 10)) ?>"
                                            data-search="<?= rdH(implode(' ', [
                                                $rdName,
                                                $rdItem['submitted_name'] ?? '',
                                                $rdItem['customer_id'] ?? '',
                                                $rdItem['report_id'] ?? '',
                                                $rdItem['mobile'] ?? '',
                                                $rdItem['email'] ?? '',
                                                $rdDomain,
                                                $rdItem['razorpay_payment_id'] ?? '',
                                                $rdItem['razorpay_order_id'] ?? '',
                                                $rdLang,
                                            ])) ?>">
                                            <td>
                                                <div class="cu-person">
                                                    <div class="cu-avatar" aria-hidden="true">
                                                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                                            <path d="M20 21a8 8 0 0 0-16 0" />
                                                            <circle cx="12" cy="7" r="4" />
                                                        </svg>
                                                    </div>
                                                    <div>
                                                        <a class="cu-name" href="<?= rdH(adminUrl('customerview') . '?id=' . (int)$rdItem['customer_id']) ?>"><?= rdH($rdName) ?></a>
                                                        <div class="cu-muted">#<?= (int)$rdItem['customer_id'] ?><?= $rdFallback ? ' · Submitted name' : '' ?></div>
                                                        <div class="cu-muted"><?= rdH($rdContact) ?></div>
                                                    </div>
                                                </div>
                                            </td>
                                            <td data-label="Report / Domain">
                                                <strong>#<?= (int)$rdItem['report_id'] ?> · <?= rdH($rdDomain) ?></strong>
                                                <div class="cu-muted"><?= rdH($rdLang) ?> · <?= $rdSavedCount ?> saved topics</div>
                                            </td>
                                            <td data-label="Payment">
                                                <span class="cu-pill cu-<?= rdH($rdPayStatus) ?>"><?= rdH(ucfirst($rdPayStatus)) ?></span>
                                                <div class="cu-muted"><?= (int)($rdItem['subscription_status'] ?? 0) === 1 ? 'Unlocked' : 'Locked' ?></div>
                                            </td>
                                            <td data-label="Amount"><strong><?= rdH(rdMoney($rdItem['amount_paise'] ?? 0)) ?></strong></td>
                                            <td data-label="Prediction status">
                                                <div class="cu-missing"><?= (int)$rdItem['missing_topics'] ?> missing / <?= (int)$rdItem['expected_topics'] ?> expected</div>
                                                <div class="cu-muted"><?= $rdHasError ? 'Flagged AI error' : 'Possible interrupted job' ?></div>
                                                <div class="cu-muted">Retry: <?= rdH(rdDate($rdItem['ai_retry_after'] ?? null)) ?></div>
                                            </td>
                                            <td data-label="Created date"><?= rdH(rdDate($rdWhen)) ?></td>
                                            <td>
                                                <div class="cu-actions">
                                                    <a class="cu-btn cu-btn-sm cu-primary" href="<?= rdH(adminUrl('data-view') . '?id=' . (int)$rdItem['report_id']) ?>">View report</a>
                                                    <a class="cu-btn cu-btn-sm cu-rework" href="<?= rdH(adminUrl('ai-rework') . '?id=' . (int)$rdItem['report_id']) ?>">Rework</a>
                                                </div>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                        <div id="rdEmpty" class="cu-empty" hidden>No unresolved AI errors or missed reports match your filters.</div>
                        <div class="cu-foot">
                            <span id="rdCount" class="cu-muted" aria-live="polite"></span>
                            <div style="display:flex;gap:6px;align-items:center">
                                <button class="cu-btn cu-btn-sm" id="rdPrev" type="button">Previous</button>
                                <span id="rdPage" class="cu-muted"></span>
                                <button class="cu-btn cu-btn-sm" id="rdNext" type="button">Next</button>
                            </div>
                        </div>
                    <?php endif; ?>
                </div>

                <p class="cu-muted cu-note">
                    Only flagged errors or possible interrupted jobs older than 30 minutes with missing topics are listed. Payment status does not exclude reports. Rework uses the existing recovery workflow.
                </p>
            </section>
        </main>
    </div>

    <script>
        (() => {
            const $ = id => document.getElementById(id),
                rows = [...document.querySelectorAll('[data-subscription]')];
            if (!$('rdCount')) return;

            let page = 1;
            const size = 15,
                ids = ['rdSearch', 'rdStatus', 'rdGeneration', 'rdFrom', 'rdTo'];

            function render() {
                const q = $('rdSearch').value.trim().toLocaleLowerCase(),
                    s = $('rdStatus').value,
                    g = $('rdGeneration').value,
                    f = $('rdFrom').value,
                    t = $('rdTo').value;

                const matches = rows.filter(r => {
                    const d = r.dataset;
                    return (!q || d.search.toLocaleLowerCase().includes(q))
                        && (!s || d.status === s)
                        && (!g || (g === 'error' ? d.error === '1' : d.generation === g))
                        && (!f || (d.date && d.date >= f))
                        && (!t || (d.date && d.date <= t));
                });

                const pages = Math.max(1, Math.ceil(matches.length / size));
                page = Math.max(1, Math.min(page, pages));

                rows.forEach(r => r.hidden = true);
                matches.slice((page - 1) * size, page * size).forEach(r => r.hidden = false);

                $('rdEmpty').hidden = matches.length > 0;
                $('rdCount').textContent = matches.length
                    ? `Showing ${(page - 1) * size + 1}–${Math.min(page * size, matches.length)} of ${matches.length} reports`
                    : '0 reports';
                $('rdPage').textContent = `${page} / ${pages}`;
                $('rdPrev').disabled = page === 1;
                $('rdNext').disabled = page === pages;
            }

            ids.forEach(id => $(id).addEventListener(id === 'rdSearch' ? 'input' : 'change', () => {
                page = 1;
                render();
            }));

            $('rdReset').onclick = () => {
                ids.forEach(id => $(id).value = '');
                page = 1;
                render();
            };

            $('rdPrev').onclick = () => {
                page--;
                render();
            };

            $('rdNext').onclick = () => {
                page++;
                render();
            };

            render();
        })();
    </script>
</body>

</html>