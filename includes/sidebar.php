<?php
$siteName = getSiteSetting('site_name', 'AARADHANAI');
$siteLogo = getSiteImageUrl('logo_image');
$currentPage = basename($_SERVER['SCRIPT_NAME'], '.php');

function activeMenu($pages)
{
    global $currentPage;

    $list = is_array($pages) ? $pages : [$pages];

    return in_array($currentPage, $list, true)
        ? 'bg-amber-50 border border-amber-500/80 text-amber-900 font-semibold'
        : 'text-stone-600 hover:text-stone-900 hover:bg-stone-100 font-medium';
}

function activeIcon($pages)
{
    global $currentPage;

    $list = is_array($pages) ? $pages : [$pages];

    return in_array($currentPage, $list, true)
        ? 'text-amber-600'
        : 'text-stone-400';
}
?>
<aside id="sidebar" class="fixed lg:static inset-y-0 left-0 z-40 w-72 h-screen bg-[#fcfbf9] border-r border-stone-200/90 flex flex-col justify-between transform -translate-x-full lg:translate-x-0 transition-transform duration-200 ease-out shrink-0">

    <!-- Sidebar Top Brand (Non-scrolling) -->
    <div class="px-6 py-4 border-b border-stone-200/80 flex items-center justify-between shrink-0 bg-white">
        <a href="<?php echo ADMIN_URL; ?>/index" class="flex items-center gap-3 min-w-0">
            <div class="w-10 h-10 rounded-full p-0.5 bg-gradient-to-b from-amber-300 via-amber-500 to-amber-700 shrink-0 shadow-sm">
                <img
                    src="<?php echo htmlspecialchars($siteLogo); ?>"
                    alt="<?php echo htmlspecialchars($siteName); ?> Logo"
                    class="w-full h-full object-cover rounded-full bg-stone-900"
                    onerror="this.onerror=null; this.src='https://placehold.co/100x100/292524/f59e0b?text=<?php echo urlencode(strtoupper(substr($siteName, 0, 1))); ?>';" />
            </div>
            <div class="min-w-0">
                <span class="block font-temple text-base font-extrabold tracking-[0.1em] text-amber-800 leading-tight truncate">
                    <?php echo htmlspecialchars($siteName); ?>
                </span>
                <span class="block text-[10px] uppercase tracking-[0.16em] text-stone-500 mt-0.5 font-medium">
                    Astro &amp; Temple Admin
                </span>
            </div>
        </a>

        <!-- Close Button on Mobile -->
        <button id="closeSidebarBtn" type="button" class="lg:hidden text-stone-500 hover:text-stone-800 p-1.5 rounded-lg" aria-label="Close navigation">
            <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12" />
            </svg>
        </button>
    </div>

    <!-- Sidebar Navigation Links (Independent Scroll Area) -->
    <nav class="flex-1 px-4 py-5 space-y-6 overflow-y-auto custom-scroll">

        <!-- Main Section -->
        <div>

            <ul class="space-y-1">
                <li>
                    <?php $isDashboard = ($currentPage === 'index' || $currentPage === ''); ?>
                    <a href="<?php echo ADMIN_URL; ?>/index" class="flex items-center gap-3 px-3.5 py-2.5 rounded-xl text-sm transition <?php echo $isDashboard ? 'bg-amber-50 border border-amber-500/80 text-amber-900 font-semibold' : 'text-stone-600 hover:text-stone-900 hover:bg-stone-100 font-medium'; ?>">
                        <svg class="w-4 h-4 <?php echo $isDashboard ? 'text-amber-600' : 'text-stone-400'; ?> shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M3 12l2-2m0 0l7-7 7 7M5 10v10a1 1 0 001 1h3m10-11l2 2m-2-2v10a1 1 0 01-1 1h-3m-6 0a1 1 0 001-1v-4a1 1 0 011-1h2a1 1 0 011 1v4a1 1 0 001 1m-6 0h6" />
                        </svg>
                        <span>Dashboard</span>
                    </a>
                </li>
                <li>
                    <a href="#" class="flex items-center justify-between px-3.5 py-2.5 rounded-xl text-stone-600 hover:text-stone-900 hover:bg-stone-100 text-sm font-medium transition">
                        <span class="flex items-center gap-3">
                            <svg class="w-4 h-4 text-stone-400 shrink-0" fill="none" stroke="currentColor" stroke-width="1.9" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M12 4.354a4 4 0 110 5.292M15 21H3v-1a6 6 0 0112 0v1zm0 0h6v-1a6 6 0 00-9-5.197M13 7a4 4 0 11-8 0 4 4 0 018 0z" />
                            </svg>
                            <span>Customers</span>
                        </span>
                    </a>
                </li>
            </ul>
        </div>

        <!-- Astrology Services Section -->
        <div>
            <p class="px-3 text-[10px] font-semibold uppercase tracking-[0.18em] text-stone-400 mb-2">
                Astrology &amp; Jathagam
            </p>
            <ul class="space-y-1">
                <li>
                    <?php $astroPages = ['astro-domains', 'add-astro-domain', 'edit-astro-domain']; ?>
                    <a href="<?= ADMIN_URL ?>/astro-domains"
                        class="flex items-center gap-3 px-3.5 py-2.5 rounded-xl text-sm transition <?= activeMenu($astroPages) ?>">
                        <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" fill="currentColor" class="bi bi-eye" viewBox="0 0 16 16">
                            <path d="M16 8s-3-5.5-8-5.5S0 8 0 8s3 5.5 8 5.5S16 8 16 8M1.173 8a13 13 0 0 1 1.66-2.043C4.12 4.668 5.88 3.5 8 3.5s3.879 1.168 5.168 2.457A13 13 0 0 1 14.828 8q-.086.13-.195.288c-.335.48-.83 1.12-1.465 1.755C11.879 11.332 10.119 12.5 8 12.5s-3.879-1.168-5.168-2.457A13 13 0 0 1 1.172 8z" />
                            <path d="M8 5.5a2.5 2.5 0 1 0 0 5 2.5 2.5 0 0 0 0-5M4.5 8a3.5 3.5 0 1 1 7 0 3.5 3.5 0 0 1-7 0" />
                        </svg>
                        <span>Astro Domains</span>
                    </a>
                </li>
                <li>
                    <a href="#" class="flex items-center justify-between px-3.5 py-2.5 rounded-xl text-stone-600 hover:text-stone-900 hover:bg-stone-100 text-sm font-medium transition">
                        <span class="flex items-center gap-3">
                            <svg class="w-4 h-4 text-stone-400 shrink-0" fill="none" stroke="currentColor" stroke-width="1.9" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M11.049 2.927c.3-.921 1.603-.921 1.902 0l1.519 4.674a1 1 0 00.95.69h4.915c.969 0 1.371 1.24.588 1.81l-3.976 2.888a1 1 0 00-.363 1.118l1.518 4.674c.3.922-.755 1.688-1.538 1.118l-3.976-2.888a1 1 0 00-1.176 0l-3.976 2.888c-.783.57-1.838-.197-1.538-1.118l1.518-4.674a1 1 0 00-.363-1.118l-3.976-2.888c-.784-.57-.38-1.81.588-1.81h4.914a1 1 0 00.951-.69l1.519-4.674z" />
                            </svg>
                            <span>Horoscope / Jathagam</span>
                        </span>
                        <span class="text-[11px] px-2 py-0.5 rounded-full bg-amber-100 text-amber-800 font-semibold">38</span>
                    </a>
                </li>
                <li>
                    <a href="#" class="flex items-center gap-3 px-3.5 py-2.5 rounded-xl text-stone-600 hover:text-stone-900 hover:bg-stone-100 text-sm font-medium transition">
                        <svg class="w-4 h-4 text-stone-400 shrink-0" fill="none" stroke="currentColor" stroke-width="1.9" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M4.318 6.318a4.5 4.5 0 000 6.364L12 20.364l7.682-7.682a4.5 4.5 0 00-6.364-6.364L12 7.636l-1.318-1.318a4.5 4.5 0 00-6.364 0z" />
                        </svg>
                        <span>Thirumana Porutham</span>
                    </a>
                </li>
                <li>
                    <a href="#" class="flex items-center gap-3 px-3.5 py-2.5 rounded-xl text-stone-600 hover:text-stone-900 hover:bg-stone-100 text-sm font-medium transition">
                        <svg class="w-4 h-4 text-stone-400 shrink-0" fill="none" stroke="currentColor" stroke-width="1.9" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z" />
                        </svg>
                        <span>Daily Panchangam &amp; Rasi</span>
                    </a>
                </li>
                <li>
                    <a href="#" class="flex items-center gap-3 px-3.5 py-2.5 rounded-xl text-stone-600 hover:text-stone-900 hover:bg-stone-100 text-sm font-medium transition">
                        <svg class="w-4 h-4 text-stone-400 shrink-0" fill="none" stroke="currentColor" stroke-width="1.9" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z" />
                        </svg>
                        <span>Nalla Neram &amp; Muhurtham</span>
                    </a>
                </li>
            </ul>
        </div>

        <!-- Devotional & Temple Section -->
        <div>
            <p class="px-3 text-[10px] font-semibold uppercase tracking-[0.18em] text-stone-400 mb-2">
                Devotional &amp; Offerings
            </p>
            <ul class="space-y-1">
                <li>
                    <a href="#" class="flex items-center gap-3 px-3.5 py-2.5 rounded-xl text-stone-600 hover:text-stone-900 hover:bg-stone-100 text-sm font-medium transition">
                        <svg class="w-4 h-4 text-stone-400 shrink-0" fill="none" stroke="currentColor" stroke-width="1.9" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M17.657 18.657A8 8 0 016.343 7.343S7 9 9 10c0-2 .5-5 2.986-7C14 5 16.09 5.777 17.656 7.343A7.975 7.975 0 0120 13a7.975 7.975 0 01-2.343 5.657z" />
                        </svg>
                        <span>Pooja &amp; Homam Bookings</span>
                    </a>
                </li>
                <li>
                    <a href="#" class="flex items-center gap-3 px-3.5 py-2.5 rounded-xl text-stone-600 hover:text-stone-900 hover:bg-stone-100 text-sm font-medium transition">
                        <svg class="w-4 h-4 text-stone-400 shrink-0" fill="none" stroke="currentColor" stroke-width="1.9" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M20 7l-8-4-8 4m16 0l-8 4m8-4v10l-8 4m0-10L4 7m8 4v10M4 7v10l8 4" />
                        </svg>
                        <span>Yantras &amp; Sacred Store</span>
                    </a>
                </li>
                <li>
                    <a href="#" class="flex items-center gap-3 px-3.5 py-2.5 rounded-xl text-stone-600 hover:text-stone-900 hover:bg-stone-100 text-sm font-medium transition">
                        <svg class="w-4 h-4 text-stone-400 shrink-0" fill="none" stroke="currentColor" stroke-width="1.9" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z" />
                        </svg>
                        <span>Slokas &amp; Devotional Pages</span>
                    </a>
                </li>
                <li>
                    <a href="#" class="flex items-center gap-3 px-3.5 py-2.5 rounded-xl text-stone-600 hover:text-stone-900 hover:bg-stone-100 text-sm font-medium transition">
                        <svg class="w-4 h-4 text-stone-400 shrink-0" fill="none" stroke="currentColor" stroke-width="1.9" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M9 19v-6a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2a2 2 0 002-2zm0 0V9a2 2 0 012-2h2a2 2 0 012 2v10m-6 0a2 2 0 002 2h2a2 2 0 002-2m0 0V5a2 2 0 012-2h2a2 2 0 012 2v14a2 2 0 01-2 2h-2a2 2 0 01-2-2z" />
                        </svg>
                        <span>Revenue &amp; Payments</span>
                    </a>
                </li>
                <li>
                    <a href="<?= ADMIN_URL ?>/website-settings"
                        class="flex items-center gap-3 px-3.5 py-2.5 rounded-xl text-sm transition <?= activeMenu('website-settings') ?>">
                        <svg class="w-4 h-4 <?= activeIcon('website-settings') ?> shrink-0"
                            fill="none"
                            stroke="currentColor"
                            stroke-width="1.9"
                            viewBox="0 0 24 24">
                            <rect x="3" y="4" width="18" height="16" rx="2" stroke-linecap="round" stroke-linejoin="round" />
                            <path stroke-linecap="round" stroke-linejoin="round" d="M3 9h18M9 9v11" />
                        </svg>
                        <span>Website Builder</span>
                    </a>
                </li>
                <li>
                    <a href="<?= ADMIN_URL ?>/settings"
                        class="flex items-center gap-3 px-3.5 py-2.5 rounded-xl text-sm transition <?= activeMenu('settings') ?>">
                        <svg class="w-4 h-4 <?= activeIcon('settings') ?> shrink-0"
                            fill="none"
                            stroke="currentColor"
                            stroke-width="1.9"
                            viewBox="0 0 24 24">
                            <path stroke-linecap="round"
                                stroke-linejoin="round"
                                d="M12 8V4m0 16v-4M4 12h4m8 0h4M6.34 6.34l2.83 2.83m5.66 5.66 2.83 2.83M6.34 17.66l2.83-2.83m5.66-5.66 2.83-2.83" />
                            <circle cx="12" cy="12" r="4" />
                        </svg>
                        <span>Settings</span>
                    </a>
                </li>
            </ul>
        </div>
    </nav>

</aside>