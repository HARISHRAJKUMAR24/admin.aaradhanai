<?php
require_once __DIR__ . '/config/report-admin.php';
$page = 'customerview';
$title = 'Customer Details';
arGuard('customerview');
header('Cache-Control: no-store');
function cvH($v): string
{
    return htmlspecialchars((string)$v, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}
$cvId = filter_var($_GET['id'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
$cvCustomer = null;
$cvRows = [];
$cvError = false;
try {
    if ($cvId) {
        $cvCustomer = arQuery('SELECT id,name,mobile,email,status,created_at,last_login FROM customers WHERE id=?', [$cvId])[0] ?? null;
        if ($cvCustomer) $cvRows = arQuery("SELECT r.id,r.input_json,r.payment_status,r.amount_paise,r.language_code,r.created_at,d.name domain,(SELECT COUNT(*) FROM customer_astro_report_topics t WHERE t.report_id=r.id AND TRIM(t.result)<>'') saved_topics FROM customer_astro_reports r LEFT JOIN astro_domains d ON d.id=r.astro_domain_id WHERE r.customer_id=? ORDER BY r.id DESC", [$cvId]);
    }
} catch (Throwable $e) {
    error_log('Customer view: ' . get_class($e));
    $cvError = true;
}
if ($cvError) http_response_code(500);
elseif (!$cvCustomer) http_response_code(404);
$cvSubmitted = '';
foreach ($cvRows as $cvRow) {
    $v = json_decode($cvRow['input_json'], true);
    if (is_string($v['name'] ?? null) && trim($v['name']) !== '') {
        $cvSubmitted = trim($v['name']);
        break;
    }
}
$cvAccount = trim((string)($cvCustomer['name'] ?? ''));
$cvName = $cvAccount !== '' ? $cvAccount : ($cvSubmitted !== '' ? $cvSubmitted : 'Customer #' . $cvId);
$cvPaid = array_filter($cvRows, static fn($r) => $r['payment_status'] === 'paid');
$cvDate = static function ($v) {
    $t = $v ? strtotime($v) : false;
    return $t === false ? 'Not available' : date('d M Y, h:i A', $t);
};
$cvLang = ['ta' => 'Tamil', 'en' => 'English', 'gu' => 'Gujarati', 'hi' => 'Hindi', 'te' => 'Telugu', 'ml' => 'Malayalam', 'ur' => 'Urdu', 'kn' => 'Kannada', 'bn' => 'Bengali', 'mr' => 'Marathi', 'pa' => 'Punjabi', 'or' => 'Odia', 'as' => 'Assamese', 'sa' => 'Sanskrit'];
?>
<!doctype html>
<html lang="en">

<head><?php include __DIR__ . '/includes/header.php'; ?><title>Customer Details | AARADHANAI</title>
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

        .cp-card {
            background: white;
            border: 1px solid #e7e2da;
            border-radius: 16px;
            padding: 24px;
            min-width: 0
        }

        .cp-head {
            display: flex;
            align-items: center;
            gap: 16px;
            flex-wrap: wrap
        }

        .cp-avatar {
            width: 60px;
            height: 60px;
            display: grid;
            place-items: center;
            background: #f5e8d3;
            color: #92400e;
            border-radius: 16px;
            font-size: 25px;
            font-weight: 700
        }

        .cp-name {
            font-size: 24px;
            font-weight: 700;
            overflow-wrap: anywhere
        }

        .cp-muted {
            color: #78716c;
            font-size: 13px
        }

        .cp-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(min(100%, 220px), 1fr));
            gap: 14px;
            margin-top: 20px
        }

        .cp-field {
            padding: 15px;
            background: #faf9f6;
            border: 1px solid #eee9e1;
            border-radius: 12px;
            overflow-wrap: anywhere
        }

        .cp-field strong {
            display: block;
            margin-top: 6px;
            font-size: 15px
        }

        .cp-status {
            display: inline-block;
            padding: 5px 10px;
            border-radius: 7px;
            font-size: 12px;
            font-weight: 600;
            background: #fef3c7;
            color: #92400e
        }

        .cp-status.good {
            background: #dcfce7;
            color: #166534
        }

        .cp-status.off {
            background: #fee2e2;
            color: #991b1b
        }

        .cp-table {
            width: 100%;
            border-collapse: collapse;
            text-align: left;
            font-size: 14px
        }

        .cp-table th,
        .cp-table td {
            padding: 14px 12px;
            border-bottom: 1px solid #eee9e1;
            vertical-align: middle
        }

        .cp-table th {
            color: #78716c;
            font-size: 12px;
            background: #faf9f6
        }

        .cp-link {
            color: #92400e;
            font-weight: 600
        }

        .cp-scroll {
            overflow-x: auto
        }

        .cp-title {
            font-size: 18px;
            font-weight: 700;
            margin-bottom: 14px
        }

        @media(max-width:600px) {
            .cp-card {
                padding: 16px
            }

            .cp-name {
                font-size: 20px
            }
        }

        .cp-card {
            margin-bottom: 18px
        }

        .cu td:first-child {
            grid-column: 1/-1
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
                        <div class="cu-kicker">AARADHANAI / CUSTOMER MANAGEMENT</div>
                        <h1>Customer Details</h1>
                        <p class="cu-muted">Account information and saved report history.</p>
                    </div><a class="cu-btn" href="<?= cvH(adminUrl('customers')) ?>">← Back to customers</a>
                </header>
                <?php if ($cvError || !$cvCustomer): ?><div class="cp-card" role="alert"><?= $cvError ? 'Unable to load customer. Check the server log.' : 'Customer not found.' ?></div><?php else: ?>
                    <section class="cp-card">
                        <div class="cp-head">
                            <div class="cp-avatar"><?= cvH(mb_strtoupper(mb_substr($cvName, 0, 1))) ?></div>
                            <div style="flex:1;min-width:0">
                                <h2 class="cp-name"><?= cvH($cvName) ?></h2>
                                <p class="cp-muted">Customer #<?= cvH($cvId) ?><?= $cvAccount === '' && $cvSubmitted !== '' ? ' · Name from latest report' : '' ?></p>
                            </div><span class="cp-status <?= (int)$cvCustomer['status'] === 1 ? 'good' : 'off' ?>"><?= (int)$cvCustomer['status'] === 1 ? 'Active' : 'Inactive' ?></span>
                        </div>
                        <div class="cp-grid">
                            <?php foreach (['Account name' => $cvAccount ?: 'Not provided', 'Submitted name' => $cvSubmitted ?: 'Not provided', 'Mobile number' => $cvCustomer['mobile'] ?: 'Not provided', 'Email address' => $cvCustomer['email'] ?: 'Not provided', 'Registered on' => $cvDate($cvCustomer['created_at']), 'Last login' => $cvDate($cvCustomer['last_login'])] as $cvLabel => $cvValue): ?><div class="cp-field"><span class="cp-muted"><?= cvH($cvLabel) ?></span><strong><?= cvH($cvValue) ?></strong></div><?php endforeach; ?></div>
                    </section>
                    <div class="cu-stats"><?php foreach (['Total reports' => count($cvRows), 'Paid reports' => count($cvPaid), 'Pending reports' => count(array_filter($cvRows, fn($r) => $r['payment_status'] === 'pending')), 'Recorded paid amount' => arMoney(array_sum(array_column($cvPaid, 'amount_paise')))] as $cvLabel => $cvValue): ?><div class="cu-stat"><span><?= cvH($cvLabel) ?></span><strong><?= cvH($cvValue) ?></strong></div><?php endforeach; ?></div>
                    <section class="cu-panel">
                        <div class="cu-toolbar">
                            <div style="flex:1 1 100%">
                                <h2>Report history</h2>
                                <p class="cu-muted">All saved reports, regardless of payment.</p>
                            </div>
                            <div class="cu-field" style="flex:1"><label for="cvSearch">Search reports</label><input id="cvSearch" placeholder="Report ID or service"></div>
                            <div class="cu-field"><label for="cvPayment">Payment status</label><select id="cvPayment">
                                    <option value="">All payments</option>
                                    <option value="paid">Paid</option>
                                    <option value="pending">Pending</option>
                                    <option value="free">Free</option>
                                </select></div><button class="cu-btn" id="cvReset" type="button">Reset filters</button>
                        </div>
                        <div class="cu-tablewrap">
                            <table>
                                <thead>
                                    <tr>
                                        <th>Report</th>
                                        <th>Service</th>
                                        <th>Language</th>
                                        <th>Payment</th>
                                        <th>Amount</th>
                                        <th>Saved topics</th>
                                        <th>Created</th>
                                        <th>Action</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($cvRows as $cvItem): ?><tr data-cv-row data-payment="<?= cvH($cvItem['payment_status']) ?>" data-search="<?= cvH($cvItem['id'] . ' ' . $cvItem['domain'] . ' ' . ($cvLang[$cvItem['language_code']] ?? $cvItem['language_code'])) ?>">
                                            <td><strong>#<?= cvH($cvItem['id']) ?></strong></td>
                                            <td data-label="Service"><?= cvH($cvItem['domain'] ?? 'Unavailable service') ?></td>
                                            <td data-label="Language"><?= cvH($cvLang[$cvItem['language_code']] ?? $cvItem['language_code']) ?></td>
                                            <td data-label="Payment"><span class="cp-status <?= in_array($cvItem['payment_status'], ['paid', 'free'], true) ? 'good' : '' ?>"><?= cvH(ucfirst($cvItem['payment_status'])) ?></span></td>
                                            <td data-label="Amount"><?= cvH(arMoney($cvItem['amount_paise'])) ?></td>
                                            <td data-label="Saved topics"><?= (int)$cvItem['saved_topics'] ?></td>
                                            <td data-label="Created"><?= cvH($cvDate($cvItem['created_at'])) ?></td>
                                            <td><a class="cu-btn cu-primary" href="<?= cvH(adminUrl('data-view') . '?id=' . (int)$cvItem['id']) ?>">View report →</a></td>
                                        </tr><?php endforeach; ?></tbody>
                            </table>
                        </div>
                        <p class="cu-empty" id="cvEmpty" hidden>No matching reports.</p>
                        <div class="cu-foot"><span id="cvCount" aria-live="polite" class="cu-muted"></span>
                            <div style="display:flex;gap:8px;align-items:center"><button type="button" class="cu-btn" id="cvPrev">Previous</button><span id="cvPage"></span><button type="button" class="cu-btn" id="cvNext">Next</button></div>
                        </div>
                    </section><?php endif; ?>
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
                const q = $('cvSearch').value.trim().toLowerCase(),
                    p = $('cvPayment').value;
                const matches = rows.filter(r => (!q || r.dataset.search.toLowerCase().includes(q)) && (!p || r.dataset.payment === p));
                const pages = Math.max(1, Math.ceil(matches.length / size));
                page = Math.min(pages, Math.max(1, page));
                rows.forEach(r => r.hidden = true);
                matches.slice((page - 1) * size, page * size).forEach(r => r.hidden = false);
                $('cvEmpty').hidden = matches.length !== 0;
                $('cvCount').textContent = matches.length + ' matching reports';
                $('cvPage').textContent = page + ' / ' + pages;
                $('cvPrev').disabled = page === 1;
                $('cvNext').disabled = page === pages;
            }
            $('cvSearch').oninput = $('cvPayment').onchange = () => {
                page = 1;
                render()
            };
            $('cvReset').onclick = () => {
                $('cvSearch').value = $('cvPayment').value = '';
                page = 1;
                render()
            };
            $('cvPrev').onclick = () => {
                page--;
                render()
            };
            $('cvNext').onclick = () => {
                page++;
                render()
            };
            render()
        })();
    </script>
</body>

</html>