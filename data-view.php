<?php
require_once __DIR__ . '/config/autoload.php';
requireAdminLogin();

if (!isSuperAdmin() && !canAccessPage('data-view')) {
    http_response_code(403);
    exit('Access Denied.');
}

$page = 'data-view';
$title = 'Report Data View';
header('Cache-Control: no-store');

function dvH($v): string
{
    return htmlspecialchars((string)$v, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function dvMoney($paise): string
{
    return '₹' . number_format((int)$paise / 100, 2);
}

$arRequestedReportId = filter_var($_GET['id'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
$rvError = '';
$r = null;

try {
    if (!$arRequestedReportId) {
        http_response_code(400);
        $rvError = 'Invalid report ID.';
    } else {
        $stmt = $db->prepare(
            'SELECT r.id,r.customer_id,r.input_json,r.language_code,r.amount_paise,
            r.payment_status,r.subscription_status,r.created_at,r.paid_at,
            r.razorpay_order_id,r.razorpay_payment_id,
            d.name AS domain,d.topics_config,c.name AS customer
            FROM customer_astro_reports r
            LEFT JOIN astro_domains d ON d.id=r.astro_domain_id
            LEFT JOIN customers c ON c.id=r.customer_id
            WHERE r.id=?
            LIMIT 1'
        );
        $stmt->execute([$arRequestedReportId]);
        $r = $stmt->fetch(PDO::FETCH_ASSOC) ?: null;

        if (!$r) {
            http_response_code(404);
            $rvError = 'Report not found.';
        } else {
            $topicStmt = $db->prepare(
                'SELECT topic_hash, topic, result, ai_used, prediction_source, generated_at
                FROM customer_astro_report_topics
                WHERE report_id = ? ORDER BY generated_at, topic_hash'
            );
            $topicStmt->execute([$arRequestedReportId]);
            $reportTopics = $topicStmt->fetchAll(PDO::FETCH_ASSOC);

            $input = json_decode((string)($r['input_json'] ?? ''), true);
            $input = is_array($input) ? $input : [];

            $labels = [
                'name' => 'Full name',
                'gender' => 'Gender',
                'dob' => 'Date of birth',
                'birth_time' => 'Birth time',
                'birth_place' => 'Birth place',
                'birth_time_mode' => 'Birth time mode',
                'latitude' => 'Latitude',
                'longitude' => 'Longitude',
            ];
            $langs = [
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

            $fields = [];
            $flatten = function (array $values, string $prefix = '') use (&$flatten, &$fields, $labels) {
                foreach ($values as $k => $v) {
                    $label = $labels[$k] ?? ucfirst(str_replace('_', ' ', (string)$k));
                    if (is_array($v)) {
                        $flatten($v, $prefix . $label . ' / ');
                        continue;
                    }
                    if ($k === 'dob' && is_string($v) && preg_match('/^\d{4}-\d{2}-\d{2}$/D', $v)) {
                        $v = date('d M Y', strtotime($v));
                    }
                    if ($k === 'birth_time' && is_string($v) && preg_match('/^\d{2}:\d{2}(:\d{2})?$/D', $v)) {
                        $v = date('h:i A', strtotime($v));
                    }
                    $fields[$prefix . $label] = is_bool($v)
                        ? ($v ? 'Yes' : 'No')
                        : ($v === null || $v === '' ? 'Not provided' : (string)$v);
                }
            };
            $flatten($input);

            $completed = array_filter($reportTopics, static fn($t) => trim((string)($t['result'] ?? '')) !== '');
            $expected = json_decode((string)($r['topics_config'] ?? '[]'), true);
            $expected = is_array($expected) ? array_values(array_unique(array_filter($expected, 'is_string'))) : [];
            $missingTopics = array_diff($expected, array_column($completed, 'topic'));
            $matched = count($expected) - count($missingTopics);
        }
    }
} catch (Throwable $e) {
    error_log('Report view failed: ' . get_class($e));
    http_response_code(500);
    $rvError = 'Unable to load report. Please check the server log.';
}

$rvData = [
    $r,
    $arRequestedReportId,
    $reportTopics ?? [],
    $input ?? [],
    $fields ?? [],
    $langs ?? [],
    $completed ?? [],
    $expected ?? [],
    $missingTopics ?? [],
    $matched ?? 0,
];
?>
<!doctype html>
<html lang="en">

<head>
    <?php include __DIR__ . '/includes/header.php'; ?>
    <title><?= getPageTitle('Report Data View') ?></title>
    <style>
        .rv-wrap {
            max-width: 1360px;
            margin: 0 auto;
            display: grid;
            gap: 14px;
            padding-bottom: 24px;
            color: #292524;
            font-size: 13.5px;
        }

        .rv-wrap * {
            box-sizing: border-box;
        }

        .rv-top {
            display: flex;
            justify-content: space-between;
            align-items: center;
            gap: 12px;
            flex-wrap: wrap;
        }

        .rv-kicker {
            font-size: 10.5px;
            font-weight: 700;
            letter-spacing: 1.4px;
            color: #a16207;
            margin-bottom: 3px;
        }

        .rv-top h1 {
            font-size: 22px;
            line-height: 1.2;
            font-weight: 700;
            letter-spacing: -0.4px;
            margin: 0;
        }

        .rv-sub {
            color: #78716c;
            font-size: 11.5px;
            margin-top: 2px;
        }

        .rv-btn {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 6px;
            height: 34px;
            padding: 0 12px;
            background: #fff;
            border: 1px solid #e7e5e4;
            border-radius: 8px;
            font-size: 12.5px;
            font-weight: 600;
            color: #292524;
            text-decoration: none;
            white-space: nowrap;
        }

        .rv-btn:hover {
            background: #faf5eb;
        }

        .rv-btn-primary {
            background: #92400e;
            color: #fff;
            border-color: #92400e;
        }

        .rv-btn-primary:hover {
            background: #78350f;
            color: #fff;
        }

        .rv-card {
            background: #fff;
            border: 1px solid #e7e5e4;
            border-radius: 12px;
            padding: 16px;
            min-width: 0;
            box-shadow: 0 2px 8px rgba(41, 37, 36, 0.04);
        }

        .rv-card-nested {
            margin-top: 12px;
            box-shadow: none;
            background: #fdfbf7;
        }

        .rv-head {
            display: flex;
            justify-content: space-between;
            align-items: flex-start;
            gap: 10px;
            flex-wrap: wrap;
            margin-bottom: 12px;
        }

        .rv-title {
            font-size: 16px;
            line-height: 1.3;
            font-weight: 700;
            color: #1c1917;
            margin: 0;
        }

        .rv-grid {
            display: grid;
            grid-template-columns: repeat(4, minmax(0, 1fr));
            gap: 10px;
        }

        .rv-field {
            background: #faf9f7;
            border: 1px solid #f0eeeb;
            border-radius: 9px;
            padding: 10px 12px;
            min-width: 0;
            overflow-wrap: anywhere;
        }

        .rv-label {
            font-size: 11px;
            font-weight: 600;
            color: #78716c;
            display: block;
            margin-bottom: 3px;
        }

        .rv-value {
            font-weight: 600;
            font-size: 13px;
            color: #1c1917;
        }

        .rv-value a {
            color: #92400e;
            font-weight: 650;
            text-decoration: none;
        }

        .rv-value a:hover {
            text-decoration: underline;
        }

        .rv-meta {
            font-size: 11.5px;
            color: #78716c;
            margin-top: 4px;
        }

        .rv-pill {
            display: inline-flex;
            align-items: center;
            background: #fef3c7;
            color: #92400e;
            border: 1px solid #fde68a;
            padding: 3px 9px;
            border-radius: 999px;
            font-size: 11px;
            font-weight: 600;
            white-space: nowrap;
        }

        .rv-bar {
            height: 6px;
            background: #e7e5e4;
            border-radius: 999px;
            overflow: hidden;
            margin-top: 8px;
        }

        .rv-bar span {
            display: block;
            height: 100%;
            background: #b45309;
        }

        .rv-result {
            font-size: 13.5px;
            line-height: 1.7;
            color: #292524;
            overflow-wrap: anywhere;
            margin-top: 10px;
            padding-top: 10px;
            border-top: 1px solid #f0eeeb;
        }

        .rv-result p {
            margin: 0 0 10px;
            white-space: pre-wrap;
        }

        .rv-result p:last-child {
            margin-bottom: 0;
        }

        .rv-result h3 {
            font-weight: 700;
            font-size: 14.5px;
            color: #78350f;
            margin: 14px 0 6px;
        }

        .rv-result ul {
            list-style: disc;
            padding-left: 20px;
            margin: 0 0 10px;
        }

        .rv-result li {
            margin: 4px 0;
        }

        .rv-empty {
            color: #78716c;
            font-size: 13px;
            margin: 0;
        }

        @media (max-width: 960px) {
            .rv-grid {
                grid-template-columns: repeat(2, minmax(0, 1fr));
            }
        }

        @media (max-width: 640px) {
            .rv-top h1 {
                font-size: 19px;
            }

            .rv-card {
                padding: 13px;
            }

            .rv-grid {
                grid-template-columns: minmax(0, 1fr);
                gap: 8px;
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
            <div class="rv-wrap">
                <header class="rv-top">
                    <div>
                        <div class="rv-kicker">AARADHANAI / REPORT MANAGEMENT</div>
                        <h1>Report Data View</h1>
                        <p class="rv-sub">Review saved birth details and predictions.</p>
                    </div>
                    <a class="rv-btn" href="<?= dvH(adminUrl('report-data')) ?>">← Back to reports</a>
                </header>

                <?php if ($rvError !== ''): ?>
                    <div role="alert" class="rv-card rv-empty"><?= dvH($rvError) ?></div>
                <?php else:
                    [$r, $arRequestedReportId, $reportTopics, $input, $fields, $langs, $completed, $expected, $missingTopics, $matched] = $rvData;
                    $customerId = (int)($r['customer_id'] ?? 0);
                    $customerLabel = trim((string)($r['customer'] ?? '')) !== ''
                        ? (string)$r['customer']
                        : (trim((string)($input['name'] ?? '')) !== '' ? (string)$input['name'] : 'Customer #' . $customerId);
                    $pct = $expected ? (int)round(100 * $matched / count($expected)) : 0;
                ?>
                    <section class="rv-card">
                        <div class="rv-head">
                            <div>
                                <span class="rv-label">REPORT #<?= (int)$arRequestedReportId ?></span>
                                <h2 class="rv-title"><?= dvH(trim((string)($r['domain'] ?? '')) ?: 'Unavailable service') ?></h2>
                            </div>
                            <span class="rv-pill"><?= dvH(ucfirst((string)($r['payment_status'] ?? 'pending'))) ?></span>
                        </div>

                        <div class="rv-grid">
                            <div class="rv-field">
                                <span class="rv-label">Customer account</span>
                                <div class="rv-value">
                                    <?php if ($customerId > 0): ?>
                                        <a href="<?= dvH(adminUrl('customerview') . '?id=' . $customerId) ?>"><?= dvH($customerLabel) ?></a>
                                    <?php else: ?>
                                        <?= dvH($customerLabel) ?>
                                    <?php endif; ?>
                                </div>
                            </div>
                            <div class="rv-field">
                                <span class="rv-label">Report amount</span>
                                <div class="rv-value"><?= dvH(dvMoney((int)($r['amount_paise'] ?? 0))) ?></div>
                            </div>
                            <div class="rv-field">
                                <span class="rv-label">Language</span>
                                <div class="rv-value"><?= dvH($langs[$r['language_code']] ?? (string)($r['language_code'] ?? '')) ?></div>
                            </div>
                            <div class="rv-field">
                                <span class="rv-label">Saved predictions</span>
                                <div class="rv-value"><?= count($completed) ?> topics</div>
                                <?php if ($expected): ?>
                                    <div class="rv-meta"><?= (int)$matched ?> / <?= count($expected) ?> configured topics</div>
                                    <div class="rv-bar"><span style="width:<?= $pct ?>%"></span></div>
                                <?php endif; ?>
                            </div>
                        </div>
                    </section>

                    <section class="rv-card">
                        <div class="rv-head">
                            <h2 class="rv-title">Customer birth details</h2>
                        </div>
                        <?php if (!$fields): ?>
                            <p class="rv-empty">No saved input details.</p>
                        <?php else: ?>
                            <div class="rv-grid">
                                <?php foreach ($fields as $label => $value): ?>
                                    <div class="rv-field">
                                        <span class="rv-label"><?= dvH($label) ?></span>
                                        <div class="rv-value"><?= dvH($value) ?></div>
                                    </div>
                                <?php endforeach; ?>
                            </div>
                        <?php endif; ?>
                    </section>

                    <section class="rv-card">
                        <div class="rv-head">
                            <h2 class="rv-title">Prediction report</h2>
                            <span class="rv-pill"><?= count($completed) ?> saved</span>
                        </div>

                        <?php if (!$completed): ?>
                            <p class="rv-empty">No saved prediction results for this report.</p>
                        <?php endif; ?>

                        <?php foreach (array_values($completed) as $i => $t): ?>
                            <article class="rv-card rv-card-nested">
                                <h3 class="rv-title"><?= ($i + 1) ?>. <?= dvH((string)($t['topic'] ?? '')) ?></h3>
                                <div class="rv-meta">
                                    Source: <?= dvH(trim((string)($t['prediction_source'] ?? '')) ?: 'Manual / unknown') ?>
                                    · <?= dvH(trim((string)($t['generated_at'] ?? '')) ?: 'Date unavailable') ?>
                                </div>
                                <div class="rv-result">
                                    <?php
                                    $listOpen = false;
                                    $rawResult = trim((string)($t['result'] ?? ''));
                                    if ($rawResult === '') {
                                        echo '<p>Result not generated.</p>';
                                    } else {
                                        foreach ((preg_split('/\R/u', $rawResult) ?: []) as $line) {
                                            $line = trim($line);
                                            $isList = preg_match('/^[-*]\s+(.+)$/u', $line, $m);
                                            if (!$isList && $listOpen) {
                                                echo '</ul>';
                                                $listOpen = false;
                                            }
                                            if ($line === '') {
                                                continue;
                                            }
                                            if ($isList) {
                                                if (!$listOpen) {
                                                    echo '<ul>';
                                                    $listOpen = true;
                                                }
                                                $line = $m[1];
                                            }
                                            $heading = !$isList && preg_match('/^#{1,6}\s+(.+)$/u', $line, $m);
                                            if ($heading) {
                                                $line = $m[1];
                                            }
                                            $safe = preg_replace('/\*\*(.+?)\*\*/u', '<strong>$1</strong>', dvH($line));
                                            $tag = $isList ? 'li' : ($heading ? 'h3' : 'p');
                                            echo '<' . $tag . '>' . $safe . '</' . $tag . '>';
                                        }
                                        if ($listOpen) {
                                            echo '</ul>';
                                        }
                                    }
                                    ?>
                                </div>
                            </article>
                        <?php endforeach; ?>

                        <?php if ($missingTopics): ?>
                            <div style="margin-top:14px">
                                <a class="rv-btn rv-btn-primary" href="<?= dvH(adminUrl('ai-rework') . '?id=' . (int)$arRequestedReportId) ?>">Rework missing topics</a>
                            </div>
                        <?php endif; ?>
                    </section>
                <?php endif; ?>
            </div>
        </main>
    </div>
</body>

</html>