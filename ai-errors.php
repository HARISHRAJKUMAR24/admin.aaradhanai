<?php
require_once __DIR__ . '/config/report-admin.php';
$page = 'ai-errors';
$title = 'AI Errors & Missed Reports';
arGuard('ai-errors');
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
$rdRows = [];
$rdError = false;
$rdPaid = 0;
$rdFree = 0;
$rdRevenue = 0;
$rdPending = 0;
$rdGenerated = 0;
$rdLanguages = ['en' => 'English', 'ta' => 'Tamil', 'hi' => 'Hindi', 'te' => 'Telugu', 'ml' => 'Malayalam', 'kn' => 'Kannada', 'gu' => 'Gujarati', 'ur' => 'Urdu', 'bn' => 'Bengali', 'mr' => 'Marathi', 'pa' => 'Punjabi', 'or' => 'Odia', 'as' => 'Assamese', 'sa' => 'Sanskrit', 'kok' => 'Konkani', 'mai' => 'Maithili', 'ne' => 'Nepali', 'sd' => 'Sindhi', 'doi' => 'Dogri', 'ks' => 'Kashmiri', 'mni' => 'Manipuri', 'brx' => 'Bodo', 'sat' => 'Santali'];
try {
    $rdRows = arQuery("SELECT r.id AS report_id,r.id,r.ai_retry_after,r.customer_id,r.payment_status,r.subscription_status,r.amount_paise,r.language_code,r.created_at,r.paid_at,r.ai_error_status,d.topics_config,r.razorpay_order_id,r.razorpay_payment_id,c.name AS account_name,c.mobile,c.email,d.name AS domain_name,CASE WHEN JSON_TYPE(JSON_EXTRACT(r.input_json,'$.name'))='STRING' THEN JSON_UNQUOTE(JSON_EXTRACT(r.input_json,'$.name')) ELSE NULL END AS submitted_name,COALESCE(t.saved_topics,0) AS saved_topics FROM customer_astro_reports r LEFT JOIN customers c ON c.id=r.customer_id LEFT JOIN astro_domains d ON d.id=r.astro_domain_id LEFT JOIN (SELECT report_id,COUNT(*) AS saved_topics FROM customer_astro_report_topics WHERE TRIM(result)<>'' GROUP BY report_id) t ON t.report_id=r.id WHERE (r.ai_error_status=1 OR (r.ai_job_context IS NOT NULL AND r.created_at < UTC_TIMESTAMP()-INTERVAL 30 MINUTE)) ORDER BY r.id DESC", []);
    $rdRows = array_values(array_filter(array_map(function ($row) {
        $row['missing_topics'] = count(arMissing($row));
        $row['expected_topics'] = count(arTopics($row));
        return $row;
    }, $rdRows), fn($row) => $row['missing_topics'] > 0));
    foreach ($rdRows as $rdItem) {
        if ($rdItem['payment_status'] === 'paid') {
            $rdPaid++;
            $rdRevenue += (int)$rdItem['amount_paise'];
        } elseif ($rdItem['payment_status'] === 'free') {
            $rdFree++;
        } else {
            $rdPending++;
        }
        if ((int)$rdItem['saved_topics'] > 0) $rdGenerated++;
    }
} catch (Throwable $e) {
    $rdError = true;
    error_log('AI errors: ' . get_class($e));
}
?>
<!doctype html>
<html lang="en">

