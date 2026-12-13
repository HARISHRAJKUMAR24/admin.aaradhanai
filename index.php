<?php
require_once __DIR__ . '/config/autoload.php';
requireAdminLogin();
if (!isSuperAdmin() && !canAccessPage('index')) {
    http_response_code(403);
    exit('Access denied');
}
header('Cache-Control: no-store, private');
require_once __DIR__ . '/includes/business-data.php';
$page = 'index';
function aaDashboardCards(array $cards): void
{
    $icons = [

        // Add-on tool contacts
        'Add-on tool contacts' => '
            <rect x="4" y="3" width="16" height="18" rx="2"/>
            <circle cx="12" cy="9" r="2.5"/>
            <path d="M7.5 17v-1a4.5 4.5 0 019 0v1"/>
            <path d="M2 7h2M2 12h2M2 17h2"/>
        ',

        // Total customers
        'Total customers' => '
            <circle cx="9" cy="7" r="3"/>
            <path d="M2 21v-2a7 7 0 0114 0v2"/>
            <path d="M17 4a3 3 0 010 6"/>
            <path d="M18 14a6 6 0 014 6v1"/>
        ',

        // Total collections
        'Total collections' => '
            <rect x="3" y="5" width="18" height="15" rx="3"/>
            <path d="M3 8V6a3 3 0 013-3h11"/>
            <path d="M21 11h-6a2.5 2.5 0 000 5h6"/>
            <path d="M16 13.5h.01"/>
        ',

        // Paid subscriptions
        'Paid subscriptions' => '
            <rect x="2" y="5" width="20" height="14" rx="3"/>
            <path d="M2 10h20M6 15h3"/>
            <path d="m14 15 2 2 4-4"/>
        ',

        // Astro reports
        'Astro reports' => '
            <path d="M14 2H6a2 2 0 00-2 2v16a2 2 0 002 2h12a2 2 0 002-2V8z"/>
            <path d="M14 2v6h6"/>
            <path d="m12 10 1.5 3 3.5.5-2.5 2.5.5 3.5-3-1.5-3 1.5.5-3.5L7 13.5l3.5-.5z"/>
        ',

        // Free report customers
        'Free report customers' => '
            <circle cx="9" cy="7" r="4"/>
            <path d="M2 21v-2a7 7 0 0114 0v2"/>
            <path d="m16 11 2 2 4-4"/>
        ',

        // Free reports
        'Free reports' => '
            <rect x="3" y="8" width="18" height="4" rx="1"/>
            <path d="M5 12v9h14v-9M12 8v13"/>
            <path d="M12 8H7.5A2.5 2.5 0 1110 5.5z"/>
            <path d="M12 8h4.5A2.5 2.5 0 1014 5.5z"/>
        ',

        // Tool generations
        'Tool generations (tracked)' => '
            <path d="m12 2 2.5 7.5L22 12l-7.5 2.5L12 22l-2.5-7.5L2 12l7.5-2.5z"/>
            <path d="M19 2v4M17 4h4"/>
            <path d="M4 18v4M2 20h4"/>
        ',

        // Known free-tool customers
        'Known free-tool customers' => '
            <circle cx="9" cy="7" r="3.5"/>
            <path d="M2 21v-2a7 7 0 0114 0v2"/>
            <path d="m19 9 3 1.5v4c0 2-3 4-3 4s-3-2-3-4v-4z"/>
            <path d="m17.5 13.5 1 1 2-2"/>
        ',

        // Anonymous free-tool visitors
        'Anonymous free-tool visitors' => '
            <path d="M3 11a9 9 0 0118 0"/>
            <path d="M6 12v-1a6 6 0 0112 0v3"/>
            <path d="M9 11a3 3 0 016 0v4a12 12 0 01-2 7"/>
            <path d="M12 11v4a9 9 0 01-3 7"/>
            <path d="M6 15a9 9 0 01-2 5M9 15a9 9 0 01-2 6"/>
            <path d="M18 17a13 13 0 01-1 4"/>
        '
    ];

    // Fallback icon for future dashboard cards
    $defaultIcon = '
        <rect x="3" y="3" width="18" height="18" rx="3"/>
        <path d="M7 16v-4M12 16V8M17 16v-6"/>
    ';

    echo '<section class="aa-kpis"
                   aria-label="Business metrics">';

    foreach ($cards as $label => $value) {

        $icon = $icons[$label] ?? $defaultIcon;

        echo '
            <article class="aa-kpi">

                <span class="aa-kpi-mark"
                      aria-hidden="true">

                    <svg xmlns="http://www.w3.org/2000/svg"
                         viewBox="0 0 24 24"
                         fill="none"
                         stroke="currentColor"
                         stroke-width="1.6"
                         stroke-linecap="round"
                         stroke-linejoin="round"
                         focusable="false">

                        ' . $icon . '

                    </svg>

                </span>

                <p class="aa-kpi-label">
                    ' . baH($label) . '
                </p>

                <p class="aa-kpi-value">
                    ' . baH($value) . '
                </p>

            </article>
        ';
    }

    echo '</section>';
}
$error = false;
try {
    $db->exec("SET time_zone = '+00:00'");
    $customers = baRows($db, 'SELECT COUNT(*) n FROM customers')[0]['n'];
    $reports = baRows($db, "SELECT COUNT(*) n, COUNT(DISTINCT CASE WHEN payment_status='free' THEN customer_id END) free_users, SUM(payment_status='free') free_reports FROM customer_astro_reports")[0];
    $periods = [];
    foreach (['today' => 'Today', 'week' => 'This week', 'month' => 'This month'] as $key => $label) {
        $r = baRange($key);
        $args = baUtc($r);
        $n = baRows($db, 'SELECT COUNT(*) n FROM customers WHERE created_at>=? AND created_at<?', $args)[0]['n'];
        $rev = baRevenue($db, $r);
        $periods[] = [$label, $n, $rev['orders'], baMoney($rev['gross'])];
    }
    $domains = baRows($db, "SELECT d.name,COUNT(r.id) reports, SUM(CASE WHEN r.payment_status='paid' THEN 1 ELSE 0 END) paid, SUM(CASE WHEN r.payment_status='free' THEN 1 ELSE 0 END) free FROM astro_domains d LEFT JOIN customer_astro_reports r ON r.astro_domain_id=d.id GROUP BY d.id,d.name ORDER BY reports DESC,d.id LIMIT 15");
    $tools = [];
    foreach (baRows($db, 'SELECT id,slug,name,is_free FROM addon_tools') as $t) {
        $tools[$t['slug']] = ['name' => $t['name'], 'free' => (bool)$t['is_free'], 'clicks' => 0, 'success' => 0];
    }
    $freeUsers = [];
    $anonymous = [];
    $total = 0;
    $s = $db->query('SELECT id,visitor_id,customer_id,event_data FROM customer_utm_tracking WHERE event_data IS NOT NULL');
    while ($row = $s->fetch(PDO::FETCH_ASSOC)) {
        $j = json_decode($row['event_data'], true, 64);
        foreach (($j['activities'] ?? []) as $a) {
            if (!is_array($a)) continue;
            $slug = $a['domain'] ?? '';
            if (!is_string($slug) || !isset($tools[$slug])) continue;
            $event = $a['event'] ?? '';
            if ($event === 'addon_generate_click') $tools[$slug]['clicks']++;
            if ($event !== 'addon_generate_success') continue;
            $tools[$slug]['success']++;
            $total++;
            $cid = (int)$row['customer_id'];
            if ($tools[$slug]['free']) {
                if ($cid) $freeUsers[$cid] = true;
                else $anonymous[$row['visitor_id']] = true;
            }
        }
    }
    uasort($tools, fn($a, $b) => $b['success'] <=> $a['success']);
    $toolRows = [];
    foreach ($tools as $t) $toolRows[] = [$t['name'], $t['free'] ? 'Free' : 'Paid', $t['clicks'], $t['success']];
    $contacts = baRows($db, 'SELECT COUNT(*) n FROM addon_tool_contacts')[0]['n'];
    $rev = baRevenue($db);
    $cards = ['Add-on tool contacts' => $contacts, 'Total customers' => $customers, 'Total collections' => baMoney($rev['gross']), 'Paid subscriptions' => $rev['orders'], 'Astro reports' => $reports['n'], 'Free report customers' => $reports['free_users'], 'Free reports' => $reports['free_reports'] ?? 0, 'Tool generations (tracked)' => $total, 'Known free-tool customers' => count($freeUsers), 'Anonymous free-tool visitors' => count($anonymous)];
} catch (Throwable $e) {
    $error = true;
    error_log('Business dashboard: ' . get_class($e));
}
?>
<!DOCTYPE html>
<html lang="en">

