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
// Read-only invoice endpoint. Uses historical report amounts, never current tax rates.
if (isset($_GET['invoice'])) {
    $rid = filter_var($_GET['invoice'], FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
    if (!$cvId || !$rid) {
        http_response_code(400);
        exit('Invalid invoice.');
    }
    try {
        $q = $db->prepare("SELECT r.id,r.amount_paise,r.base_amount_paise,r.discount_amount_paise,r.tax_amount_paise,r.tax_rate,r.tax_type,r.coupon_code,r.razorpay_order_id,r.razorpay_payment_id,r.paid_at,r.is_manual_billing,c.name,c.mobile,c.email,d.name AS service,d.slug AS service_slug FROM customer_astro_reports r JOIN customers c ON c.id=r.customer_id LEFT JOIN astro_domains d ON d.id=r.astro_domain_id WHERE r.id=? AND r.customer_id=? AND r.payment_status='paid'");
        $q->execute([$rid, $cvId]);
        $inv = $q->fetch(PDO::FETCH_ASSOC);
        if (!$inv) {
            http_response_code(404);
            exit('Paid invoice not found.');
        }
        $brand = $db->query('SELECT site_name,mobile_number,email_address,address,logo_image,gst_number FROM admin_settings WHERE id=1')->fetch(PDO::FETCH_ASSOC) ?: [];
    } catch (Throwable $e) {
        error_log('Invoice: ' . get_class($e));
        http_response_code(500);
        exit('Unable to load invoice.');
    }
    $money = static fn($n) => '₹' . number_format((int)$n / 100, 2);
    $logo = trim((string)($brand['logo_image'] ?? ''));
    if ($logo !== '' && !preg_match('~^https://(?:admin\\.)?aaradhanai\\.in/[^\\s]+$~i', $logo)) {
        $logo = preg_match('~^[a-zA-Z0-9_./-]+$~D', $logo) && !str_contains($logo, '..') && !str_starts_with($logo, '//') ? 'https://admin.aaradhanai.in/' . ltrim($logo, '/') : '';
    }
    $total = (int)$inv['amount_paise'];
    $tax = (int)$inv['tax_amount_paise'];
    $discount = (int)$inv['discount_amount_paise'];
    $net = $total - $tax;
    $base = $net + $discount;
    $ref = 'AA-R-' . (int)$inv['id'];
    $reportUrl = !empty($inv['service_slug']) ? 'https://aaradhanai.in/report/' . rawurlencode($inv['service_slug']) : '';
    header('Content-Type: text/html; charset=UTF-8');
    header('Cache-Control: no-store, private');
    header('Referrer-Policy: no-referrer');
    ob_start();
?>
    <!doctype html>
    <html lang="en">

    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width,initial-scale=1">
        <title><?= cvH($ref) ?> - Digital Invoice</title>
        <style>
            @page {
                size: A4;
                margin: 16mm
            }

            * {
                box-sizing: border-box
            }

            body {
                font: 14px Arial, sans-serif;
                color: #292524;
                background: #f4f1ed;
                margin: 0
            }

            .bill {
                max-width: 790px;
                margin: 24px auto;
                background: white;
                padding: 36px;
                border-top: 5px solid #641d2c
            }

            .top {
                border-bottom: 1px solid #d8c29a;
                padding-bottom: 20px
            }

            h1 {
                font-size: 26px;
                color: #641d2c;
                margin: 8px 0
            }

            h2 {
                font-size: 13px;
                text-transform: uppercase;
                color: #641d2c
            }

            p {
                line-height: 1.6;
                margin: 4px 0;
                overflow-wrap: anywhere
            }

            .logo {
                max-width: 110px;
                max-height: 75px
            }

            .cols {
                width: 100%;
                margin: 22px 0
            }

            .cols td {
                width: 50%;
                vertical-align: top;
                padding: 10px 0
            }

            .items {
                width: 100%;
                border-collapse: collapse;
                margin: 20px 0
            }

            .items th,
            .items td {
                padding: 12px;
                border-bottom: 1px solid #e8e0d4;
                text-align: left
            }

            .items th {
                background: #641d2c;
                color: white
            }

            .items td:last-child,
            .items th:last-child {
                text-align: right
            }

            .sum {
                background: #faf5e9;
                font-weight: bold
            }

            .foot {
                border-top: 1px solid #d8c29a;
                padding-top: 15px;
                color: #666;
                font-size: 12px
            }

            .tools {
                text-align: center;
                margin: 20px
            }

            button {
                background: #641d2c;
                color: white;
                border: 0;
                border-radius: 8px;
                padding: 12px 20px;
                cursor: pointer
            }

            @media print {
                body {
                    background: white
                }

                .bill {
                    margin: 0;
                    padding: 0;
                    max-width: none
                }

                .tools {
                    display: none
                }
            }

            @media(max-width:600px) {
                .bill {
                    padding: 18px;
                    margin: 8px
                }

                .cols td {
                    display: block;
                    width: 100%
                }
            }

            .bill {
                border-radius: 12px;
                box-shadow: 0 12px 42px #35101812;
                padding: 40px
            }

            .top {
                text-align: center;
                padding: 4px 0 26px;
                border-bottom: 1px solid #d8c29a
            }

            .top .logo {
                display: block;
                margin: 0 auto 14px;
                max-width: 120px;
                max-height: 96px;
                object-fit: contain
            }

            .top h1 {
                letter-spacing: 1.5px;
                font-size: 28px
            }

            .top p {
                color: #57534e;
                font-size: 13px
            }

            .invoice-title {
                text-align: center;
                padding: 20px 0 4px
            }

            .invoice-title h1 {
                font-size: 22px;
                letter-spacing: 2px;
                text-transform: uppercase
            }

            .paid-label {
                display: inline-block;
                background: #edf7ef;
                color: #166534;
                border: 1px solid #cce5d1;
                border-radius: 20px;
                padding: 4px 14px;
                font-size: 11px;
                font-weight: bold;
                letter-spacing: 1px
            }

            .cols {
                background: #faf8f4;
                border: 1px solid #e8dfd0;
                border-radius: 8px;
                border-spacing: 0
            }

            .cols td {
                padding: 16px
            }

            .cols td+td {
                border-left: 1px solid #e8dfd0
            }

            .cols h2 {
                margin: 0 0 8px;
                letter-spacing: 1px
            }

            .items th {
                font-size: 11px;
                letter-spacing: 1px;
                text-transform: uppercase
            }

            .items .sum td {
                background: #f8f0df;
                color: #641d2c;
                font-size: 19px;
                padding: 18px 12px;
                border-top: 2px solid #b99a60
            }

            .items .sum td:first-child {
                font-size: 14px
            }

            .foot {
                text-align: center;
                margin-top: 24px
            }

            .items tr,
            .cols,
            .foot {
                break-inside: avoid
            }

            @media(max-width:600px) {
                .bill {
                    padding: 18px
                }

                .cols td+td {
                    border-left: 0;
                    border-top: 1px solid #e8dfd0
                }

                .top h1 {
                    font-size: 24px
                }
            }

            @media print {
                * {
                    -webkit-print-color-adjust: exact;
                    print-color-adjust: exact
                }

                .bill {
                    box-shadow: none;
                    border-radius: 0;
                    margin: 0;
                    padding: 0;
                    max-width: none
                }

                .cols td {
                    display: table-cell;
                    width: 50%
                }

                .cols td+td {
                    border-left: 1px solid #e8dfd0;
                    border-top: 0
                }
            }

            body {
                font-family: Arial, "Noto Sans", sans-serif
            }

            .bill {
                border-top: 6px solid #641d2c
            }

            .top h1 {
                letter-spacing: 2px
            }

            .invoice-title {
                padding: 22px 0 8px
            }

            .items th:first-child {
                border-radius: 7px 0 0 0
            }

            .items th:last-child {
                border-radius: 0 7px 0 0
            }

            .items .sum td:last-child {
                font-size: 26px;
                font-variant-numeric: tabular-nums;
                white-space: nowrap
            }

            .report-access {
                margin-top: 22px;
                padding: 15px 18px;
                border: 1px solid #dfcfad;
                border-left: 3px solid #b99a60;
                border-radius: 8px;
                background: #fffcf5;
                break-inside: avoid
            }

            .report-access h2 {
                margin: 0 0 6px
            }

            .report-access a {
                color: #641d2c;
                font-weight: 600;
                overflow-wrap: anywhere;
                text-decoration: underline
            }

            .report-access p:last-child {
                font-size: 12px;
                color: #57534e
            }

            .foot {
                font-size: 11px
            }

            .tools button {
                box-shadow: 0 4px 12px #641d2c22
            }

            @media print {
                .report-access {
                    background: #fffcf5
                }

                .items .sum td:last-child {
                    font-size: 23px
                }
            }
        </style>
    </head>

    <body>
        <div class="tools"><button onclick="window.print()">Save as PDF / Print</button></div>
        <main class="bill">
            <header class="top"><?php if ($logo): ?><img class="logo" src="<?= cvH($logo) ?>" alt="Company logo"><?php endif; ?><h1><?= cvH($brand['site_name'] ?? 'AARADHANAI') ?></h1>
                <p><?= nl2br(cvH($brand['address'] ?? '')) ?></p>
                <p><?= cvH($brand['email_address'] ?? '') ?> <?= cvH($brand['mobile_number'] ?? '') ?></p><?php if ($tax > 0 && !empty($brand['gst_number'])): ?><p>Current supplier GSTIN: <?= cvH($brand['gst_number']) ?></p><?php endif; ?>
            </header>
            <div class="invoice-title">
                <h1>Digital Invoice</h1><span class="paid-label">PAID</span>
            </div>
            <table class="cols">
                <tr>
                    <td>
                        <h2>Billed to</h2>
                        <p><?= cvH($inv['name'] ?: 'Customer') ?></p>
                        <p><?= cvH($inv['mobile']) ?></p>
                        <p><?= cvH($inv['email']) ?></p>
                    </td>
                    <td>
                        <h2>Invoice reference</h2>
                        <p><?= cvH($ref) ?></p>
                        <p>Payment date: <?= cvH(cvDate($inv['paid_at'])) ?></p>
                        <p>Report #<?= (int)$inv['id'] ?></p>
                    </td>
                </tr>
            </table>
            <table class="items">
                <thead>
                    <tr>
                        <th>Service / Description</th>
                        <th>Amount</th>
                    </tr>
                </thead>
                <tbody>
                    <tr>
                        <td><?= cvH($inv['service'] ?? 'Astrology service') ?></td>
                        <td><?= cvH($money($base)) ?></td>
                    </tr><?php if ($discount > 0): ?><tr>
                            <td>Discount <?= cvH($inv['coupon_code'] ?? '') ?></td>
                            <td>-<?= cvH($money($discount)) ?></td>
                        </tr><?php endif; ?><?php if ($tax > 0): ?><tr>
                            <td>Recorded tax (<?= cvH($inv['tax_rate']) ?>%)</td>
                            <td><?= cvH($money($tax)) ?></td>
                        </tr><?php endif; ?><tr class="sum">
                        <td>Total paid</td>
                        <td><?= cvH($money($total)) ?></td>
                    </tr>
                </tbody>
            </table>
            <h2>Payment details</h2>
            <p>Method: <?= !empty($inv['is_manual_billing']) ? 'Manual billing' : 'Online payment' ?></p><?php foreach (['razorpay_order_id' => 'Order ID', 'razorpay_payment_id' => 'Payment ID'] as $k => $label): if (!empty($inv[$k])): ?><p><?= cvH($label) ?>: <?= cvH($inv[$k]) ?></p><?php endif;
                                                                                                                                                                                                                                                                endforeach; ?><?php if ($reportUrl): ?><section class="report-access">
                        <h2>Access your purchased report</h2>
                        <p><a href="<?= cvH($reportUrl) ?>"><?= cvH($reportUrl) ?></a></p>
                        <p>Sign in using your registered mobile number and select the birth date used for this purchase.</p>
                    </section><?php endif; ?><div class="foot">
                    <p>This is a computer-generated digital payment receipt. Thank you for choosing AARADHANAI.</p><?php if ($tax > 0): ?><p>Tax shown as recorded at purchase. This receipt does not establish statutory GST tax-invoice compliance.</p><?php endif; ?>
                </div>
        </main>
    </body>

    </html>
<?php
    $html = ob_get_clean();
    echo $html;
    exit;
}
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
                r.created_at,r.razorpay_order_id,r.razorpay_payment_id,r.ai_error_status,r.ai_retry_after,r.ai_job_context,
                d.name AS domain,d.slug,d.topics_config,d.customer_duration,d.customer_duration_unit,d.duration_days,d.duration_months,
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
    error_log('Customer view failed: ' . get_class($e) . ' code=' . $e->getCode());
    $cvError = true;
}

