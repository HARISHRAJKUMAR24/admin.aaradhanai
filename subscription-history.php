<?php
require_once __DIR__ . '/config/report-admin.php';
$page = 'subscription-history';
$title = 'Subscription History';
arGuard('subscription-history');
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
$shLanguages = ['en' => 'English', 'ta' => 'Tamil', 'hi' => 'Hindi', 'te' => 'Telugu', 'ml' => 'Malayalam', 'kn' => 'Kannada', 'gu' => 'Gujarati', 'ur' => 'Urdu', 'bn' => 'Bengali', 'mr' => 'Marathi', 'pa' => 'Punjabi', 'or' => 'Odia', 'as' => 'Assamese', 'sa' => 'Sanskrit', 'kok' => 'Konkani', 'mai' => 'Maithili', 'ne' => 'Nepali', 'sd' => 'Sindhi', 'doi' => 'Dogri', 'ks' => 'Kashmiri', 'mni' => 'Manipuri', 'brx' => 'Bodo', 'sat' => 'Santali'];
try {
    $shRows = arQuery("SELECT r.id AS report_id,r.customer_id,r.payment_status,r.subscription_status,r.amount_paise,r.language_code,r.created_at,r.paid_at,r.razorpay_order_id,r.razorpay_payment_id,c.name AS account_name,c.mobile,c.email,d.name AS domain_name,CASE WHEN JSON_TYPE(JSON_EXTRACT(r.input_json,'$.name'))='STRING' THEN JSON_UNQUOTE(JSON_EXTRACT(r.input_json,'$.name')) ELSE NULL END AS submitted_name,COALESCE(t.saved_topics,0) AS saved_topics FROM customer_astro_reports r LEFT JOIN customers c ON c.id=r.customer_id LEFT JOIN astro_domains d ON d.id=r.astro_domain_id LEFT JOIN (SELECT report_id,COUNT(*) AS saved_topics FROM customer_astro_report_topics WHERE TRIM(result)<>'' GROUP BY report_id) t ON t.report_id=r.id WHERE r.payment_status IN ('paid','free') ORDER BY r.id DESC", []);
    foreach ($shRows as $shItem) {
        if ($shItem['payment_status'] === 'paid') {
            $shPaid++;
            $shRevenue += (int)$shItem['amount_paise'];
        } else {
            $shFree++;
        }
    }
} catch (Throwable $e) {
    $shError = true;
    error_log('Subscription history: ' . get_class($e));
}
?>
<!doctype html>
<html lang="en">

