<?php
require_once __DIR__ . '/config/autoload.php';
requireAdminLogin();

if (!isSuperAdmin() && !canAccessPage('subscription-history')) {
    http_response_code(403);
    exit('Access Denied.');
}

$page = 'subscription-history';
$title = 'Subscription History';
header('Cache-Control: no-store');

function shH($v): string
{
    return htmlspecialchars((string)$v, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function shDate($v): string
{
    $t = $v ? strtotime($v) : false;
    return $t === false ? 'Not available' : date('d M Y, h:i A', $t);
}

function shMoney($v): string
{
    return '₹' . number_format((int)$v / 100, 2);
}

$shRows = [];
$shError = false;
$shPaid = 0;
$shFree = 0;
$shRevenue = 0;
$shLanguages = [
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
        "SELECT r.id AS report_id,r.customer_id,r.payment_status,r.subscription_status,
        r.amount_paise,r.language_code,r.created_at,r.paid_at,
        r.razorpay_order_id,r.razorpay_payment_id,
        c.name AS account_name,c.mobile,c.email,
        d.name AS domain_name,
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
        WHERE r.payment_status IN ('paid','free')
        ORDER BY r.id DESC"
    );
    $shRows = $stmt->fetchAll(PDO::FETCH_ASSOC);

    foreach ($shRows as $shItem) {
        if (($shItem['payment_status'] ?? '') === 'paid') {
            $shPaid++;
            $shRevenue += (int)($shItem['amount_paise'] ?? 0);
        } else {
            $shFree++;
        }
    }
} catch (Throwable $e) {
    $shError = true;
    error_log('Subscription history failed: ' . get_class($e));
}
?>
<!doctype html>
<html lang="en">

<head>
    <?php include __DIR__ . '/includes/header.php'; ?>
    <title><?= getPageTitle('Subscription History') ?></title>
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
            height: 32px;
            padding: 0 11px;
            font-size: 12px;
        }

        .cu-primary {
            background: #92400e;
            color: #fff;
            border-color: #92400e;
        }

        .cu-primary:hover {
            background: #78350f;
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
            overflow-wrap: anywhere;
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

        .cu-paid {
            background: #ecfdf3;
            color: #166534;
        }

        .cu-free {
            background: #eff6ff;
            color: #1d4ed8;
        }

        .cu-ref {
            font-size: 11.5px;
            overflow-wrap: anywhere;
            max-width: 195px;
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

            .cu td:last-child a {
                width: 100%;
            }

            .cu-ref {
                max-width: none;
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
                        <h1>Subscription History</h1>
                    </div>
                    <a class="cu-btn cu-btn-sm" href="<?= shH(adminUrl('subscription-history')) ?>">Refresh</a>
                </header>

                <div class="cu-stats">
                    <?php
                    $shStats = [
                        'Total subscriptions' => number_format(count($shRows)),
                        'Paid reports' => number_format($shPaid),
                        'Free reports' => number_format($shFree),
                        'Recorded paid amount' => shMoney($shRevenue),
                    ];
                    foreach ($shStats as $shLabel => $shValue):
                    ?>
                        <div class="cu-stat">
                            <span><?= shH($shLabel) ?></span>
                            <strong><?= $shError ? '—' : shH($shValue) ?></strong>
                        </div>
                    <?php endforeach; ?>
                </div>

                <div class="cu-panel">
                    <div class="cu-toolbar">
                        <div class="cu-field" style="flex:2 1 220px">
                            <label for="shSearch">Search subscriptions</label>
                            <input id="shSearch" type="search" placeholder="Name, report ID, mobile or payment ID" autocomplete="off">
                        </div>
                        <div class="cu-field">
                            <label for="shStatus">Payment type</label>
                            <select id="shStatus">
                                <option value="">All types</option>
                                <option value="paid">Paid</option>
                                <option value="free">Free</option>
                            </select>
                        </div>
                        <div class="cu-field">
                            <label for="shFrom">From date</label>
                            <input type="date" id="shFrom">
                        </div>
                        <div class="cu-field">
                            <label for="shTo">To date</label>
                            <input type="date" id="shTo">
                        </div>
                        <button class="cu-btn cu-btn-sm" id="shReset" type="button">Reset filters</button>
                    </div>

                    <?php if ($shError): ?>
                        <p class="cu-empty" role="alert">Unable to load subscriptions. Please check the server error log.</p>
                    <?php else: ?>
                        <div class="cu-tablewrap">
                            <table>
                                <thead>
                                    <tr>
                                        <th>Customer</th>
                                        <th>Report / Domain</th>
                                        <th>Payment</th>
                                        <th>Amount</th>
                                        <th>Payment reference</th>
                                        <th>Subscription date</th>
                                        <th>Action</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($shRows as $shItem):
                                        $shName = trim((string)($shItem['account_name'] ?? ''));
                                        $shFallback = $shName === '' && trim((string)($shItem['submitted_name'] ?? '')) !== '';
                                        if ($shFallback) {
                                            $shName = trim((string)$shItem['submitted_name']);
                                        }
                                        if ($shName === '') {
                                            $shName = 'Customer #' . (int)($shItem['customer_id'] ?? 0);
                                        }
                                        $shWhen = ($shItem['paid_at'] ?? '') ?: ($shItem['created_at'] ?? '');
                                        $shLang = $shLanguages[$shItem['language_code']] ?? (string)($shItem['language_code'] ?? '');
                                        $shDomain = trim((string)($shItem['domain_name'] ?? '')) ?: 'Unavailable domain';
                                        $shPayStatus = (string)($shItem['payment_status'] ?? 'free');
                                        $shContact = trim((string)($shItem['mobile'] ?? '')) ?: (trim((string)($shItem['email'] ?? '')) ?: 'No contact');
                                    ?>
                                        <tr data-subscription
                                            data-status="<?= shH($shPayStatus) ?>"
                                            data-date="<?= shH(substr((string)$shWhen, 0, 10)) ?>"
                                            data-search="<?= shH(implode(' ', [
                                                                $shName,
                                                                $shItem['submitted_name'] ?? '',
                                                                $shItem['customer_id'] ?? '',
                                                                $shItem['report_id'] ?? '',
                                                                $shItem['mobile'] ?? '',
                                                                $shItem['email'] ?? '',
                                                                $shDomain,
                                                                $shItem['razorpay_payment_id'] ?? '',
                                                                $shItem['razorpay_order_id'] ?? '',
                                                                $shLang,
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
                                                        <a class="cu-name" href="<?= shH(adminUrl('customerview') . '?id=' . (int)$shItem['customer_id']) ?>"><?= shH($shName) ?></a>
                                                        <div class="cu-muted">#<?= (int)$shItem['customer_id'] ?><?= $shFallback ? ' · Submitted name' : '' ?></div>
                                                        <div class="cu-muted"><?= shH($shContact) ?></div>
                                                    </div>
                                                </div>
                                            </td>
                                            <td data-label="Report / Domain">
                                                <strong>#<?= (int)$shItem['report_id'] ?> · <?= shH($shDomain) ?></strong>
                                                <div class="cu-muted"><?= shH($shLang) ?> · <?= (int)($shItem['saved_topics'] ?? 0) ?> saved topics</div>
                                            </td>
                                            <td data-label="Payment">
                                                <span class="cu-pill cu-<?= shH($shPayStatus) ?>"><?= shH(ucfirst($shPayStatus)) ?></span>
                                                <div class="cu-muted"><?= (int)($shItem['subscription_status'] ?? 0) === 1 ? 'Unlocked' : 'Locked' ?></div>
                                            </td>
                                            <td data-label="Amount"><strong><?= shH(shMoney($shItem['amount_paise'] ?? 0)) ?></strong></td>
                                            <td data-label="Payment reference" class="cu-ref">
                                                <?= shH(($shItem['razorpay_payment_id'] ?? '') ?: '—') ?>
                                                <?php if (!empty($shItem['razorpay_order_id'])): ?>
                                                    <div class="cu-muted"><?= shH($shItem['razorpay_order_id']) ?></div>
                                                <?php endif; ?>
                                            </td>
                                            <td data-label="Subscription date"><?= shH(shDate($shWhen)) ?></td>
                                            <td>
                                                <a class="cu-btn cu-btn-sm cu-primary" href="<?= shH(adminUrl('data-view') . '?id=' . (int)$shItem['report_id']) ?>">View report</a>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                        <div id="shEmpty" class="cu-empty" hidden>No subscriptions match your filters.</div>
                        <div class="cu-foot">
                            <span id="shCount" class="cu-muted" aria-live="polite"></span>
                            <div style="display:flex;gap:6px;align-items:center">
                                <button class="cu-btn cu-btn-sm" id="shPrev" type="button">Previous</button>
                                <span id="shPage" class="cu-muted"></span>
                                <button class="cu-btn cu-btn-sm" id="shNext" type="button">Next</button>
                            </div>
                        </div>
                    <?php endif; ?>
                </div>

                <p class="cu-muted cu-note">
                    Pending payments are available in Report Data. Amounts reflect local payment records, not live Razorpay settlement or refund balances.
                </p>
            </section>
        </main>
    </div>

    <script>
        (() => {
            const $ = id => document.getElementById(id),
                rows = [...document.querySelectorAll('[data-subscription]')];
            if (!$('shCount')) return;

            let page = 1;
            const size = 15,
                ids = ['shSearch', 'shStatus', 'shFrom', 'shTo'];

            function render() {
                const q = $('shSearch').value.trim().toLocaleLowerCase(),
                    s = $('shStatus').value,
                    f = $('shFrom').value,
                    t = $('shTo').value;

                const matches = rows.filter(r => {
                    const d = r.dataset;
                    return (!q || d.search.toLocaleLowerCase().includes(q)) &&
                        (!s || d.status === s) &&
                        (!f || (d.date && d.date >= f)) &&
                        (!t || (d.date && d.date <= t));
                });

                const pages = Math.max(1, Math.ceil(matches.length / size));
                page = Math.max(1, Math.min(page, pages));

                rows.forEach(r => r.hidden = true);
                matches.slice((page - 1) * size, page * size).forEach(r => r.hidden = false);

                $('shEmpty').hidden = matches.length > 0;
                $('shCount').textContent = matches.length ?
                    `Showing ${(page - 1) * size + 1}–${Math.min(page * size, matches.length)} of ${matches.length} subscriptions` :
                    '0 subscriptions';
                $('shPage').textContent = `${page} / ${pages}`;
                $('shPrev').disabled = page === 1;
                $('shNext').disabled = page === pages;
            }

            ids.forEach(id => $(id).addEventListener(id === 'shSearch' ? 'input' : 'change', () => {
                page = 1;
                render();
            }));

            $('shReset').onclick = () => {
                ids.forEach(id => $(id).value = '');
                page = 1;
                render();
            };

            $('shPrev').onclick = () => {
                page--;
                render();
            };

            $('shNext').onclick = () => {
                page++;
                render();
            };

            render();
        })();
    </script>
</body>

</html>