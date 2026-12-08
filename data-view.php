<?php
require_once __DIR__ . '/config/report-admin.php';
$page = 'data-view';
$title = 'Report Data View';
arGuard('data-view');
header('Cache-Control: no-store');
$arRequestedReportId = filter_var($_GET['id'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
$rvError = '';
$r = null;
try {
    if (!$arRequestedReportId) {
        http_response_code(400);
        $rvError = 'Invalid report ID.';
    } else {
        $r = arQuery('SELECT r.id,r.customer_id,r.input_json,r.language_code,r.amount_paise,r.payment_status,r.subscription_status,r.created_at,r.paid_at,r.razorpay_order_id,r.razorpay_payment_id,d.name domain,d.topics_config,c.name customer FROM customer_astro_reports r LEFT JOIN astro_domains d ON d.id=r.astro_domain_id LEFT JOIN customers c ON c.id=r.customer_id WHERE r.id=?', [$arRequestedReportId])[0] ?? null;
        if (!$r) {
            http_response_code(404);
            $rvError = 'Report not found.';
        } else {
            // Fetch actual saved topics directly, independent of recovery helpers.
            $reportTopics = arQuery('SELECT topic_hash, topic, result, ai_used, prediction_source, generated_at FROM customer_astro_report_topics WHERE report_id = ? ORDER BY generated_at, topic_hash', [$arRequestedReportId]);
            $input = json_decode($r['input_json'], true);
            $input = is_array($input) ? $input : [];
            $labels = ['name' => 'Full name', 'gender' => 'Gender', 'dob' => 'Date of birth', 'birth_time' => 'Birth time', 'birth_place' => 'Birth place', 'birth_time_mode' => 'Birth time mode', 'latitude' => 'Latitude', 'longitude' => 'Longitude'];
            $langs = ['ta' => 'Tamil', 'en' => 'English', 'gu' => 'Gujarati', 'hi' => 'Hindi', 'te' => 'Telugu', 'ml' => 'Malayalam', 'ur' => 'Urdu', 'kn' => 'Kannada'];
            $fields = [];
            $flatten = function (array $values, string $prefix = '') use (&$flatten, &$fields, $labels) {
                foreach ($values as $k => $v) {
                    $label = $labels[$k] ?? ucfirst(str_replace('_', ' ', (string)$k));
                    if (is_array($v)) {
                        $flatten($v, $prefix . $label . ' / ');
                        continue;
                    }
                    if ($k === 'dob' && is_string($v) && preg_match('/^\d{4}-\d{2}-\d{2}$/D', $v)) $v = date('d M Y', strtotime($v));
                    if ($k === 'birth_time' && is_string($v) && preg_match('/^\d{2}:\d{2}(:\d{2})?$/D', $v)) $v = date('h:i A', strtotime($v));
                    $fields[$prefix . $label] = is_bool($v) ? ($v ? 'Yes' : 'No') : ($v === null || $v === '' ? 'Not provided' : (string)$v);
                }
            };
            $flatten($input);
            $completed = array_filter($reportTopics, static fn($t) => trim((string)$t['result']) !== '');
            $expected = json_decode($r['topics_config'] ?? '[]', true);
            $expected = is_array($expected) ? array_values(array_unique(array_filter($expected, 'is_string'))) : [];
            $missingTopics = array_diff($expected, array_column($completed, 'topic'));
            $matched = count($expected) - count($missingTopics);
        }
    }
} catch (Throwable $e) {
    error_log('Report view: ' . get_class($e));
    http_response_code(500);
    $rvError = 'Unable to load report. Check server log.';
}
// Keep report data isolated from shared layout variables.
$rvData = [$r, $arRequestedReportId, $reportTopics ?? [], $input ?? [], $fields ?? [], $langs ?? [], $completed ?? [], $expected ?? [], $missingTopics ?? [], $matched ?? 0];
?>
<!doctype html>
<html lang="en">

<head><?php include __DIR__ . '/includes/header.php'; ?><title>Report Data View</title>
    <style>
        .rv-wrap {
            max-width: 1450px;
            margin: auto;
            display: grid;
            gap: 20px;
            padding-bottom: 40px
        }

        .rv-top {
            display: flex;
            justify-content: space-between;
            align-items: center;
            gap: 12px;
            flex-wrap: wrap
        }

        .rv-top h1 {
            font-size: 26px;
            font-weight: 750
        }

        .rv-back {
            background: white;
            border: 1px solid #ddd6cb;
            border-radius: 10px;
            padding: 10px 16px;
            font-weight: 600
        }

        .rv-kicker {
            font-size: 11px;
            letter-spacing: .08em;
            color: #92400e;
            font-weight: 700
        }

        .rv-wrap a {
            color: #92400e
        }

        .rv-wrap a:hover {
            text-decoration: underline
        }
    </style>
</head>

<body class="h-screen overflow-hidden flex bg-[#f6f4f0] text-[#1f242d]">
    <div id="sidebarOverlay" class="fixed inset-0 bg-black/50 z-30 hidden lg:hidden"></div><?php include __DIR__ . '/includes/sidebar.php'; ?><div class="flex-1 h-screen flex flex-col min-w-0 overflow-hidden"><?php include __DIR__ . '/includes/topbar.php'; ?><main class="flex-1 overflow-y-auto p-4 sm:p-7">
            <div class="rv-wrap">
                <header class="rv-top">
                    <div>
                        <div class="rv-kicker">AARADHANAI / REPORT MANAGEMENT</div>
                        <h1>Report Data View</h1>
                        <p class="text-sm text-stone-500">Review saved birth details and predictions.</p>
                    </div><a class="rv-back" href="<?= arH(adminUrl('report-data')) ?>">← Back to reports</a>
                </header>
                <?php if ($rvError !== ''): ?><p role="alert" class="bg-white rounded-xl p-5"><?= arH($rvError) ?></p><?php else: [$r, $arRequestedReportId, $reportTopics, $input, $fields, $langs, $completed, $expected, $missingTopics, $matched] = $rvData; ?>

                    <style>
                        .rv-card {
                            background: #fff;
                            border: 1px solid #e7e2da;
                            border-radius: 16px;
                            padding: 24px;
                            min-width: 0;
                            box-shadow: 0 3px 12px #39270d06
                        }

                        .rv-grid {
                            display: grid;
                            grid-template-columns: repeat(auto-fit, minmax(min(100%, 210px), 1fr));
                            gap: 14px
                        }

                        .rv-field {
                            background: #faf9f6;
                            border: 1px solid #eee9e1;
                            border-radius: 10px;
                            padding: 14px;
                            overflow-wrap: anywhere
                        }

                        .rv-label {
                            font-size: 12px;
                            color: #78716c;
                            display: block;
                            margin-bottom: 6px
                        }

                        .rv-value {
                            font-weight: 600;
                            color: #292524
                        }

                        .rv-title {
                            font-size: 18px;
                            font-weight: 700;
                            margin-bottom: 16px
                        }

                        .rv-meta {
                            font-size: 13px;
                            color: #78716c;
                            margin: 8px 0 18px
                        }

                        .rv-result {
                            font-size: 15px;
                            line-height: 1.85;
                            overflow-wrap: anywhere
                        }

                        .rv-result p {
                            margin: 0 0 12px;
                            white-space: pre-wrap
                        }

                        .rv-result h3 {
                            font-weight: 700;
                            font-size: 17px;
                            color: #78350f;
                            margin: 20px 0 10px
                        }

                        .rv-result ul {
                            list-style: disc;
                            padding-left: 24px;
                            margin-bottom: 14px
                        }

                        .rv-result li {
                            margin: 6px 0
                        }

                        .rv-pill {
                            display: inline-block;
                            background: #f5eee1;
                            color: #854d0e;
                            padding: 5px 10px;
                            border-radius: 8px;
                            font-size: 12px;
                            font-weight: 600
                        }

                        .rv-bar {
                            height: 8px;
                            background: #eee9e1;
                            border-radius: 8px;
                            overflow: hidden;
                            margin-top: 12px
                        }

                        .rv-bar span {
                            display: block;
                            height: 100%;
                            background: #b45309
                        }

                        .rv-head {
                            display: flex;
                            justify-content: space-between;
                            align-items: flex-start;
                            gap: 12px;
                            flex-wrap: wrap
                        }

                        @media(max-width:600px) {
                            .rv-card {
                                padding: 16px
                            }
                        }
                    </style>
                    <section class="rv-card">
                        <div class="rv-head">
                            <div><span class="rv-label">REPORT #<?= (int)$arRequestedReportId ?></span>
                                <h2 class="rv-title"><?= arH($r['domain'] ?? 'Unavailable service') ?></h2>
                            </div><span class="rv-pill"><?= arH(ucfirst($r['payment_status'])) ?></span>
                        </div>
                        <div class="rv-grid">
                            <div class="rv-field"><span class="rv-label">Customer account</span><?= arLink('customerview', $r['customer_id'], ($r['customer'] ?: ($input['name'] ?? 'Customer #' . $r['customer_id']))) ?></div>
                            <div class="rv-field"><span class="rv-label">Report amount</span><span class="rv-value"><?= arMoney($r['amount_paise']) ?></span></div>
                            <div class="rv-field"><span class="rv-label">Language</span><span class="rv-value"><?= arH($langs[$r['language_code']] ?? $r['language_code']) ?></span></div>
                            <div class="rv-field"><span class="rv-label">Saved predictions</span><span class="rv-value"><?= count($completed) ?> topics</span><?php if ($expected): ?><div class="rv-meta"><?= $matched ?> / <?= count($expected) ?> configured topics</div>
                                    <div class="rv-bar"><span style="width:<?= (int)(100 * $matched / count($expected)) ?>%"></span></div><?php endif; ?>
                            </div>
                        </div>
                    </section>
                    <section class="rv-card">
                        <h2 class="rv-title">Customer birth details</h2>
                        <div class="rv-grid">
                            <?php foreach ($fields as $label => $value): ?><div class="rv-field"><span class="rv-label"><?= arH($label) ?></span><span class="rv-value"><?= arH($value) ?></span></div><?php endforeach; ?>
                            <?php if (!$fields): ?><p>No saved input details.</p><?php endif; ?></div>
                    </section>
                    <section class="rv-card">
                        <div class="rv-head">
                            <h2 class="rv-title">Prediction report</h2><span class="rv-pill"><?= count($completed) ?> saved</span>
                        </div>
                        <?php if (!$completed): ?><p class="rv-meta">No saved prediction results for this report.</p><?php endif; ?>
                        <?php foreach (array_values($completed) as $i => $t): ?>
                            <article class="rv-card" style="margin-top:16px;box-shadow:none">
                                <h2 class="rv-title"><?= $i + 1 ?>. <?= arH($t['topic']) ?></h2>
                                <div class="rv-meta">Source: <?= arH($t['prediction_source'] ?? 'Manual / unknown') ?> · <?= arH($t['generated_at'] ?? 'Date unavailable') ?></div>
                                <div class="rv-result">
                                    <?php
                                                                                                                            // Escape first, then allow only simple formatting generated here.
                                                                                                                            $listOpen = false;
                                                                                                                            foreach ((preg_split('/\R/u', (string)$t['result']) ?: []) as $line) {
                                                                                                                                $line = trim($line);
                                                                                                                                $isList = preg_match('/^[-*]\s+(.+)$/u', $line, $m);
                                                                                                                                if (!$isList && $listOpen) {
                                                                                                                                    echo '</ul>';
                                                                                                                                    $listOpen = false;
                                                                                                                                }
                                                                                                                                if ($line === '') continue;
                                                                                                                                if ($isList) {
                                                                                                                                    if (!$listOpen) {
                                                                                                                                        echo '<ul>';
                                                                                                                                        $listOpen = true;
                                                                                                                                    }
                                                                                                                                    $line = $m[1];
                                                                                                                                }
                                                                                                                                $heading = !$isList && preg_match('/^#{1,6}\s+(.+)$/u', $line, $m);
                                                                                                                                if ($heading) $line = $m[1];
                                                                                                                                $safe = preg_replace('/\*\*(.+?)\*\*/u', '<strong>$1</strong>', arH($line));
                                                                                                                                $tag = $isList ? 'li' : ($heading ? 'h3' : 'p');
                                                                                                                                echo '<' . $tag . '>' . $safe . '</' . $tag . '>';
                                                                                                                            }
                                                                                                                            if ($listOpen) echo '</ul>';
                                                                                                                            if (trim((string)$t['result']) === '') echo '<p>Result not generated.</p>';
                                    ?>
                                </div>
                            </article>
                        <?php endforeach; ?>
                        <?php if ($missingTopics): ?><div style="margin-top:18px"><?= arLink('ai-rework', $arRequestedReportId, 'Rework missing topics') ?></div><?php endif; ?>
                    </section>
                <?php endif; ?>
            </div>
        </main>
    </div>
</body>

</html>