<head><?php include __DIR__ . '/includes/header.php'; ?><title>Subscription History | AARADHANAI</title>
    <style>
        .cu {
            max-width: 1500px;
            margin: auto;
            color: #292524;
            font-size: 14px
        }

        .cu * {
            box-sizing: border-box
        }

        .cu h1 {
            font-size: 30px;
            font-weight: 750;
            letter-spacing: -.8px
        }

        .cu h2 {
            font-size: 18px;
            font-weight: 700
        }

        .cu-muted {
            color: #78716c;
            font-size: 12px
        }

        .cu-kicker {
            font-size: 11px;
            font-weight: 700;
            letter-spacing: 1.5px;
            color: #a16207
        }

        .cu-head {
            display: flex;
            justify-content: space-between;
            align-items: center;
            gap: 16px;
            flex-wrap: wrap;
            margin-bottom: 24px
        }

        .cu-stats {
            display: grid;
            grid-template-columns: repeat(4, minmax(0, 1fr));
            gap: 14px;
            margin-bottom: 22px
        }

        .cu-stat,
        .cu-panel {
            background: white;
            border: 1px solid #e7e5e4;
            border-radius: 16px;
            box-shadow: 0 3px 12px #29252406
        }

        .cu-stat {
            padding: 20px
        }

        .cu-stat strong {
            display: block;
            font-size: 30px;
            line-height: 1.4;
            font-weight: 750
        }

        .cu-stat span {
            color: #78716c
        }

        .cu-toolbar {
            padding: 20px;
            border-bottom: 1px solid #eee;
            display: flex;
            gap: 12px;
            flex-wrap: wrap;
            align-items: end
        }

        .cu-field {
            display: grid;
            gap: 6px;
            min-width: 130px
        }

        .cu-field label {
            font-size: 12px;
            font-weight: 650;
            color: #57534e
        }

        .cu-field input,
        .cu-field select {
            width: 100%;
            height: 42px;
            border: 1px solid #d6d3d1;
            border-radius: 9px;
            background: white;
            padding: 0 12px;
            color: #292524
        }

        .cu-field input:focus,
        .cu-field select:focus {
            outline: 2px solid #d97706;
            outline-offset: 1px
        }

        .cu-btn {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 7px;
            border: 1px solid #e7e5e4;
            border-radius: 9px;
            padding: 10px 14px;
            background: white;
            font-weight: 650;
            cursor: pointer;
            text-decoration: none;
            white-space: nowrap
        }

        .cu-btn:hover {
            background: #faf5eb
        }

        .cu-btn:disabled {
            opacity: .4;
            cursor: default
        }

        .cu-primary {
            background: #92400e;
            color: white;
            border-color: #92400e
        }

        .cu-primary:hover {
            background: #78350f
        }

        .cu-tablewrap {
            overflow-x: auto
        }

        .cu table {
            width: 100%;
            border-collapse: collapse;
            text-align: left
        }

        .cu th {
            background: #faf9f7;
            color: #78716c;
            font-size: 11px;
            text-transform: uppercase;
            letter-spacing: .6px;
            padding: 14px 18px;
            white-space: nowrap
        }

        .cu td {
            padding: 16px 18px;
            border-top: 1px solid #f0eeeb;
            vertical-align: middle
        }

        .cu tr:hover td {
            background: #fdfbf7
        }

        .cu-person {
            display: flex;
            align-items: center;
            gap: 12px;
            min-width: 175px
        }

        .cu-avatar {
            width: 42px;
            height: 42px;
            flex: none;
            display: grid;
            place-items: center;
            border-radius: 12px;
            background: #f7ead5;
            color: #92400e;
            font-size: 18px;
            font-weight: 700
        }

        .cu-name {
            font-weight: 700;
            overflow-wrap: anywhere
        }

        .cu-contact {
            overflow-wrap: anywhere;
            max-width: 260px
        }

        .cu-pill {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            border-radius: 20px;
            padding: 5px 10px;
            font-size: 12px;
            font-weight: 650;
            background: #f5f5f4;
            color: #57534e
        }

        .cu-active {
            background: #ecfdf3;
            color: #166534
        }

        .cu-foot {
            padding: 16px 20px;
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 12px;
            flex-wrap: wrap
        }

        .cu-empty {
            text-align: center;
            padding: 45px 15px;
            color: #78716c
        }

        .cu [hidden] {
            display: none !important
        }

        @media(max-width:1000px) {
            .cu-stats {
                grid-template-columns: repeat(2, minmax(0, 1fr))
            }
        }

        @media(max-width:640px) {
            .cu h1 {
                font-size: 24px
            }

            .cu-stat {
                padding: 14px
            }

            .cu-stat strong {
                font-size: 24px
            }

            .cu-toolbar {
                padding: 14px
            }

            .cu-field {
                flex: 1 1 130px
            }

            .cu table,
            .cu tbody {
                display: block
            }

            .cu thead {
                display: none
            }

            .cu tr {
                display: grid;
                grid-template-columns: 1fr 1fr;
                gap: 10px;
                padding: 15px;
                border-top: 1px solid #e7e5e4
            }

            .cu td {
                display: block;
                padding: 0;
                border: 0;
                min-width: 0
            }

            .cu td:first-child,
            .cu td:nth-child(2),
            .cu td:last-child {
                grid-column: 1/-1
            }

            .cu td:not(:first-child):not(:last-child):before {
                content: attr(data-label);
                display: block;
                font-size: 11px;
                color: #78716c;
                margin-bottom: 4px
            }

            .cu td:last-child a {
                width: 100%
            }

            .cu-contact {
                max-width: none
            }
        }

        .cu-paid {
            background: #ecfdf3;
            color: #166534
        }

        .cu-free {
            background: #eff6ff;
            color: #1d4ed8
        }

        .cu-ref {
            font-size: 11px;
            overflow-wrap: anywhere;
            max-width: 190px
        }

        .cu td {
            overflow-wrap: anywhere
        }

        .cu-field input[type=date] {
            min-width: 140px
        }
    </style>
