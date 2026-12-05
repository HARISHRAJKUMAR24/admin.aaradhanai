<?php

$siteName = getSiteSetting('site_name', 'AARADHANAI');
$siteLogo = getSiteImageUrl('logo_image');

$astroPages = [
    'astro-domains',
    'add-astro-domain',
    'edit-astro-domain'
];

?>

<aside id="sidebar"
    class="fixed lg:static inset-y-0 left-0 z-40 w-72 h-screen bg-[#fcfbf9] border-r border-stone-200/90 flex flex-col transform -translate-x-full lg:translate-x-0 transition-transform duration-200 ease-out shrink-0">

    <!-- ======================================
         SIDEBAR BRAND
    ======================================= -->

    <div class="px-5 py-5 border-b border-stone-200/80 flex items-center justify-between shrink-0 bg-white">

        <a href="<?= escapeHtml(adminUrl(getFirstAllowedPage())) ?>"
            class="flex items-center gap-3 min-w-0">

            <div class="w-12 h-12 rounded-full p-0.5 bg-gradient-to-b from-amber-300 via-amber-500 to-amber-700 shrink-0 shadow-sm">

                <img
                    src="<?= escapeHtml($siteLogo) ?>"
                    alt="<?= escapeHtml($siteName) ?> Logo"
                    class="w-full h-full object-cover rounded-full bg-stone-900"
                    onerror="this.onerror=null; this.src='https://placehold.co/100x100/292524/f59e0b?text=<?= urlencode(strtoupper(substr($siteName, 0, 1))) ?>';" />

            </div>

            <div class="min-w-0">

                <span class="block font-temple text-lg font-extrabold tracking-[0.06em] text-amber-800 leading-tight truncate">
                    <?= escapeHtml($siteName) ?>
                </span>

                <span class="block text-[10px] uppercase tracking-[0.1em] text-stone-500 mt-1 font-medium">
                    Astro &amp; Temple Admin
                </span>

            </div>

        </a>

        <!-- Mobile Close Button -->

        <button
            id="closeSidebarBtn"
            type="button"
            class="lg:hidden text-stone-500 hover:text-stone-800 hover:bg-stone-100 p-1.5 rounded-lg transition"
            aria-label="Close navigation">

            <svg class="w-5 h-5"
                fill="none"
                stroke="currentColor"
                stroke-width="2"
                viewBox="0 0 24 24">

                <path stroke-linecap="round"
                    stroke-linejoin="round"
                    d="M6 18L18 6M6 6l12 12" />

            </svg>

        </button>

    </div>


    <!-- ======================================
         SIDEBAR NAVIGATION
    ======================================= -->

    <nav class="flex-1 min-h-0 px-4 py-6 space-y-7 overflow-y-auto custom-scroll"
        aria-label="Main navigation">


        <!-- ======================================
             OVERVIEW
        ======================================= -->

        <?php if (
            canAccessPage('index') ||
            canAccessPage('customers')
        ): ?>

            <div>

                <p class="px-4 mb-3 text-[11px] font-semibold uppercase tracking-[0.12em] text-stone-400">
                    Overview
                </p>

                <ul class="space-y-1.5">

                    <!-- Dashboard -->

                    <?php if (canAccessPage('index')): ?>

                        <li>

                            <a href="<?= escapeHtml(adminUrl('index')) ?>"
                                class="flex items-center gap-3.5 px-4 py-3 rounded-xl text-base transition-colors duration-150 <?= activeMenu(['index', '']) ?>">

                                <svg class="w-5 h-5 <?= activeIcon(['index', '']) ?> shrink-0"
                                    fill="none"
                                    stroke="currentColor"
                                    stroke-width="1.9"
                                    viewBox="0 0 24 24">

                                    <path stroke-linecap="round"
                                        stroke-linejoin="round"
                                        d="M3 12l2-2m0 0l7-7 7 7M5 10v10a1 1 0 001 1h3m10-11l2 2m-2-2v10a1 1 0 01-1 1h-3m-6 0a1 1 0 001-1v-4a1 1 0 011-1h2a1 1 0 011 1v4a1 1 0 001 1m-6 0h6" />

                                </svg>

                                <span>Dashboard</span>

                            </a>

                        </li>

                    <?php endif; ?>


                    <!-- Customers -->

                    <?php if (canAccessPage('customers')): ?>

                        <li>

                            <a href="<?= escapeHtml(adminUrl('customers')) ?>"
                                class="flex items-center gap-3.5 px-4 py-3 rounded-xl text-base transition-colors duration-150 <?= activeMenu('customers') ?>">

                                <svg class="w-5 h-5 <?= activeIcon('customers') ?> shrink-0"
                                    fill="none"
                                    stroke="currentColor"
                                    stroke-width="1.9"
                                    viewBox="0 0 24 24">

                                    <path stroke-linecap="round"
                                        stroke-linejoin="round"
                                        d="M12 4.354a4 4 0 110 5.292M15 21H3v-1a6 6 0 0112 0v1zm0 0h6v-1a6 6 0 00-9-5.197M13 7a4 4 0 11-8 0 4 4 0 018 0z" />

                                </svg>

                                <span>Customers</span>

                            </a>

                        </li>

                    <?php endif; ?>

                </ul>

            </div>

        <?php endif; ?>


        <!-- ======================================
             ASTROLOGY & JATHAGAM
        ======================================= -->

        <?php if (canAccessPage('astro-domains')): ?>

            <div>

                <p class="px-4 mb-3 text-[11px] font-semibold uppercase tracking-[0.12em] text-stone-400">
                    Astrology &amp; Jathagam
                </p>

                <ul class="space-y-1.5">

                    <!-- Astro Domains -->

                    <li>

                        <a href="<?= escapeHtml(adminUrl('astro-domains')) ?>"
                            class="flex items-center gap-3.5 px-4 py-3 rounded-xl text-base transition-colors duration-150 <?= activeMenu($astroPages) ?>">

                            <svg xmlns="http://www.w3.org/2000/svg"
                                width="20"
                                height="20"
                                fill="currentColor"
                                class="bi bi-eye w-5 h-5 <?= activeIcon($astroPages) ?> shrink-0"
                                viewBox="0 0 16 16">

                                <path d="M16 8s-3-5.5-8-5.5S0 8 0 8s3 5.5 8 5.5S16 8 16 8M1.173 8a13 13 0 0 1 1.66-2.043C4.12 4.668 5.88 3.5 8 3.5s3.879 1.168 5.168 2.457A13 13 0 0 1 14.828 8q-.086.13-.195.288c-.335.48-.83 1.12-1.465 1.755C11.879 11.332 10.119 12.5 8 12.5s-3.879-1.168-5.168-2.457A13 13 0 0 1 1.172 8z" />

                                <path d="M8 5.5a2.5 2.5 0 1 0 0 5 2.5 2.5 0 0 0 0-5M4.5 8a3.5 3.5 0 1 1 7 0 3.5 3.5 0 0 1-7 0" />

                            </svg>

                            <span>Astro Domains</span>

                        </a>

                    </li>

                </ul>

            </div>

        <?php endif; ?>


        <!-- ======================================
             WEBSITE MANAGEMENT
        ======================================= -->

        <?php if (canAccessPage('website-builder')): ?>

            <div>

                <p class="px-4 mb-3 text-[11px] font-semibold uppercase tracking-[0.12em] text-stone-400">
                    Website Management
                </p>

                <ul class="space-y-1.5">

                    <!-- Website Builder -->

                    <li>

                        <a href="<?= escapeHtml(adminUrl('website-builder')) ?>"
                            class="flex items-center gap-3.5 px-4 py-3 rounded-xl text-base transition-colors duration-150 <?= activeMenu('website-builder') ?>">

                            <svg class="w-5 h-5 <?= activeIcon('website-builder') ?> shrink-0"
                                fill="none"
                                stroke="currentColor"
                                stroke-width="1.9"
                                viewBox="0 0 24 24">

                                <rect x="3"
                                    y="4"
                                    width="18"
                                    height="16"
                                    rx="2"
                                    stroke-linecap="round"
                                    stroke-linejoin="round" />

                                <path stroke-linecap="round"
                                    stroke-linejoin="round"
                                    d="M3 9h18M9 9v11" />

                            </svg>

                            <span>Website Builder</span>

                        </a>

                    </li>

                </ul>

            </div>

        <?php endif; ?>


        <!-- ======================================
             ADMINISTRATION
        ======================================= -->

        <?php if (
            canAccessPage('settings') ||
            isSuperAdmin()
        ): ?>

            <div>

                <p class="px-4 mb-3 text-[11px] font-semibold uppercase tracking-[0.12em] text-stone-400">
                    Administration
                </p>

                <ul class="space-y-1.5">

                    <!-- Staff - Super Admin Only -->

                    <?php if (isSuperAdmin()): ?>

                        <li>

                            <a href="<?= escapeHtml(adminUrl('staff')) ?>"
                                class="flex items-center gap-3.5 px-4 py-3 rounded-xl text-base transition-colors duration-150 <?= activeMenu('staff') ?>">

                                <svg class="w-5 h-5 <?= activeIcon('staff') ?> shrink-0"
                                    fill="none"
                                    stroke="currentColor"
                                    stroke-width="1.9"
                                    viewBox="0 0 24 24">

                                    <path stroke-linecap="round"
                                        stroke-linejoin="round"
                                        d="M16 21v-2a4 4 0 00-4-4H6a4 4 0 00-4 4v2m20 0v-2a4 4 0 00-3-3.87M16 3.13a4 4 0 010 7.75" />

                                    <circle cx="9" cy="7" r="4" />

                                </svg>

                                <span>Staff</span>

                            </a>

                        </li>

                    <?php endif; ?>

                    <!-- Settings -->

                    <?php if (canAccessPage('settings')): ?>

                        <li>

                            <a href="<?= escapeHtml(adminUrl('settings')) ?>"
                                class="flex items-center gap-3.5 px-4 py-3 rounded-xl text-base transition-colors duration-150 <?= activeMenu('settings') ?>">

                                <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" fill="currentColor" class="bi bi-gear" viewBox="0 0 16 16">
                                    <path d="M8 4.754a3.246 3.246 0 1 0 0 6.492 3.246 3.246 0 0 0 0-6.492M5.754 8a2.246 2.246 0 1 1 4.492 0 2.246 2.246 0 0 1-4.492 0" />
                                    <path d="M9.796 1.343c-.527-1.79-3.065-1.79-3.592 0l-.094.319a.873.873 0 0 1-1.255.52l-.292-.16c-1.64-.892-3.433.902-2.54 2.541l.159.292a.873.873 0 0 1-.52 1.255l-.319.094c-1.79.527-1.79 3.065 0 3.592l.319.094a.873.873 0 0 1 .52 1.255l-.16.292c-.892 1.64.901 3.434 2.541 2.54l.292-.159a.873.873 0 0 1 1.255.52l.094.319c.527 1.79 3.065 1.79 3.592 0l.094-.319a.873.873 0 0 1 1.255-.52l.292.16c1.64.893 3.434-.902 2.54-2.541l-.159-.292a.873.873 0 0 1 .52-1.255l.319-.094c1.79-.527 1.79-3.065 0-3.592l-.319-.094a.873.873 0 0 1-.52-1.255l.16-.292c.893-1.64-.902-3.433-2.541-2.54l-.292.159a.873.873 0 0 1-1.255-.52zm-2.633.283c.246-.835 1.428-.835 1.674 0l.094.319a1.873 1.873 0 0 0 2.693 1.115l.291-.16c.764-.415 1.6.42 1.184 1.185l-.159.292a1.873 1.873 0 0 0 1.116 2.692l.318.094c.835.246.835 1.428 0 1.674l-.319.094a1.873 1.873 0 0 0-1.115 2.693l.16.291c.415.764-.42 1.6-1.185 1.184l-.291-.159a1.873 1.873 0 0 0-2.693 1.116l-.094.318c-.246.835-1.428.835-1.674 0l-.094-.319a1.873 1.873 0 0 0-2.692-1.115l-.292.16c-.764.415-1.6-.42-1.184-1.185l.159-.291A1.873 1.873 0 0 0 1.945 8.93l-.319-.094c-.835-.246-.835-1.428 0-1.674l.319-.094A1.873 1.873 0 0 0 3.06 4.377l-.16-.292c-.415-.764.42-1.6 1.185-1.184l.292.159a1.873 1.873 0 0 0 2.692-1.115z" />
                                </svg>

                                <span>Settings</span>

                            </a>

                        </li>

                    <?php endif; ?>




                </ul>

            </div>

        <?php endif; ?>

    </nav>

</aside>