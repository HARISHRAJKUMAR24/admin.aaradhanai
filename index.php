<?php

require_once __DIR__ . '/config/autoload.php';

requireAdminLogin();

// ==========================================
// AUTHENTICATED ADMIN / STAFF
// ==========================================

$user = getAuthenticatedUser();

// Maintain compatibility with existing includes.
$admin = $user;

$isAdmin = $user['account_type'] === 'admin';
$isStaff = $user['account_type'] === 'staff';

$userName = $user['name'] ?? 'User';

$userRole = $isAdmin
    ? 'Super Admin'
    : ($user['role_label'] ?? 'Staff');

// ==========================================
// DUMMY DASHBOARD DATA
// Replace with database queries later
// ==========================================

$stats = [
    [
        'title'    => 'Total Customers',
        'value'    => '4,820',
        'change'   => '+12.4% this month',
        'subtitle' => 'Registered devotees & clients',
        'icon'     => '<path stroke-linecap="round" stroke-linejoin="round" d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0z" />',
    ],
    [
        'title'    => 'Total Revenue',
        'value'    => '₹ 14,68,500',
        'change'   => '+18.2% this month',
        'subtitle' => 'Consultations, Poojas & Yantras',
        'icon'     => '<path stroke-linecap="round" stroke-linejoin="round" d="M12 8c-1.657 0-3 .895-3 2s1.343 2 3 2 3 .895 3 2-1.343 2-3 2m0-8c1.11 0 2.08.402 2.599 1M12 8V7m0 1v8m0 0v1m0-1c-1.11 0-2.08-.402-2.599-1M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />',
    ],
    [
        'title'    => 'Jathagam / Horoscopes',
        'value'    => '1,245',
        'change'   => '38 pending today',
        'subtitle' => 'Birth charts & Thirumana Porutham',
        'icon'     => '<path stroke-linecap="round" stroke-linejoin="round" d="M11.049 2.927c.3-.921 1.603-.921 1.902 0l1.519 4.674a1 1 0 00.95.69h4.915c.969 0 1.371 1.24.588 1.81l-3.976 2.888a1 1 0 00-.363 1.118l1.518 4.674c.3.922-.755 1.688-1.538 1.118l-3.976-2.888a1 1 0 00-1.176 0l-3.976 2.888c-.784.57-1.81-.588-1.538-1.118l1.518-4.674a1 1 0 00-.363-1.118l-3.976-2.888c-.784-.57-.38-1.81.588-1.81h4.914a1 1 0 00.951-.69l1.519-4.674z" />',
    ],
    [
        'title'    => 'Pooja & Homam Orders',
        'value'    => '642',
        'change'   => '14 scheduled today',
        'subtitle' => 'Pariharam & Temple Sankalpam',
        'icon'     => '<path stroke-linecap="round" stroke-linejoin="round" d="M17.657 18.657A8 8 0 016.343 7.343S7 9 9 10c0-2 .5-5 2.986-7C14 5 16.09 5.777 17.656 7.343A7.975 7.975 0 0120 13a7.975 7.975 0 01-2.343 5.657z" /><path stroke-linecap="round" stroke-linejoin="round" d="M9.879 16.121A3 3 0 1012.015 11L11 14H9c0 .768.293 1.536.879 2.121z" />',
    ],
];

// ==========================================
// RECENT BOOKINGS
// ==========================================

$recentBookings = [
    [
        'id'       => '#ARD-2084',
        'customer' => 'Karthikeyan Subramanian',
        'rasi'     => 'Mesham • Bharani',
        'service'  => 'Full Jathagam & Dasa Bhukti Prediction',
        'amount'   => '₹ 1,500',
        'status'   => 'Completed',
        'date'     => '02 Dec 2026',
    ],
    [
        'id'       => '#ARD-2083',
        'customer' => 'Meenakshi Sundaram',
        'rasi'     => 'Kanni • Hastham',
        'service'  => 'Thirumana Porutham (10 Porutham)',
        'amount'   => '₹ 1,200',
        'status'   => 'In Progress',
        'date'     => '02 Dec 2026',
    ],
    [
        'id'       => '#ARD-2082',
        'customer' => 'Senthil Nathan',
        'rasi'     => 'Simmam • Magam',
        'service'  => 'Subramanya Homam & Vel Abhishekam',
        'amount'   => '₹ 4,500',
        'status'   => 'Scheduled',
        'date'     => '03 Dec 2026',
    ],
    [
        'id'       => '#ARD-2081',
        'customer' => 'Divya Bharathi',
        'rasi'     => 'Rishabam • Rohini',
        'service'  => 'Navagraha Dosha Pariharam Consultation',
        'amount'   => '₹ 2,100',
        'status'   => 'Completed',
        'date'     => '01 Dec 2026',
    ],
    [
        'id'       => '#ARD-2080',
        'customer' => 'Aravind Swaminathan',
        'rasi'     => 'Thulam • Swathi',
        'service'  => 'Energized Shatkona Yantra & Prasad',
        'amount'   => '₹ 1,850',
        'status'   => 'Dispatched',
        'date'     => '01 Dec 2026',
    ],
];