</head>

<body class="h-screen overflow-hidden flex bg-[#f6f4f0] text-[#1f242d]">
    <div id="sidebarOverlay" class="fixed inset-0 bg-black/50 z-30 hidden lg:hidden"></div>
    <?php include __DIR__ . '/includes/sidebar.php'; ?>
    <div class="flex-1 h-screen flex flex-col min-w-0 overflow-hidden">
        <?php include __DIR__ . '/includes/topbar.php'; ?>
        <main class="flex-1 overflow-y-auto p-4 sm:p-7">
            <section class="cu">
                <header class="cu-head">
                    <div>
                        <div class="cu-kicker">AARADHANAI / REPORT MANAGEMENT</div>
                        <h1>Subscription History</h1>
                        <p class="cu-muted">Review paid and free report access and payment records.</p>
                    </div><a class="cu-btn" href="<?= shH(adminUrl('subscription-history')) ?>">Refresh</a>
                </header>
                <div class="cu-stats"><?php foreach (['Total subscriptions' => number_format(count($shRows)), 'Paid reports' => number_format($shPaid), 'Free reports' => number_format($shFree), 'Recorded paid amount' => shMoney($shRevenue)] as $shLabel => $shValue): ?><div class="cu-stat"><span><?= shH($shLabel) ?></span><strong><?= $shError ? '—' : shH($shValue) ?></strong></div><?php endforeach; ?></div>
                <div class="cu-panel">
                    <div class="cu-toolbar">
                        <div class="cu-field" style="flex:2 1 240px"><label for="shSearch">Search subscriptions</label><input id="shSearch" type="search" placeholder="Name, report ID, mobile or payment ID"></div>
                        <div class="cu-field"><label for="shStatus">Payment type</label><select id="shStatus">
                                <option value="">All types</option>
                                <option value="paid">Paid</option>
                                <option value="free">Free</option>
                            </select></div>
                        <div class="cu-field"><label for="shFrom">From date</label><input type="date" id="shFrom"></div>
                        <div class="cu-field"><label for="shTo">To date</label><input type="date" id="shTo"></div><button class="cu-btn" id="shReset" type="button">Reset filters</button>
                    </div>
                    <?php if ($shError): ?><p class="cu-empty" role="alert">Unable to load subscriptions. Check the server error log.</p><?php else: ?>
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
                                    <?php foreach ($shRows as $shItem): $shName = trim((string)$shItem['account_name']);
                                                                                                                                            $shFallback = $shName === '' && trim((string)$shItem['submitted_name']) !== '';
                                                                                                                                            if ($shFallback) $shName = trim($shItem['submitted_name']);
                                                                                                                                            if ($shName === '') $shName = 'Customer #' . $shItem['customer_id'];
                                                                                                                                            $shWhen = $shItem['paid_at'] ?: $shItem['created_at'];
                                                                                                                                            $shLang = $shLanguages[$shItem['language_code']] ?? $shItem['language_code']; ?>
                                        <tr data-subscription data-status="<?= shH($shItem['payment_status']) ?>" data-date="<?= shH(substr((string)$shWhen, 0, 10)) ?>" data-search="<?= shH(implode(' ', [$shName, $shItem['submitted_name'], $shItem['customer_id'], $shItem['report_id'], $shItem['mobile'], $shItem['email'], $shItem['domain_name'], $shItem['razorpay_payment_id'], $shItem['razorpay_order_id'], $shLang])) ?>">
                                            <td>
                                                <div class="cu-person">
                                                    <div class="cu-avatar"><?= shH(mb_strtoupper(mb_substr($shName, 0, 1))) ?></div>
                                                    <div><a class="cu-name" href="<?= shH(adminUrl('customerview') . '?id=' . (int)$shItem['customer_id']) ?>"><?= shH($shName) ?></a>
                                                        <div class="cu-muted">#<?= shH($shItem['customer_id']) ?><?= $shFallback ? ' · Submitted name' : '' ?></div>
                                                        <div class="cu-muted"><?= shH($shItem['mobile'] ?: ($shItem['email'] ?: 'No contact')) ?></div>
                                                    </div>
                                                </div>
                                            </td>
                                            <td data-label="Report / Domain"><strong>#<?= shH($shItem['report_id']) ?> · <?= shH($shItem['domain_name'] ?? 'Unavailable domain') ?></strong>
                                                <div class="cu-muted"><?= shH($shLang) ?> · <?= (int)$shItem['saved_topics'] ?> saved topics</div>
                                            </td>
                                            <td data-label="Payment"><span class="cu-pill cu-<?= shH($shItem['payment_status']) ?>"><?= shH(ucfirst($shItem['payment_status'])) ?></span>
                                                <div class="cu-muted"><?= (int)$shItem['subscription_status'] === 1 ? 'Unlocked' : 'Locked' ?></div>
                                            </td>
                                            <td data-label="Amount"><strong><?= shH(shMoney($shItem['amount_paise'])) ?></strong></td>
                                            <td data-label="Payment reference" class="cu-ref"><?= shH($shItem['razorpay_payment_id'] ?: '—') ?><div class="cu-muted"><?= shH($shItem['razorpay_order_id'] ?? '') ?></div>
                                            </td>
                                            <td data-label="Subscription date"><?= shH(shDate($shWhen)) ?></td>
                                            <td><a class="cu-btn cu-primary" href="<?= shH(adminUrl('data-view') . '?id=' . (int)$shItem['report_id']) ?>">View report →</a></td>
                                        </tr><?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                        <div id="shEmpty" class="cu-empty" hidden>No subscriptions match your filters.</div>
                        <div class="cu-foot"><span id="shCount" class="cu-muted" aria-live="polite"></span>
                            <div style="display:flex;gap:8px;align-items:center"><button class="cu-btn" id="shPrev" type="button">Previous</button><span id="shPage" class="cu-muted"></span><button class="cu-btn" id="shNext" type="button">Next</button></div>
                        </div><?php endif; ?>
                </div>
                <p class="cu-muted" style="margin-top:12px">Pending payments are available in Report Data. Amounts reflect local payment records, not live Razorpay settlement or refund balances.</p>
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
                    return (!q || d.search.toLocaleLowerCase().includes(q)) && (!s || d.status === s) && (!f || (d.date && d.date >= f)) && (!t || (d.date && d.date <= t));
                });
                const pages = Math.max(1, Math.ceil(matches.length / size));
                page = Math.max(1, Math.min(page, pages));
                rows.forEach(r => r.hidden = true);
                matches.slice((page - 1) * size, page * size).forEach(r => r.hidden = false);
                $('shEmpty').hidden = matches.length > 0;
                $('shCount').textContent = matches.length ? `Showing ${(page-1)*size+1}–${Math.min(page*size,matches.length)} of ${matches.length} subscriptions` : '0 subscriptions';
                $('shPage').textContent = `${page} / ${pages}`;
                $('shPrev').disabled = page === 1;
                $('shNext').disabled = page === pages;
            }
            ids.forEach(id => $(id).addEventListener(id === 'shSearch' ? 'input' : 'change', () => {
                page = 1;
                render()
            }));
            $('shReset').onclick = () => {
                ids.forEach(id => $(id).value = '');
                page = 1;
                render()
            };
            $('shPrev').onclick = () => {
                page--;
                render()
            };
            $('shNext').onclick = () => {
                page++;
                render()
            };
            render();
        })();
    </script>
</body>

</html>