<head><?php include __DIR__ . '/includes/header.php'; ?><title>AI Errors &amp; Missed Reports | AARADHANAI</title>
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

        .cu-pending {
            background: #fff7ed;
            color: #9a3412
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
                        <h1>AI Errors &amp; Missed Reports</h1>
                        <p class="cu-muted">Review failed or interrupted predictions and recover missing topics.</p>
                    </div><a class="cu-btn" href="<?= rdH(adminUrl('ai-errors')) ?>">Refresh</a>
                </header>
                <div class="cu-stats"><?php foreach (['Reports needing review' => number_format(count($rdRows)), 'Missing topics' => number_format(array_sum(array_column($rdRows, 'missing_topics'))), 'Paid reports' => number_format($rdPaid), 'Pending payments' => number_format($rdPending)] as $rdLabel => $rdValue): ?><div class="cu-stat"><span><?= rdH($rdLabel) ?></span><strong><?= $rdError ? '—' : rdH($rdValue) ?></strong></div><?php endforeach; ?></div>
                <div class="cu-panel">
                    <div class="cu-toolbar">
                        <div class="cu-field" style="flex:2 1 240px"><label for="rdSearch">Search reports</label><input id="rdSearch" type="search" placeholder="Name, report ID, mobile or payment ID"></div>
                        <div class="cu-field"><label for="rdStatus">Payment type</label><select id="rdStatus">
                                <option value="">All payments</option>
                                <option value="paid">Paid</option>
                                <option value="free">Free</option>
                                <option value="pending">Pending</option>
                            </select></div>
                        <div class="cu-field"><label for="rdGeneration">Prediction status</label><select id="rdGeneration">
                                <option value="">All reports</option>
                                <option value="saved">Partially saved</option>
                                <option value="empty">No predictions</option>
                                <option value="error">Flagged AI error</option>
                            </select></div>
                        <div class="cu-field"><label for="rdFrom">From date</label><input type="date" id="rdFrom"></div>
                        <div class="cu-field"><label for="rdTo">To date</label><input type="date" id="rdTo"></div><button class="cu-btn" id="rdReset" type="button">Reset filters</button>
                    </div>
                    <?php if ($rdError): ?><p class="cu-empty" role="alert">Unable to load reports. Check the server error log.</p><?php else: ?>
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
                                    <?php foreach ($rdRows as $rdItem): $rdName = trim((string)$rdItem['account_name']);
                                                                                                                                        $rdFallback = $rdName === '' && trim((string)$rdItem['submitted_name']) !== '';
                                                                                                                                        if ($rdFallback) $rdName = trim($rdItem['submitted_name']);
                                                                                                                                        if ($rdName === '') $rdName = 'Customer #' . $rdItem['customer_id'];
                                                                                                                                        $rdWhen = $rdItem['created_at'];
                                                                                                                                        $rdLang = $rdLanguages[$rdItem['language_code']] ?? $rdItem['language_code']; ?>
                                        <tr data-subscription data-generation="<?= (int)$rdItem['saved_topics'] > 0 ? 'saved' : 'empty' ?>" data-error="<?= (int)$rdItem['ai_error_status'] ?>" data-status="<?= rdH($rdItem['payment_status']) ?>" data-date="<?= rdH(substr((string)$rdWhen, 0, 10)) ?>" data-search="<?= rdH(implode(' ', [$rdName, $rdItem['submitted_name'], $rdItem['customer_id'], $rdItem['report_id'], $rdItem['mobile'], $rdItem['email'], $rdItem['domain_name'], $rdItem['razorpay_payment_id'], $rdItem['razorpay_order_id'], $rdLang])) ?>">
                                            <td>
                                                <div class="cu-person">
                                                    <div class="cu-avatar"><?= rdH(mb_strtoupper(mb_substr($rdName, 0, 1))) ?></div>
                                                    <div><a class="cu-name" href="<?= rdH(adminUrl('customerview') . '?id=' . (int)$rdItem['customer_id']) ?>"><?= rdH($rdName) ?></a>
                                                        <div class="cu-muted">#<?= rdH($rdItem['customer_id']) ?><?= $rdFallback ? ' · Submitted name' : '' ?></div>
                                                        <div class="cu-muted"><?= rdH($rdItem['mobile'] ?: ($rdItem['email'] ?: 'No contact')) ?></div>
                                                    </div>
                                                </div>
                                            </td>
                                            <td data-label="Report / Domain"><strong>#<?= rdH($rdItem['report_id']) ?> · <?= rdH($rdItem['domain_name'] ?? 'Unavailable domain') ?></strong>
                                                <div class="cu-muted"><?= rdH($rdLang) ?> · <?= (int)$rdItem['saved_topics'] ?> saved topics</div>
                                            </td>
                                            <td data-label="Payment"><span class="cu-pill cu-<?= rdH($rdItem['payment_status']) ?>"><?= rdH(ucfirst($rdItem['payment_status'])) ?></span>
                                                <div class="cu-muted"><?= (int)$rdItem['subscription_status'] === 1 ? 'Unlocked' : 'Locked' ?></div>
                                            </td>
                                            <td data-label="Amount"><strong><?= rdH(rdMoney($rdItem['amount_paise'])) ?></strong></td>
                                            <td data-label="Prediction status"><strong style="color:#991b1b"><?= (int)$rdItem['missing_topics'] ?> missing / <?= (int)$rdItem['expected_topics'] ?> expected</strong>
                                                <div class="cu-muted"><?= (int)$rdItem['ai_error_status'] === 1 ? 'Flagged AI error' : 'Possible interrupted job' ?></div>
                                                <div class="cu-muted">Retry: <?= rdH(rdDate($rdItem['ai_retry_after'])) ?></div>
                                            </td>
                                            <td data-label="Created date"><?= rdH(rdDate($rdWhen)) ?></td>
                                            <td><a class="cu-btn cu-primary" href="<?= rdH(adminUrl('data-view') . '?id=' . (int)$rdItem['report_id']) ?>">View report</a> <a class="cu-btn" href="<?= rdH(adminUrl('ai-rework') . '?id=' . (int)$rdItem['report_id']) ?>">Rework →</a></td>
                                        </tr><?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                        <div id="rdEmpty" class="cu-empty" hidden>No unresolved AI errors or missed reports match your filters.</div>
                        <div class="cu-foot"><span id="rdCount" class="cu-muted" aria-live="polite"></span>
                            <div style="display:flex;gap:8px;align-items:center"><button class="cu-btn" id="rdPrev" type="button">Previous</button><span id="rdPage" class="cu-muted"></span><button class="cu-btn" id="rdNext" type="button">Next</button></div>
                        </div><?php endif; ?>
                </div>
                <p class="cu-muted" style="margin-top:12px">Only flagged errors or possible interrupted jobs older than 30 minutes with missing topics are listed. Payment status does not exclude reports. Rework uses the existing recovery workflow.</p>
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
                    return (!q || d.search.toLocaleLowerCase().includes(q)) && (!s || d.status === s) && (!g || (g === 'error' ? d.error === '1' : d.generation === g)) && (!f || (d.date && d.date >= f)) && (!t || (d.date && d.date <= t));
                });
                const pages = Math.max(1, Math.ceil(matches.length / size));
                page = Math.max(1, Math.min(page, pages));
                rows.forEach(r => r.hidden = true);
                matches.slice((page - 1) * size, page * size).forEach(r => r.hidden = false);
                $('rdEmpty').hidden = matches.length > 0;
                $('rdCount').textContent = matches.length ? `Showing ${(page-1)*size+1}–${Math.min(page*size,matches.length)} of ${matches.length} reports` : '0 reports';
                $('rdPage').textContent = `${page} / ${pages}`;
                $('rdPrev').disabled = page === 1;
                $('rdNext').disabled = page === pages;
            }
            ids.forEach(id => $(id).addEventListener(id === 'rdSearch' ? 'input' : 'change', () => {
                page = 1;
                render()
            }));
            $('rdReset').onclick = () => {
                ids.forEach(id => $(id).value = '');
                page = 1;
                render()
            };
            $('rdPrev').onclick = () => {
                page--;
                render()
            };
            $('rdNext').onclick = () => {
                page++;
                render()
            };
            render();
        })();
    </script>
</body>

</html>