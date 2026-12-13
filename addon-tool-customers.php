<?php
require_once __DIR__ . '/config/autoload.php';
requireAdminLogin();
if (!isSuperAdmin() && !canAccessPage('addon-tool-customers')) {
    http_response_code(403);
    exit('Access denied');
}
header('Cache-Control: no-store, private');
header('Referrer-Policy: no-referrer');
require_once __DIR__ . '/includes/business-data.php';
function atcInput($key, $max = 80): string
{
    $v = $_GET[$key] ?? '';
    return is_string($v) ? trim(substr($v, 0, $max)) : '';
}
function atcDate($v): bool
{
    $d = DateTimeImmutable::createFromFormat('!Y-m-d', $v);
    return $d && $d->format('Y-m-d') === $v;
}
$q = atcInput('q');
$tool = filter_var(atcInput('tool'), FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]) ?: 0;
$from = atcInput('from', 10);
$to = atcInput('to', 10);
$dateField = atcInput('date_field') === 'created_at' ? 'created_at' : 'last_seen_at';
$page = filter_var(atcInput('page'), FILTER_VALIDATE_INT, ['options' => ['min_range' => 1, 'max_range' => 1000000]]) ?: 1;
$size = 30;
$error = '';
$rows = [];
$tools = [];
$total = $count = 0;
$pages = 1;
$matches = [];
$trackingUnavailable = false;
$canTrack = isSuperAdmin() || canAccessPage('customer-tracking');
function atcLink($page): string
{
    global $q, $tool, $from, $to, $dateField;
    return baH(adminUrl('addon-tool-customers') . '?' . http_build_query(['page' => $page, 'q' => $q, 'tool' => $tool, 'from' => $from, 'to' => $to, 'date_field' => $dateField]));
}
try {
    $tools = baRows($db, 'SELECT id,name FROM addon_tools ORDER BY name,id');
    $total = (int)baRows($db, 'SELECT COUNT(*) n FROM addon_tool_contacts')[0]['n'];
    if (($from !== '' && !atcDate($from)) || ($to !== '' && !atcDate($to)) || ($from !== '' && $to !== '' && $from > $to)) throw new InvalidArgumentException('Choose a valid date range.');
    $conditions = [];
    $args = [];
    if ($q !== '') {
        $term = '%' . str_replace(['!', '%', '_'], ['!!', '!%', '!_'], $q) . '%';
        $conditions[] = "(c.mobile LIKE ? ESCAPE '!' OR f.name LIKE ? ESCAPE '!' OR l.name LIKE ? ESCAPE '!')";
        $args = [$term, $term, $term];
    }
    if ($tool) {
        $conditions[] = '(c.first_tool_id=? OR c.last_tool_id=?)';
        array_push($args, $tool, $tool);
    }
    if ($from !== '') {
        $conditions[] = "c.$dateField >= ?";
        $args[] = $from . ' 00:00:00';
    }
    if ($to !== '') {
        $conditions[] = "c.$dateField < ?";
        $args[] = (new DateTimeImmutable($to))->modify('+1 day')->format('Y-m-d') . ' 00:00:00';
    }
    $where = $conditions ? ' WHERE ' . implode(' AND ', $conditions) : '';
    $join = ' FROM addon_tool_contacts c LEFT JOIN addon_tools f ON f.id=c.first_tool_id LEFT JOIN addon_tools l ON l.id=c.last_tool_id';
    $count = (int)baRows($db, 'SELECT COUNT(*) n' . $join . $where, $args)[0]['n'];
    $pages = max(1, (int)ceil($count / $size));
    $page = min($page, $pages);
    $offset = ($page - 1) * $size;
    $rows = baRows($db, "SELECT c.id,c.mobile,COALESCE(f.name,CONCAT('Tool #',c.first_tool_id),'—') first_tool,COALESCE(l.name,CONCAT('Tool #',c.last_tool_id),'—') last_tool,c.created_at,c.last_seen_at" . $join . $where . " ORDER BY c.last_seen_at DESC,c.id DESC LIMIT $size OFFSET $offset", $args);
} catch (InvalidArgumentException $e) {
    $error = $e->getMessage();
} catch (Throwable $e) {
    $error = 'Contacts temporarily unavailable.';
    error_log('Addon contacts query: ' . $e->getMessage());
}
try {
    if (!$error && $canTrack && $rows) {
        $phones = [];
        foreach ($rows as $r) {
            $p = preg_replace('/[^0-9]/', '', $r['mobile']);
            if (strlen($p) === 12 && substr($p, 0, 2) === '91') $phones[] = substr($p, 2);
            elseif (strlen($p) === 10) $phones[] = $p;
        }
        $variants = [];
        foreach (array_unique($phones) as $p) {
            array_push($variants, $p, '91' . $p, '+91' . $p);
        }
        if ($variants) {
            $marks = implode(',', array_fill(0, count($variants), '?'));
            $tracking = baRows($db, "SELECT t.id,COALESCE(NULLIF(TRIM(c.mobile) COLLATE utf8mb4_unicode_ci,''),NULLIF(TRIM(t.mobile) COLLATE utf8mb4_unicode_ci,'')) mobile FROM customer_utm_tracking t LEFT JOIN customers c ON c.id=t.customer_id WHERE COALESCE(NULLIF(TRIM(c.mobile) COLLATE utf8mb4_unicode_ci,''),NULLIF(TRIM(t.mobile) COLLATE utf8mb4_unicode_ci,'')) IN ($marks) ORDER BY t.updated_at DESC,t.id DESC", $variants);
            foreach ($tracking as $t) {
                $p = preg_replace('/[^0-9]/', '', $t['mobile']);
                if (strlen($p) === 12 && substr($p, 0, 2) === '91') $p = substr($p, 2);
                if (!isset($matches[$p])) $matches[$p] = [(int)$t['id']];
            }
        }
    }
} catch (Throwable $e) {
    $trackingUnavailable = true;
    $matches = [];
    error_log('Addon contacts tracking query: ' . $e->getMessage());
}
?>
<!DOCTYPE html>
<html lang="en">