<head><?php include __DIR__ . '/includes/header.php'; ?><title>Business Dashboard</title>
    <style>
        .aa-kpis {
            display: grid;
            grid-template-columns: repeat(5, minmax(0, 1fr));
            gap: 14px
        }

        .aa-kpi {
            min-width: 0;
            padding: 18px;
            border: 1px solid #e7e1d7;
            border-radius: 14px;
            background: #fff;
            color: #3c2020;
            box-shadow: 0 2px 5px #35200d05
        }

        .aa-kpi-mark {
            display: grid;
            place-items: center;
            width: 34px;
            height: 34px;
            border-radius: 9px;
            background: #fbf2df;
            color: #98651c;
            margin-bottom: 12px
        }

        .aa-kpi-mark svg {
            width: 19px;
            height: 19px
        }

        .aa-kpi-label {
            font-size: 12px;
            font-weight: 600;
            color: #78716c;
            line-height: 1.5
        }

        .aa-kpi-value {
            font-size: clamp(20px, 2vw, 28px);
            font-weight: 700;
            line-height: 1.3;
            margin-top: 6px;
            overflow-wrap: anywhere;
            font-variant-numeric: tabular-nums
        }

        @media(max-width:1450px) {
            .aa-kpis {
                grid-template-columns: repeat(3, minmax(0, 1fr))
            }
        }

        @media(max-width:900px) {
            .aa-kpis {
                grid-template-columns: repeat(2, minmax(0, 1fr))
            }
        }

        @media(max-width:420px) {
            .aa-kpis {
                grid-template-columns: 1fr
            }
        }
    </style>