if ($cvError) {
    http_response_code(500);
} elseif (!$cvCustomer) {
    http_response_code(404);
}

// Customer notes and manually confirmed WhatsApp history.
$cvCsrf = generateCsrfToken();
$cvNotes = [];
$cvNoteError = false;
$cvSent = [];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    header('Content-Type: application/json; charset=utf-8');
    try {
        if (!$cvCustomer || $cvError || !verifyCsrfToken($_POST['csrf'] ?? null)) {
            http_response_code(403);
            throw new RuntimeException('Invalid request');
        }
        $action = $_POST['action'] ?? '';
        $body = is_string($_POST['body'] ?? null) ? trim($_POST['body']) : '';
        if ($body === '' || strlen($body) > 16000 || !preg_match('//u', $body)) {
            http_response_code(422);
            throw new RuntimeException('Invalid text');
        }
        $rid = null;
        $kind = 'note';
        $lang = null;
        if ($action === 'sent') {
            $rid = filter_var($_POST['report_id'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
            $q = $db->prepare('SELECT id FROM customer_astro_reports WHERE id=? AND customer_id=?');
            $q->execute([$rid, $cvId]);
            if (!$rid || !$q->fetchColumn()) {
                http_response_code(403);
                throw new RuntimeException('Invalid report');
            }
            $kind = 'whatsapp';
            $lang = $_POST['language'] ?? '';
            if (!in_array($lang, ['ta', 'en', 'hi'], true)) throw new RuntimeException('Invalid language');
        } elseif ($action !== 'note') {
            http_response_code(400);
            throw new RuntimeException('Invalid action');
        }
        $q = $db->prepare('INSERT INTO customer_admin_notes (customer_id,report_id,kind,language_code,body,created_at) VALUES (?,?,?,?,?,UTC_TIMESTAMP())');
        $q->execute([$cvId, $rid, $kind, $lang, $body]);
        echo json_encode(['ok' => true]);
    } catch (Throwable $e) {
        if (http_response_code() < 400) http_response_code(500);
        error_log('Customer note save failed: ' . get_class($e));
        echo json_encode(['ok' => false, 'message' => 'Unable to save. Check permissions, text and database setup.']);
    }
    exit;
}
if ($cvCustomer) {
    try {
        $q = $db->prepare('SELECT id,report_id,kind,language_code,body,created_at FROM customer_admin_notes WHERE customer_id=? ORDER BY id DESC LIMIT 100');
        $q->execute([$cvId]);
        $cvNotes = $q->fetchAll(PDO::FETCH_ASSOC);
        $q = $db->prepare("SELECT report_id,MAX(created_at) AS sent_at FROM customer_admin_notes WHERE customer_id=? AND kind='whatsapp' GROUP BY report_id");
        $q->execute([$cvId]);
        $cvSent = $q->fetchAll(PDO::FETCH_KEY_PAIR);
    } catch (Throwable $e) {
        $cvNoteError = true;
        error_log('Customer notes unavailable: ' . get_class($e) . ' code=' . $e->getCode());
    }
}
function cvNoteDate($v): string
{
    try {
        return (new DateTimeImmutable((string)$v, new DateTimeZone('UTC')))->setTimezone(new DateTimeZone('Asia/Kolkata'))->format('d M Y, h:i A');
    } catch (Throwable $e) {
        return 'Not available';
    }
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

            0%,
            100% {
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

        .cu-wa {
            background: #087b49;
            color: white;
            border-color: #087b49
        }

        .cu-wa:hover {
            background: #06683d;
            color: white
        }

        #cvWaDialog {
            position: fixed;
            inset: 0;
            margin: auto;
            border: 1px solid #dce5df;
            border-radius: 20px;
            padding: 0;
            width: min(680px, 94vw);
            max-height: 92dvh;
            overflow: auto;
            color: #292524;
            background: #fff;
            box-shadow: 0 24px 80px #0003;
            font-size: 14px
        }

        #cvWaDialog,
        #cvWaDialog textarea {
            scrollbar-width: none;
            -ms-overflow-style: none
        }

        #cvWaDialog::-webkit-scrollbar,
        #cvWaDialog textarea::-webkit-scrollbar {
            display: none
        }

        #cvWaDialog::backdrop {
            background: #14241dcc;
            backdrop-filter: blur(4px)
        }

        #cvWaDialog .wa-head {
            background: #075e46;
            color: #fff;
            padding: 22px 24px;
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 12px
        }

        #cvWaDialog .wa-head h2 {
            color: #fff;
            font-size: 20px;
            margin: 0
        }

        #cvWaDialog .wa-head p {
            color: #d0eee0;
            margin: 4px 0 0;
            font-size: 12px
        }

        #cvWaDialog .wa-close {
            border: 1px solid #ffffff55;
            border-radius: 10px;
            background: transparent;
            color: #fff;
            width: 36px;
            height: 36px;
            font-size: 24px;
            cursor: pointer
        }

        #cvWaDialog .wa-body {
            padding: 22px;
            display: grid;
            gap: 16px
        }

        #cvWaDialog .wa-recipient {
            background: #f2f8f4;
            border: 1px solid #dcebe1;
            border-radius: 12px;
            padding: 14px
        }

        #cvWaDialog label {
            display: grid;
            gap: 6px;
            font-size: 12px;
            font-weight: 600;
            color: #47554d
        }

        #cvWaDialog select {
            width: 100%;
            border: 1px solid #d6ded8;
            border-radius: 9px;
            padding: 10px;
            background: #fff;
            color: #182a20;
            font: inherit
        }

        #cvWaDialog .wa-grid {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 12px
        }

        #cvWaDialog textarea {
            background: #f5faf6;
            line-height: 1.65;
            min-height: 210px;
            font-size: 14px;
            color: #18352a
        }

        #cvWaDialog .wa-footer {
            position: sticky;
            bottom: 0;
            background: #fff;
            border-top: 1px solid #e5ebe7;
            padding: 16px 22px;
            display: grid;
            gap: 8px
        }

        #cvWaDialog .wa-footer .cv-controls>* {
            flex: 1;
            min-height: 42px
        }

        #cvWaDialog .wa-help {
            font-size: 12px;
            color: #64746b;
            line-height: 1.5
        }

        #cvWaDialog #cvWaStatus {
            font-size: 12px;
            color: #075e46;
            margin: 0
        }

        #cvWaDialog :focus-visible {
            outline: 2px solid #16865d;
            outline-offset: 2px
        }

        @media(max-width:480px) {
            #cvWaDialog .wa-grid {
                grid-template-columns: 1fr
            }

            #cvWaDialog .wa-body {
                padding: 15px
            }

            #cvWaDialog .wa-footer {
                padding: 12px 15px
            }

            #cvWaDialog .wa-head {
                padding: 16px
            }
        }

        .cv-edit {
            width: 100%;
            border: 1px solid #d6d3d1;
            border-radius: 9px;
            padding: 12px;
            font: inherit;
            resize: vertical;
            box-sizing: border-box
        }

        .cv-stack {
            display: grid;
            gap: 12px
        }

        .cv-controls {
            display: flex;
            gap: 8px;
            flex-wrap: wrap
        }

        .cv-note-body {
            white-space: pre-wrap;
            overflow-wrap: anywhere
        }

        .cv-note-history {
            max-height: 440px;
            overflow: auto
        }

        .cv-note-history article {
            padding: 12px;
            border-top: 1px solid #eee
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
                                                    <?php $cvInput = json_decode((string)$cvItem['input_json'], true) ?: [];
                                                    $cvWaData = ['id' => (int)$cvItem['id'], 'name' => $cvName, 'domain' => $cvDomainLabel, 'slug' => $cvItem['slug'], 'payment' => $cvPayStatus, 'amount' => (int)$cvItem['amount_paise'], 'order' => $cvItem['razorpay_order_id'], 'paymentId' => $cvItem['razorpay_payment_id'], 'ready' => !$cvHasAiIssue && $cvMissingCount === 0 && (int)$cvItem['expected_count'] > 0, 'delivery' => $cvItem['delivery_seconds'], 'duration' => (int)$cvItem['customer_duration'], 'unit' => $cvItem['customer_duration_unit'], 'days' => (int)$cvItem['duration_days'], 'months' => (int)$cvItem['duration_months']]; ?>
                                                    <button type="button" class="cu-btn cu-btn-sm cu-wa" data-wa="<?= cvH(json_encode($cvWaData, JSON_INVALID_UTF8_SUBSTITUTE)) ?>">WhatsApp<?= isset($cvSent[$cvItem['id']]) ? ' ✓' : '' ?></button>
                                                    <?php if ($cvPayStatus === 'paid'): ?>
                                                        <a class="cu-btn cu-btn-sm" target="_blank" rel="noopener noreferrer" href="<?= cvH(adminUrl('customerview') . '?id=' . (int)$cvId . '&invoice=' . (int)$cvItem['id']) ?>">Invoice PDF</a>
                                                    <?php endif; ?>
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
                    <section class="cp-card" style="margin-top:14px">
                        <h2>Customer reminder notes &amp; message history</h2>
                        <p class="cu-muted">Private admin notes · Latest 100 entries · IST</p>
                        <?php if ($cvNoteError): ?><p role="alert">Unable to load notes from the database. Check the PHP error log and database connection.</p><?php endif; ?>
                        <div class="cv-stack"><textarea id="cvNote" class="cv-edit" rows="3" placeholder="Add a follow-up or reminder note..." maxlength="4000"></textarea>
                            <div><button type="button" id="cvSaveNote" class="cu-btn cu-primary" <?= $cvNoteError ? 'disabled' : '' ?>>Save note</button></div>
                        </div>
                        <div class="cv-note-history"><?php foreach ($cvNotes as $n): ?><article><strong><?= cvH($n['kind'] === 'whatsapp' ? 'WhatsApp manually confirmed · Report #' . $n['report_id'] : 'Reminder note') ?></strong>
                                    <div class="cu-muted"><?= cvH(cvNoteDate($n['created_at'])) ?></div>
                                    <div class="cv-note-body"><?= cvH($n['body']) ?></div>
                                </article><?php endforeach; ?><?php if (!$cvNotes): ?><p class="cu-muted">No history yet.</p><?php endif; ?></div>
                    </section>
                    <dialog id="cvWaDialog" aria-labelledby="cvWaTitle">
                        <header class="wa-head">
                            <div>
                                <h2 id="cvWaTitle">WhatsApp message</h2>
                                <p id="cvWaInfo"></p>
                            </div><button type="button" class="wa-close" id="cvWaClose" aria-label="Close">×</button>
                        </header>
                        <div class="wa-body">
                            <div class="wa-recipient"><label>Recipient · <?= cvH($cvName) ?><input id="cvWaPhone" class="cv-edit" readonly value="<?= cvH($cvCustomer['mobile'] ?? '') ?>"></label></div>
                            <div class="wa-grid"><label>Message language<select id="cvWaLang">
                                        <option value="ta">Tamil · தமிழ்</option>
                                        <option value="en">English</option>
                                        <option value="hi">Hindi · हिन्दी</option>
                                    </select></label><label>Message template<select id="cvWaType">
                                        <option value="payment">Payment / order</option>
                                        <option value="ready">Report ready</option>
                                        <option value="pending">Payment pending</option>
                                    </select></label></div><label>Message preview · editable<textarea id="cvWaText" class="cv-edit" rows="11" maxlength="4000"></textarea></label>
                            <div class="cv-controls"><button type="button" class="cu-btn" id="cvWaCopy">Copy message</button><button type="button" class="cu-btn" id="cvWaReset">Reset template</button></div>
                            <p class="wa-help">1. Review and open WhatsApp. 2. Send the message there. 3. Return here and mark it as sent to record the history.</p>
                        </div>
                        <footer class="wa-footer">
                            <div class="cv-controls"><button type="button" id="cvWaOpen" class="cu-btn cu-wa">Open WhatsApp</button><button type="button" id="cvWaSent" class="cu-btn cu-primary" disabled>Mark as Sent</button></div>
                            <p id="cvWaStatus" role="status"></p>
                        </footer>
                    </dialog>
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
    <script>
        (() => {
            const $ = id => document.getElementById(id);
            if (!$('cvWaDialog')) return;
            const csrf = <?= json_encode($cvCsrf) ?>,
                unavailable = <?= json_encode($cvNoteError) ?>;
            let report = null,
                opened = null;
            async function save(action, body, extra = {}) {
                const data = new URLSearchParams({
                    action,
                    body,
                    csrf,
                    ...extra
                });
                const res = await fetch(location.href, {
                    method: 'POST',
                    body: data,
                    credentials: 'same-origin'
                });
                const j = await res.json();
                if (!res.ok || !j.ok) throw Error(j.message || 'Save failed');
                location.reload();
            }
            $('cvSaveNote').onclick = async () => {
                const b = $('cvSaveNote');
                if (!$('cvNote').value.trim()) return alert('Enter a note.');
                b.disabled = true;
                try {
                    await save('note', $('cvNote').value)
                } catch (e) {
                    alert(e.message);
                    b.disabled = false
                }
            };
            const phone = () => {
                let p = $('cvWaPhone').value.trim().replace(/[\s()-]/g, '');
                if (/^\d{10}$/.test(p)) p = '+91' + p;
                return /^\+?[1-9]\d{7,14}$/.test(p) ? p.replace(/^\+/, '') : ''
            };

            function reset() {
                opened = null;
                $('cvWaSent').disabled = true;
            }

            function generate() {
                reset();
                const l = $('cvWaLang').value,
                    t = $('cvWaType').value,
                    r = report;
                const url = 'https://aaradhanai.in/report/' + encodeURIComponent(r.slug || '');
                const a = {
                    ta: ['வணக்கம்', 'சேவை', 'அறிக்கை எண்', 'அறிக்கை தயாராக உள்ளது.', 'உங்கள் கட்டணம் வெற்றிகரமாக பெறப்பட்டது.', 'உங்கள் இலவச அறிக்கை பதிவு செய்யப்பட்டுள்ளது.', 'உங்கள் கட்டணம் நிலுவையில் உள்ளது.', 'அறிக்கையைப் பார்க்க:', 'உங்கள் பதிவு செய்யப்பட்ட மொபைல் எண்ணில் உள்நுழைந்து, இந்த அறிக்கைக்கான பிறந்த தேதியைத் தேர்வு செய்யுங்கள்.', 'அறிக்கை வழங்குவதற்குத் தேர்வு செய்த நேரம்', 'அறிக்கை அணுகல் காலம்', 'நன்றி, AARADHANAI'],
                    en: ['Hello', 'Service', 'Report ID', 'Your report is ready.', 'Your payment was successful.', 'Your free report is registered.', 'Your payment is pending.', 'View your report:', 'Sign in with your registered mobile number and select the date of birth used for this report.', 'Selected delivery time', 'Report access duration', 'Thank you, AARADHANAI'],
                    hi: ['नमस्ते', 'सेवा', 'रिपोर्ट संख्या', 'आपकी रिपोर्ट तैयार है।', 'आपका भुगतान सफल रहा।', 'आपकी निःशुल्क रिपोर्ट दर्ज है।', 'आपका भुगतान लंबित है।', 'रिपोर्ट देखें:', 'अपने पंजीकृत मोबाइल नंबर से लॉग इन करें और इस रिपोर्ट की जन्म तिथि चुनें।', 'चयनित रिपोर्ट वितरण समय', 'रिपोर्ट देखने की अवधि', 'धन्यवाद, AARADHANAI']
                } [l];
                const units = {
                    ta: ['நாட்கள்', 'மாதங்கள்', 'வருடங்கள்', 'மணி', 'நிமிடங்கள்', 'விநாடிகள்', 'உடனடி', 'வரம்பில்லை'],
                    en: ['day(s)', 'month(s)', 'year(s)', 'hour(s)', 'minute(s)', 'second(s)', 'Instant', 'Unlimited'],
                    hi: ['दिन', 'महीने', 'वर्ष', 'घंटे', 'मिनट', 'सेकंड', 'तुरंत', 'असीमित']
                } [l];
                let msg = `${a[0]} ${r.name}, ${t==='ready'?a[3]:t==='pending'?a[6]:r.payment==='free'?a[5]:a[4]}\n\n*${a[1]}:* ${r.domain}\n*${a[2]}:* ${r.id}`;
                if (r.payment === 'paid') {
                    const labels = {
                        ta: ['செலுத்திய தொகை', 'ஆர்டர் எண்', 'கட்டண எண்'],
                        en: ['Amount paid', 'Order ID', 'Payment ID'],
                        hi: ['भुगतान राशि', 'ऑर्डर आईडी', 'भुगतान आईडी']
                    } [l];
                    msg += '\n*' + labels[0] + ':* ₹' + (Number(r.amount) / 100).toFixed(2);
                    if (r.order) msg += '\n*' + labels[1] + ':* ' + r.order;
                    if (r.paymentId) msg += '\n*' + labels[2] + ':* ' + r.paymentId;
                }
                let dur = r.unit === 'mixed' ? [r.months ? r.months + ' ' + units[1] : '', r.days ? r.days + ' ' + units[0] : ''].filter(Boolean).join(' ') : r.unit === 'unlimited' ? '' : r.duration > 0 && ['days', 'months', 'years'].includes(r.unit) ? r.duration + ' ' + units[['days', 'months', 'years'].indexOf(r.unit)] : '';
                if (dur) msg += '\n*' + a[10] + ':* ' + dur;
                if (r.slug) msg += '\n\n' + a[7] + '\n' + url + '\n\n' + a[8];
                msg += '\n\n' + a[11];
                $('cvWaText').value = msg;
            }
            document.querySelectorAll('[data-wa]').forEach(b => b.onclick = () => {
                report = JSON.parse(b.dataset.wa);
                $('cvWaInfo').textContent = report.domain + ' · #' + report.id;
                $('cvWaLang').value = 'ta';
                $('cvWaType').options[0].disabled = report.payment === 'pending';
                $('cvWaType').options[1].disabled = !report.ready || report.payment === 'pending';
                $('cvWaType').options[2].disabled = report.payment !== 'pending';
                $('cvWaType').value = report.payment === 'pending' ? 'pending' : report.ready ? 'ready' : 'payment';
                $('cvWaStatus').textContent = '';
                generate();
                $('cvWaDialog').showModal()
            });
            $('cvWaCopy').onclick = async () => {
                try {
                    await navigator.clipboard.writeText($('cvWaText').value);
                    $('cvWaStatus').textContent = 'Message copied.'
                } catch (e) {
                    $('cvWaText').select();
                    $('cvWaStatus').textContent = 'Press Ctrl+C to copy.'
                }
            };
            $('cvWaReset').onclick = () => {
                generate();
                $('cvWaStatus').textContent = 'Template restored.'
            };
            $('cvWaClose').onclick = () => $('cvWaDialog').close();
            $('cvWaLang').onchange = $('cvWaType').onchange = () => {
                generate();
                $('cvWaStatus').textContent = 'Template refreshed; review before sending.'
            };
            $('cvWaText').oninput = reset;
            $('cvWaOpen').onclick = () => {
                const p = phone(),
                    body = $('cvWaText').value.trim();
                if (!p || !body) return alert('A valid customer mobile number and message are required.');
                opened = {
                    body,
                    language: $('cvWaLang').value,
                    report_id: report.id
                };
                window.open('https://wa.me/' + p + '?text=' + encodeURIComponent(body), '_blank', 'noopener,noreferrer');
                $('cvWaSent').disabled = unavailable;
                $('cvWaStatus').textContent = 'Send in WhatsApp, then return here to confirm.'
            };
            $('cvWaSent').onclick = async () => {
                if (!opened || !confirm('Confirm you actually sent this message in WhatsApp?')) return;
                const b = $('cvWaSent');
                b.disabled = true;
                try {
                    await save('sent', opened.body, {
                        language: opened.language,
                        report_id: opened.report_id
                    })
                } catch (e) {
                    $('cvWaStatus').textContent = e.message;
                    b.disabled = false
                }
            };
        })();
    </script>
</body>

</html>