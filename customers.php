<?php
require_once __DIR__ . '/config/report-admin.php';
$page = 'customers';
$title = 'Customers';
arGuard('customers');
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
$cuRows = [];
$cuError = false;
try {
    $cuRows = arQuery("SELECT c.id,c.name,c.mobile,c.email,c.status,c.created_at,c.last_login,
        COALESCE(s.reports,0) AS reports, COALESCE(s.paid,0) AS paid,
        COALESCE(s.paid_amount,0) AS paid_amount,
        (SELECT JSON_UNQUOTE(JSON_EXTRACT(r.input_json,'$.name'))
         FROM customer_astro_reports r WHERE r.customer_id=c.id
         AND JSON_TYPE(JSON_EXTRACT(r.input_json,'$.name'))='STRING'
         AND TRIM(JSON_UNQUOTE(JSON_EXTRACT(r.input_json,'$.name'))) <> ''
         ORDER BY r.id DESC LIMIT 1) AS submitted_name
        FROM customers c LEFT JOIN (
          SELECT customer_id, COUNT(*) reports,
          SUM(CASE WHEN payment_status='paid' THEN 1 ELSE 0 END) paid,
          SUM(CASE WHEN payment_status='paid' THEN amount_paise ELSE 0 END) paid_amount
          FROM customer_astro_reports GROUP BY customer_id
        ) s ON s.customer_id=c.id ORDER BY c.id DESC", []);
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
    <title>Customers | AARADHANAI</title>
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
                        <h1>Customers</h1>
                        <p class="cu-muted">Manage customer accounts and explore their report history.</p>
                    </div><a class="cu-btn" href="<?= cuH(adminUrl('customers')) ?>">Refresh</a>
                </header>
                <div class="cu-stats">
                    <?php foreach (['Total customers' => $cuTotal, 'Active customers' => $cuActive, 'Paying customers' => $cuPaid, 'Total reports' => $cuReports] as $cuLabel => $cuValue): ?>
                        <div class="cu-stat"><span><?= cuH($cuLabel) ?></span><strong><?= $cuError ? '—' : number_format($cuValue) ?></strong></div><?php endforeach; ?>
                </div>
                <div class="cu-panel">
                    <div class="cu-toolbar">
                        <div class="cu-field" style="flex:2 1 240px"><label for="cuSearch">Search customers</label><input id="cuSearch" type="search" placeholder="Name, mobile, email or customer ID" autocomplete="off"></div>
                        <div class="cu-field"><label for="cuStatus">Account status</label><select id="cuStatus">
                                <option value="">All statuses</option>
                                <option value="1">Active</option>
                                <option value="0">Inactive</option>
                            </select></div>
                        <div class="cu-field"><label for="cuType">Report activity</label><select id="cuType">
                                <option value="">All customers</option>
                                <option value="paid">Has paid reports</option>
                                <option value="unpaid">No paid reports</option>
                                <option value="reports">Has reports</option>
                                <option value="none">No reports</option>
                            </select></div><button type="button" class="cu-btn" id="cuReset">Reset filters</button>
                    </div>
                    <?php if ($cuError): ?><p class="cu-empty" role="alert">Unable to load customers. Please check the server error log and refresh.</p><?php else: ?>
                        <div class="cu-tablewrap">
                            <table>
                                <thead>
                                    <tr>
                                        <th>Customer</th>
                                        <th>Contact</th>
                                        <th>Reports</th>
                                        <th>Paid amount</th>
                                        <th>Status</th>
                                        <th>Last login</th>
                                        <th>Action</th>
                                    </tr>
                                </thead>
                                <tbody id="cuBody">
                                    <?php foreach ($cuRows as $cuItem): $cuName = trim((string)$cuItem['name']);
                                                                                                                                                            $cuFallback = $cuName === '' && trim((string)$cuItem['submitted_name']) !== '';
                                                                                                                                                            if ($cuFallback) $cuName = trim($cuItem['submitted_name']);
                                                                                                                                                            if ($cuName === '') $cuName = 'Customer #' . $cuItem['id']; ?>
                                        <tr data-customer data-status="<?= (int)$cuItem['status'] === 1 ? '1' : '0' ?>" data-reports="<?= (int)$cuItem['reports'] ?>" data-paid="<?= (int)$cuItem['paid'] ?>" data-search="<?= cuH(implode(' ', [$cuName, $cuItem['id'], $cuItem['mobile'], $cuItem['email']])) ?>">
                                            <td>
                                                <div class="cu-person">
                                                    <div class="cu-avatar"><?= cuH(mb_strtoupper(mb_substr($cuName, 0, 1))) ?></div>
                                                    <div>
                                                        <div class="cu-name"><?= cuH($cuName) ?></div>
                                                        <div class="cu-muted">#<?= cuH($cuItem['id']) ?><?= $cuFallback ? ' · Submitted name' : '' ?></div>
                                                    </div>
                                                </div>
                                            </td>
                                            <td data-label="Contact" class="cu-contact">
                                                <div><?= cuH($cuItem['mobile'] ?: 'No mobile') ?></div>
                                                <div class="cu-muted"><?= cuH($cuItem['email'] ?: 'No email') ?></div>
                                            </td>
                                            <td data-label="Reports"><strong><?= (int)$cuItem['reports'] ?></strong>
                                                <div class="cu-muted"><?= (int)$cuItem['paid'] ?> paid</div>
                                            </td>
                                            <td data-label="Paid amount">₹<?= number_format((int)$cuItem['paid_amount'] / 100, 2) ?></td>
                                            <td data-label="Status"><span class="cu-pill <?= (int)$cuItem['status'] === 1 ? 'cu-active' : '' ?>"><?= (int)$cuItem['status'] === 1 ? 'Active' : 'Inactive' ?></span></td>
                                            <td data-label="Last login"><?= cuH(cuDate($cuItem['last_login'])) ?></td>
                                            <td><a class="cu-btn cu-primary" href="<?= cuH(adminUrl('customerview') . '?id=' . (int)$cuItem['id']) ?>">View customer</a></td>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                        <div id="cuEmpty" class="cu-empty" hidden>No customers match your filters.</div>
                        <div class="cu-foot"><span id="cuCount" class="cu-muted" aria-live="polite"></span>
                            <div style="display:flex;gap:8px;align-items:center"><button class="cu-btn" id="cuPrev" type="button">Previous</button><span id="cuPage" class="cu-muted"></span><button class="cu-btn" id="cuNext" type="button">Next</button></div>
                        </div><?php endif; ?>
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
                    return (!q || d.search.toLocaleLowerCase().includes(q)) && (!status || d.status === status) && (!type || (type === 'paid' && +d.paid > 0) || (type === 'unpaid' && +d.paid === 0) || (type === 'reports' && +d.reports > 0) || (type === 'none' && +d.reports === 0));
                });
                const pages = Math.max(1, Math.ceil(matches.length / size));
                page = Math.min(page, pages);
                rows.forEach(r => r.hidden = true);
                matches.slice((page - 1) * size, page * size).forEach(r => r.hidden = false);
                $('cuEmpty').hidden = matches.length > 0;
                $('cuCount').textContent = matches.length ? `Showing ${(page-1)*size+1}–${Math.min(page*size,matches.length)} of ${matches.length} customers` : '0 customers';
                $('cuPage').textContent = `${page} / ${pages}`;
                $('cuPrev').disabled = page === 1;
                $('cuNext').disabled = page === pages;
            }
            for (const id of ['cuSearch', 'cuStatus', 'cuType']) $(id).addEventListener(id === 'cuSearch' ? 'input' : 'change', () => {
                page = 1;
                render()
            });
            $('cuReset').onclick = () => {
                for (const id of ['cuSearch', 'cuStatus', 'cuType']) $(id).value = '';
                page = 1;
                render()
            };
            $('cuPrev').onclick = () => {
                page--;
                render()
            };
            $('cuNext').onclick = () => {
                page++;
                render()
            };
            render();
        })();
    </script>
</body>

</html>