<head><?php include __DIR__ . '/includes/header.php'; ?><title>Add-on Tool Customers</title>
    <style>
        .atc-hero {
            background: #fff; border: 1px solid #e7e1d7;
            color: #541d28
        }

        .atc-gold {
            background: #fbf2df; border: 1px solid #e7e1d7;
            color: #542d15
        }

        .atc-field {
            width: 100%;
            border: 1px solid #ded5c6;
            border-radius: 9px;
            padding: 7px 10px;
            background: #fff;
            min-height: 34px;
            font-size: 13px
        }

        .atc-field:focus {
            outline: 2px solid #c38a35;
            outline-offset: 1px
        }

        .atc-label {
            display: block;
            font-size: 11px;
            font-weight: 600;
            color: #57534e;
            margin-bottom: 4px
        }

        .atc-row:hover {
            background: #fffbf2
        }

        .atc-action {
            display: inline-flex;
            align-items: center;
            gap: 4px;
            background: #541d28;
            color: #fff4db;
            border-radius: 7px;
            padding: 6px 10px;
            font-size: 11.5px;
            font-weight: 600
        }

        .atc-action:hover {
            background: #71303b
        }
    </style>
</head>

<body class="h-screen overflow-hidden flex bg-[#f6f4f0] text-stone-900">
    <div id="sidebarOverlay" class="fixed inset-0 bg-black/50 z-30 hidden lg:hidden"></div><?php include __DIR__ . '/includes/sidebar.php'; ?><div class="flex-1 h-screen flex flex-col min-w-0"><?php include __DIR__ . '/includes/topbar.php'; ?><main class="flex-1 overflow-y-auto p-3 sm:p-5">
            <div class="max-w-7xl mx-auto space-y-3">
                <section class="atc-hero rounded-xl px-3 py-2.5 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-2">
                    <div>
                        <p class="text-[11px] uppercase tracking-wider opacity-80">Customer insights / Astrology tools</p>
                        <h1 class="text-base sm:text-lg font-bold mt-0.5">Add-on Tool Customers</h1>
                    </div>
                    <p class="text-xs opacity-90">Collected contacts and tool activity</p>
                </section>
                <section class="grid grid-cols-1 sm:grid-cols-3 gap-3">
                    <div class="atc-gold rounded-xl px-3 py-2">
                        <p class="text-xs font-medium">Total contacts</p>
                        <p class="text-lg font-bold mt-0.5"><?= $error ? '—' : number_format($total) ?></p>
                    </div>
                    <div class="bg-white border border-stone-200 rounded-xl px-3 py-2">
                        <p class="text-xs text-stone-500">Matching contacts</p>
                        <p class="text-lg font-bold mt-0.5"><?= $error ? '—' : number_format($count) ?></p>
                    </div>
                    <div class="bg-white border border-stone-200 rounded-xl px-3 py-2">
                        <p class="text-xs text-stone-500">Configured tools</p>
                        <p class="text-lg font-bold mt-0.5"><?= number_format(count($tools)) ?></p>
                    </div>
                </section>
                <form method="get" action="<?= baH(adminUrl('addon-tool-customers')) ?>" class="bg-white border border-stone-200 rounded-xl p-3.5 space-y-3">
                    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-6 gap-2.5 items-end">
                        <label><span class="atc-label">Mobile or tool</span><input class="atc-field" type="search" name="q" maxlength="80" value="<?= baH($q) ?>" placeholder="Search"></label>
                        <label><span class="atc-label">Add-on tool</span><select class="atc-field" name="tool">
                                <option value="0">All tools</option><?php foreach ($tools as $t): ?><option value="<?= (int)$t['id'] ?>" <?= $tool === (int)$t['id'] ? 'selected' : '' ?>><?= baH($t['name']) ?></option><?php endforeach; ?>
                            </select></label>
                        <label><span class="atc-label">Date type</span><select class="atc-field" name="date_field">
                                <option value="last_seen_at" <?= $dateField === 'last_seen_at' ? 'selected' : '' ?>>Last seen</option>
                                <option value="created_at" <?= $dateField === 'created_at' ? 'selected' : '' ?>>First collected</option>
                            </select></label>
                        <label><span class="atc-label">From</span><input class="atc-field" type="date" name="from" value="<?= baH($from) ?>"></label>
                        <label><span class="atc-label">To</span><input class="atc-field" type="date" name="to" value="<?= baH($to) ?>"></label>
                        <div class="flex gap-1.5"><button class="atc-action flex-1 justify-center" style="min-height:36px">Filter</button><a class="border rounded-lg px-3 py-1.5 text-xs flex items-center" href="<?= baH(adminUrl('addon-tool-customers')) ?>">Reset</a></div>
                    </div>
                </form>
                <?php if ($error): ?><div role="alert" class="bg-white border border-amber-200 rounded-xl p-3.5 text-xs"><?= baH($error) ?></div><?php else: ?>
                    <section class="bg-white rounded-xl border border-stone-200 overflow-hidden">
                        <div class="px-4 py-2.5 border-b flex items-center justify-between gap-2">
                            <h2 class="text-sm font-bold">Collected contacts</h2>
                            <span class="text-xs text-stone-500"><?= number_format($count) ?> records</span>
                        </div>
                        <div class="overflow-x-auto">
                            <table class="w-full text-left text-xs">
                                <thead class="bg-stone-50 text-[11px] uppercase text-stone-500">
                                    <tr><?php foreach (['Mobile / Contact', 'First tool', 'Last tool', 'First collected', 'Last seen', 'Activity'] as $h): ?><th class="px-3 py-2.5 whitespace-nowrap"><?= baH($h) ?></th><?php endforeach; ?></tr>
                                </thead>
                                <tbody class="divide-y divide-stone-100"><?php foreach ($rows as $r): $p = preg_replace('/[^0-9]/', '', $r['mobile']);
                                                                                                                                                        if (strlen($p) === 12 && substr($p, 0, 2) === '91') $p = substr($p, 2);
                                                                                                                                                        $ids = $matches[$p] ?? []; ?><tr class="atc-row">
                                            <td class="px-3 py-2 whitespace-nowrap">
                                                <p class="font-semibold text-xs"><?= baH($r['mobile']) ?></p>
                                                <p class="text-[11px] text-stone-500">#<?= (int)$r['id'] ?></p>
                                            </td>
                                            <td class="px-3 py-2"><?= baH($r['first_tool']) ?></td>
                                            <td class="px-3 py-2"><span class="bg-amber-50 text-amber-900 rounded px-1.5 py-0.5 inline-block"><?= baH($r['last_tool']) ?></span></td>
                                            <td class="px-3 py-2 whitespace-nowrap"><?= baH($r['created_at']) ?></td>
                                            <td class="px-3 py-2 whitespace-nowrap"><?= baH($r['last_seen_at']) ?></td>
                                            <td class="px-3 py-2 whitespace-nowrap"><?php if ($canTrack && $ids): ?><a class="atc-action" href="<?= baH(adminUrl('customer-tracking-view') . '?id=' . $ids[0]) ?>">View activity →</a><?php else: ?><span class="text-[11px] text-stone-500"><?= $canTrack ? ($trackingUnavailable ? 'Activity temporarily unavailable' : 'No matching activity') : 'Restricted' ?></span><?php endif; ?></td>
                                        </tr><?php endforeach; ?><?php if (!$rows): ?><tr>
                                            <td colspan="6" class="p-6 text-center text-xs text-stone-500">No matching contacts found.</td>
                                        </tr><?php endif; ?></tbody>
                            </table>
                        </div>
                        <div class="px-4 py-2.5 border-t flex flex-wrap items-center justify-between gap-2 text-xs"><span>Page <?= $page ?> of <?= $pages ?></span>
                            <div class="flex gap-1.5"><?php if ($page > 1): ?><a class="border rounded-lg px-3 py-1" href="<?= atcLink($page - 1) ?>">Previous</a><?php endif; ?><?php if ($page < $pages): ?><a class="border rounded-lg px-3 py-1" href="<?= atcLink($page + 1) ?>">Next</a><?php endif; ?></div>
                        </div>
                    </section><?php endif; ?>
            </div>
        </main>
    </div>
    <script src="javascripts/main.js"></script>
</body>

</html>