</head>

<body class="h-screen overflow-hidden flex bg-[#f6f4f0] text-stone-900">
    <div id="sidebarOverlay" class="fixed inset-0 bg-black/50 z-30 hidden lg:hidden"></div><?php include __DIR__ . '/includes/sidebar.php'; ?><div class="flex-1 h-screen flex flex-col min-w-0"><?php include __DIR__ . '/includes/topbar.php'; ?><main class="flex-1 overflow-y-auto p-4 sm:p-8">
            <div class="max-w-7xl mx-auto space-y-6">
                <section class="rounded-2xl bg-white border border-stone-200 p-6">
                    <p class="text-xs uppercase tracking-widest text-amber-700">Business overview · IST</p>
                    <h1 class="text-2xl font-bold mt-2">முருகன் அருள் உண்டு கவலை இல்லை</h1>
                    <p class="text-sm text-stone-500 mt-2">Live customer, prediction and tool activity</p>
                </section><?php if ($error): ?><p class="p-5 bg-white rounded-xl">Analytics temporarily unavailable. Check server logs.</p><?php else: aaDashboardCards($cards);
                                                                                                                                            baTable('Customer & subscription overview', ['Period', 'New customers', 'Paid subscriptions', 'Collections'], $periods);
                                                                                                                                            baTable('Most used Astro Domains', ['Prediction', 'Report records', 'Paid', 'Free'], $domains);
                                                                                                                                            baTable('Most used Add-on Tools', ['Tool', 'Current pricing', 'Generate clicks', 'Successful generations'], $toolRows); ?><?php endif; ?>
            </div>
        </main>
    </div>
    <script src="javascripts/main.js"></script>
</body>

</html>