// ==========================================
// RASI HIGHLIGHTS
// ==========================================

$rasiHighlights = [
    [
        'rasi'    => 'மேஷம் (Mesham)',
        'transit' => 'Subha Yogam • Favorable for new ventures',
        'score'   => '88%'
    ],
    [
        'rasi'    => 'ரிஷபம் (Rishabam)',
        'transit' => 'Dhana Labham • Auspicious family time',
        'score'   => '92%'
    ],
    [
        'rasi'    => 'சிம்மம் (Simmam)',
        'transit' => 'Murugan Arul • Career progress & clarity',
        'score'   => '85%'
    ],
    [
        'rasi'    => 'கன்னி (Kanni)',
        'transit' => 'Guru Paarvai • Peace & spiritual focus',
        'score'   => '90%'
    ],
];

?>
<!DOCTYPE html>
<html lang="en">

<head>

    <!-- Header Call all links in that Header -->
    <?php include_once './includes/header.php'; ?>

    <title><?= getPageTitle('Admin Dashboard') ?></title>

</head>

<body class="h-screen overflow-hidden flex bg-[#f6f4f0] text-[#1f242d] selection:bg-amber-200 selection:text-amber-950">

    <!-- Mobile Sidebar Backdrop -->
    <div id="sidebarOverlay"
        class="fixed inset-0 bg-black/50 z-30 hidden lg:hidden">
    </div>

    <!-- ==========================================
         LEFT SIDEBAR NAVIGATION
    =========================================== -->

    <?php include_once './includes/sidebar.php'; ?>

    <!-- ==========================================
         RIGHT SIDE MAIN CONTENT
    =========================================== -->

    <div class="flex-1 h-screen flex flex-col min-w-0 overflow-hidden">

        <!-- Top Header Bar -->
        <?php include_once './includes/topbar.php'; ?>

        <!-- Scrollable Dashboard Main Body -->
        <main class="flex-1 overflow-y-auto custom-scroll p-4 sm:p-8">

            <div class="max-w-7xl w-full mx-auto space-y-6">

                <!-- ==========================================
                     WELCOME BANNER
                =========================================== -->

                <section class="rounded-2xl bg-white border border-stone-200/90 p-5 sm:p-6 flex flex-col sm:flex-row sm:items-center justify-between gap-4 shadow-xs">

                    <div>

                        <p class="text-xs uppercase tracking-[0.18em] text-amber-700 font-semibold">

                            Vanakkam, <?= htmlspecialchars(
                                            (string)$userName,
                                            ENT_QUOTES,
                                            'UTF-8'
                                        ) ?>

                        </p>

                        <h2 class="font-tamil text-base sm:text-lg font-semibold text-stone-800 mt-1">

                            முருகன் அருள் உண்டு கவலை இல்லை — Today's Sacred Summary

                        </h2>

                    </div>

                    <div class="flex flex-wrap items-center gap-2.5">

                        <a href="#"
                            class="px-4 py-2 rounded-xl bg-amber-600 hover:bg-amber-700 text-white font-semibold text-xs uppercase tracking-wider transition shadow-xs">

                            + New Jathagam

                        </a>

                        <a href="#"
                            class="px-4 py-2 rounded-xl bg-amber-50 border border-amber-200 text-amber-900 font-semibold text-xs uppercase tracking-wider hover:bg-amber-100 transition">

                            + Book Homam

                        </a>

                    </div>

                </section>

                <!-- ==========================================
                     DASHBOARD STAT CARDS
                =========================================== -->

                <section class="grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-4 gap-5">

                    <?php foreach ($stats as $item): ?>

                        <div class="rounded-2xl bg-white border border-stone-200/90 p-5 hover:border-amber-300 transition shadow-xs">

                            <div class="flex items-start justify-between gap-3">

                                <div>

                                    <p class="text-xs font-semibold uppercase tracking-wider text-stone-500">

                                        <?= htmlspecialchars($item['title']) ?>

                                    </p>

                                    <p class="text-2xl sm:text-[26px] font-bold text-stone-900 mt-2 tracking-tight">

                                        <?= htmlspecialchars($item['value']) ?>

                                    </p>

                                </div>

                                <div class="w-10 h-10 rounded-xl bg-amber-50 border border-amber-200/70 flex items-center justify-center text-amber-700 shrink-0">

                                    <svg class="w-5 h-5"
                                        fill="none"
                                        stroke="currentColor"
                                        stroke-width="1.8"
                                        viewBox="0 0 24 24">

                                        <?= $item['icon'] ?>

                                    </svg>

                                </div>

                            </div>

                            <div class="mt-4 pt-3 border-t border-stone-100 flex items-center justify-between text-xs">

                                <span class="text-emerald-700 font-semibold">

                                    <?= htmlspecialchars($item['change']) ?>

                                </span>

                                <span class="text-stone-400 truncate max-w-[145px]">

                                    <?= htmlspecialchars($item['subtitle']) ?>

                                </span>

                            </div>

                        </div>

                    <?php endforeach; ?>

                </section>

                <!-- ==========================================
                     BOOKINGS AND PANCHANGAM
                =========================================== -->

                <section class="grid grid-cols-1 xl:grid-cols-3 gap-6">

                    <!-- Recent Astrology & Pooja Bookings -->

                    <div class="xl:col-span-2 rounded-2xl bg-white border border-stone-200/90 overflow-hidden shadow-xs">

                        <div class="px-6 py-4 border-b border-stone-200/80 flex items-center justify-between">

                            <div>

                                <h3 class="font-temple text-base font-bold text-stone-900 tracking-wide">

                                    Recent Consultations & Pooja Orders

                                </h3>

                                <p class="text-xs text-stone-500 mt-0.5">

                                    Latest horoscope readings, porutham & homam bookings

                                </p>

                            </div>

                            <a href="#"
                                class="text-xs font-semibold text-amber-700 hover:text-amber-800 uppercase tracking-wider">

                                View All →

                            </a>

                        </div>

                        <div class="overflow-x-auto">

                            <table class="w-full text-left border-collapse">

                                <thead>

                                    <tr class="border-b border-stone-200/80 text-[11px] uppercase tracking-wider text-stone-500 bg-stone-50">

                                        <th class="py-3.5 px-5">
                                            Order ID
                                        </th>

                                        <th class="py-3.5 px-5">
                                            Devotee & Rasi
                                        </th>

                                        <th class="py-3.5 px-5">
                                            Service
                                        </th>

                                        <th class="py-3.5 px-5">
                                            Amount
                                        </th>

                                        <th class="py-3.5 px-5">
                                            Status
                                        </th>

                                    </tr>

                                </thead>

                                <tbody class="divide-y divide-stone-100 text-sm">

                                    <?php foreach ($recentBookings as $booking): ?>

                                        <tr class="hover:bg-amber-50/40 transition">

                                            <td class="py-3.5 px-5 font-mono text-xs text-amber-800 font-semibold whitespace-nowrap">

                                                <?= htmlspecialchars($booking['id']) ?>

                                            </td>

                                            <td class="py-3.5 px-5">

                                                <p class="font-semibold text-stone-800">

                                                    <?= htmlspecialchars($booking['customer']) ?>

                                                </p>

                                                <p class="text-xs text-stone-500">

                                                    <?= htmlspecialchars($booking['rasi']) ?>

                                                </p>

                                            </td>

                                            <td class="py-3.5 px-5 text-xs text-stone-700">

                                                <?= htmlspecialchars($booking['service']) ?>

                                            </td>

                                            <td class="py-3.5 px-5 font-semibold text-stone-900 whitespace-nowrap">

                                                <?= htmlspecialchars($booking['amount']) ?>

                                            </td>

                                            <td class="py-3.5 px-5 whitespace-nowrap">

                                                <?php

                                                $badgeClass = 'bg-amber-50 text-amber-800 border-amber-200';

                                                if ($booking['status'] === 'Completed') {

                                                    $badgeClass = 'bg-emerald-50 text-emerald-700 border-emerald-200';
                                                } elseif ($booking['status'] === 'In Progress') {

                                                    $badgeClass = 'bg-sky-50 text-sky-700 border-sky-200';
                                                }

                                                ?>

                                                <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-[11px] font-semibold border <?= $badgeClass ?>">

                                                    <?= htmlspecialchars($booking['status']) ?>

                                                </span>

                                            </td>

                                        </tr>

                                    <?php endforeach; ?>

                                </tbody>

                            </table>

                        </div>

                    </div>

                    <!-- ==========================================
                         DAILY PANCHANGAM & RASI PALAN
                    =========================================== -->

                    <div class="rounded-2xl bg-white border border-stone-200/90 p-6 flex flex-col justify-between shadow-xs">

                        <div>

                            <div class="flex items-center justify-between pb-4 border-b border-stone-200/80">

                                <div>

                                    <h3 class="font-temple text-base font-bold text-stone-900 tracking-wide">

                                        Today's Panchangam

                                    </h3>

                                    <p class="text-xs text-stone-500 mt-0.5">

                                        02 December 2026 • Wednesday

                                    </p>

                                </div>

                                <span class="px-2.5 py-1 rounded-lg bg-amber-50 border border-amber-200 text-amber-800 text-xs font-semibold font-tamil">

                                    சுப தினம்

                                </span>

                            </div>

                            <!-- Auspicious Timings -->

                            <div class="grid grid-cols-2 gap-3 my-4 text-xs">

                                <div class="p-3 rounded-xl bg-stone-50 border border-stone-200/70">

                                    <p class="text-stone-500">

                                        நல்ல நேரம் (Morning)

                                    </p>

                                    <p class="font-semibold text-stone-800 mt-1">

                                        09:15 AM – 10:15 AM

                                    </p>

                                </div>

                                <div class="p-3 rounded-xl bg-stone-50 border border-stone-200/70">

                                    <p class="text-stone-500">

                                        நல்ல நேரம் (Evening)

                                    </p>

                                    <p class="font-semibold text-stone-800 mt-1">

                                        04:45 PM – 05:45 PM

                                    </p>

                                </div>

                                <div class="p-3 rounded-xl bg-red-50/60 border border-red-200/70">

                                    <p class="text-red-600 font-medium">

                                        ராகு காலம் (Rahu Kalam)

                                    </p>

                                    <p class="font-semibold text-red-800 mt-1">

                                        12:00 PM – 01:30 PM

                                    </p>

                                </div>

                                <div class="p-3 rounded-xl bg-stone-50 border border-stone-200/70">

                                    <p class="text-stone-500">

                                        நட்சத்திரம் (Nakshatra)

                                    </p>

                                    <p class="font-semibold text-stone-800 mt-1 font-tamil">

                                        பூரம் (Pooram)

                                    </p>

                                </div>

                            </div>

                            <!-- Top Rasi Highlights -->

                            <h4 class="text-xs font-semibold uppercase tracking-wider text-stone-400 mt-5 mb-3">

                                Rasi Palan Highlights

                            </h4>

                            <div class="space-y-2.5">

                                <?php foreach ($rasiHighlights as $rasi): ?>

                                    <div class="p-3 rounded-xl bg-stone-50 border border-stone-200/70 flex items-center justify-between gap-2">

                                        <div>

                                            <p class="font-tamil text-xs font-semibold text-stone-800">

                                                <?= htmlspecialchars($rasi['rasi']) ?>

                                            </p>

                                            <p class="text-[11px] text-stone-500 mt-0.5">

                                                <?= htmlspecialchars($rasi['transit']) ?>

                                            </p>

                                        </div>

                                        <span class="text-xs font-bold text-amber-800 bg-amber-100/80 px-2.5 py-1 rounded-lg">

                                            <?= htmlspecialchars($rasi['score']) ?>

                                        </span>

                                    </div>

                                <?php endforeach; ?>

                            </div>

                        </div>

                        <div class="mt-5 pt-4 border-t border-stone-200/80 text-center">

                            <a href="#"
                                class="text-xs font-semibold text-amber-700 hover:text-amber-800 uppercase tracking-wider">

                                Update Daily Rasi Palan →

                            </a>

                        </div>

                    </div>

                </section>

            </div>

        </main>

    </div>

    <!-- Sidebar & Profile Dropdown Script -->

    <script src="javascripts/main.js"></script>

</body>

</html>