<?php
require_once __DIR__ . '/config/autoload.php';
requireAdminLogin();

if (!isSuperAdmin() && !canAccessPage('customers')) {
    http_response_code(403);
    exit('Access Denied.');
}

$page = 'customers';
$title = 'Customers';
header('Cache-Control: no-store');

function cuH($v): string
{
    return htmlspecialchars((string)$v, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function cuDate($v): string
{
    $t = $v ? strtotime($v) : false;
    return $t === false ? 'Not available' : date('d M Y, h:i A', $t);
}

function cuDelivery($seconds): string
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

$cuRows = [];
$cuError = false;

try {
    $stmt = $db->query("SELECT c.id,c.name,c.mobile,c.email,c.status,c.created_at,c.last_login,
        COALESCE(s.reports,0) AS reports, COALESCE(s.paid,0) AS paid,
        COALESCE(s.paid_amount,0) AS paid_amount,
        COALESCE(e.ai_error_reports,0) AS ai_error_reports,
        rt.delivery_seconds AS latest_delivery_seconds,
        rd.name AS latest_delivery_domain,
        (SELECT JSON_UNQUOTE(JSON_EXTRACT(r.input_json,'$.name'))
         FROM customer_astro_reports r WHERE r.customer_id=c.id
         AND JSON_TYPE(JSON_EXTRACT(r.input_json,'$.name'))='STRING'
         AND TRIM(JSON_UNQUOTE(JSON_EXTRACT(r.input_json,'$.name'))) <> ''
         ORDER BY r.id DESC LIMIT 1) AS submitted_name
        FROM customers c
        LEFT JOIN customer_astro_reports lr ON lr.id=(SELECT MAX(r2.id) FROM customer_astro_reports r2 WHERE r2.customer_id=c.id)
        LEFT JOIN customer_report_times rt ON rt.report_id=lr.id AND rt.customer_id=c.id AND rt.astro_domain_id=lr.astro_domain_id
        LEFT JOIN astro_domains rd ON rd.id=lr.astro_domain_id
        LEFT JOIN (
          SELECT customer_id, COUNT(*) reports,
          SUM(CASE WHEN payment_status='paid' THEN 1 ELSE 0 END) paid,
          SUM(CASE WHEN payment_status='paid' THEN amount_paise ELSE 0 END) paid_amount
          FROM customer_astro_reports GROUP BY customer_id
        ) s ON s.customer_id=c.id
        LEFT JOIN (
          SELECT r.customer_id,
          COUNT(DISTINCT CASE
            WHEN r.ai_error_status=1
              OR (r.ai_job_context IS NOT NULL AND r.created_at < UTC_TIMESTAMP()-INTERVAL 30 MINUTE)
              OR EXISTS (
                SELECT 1 FROM customer_astro_report_topics t
                WHERE t.report_id=r.id AND TRIM(COALESCE(t.result,''))=''
              )
            THEN r.id END) AS ai_error_reports
          FROM customer_astro_reports r
          GROUP BY r.customer_id
        ) e ON e.customer_id=c.id
        ORDER BY c.id DESC");
    $cuRows = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (Throwable $e) {
    error_log('Customers query failed: ' . get_class($e));
    $cuError = true;
}

$cuTotal = count($cuRows);
$cuActive = 0;
$cuPaid = 0;
$cuReports = 0;

foreach ($cuRows as $cuRow) {
    $cuActive += (int)((int)$cuRow['status'] === 1);
    $cuPaid += (int)((int)$cuRow['paid'] > 0);
    $cuReports += (int)$cuRow['reports'];
}
?>
<!doctype html>
<html lang="en">

<head>
    <?php include __DIR__ . '/includes/header.php'; ?>
    <title><?= getPageTitle('Customers') ?></title>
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
            color: #fff;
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

        .cu-name-row {
            display: inline-flex;
            align-items: center;
            gap: 7px;
            flex-wrap: wrap;
        }

        .cu-name {
            font-weight: 650;
            font-size: 13px;
            line-height: 1.25;
            color: #1c1917;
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

        .cu-contact {
            overflow-wrap: anywhere;
            max-width: 220px;
            font-size: 12.5px;
            line-height: 1.35;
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

        .cu-active {
            background: #ecfdf3;
            color: #166534;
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
            .cu td:nth-child(2),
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

            .cu-contact {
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
                        <h1>Customers</h1>
                    </div>
                    <a class="cu-btn cu-btn-sm" href="<?= cuH(adminUrl('customers')) ?>">Refresh</a>
                </header>

                <div class="cu-stats">
                    <?php foreach (['Total customers' => $cuTotal, 'Active customers' => $cuActive, 'Paying customers' => $cuPaid, 'Total reports' => $cuReports] as $cuLabel => $cuValue): ?>
                        <div class="cu-stat">
                            <span><?= cuH($cuLabel) ?></span>
                            <strong><?= $cuError ? '—' : number_format($cuValue) ?></strong>
                        </div>
                    <?php endforeach; ?>
                </div>

                <div class="cu-panel">
                    <div class="cu-toolbar">
                        <div class="cu-field" style="flex:2 1 210px">
                            <label for="cuSearch">Search customers</label>
                            <input id="cuSearch" type="search" placeholder="Name, mobile, email or ID" autocomplete="off">
                        </div>
                        <div class="cu-field">
                            <label for="cuStatus">Status</label>
                            <select id="cuStatus">
                                <option value="">All statuses</option>
                                <option value="1">Active</option>
                                <option value="0">Inactive</option>
                            </select>
                        </div>
                        <div class="cu-field">
                            <label for="cuType">Report activity</label>
                            <select id="cuType">
                                <option value="">All customers</option>
                                <option value="paid">Has paid reports</option>
                                <option value="unpaid">No paid reports</option>
                                <option value="reports">Has reports</option>
                                <option value="none">No reports</option>
                                <option value="rework">Needs AI rework</option>
                            </select>
                        </div>
                        <button type="button" class="cu-btn cu-btn-sm" id="cuReset">Reset</button>
                    </div>

                    <?php if ($cuError): ?>
                        <p class="cu-empty" role="alert">Unable to load customers. Please check the server error log and refresh.</p>
                    <?php else: ?>
                        <div class="cu-tablewrap">
                            <table>
                                <thead>
                                    <tr>
                                        <th>Customer</th>
                                        <th>Contact</th>
                                        <th>Reports</th>
                                        <th>Latest delivery</th>
                                        <th>Paid amount</th>
                                        <th>Status</th>
                                        <th>Last login</th>
                                        <th>Action</th>
                                    </tr>
                                </thead>
                                <tbody id="cuBody">
                                    <?php foreach ($cuRows as $cuItem):
                                        $cuName = trim((string)($cuItem['name'] ?? ''));
                                        $cuFallback = $cuName === '' && trim((string)($cuItem['submitted_name'] ?? '')) !== '';
                                        if ($cuFallback) {
                                            $cuName = trim((string)$cuItem['submitted_name']);
                                        }
                                        if ($cuName === '') {
                                            $cuName = 'Customer #' . (int)($cuItem['id'] ?? 0);
                                        }
                                        $cuReworkCount = (int)($cuItem['ai_error_reports'] ?? 0);
                                        $cuNeedsRework = $cuReworkCount > 0;
                                    ?>
                                        <tr data-customer
                                            data-status="<?= (int)($cuItem['status'] ?? 0) === 1 ? '1' : '0' ?>"
                                            data-reports="<?= (int)($cuItem['reports'] ?? 0) ?>"
                                            data-paid="<?= (int)($cuItem['paid'] ?? 0) ?>"
                                            data-rework="<?= $cuNeedsRework ? '1' : '0' ?>"
                                            data-search="<?= cuH(implode(' ', [$cuName, $cuItem['id'] ?? '', $cuItem['mobile'] ?? '', $cuItem['email'] ?? '', $cuNeedsRework ? 'rework ai error' : ''])) ?>">
                                            <td>
                                                <div class="cu-person">
                                                    <div class="cu-avatar" aria-hidden="true">
                                                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                                            <path d="M20 21a8 8 0 0 0-16 0" />
                                                            <circle cx="12" cy="7" r="4" />
                                                        </svg>
                                                    </div>
                                                    <div>
                                                        <div class="cu-name-row">
                                                            <span class="cu-name"><?= cuH($cuName) ?></span>
                                                            <?php if ($cuNeedsRework): ?>
                                                                <a class="cu-rework-badge"
                                                                   href="<?= cuH(adminUrl('customerview') . '?id=' . (int)$cuItem['id']) ?>"
                                                                   title="<?= cuH($cuReworkCount . ' report(s) need AI rework') ?>">
                                                                    <span class="cu-rework-dot" aria-hidden="true"></span>
                                                                    <span>Rework<?= $cuReworkCount > 1 ? ' (' . $cuReworkCount . ')' : '' ?></span>
                                                                </a>
                                                            <?php endif; ?>
                                                        </div>
                                                        <div class="cu-muted">#<?= (int)($cuItem['id'] ?? 0) ?><?= $cuFallback ? ' · Submitted name' : '' ?></div>
                                                    </div>
                                                </div>
                                            </td>
                                            <td data-label="Contact" class="cu-contact">
                                                <div><?= cuH($cuItem['mobile'] ?: 'No mobile') ?></div>
                                                <div class="cu-muted"><?= cuH($cuItem['email'] ?: 'No email') ?></div>
                                            </td>
                                            <td data-label="Reports">
                                                <strong><?= (int)($cuItem['reports'] ?? 0) ?></strong>
                                                <div class="cu-muted"><?= (int)($cuItem['paid'] ?? 0) ?> paid</div>
                                            </td>
                                            <td data-label="Latest delivery">
                                                <strong><?= cuH(cuDelivery($cuItem['latest_delivery_seconds'])) ?></strong>
                                                <?php if (!empty($cuItem['latest_delivery_domain'])): ?>
                                                    <div class="cu-muted"><?= cuH($cuItem['latest_delivery_domain']) ?></div>
                                                <?php endif; ?>
                                            </td>
                                            <td data-label="Paid amount">₹<?= number_format((int)($cuItem['paid_amount'] ?? 0) / 100, 2) ?></td>
                                            <td data-label="Status">
                                                <span class="cu-pill <?= (int)($cuItem['status'] ?? 0) === 1 ? 'cu-active' : '' ?>">
                                                    <?= (int)($cuItem['status'] ?? 0) === 1 ? 'Active' : 'Inactive' ?>
                                                </span>
                                            </td>
                                            <td data-label="Last login"><?= cuH(cuDate($cuItem['last_login'] ?? null)) ?></td>
                                            <td>
                                                <a class="cu-btn cu-btn-sm cu-primary" href="<?= cuH(adminUrl('customerview') . '?id=' . (int)$cuItem['id']) ?>">View</a>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                        <div id="cuEmpty" class="cu-empty" hidden>No customers match your filters.</div>
                        <div class="cu-foot">
                            <span id="cuCount" class="cu-muted" aria-live="polite"></span>
                            <div style="display:flex;gap:6px;align-items:center">
                                <button class="cu-btn cu-btn-sm" id="cuPrev" type="button">Previous</button>
                                <span id="cuPage" class="cu-muted"></span>
                                <button class="cu-btn cu-btn-sm" id="cuNext" type="button">Next</button>
                            </div>
                        </div>
                    <?php endif; ?>
                </div>
            </section>
        </main>
    </div>

    <script>
        (() => {
            const $ = id => document.getElementById(id),
                rows = [...document.querySelectorAll('[data-customer]')];
            if (!$('cuCount')) return;
            let page = 1;
            const size = 15;

            function render() {
                const q = $('cuSearch').value.trim().toLocaleLowerCase(),
                    status = $('cuStatus').value,
                    type = $('cuType').value;

                const matches = rows.filter(r => {
                    const d = r.dataset;
                    return (!q || d.search.toLocaleLowerCase().includes(q)) &&
                        (!status || d.status === status) &&
                        (!type ||
                            (type === 'paid' && +d.paid > 0) ||
                            (type === 'unpaid' && +d.paid === 0) ||
                            (type === 'reports' && +d.reports > 0) ||
                            (type === 'none' && +d.reports === 0) ||
                            (type === 'rework' && d.rework === '1'));
                });

                const pages = Math.max(1, Math.ceil(matches.length / size));
                page = Math.min(page, pages);
                rows.forEach(r => r.hidden = true);
                matches.slice((page - 1) * size, page * size).forEach(r => r.hidden = false);

                $('cuEmpty').hidden = matches.length > 0;
                $('cuCount').textContent = matches.length ?
                    `Showing ${(page - 1) * size + 1}–${Math.min(page * size, matches.length)} of ${matches.length} customers` :
                    '0 customers';
                $('cuPage').textContent = `${page} / ${pages}`;
                $('cuPrev').disabled = page === 1;
                $('cuNext').disabled = page === pages;
            }

            for (const id of ['cuSearch', 'cuStatus', 'cuType']) {
                $(id).addEventListener(id === 'cuSearch' ? 'input' : 'change', () => {
                    page = 1;
                    render();
                });
            }

            $('cuReset').onclick = () => {
                for (const id of ['cuSearch', 'cuStatus', 'cuType']) $(id).value = '';
                page = 1;
                render();
            };

            $('cuPrev').onclick = () => {
                page--;
                render();
            };

            $('cuNext').onclick = () => {
                page++;
                render();
            };

            render();
        })();
    </script>
</body>

</html>