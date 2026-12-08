<?php

$siteName = getSiteSetting('site_name', 'AARADHANAI');
$siteLogo = getSiteImageUrl('logo_image');

$astroPages = [
    'astro-domains',
    'add-astro-domain',
    'edit-astro-domain'
];

$websitePages = [
    'pages',
    'website-basic-settings',
    'website-builder'
];

$currentPage = basename(
    $_SERVER['SCRIPT_NAME'] ?? '',
    '.php'
);

$websiteOpen = in_array(
    $currentPage,
    $websitePages,
    true
);

$showWebsiteManagement =
    isSuperAdmin() ||
    canAccessPage('pages') ||
    canAccessPage('website-basic-settings') ||
    canAccessPage('website-builder');

?>

<style>
    /* Website Management Dropdown */

    .website-dropdown-content {
        display: grid;
        grid-template-rows: 0fr;
        opacity: 0;
        transition:
            grid-template-rows .3s ease,
            opacity .25s ease;
    }

    .website-dropdown-content.is-open {
        grid-template-rows: 1fr;
        opacity: 1;
    }

    .website-dropdown-inner {
        min-height: 0;
        overflow: hidden;
    }

    .website-dropdown-arrow {
        transition: transform .3s ease;
    }

    .website-dropdown-arrow.is-open {
        transform: rotate(180deg);
    }

    .website-dropdown-toggle {
        width: 100%;
        cursor: pointer;
        text-align: left;
    }

    @media (prefers-reduced-motion: reduce) {

        .website-dropdown-content,
        .website-dropdown-arrow {
            transition: none;
        }

    }
</style>

<aside id="sidebar"
    class="fixed lg:static inset-y-0 left-0 z-40 w-64 h-screen
           bg-[#fcfbf9] border-r border-stone-200/90
           flex flex-col transform -translate-x-full
           lg:translate-x-0 transition-transform
           duration-200 ease-out shrink-0">

    <!-- ======================================
         SIDEBAR BRAND
    ======================================= -->

    <div class="px-4 py-4 border-b border-stone-200/80
                flex items-center justify-between shrink-0 bg-white">

        <a href="<?= escapeHtml(adminUrl(getFirstAllowedPage())) ?>"
            class="flex items-center gap-2.5 min-w-0">

            <div class="w-11 h-11 rounded-full p-0.5
                        bg-gradient-to-b from-amber-300
                        via-amber-500 to-amber-700
                        shrink-0 shadow-sm">

                <img
                    src="<?= escapeHtml($siteLogo) ?>"
                    alt="<?= escapeHtml($siteName) ?> Logo"
                    class="w-full h-full object-cover rounded-full bg-stone-900"
                    onerror="this.onerror=null; this.src='https://placehold.co/100x100/292524/f59e0b?text=<?= urlencode(strtoupper(substr($siteName, 0, 1))) ?>';">

            </div>

            <div class="min-w-0">

                <span class="block font-temple text-base
                             font-extrabold tracking-[0.06em]
                             text-amber-800 leading-tight truncate">

                    <?= escapeHtml($siteName) ?>

                </span>

                <span class="block text-[9.5px] uppercase
                             tracking-[0.09em] text-stone-500
                             mt-0.5 font-medium">

                    Astro &amp; Temple Admin

                </span>

            </div>

        </a>

        <!-- Mobile Close Button -->

        <button
            id="closeSidebarBtn"
            type="button"
            class="lg:hidden text-stone-500
                   hover:text-stone-800 hover:bg-stone-100
                   p-1.5 rounded-lg transition"
            aria-label="Close navigation">

            <svg class="w-4 h-4"
                fill="none"
                stroke="currentColor"
                stroke-width="2"
                viewBox="0 0 24 24">

                <path
                    stroke-linecap="round"
                    stroke-linejoin="round"
                    d="M6 18L18 6M6 6l12 12" />

            </svg>

        </button>

    </div>


    <!-- ======================================
         SIDEBAR NAVIGATION
    ======================================= -->

    <nav class="flex-1 min-h-0 px-3 py-4 space-y-5
                overflow-y-auto custom-scroll"
        aria-label="Main navigation">


        <!-- ======================================
             OVERVIEW
        ======================================= -->

        <?php if (
            canAccessPage('index') ||
            canAccessPage('customers')
        ): ?>

            <div>

                <p class="px-3.5 mb-2 text-[10.5px]
                          font-semibold uppercase
                          tracking-[0.1em] text-stone-400">

                    Overview

                </p>

                <ul class="space-y-1">

                    <!-- Dashboard -->

                    <?php if (canAccessPage('index')): ?>

                        <li>

                            <a href="<?= escapeHtml(adminUrl('index')) ?>"
                                class="flex items-center gap-3 px-3.5 py-2.5
                                       rounded-xl text-sm font-medium
                                       transition-colors duration-150
                                       <?= activeMenu(['index', '']) ?>">

                                <svg class="w-4 h-4 shrink-0
                                            <?= activeIcon(['index', '']) ?>"
                                    fill="none"
                                    stroke="currentColor"
                                    stroke-width="1.9"
                                    viewBox="0 0 24 24">

                                    <path
                                        stroke-linecap="round"
                                        stroke-linejoin="round"
                                        d="M3 12l2-2m0 0l7-7 7 7M5 10v10a1 1 0 001 1h3m10-11l2 2m-2-2v10a1 1 0 01-1 1h-3m-6 0a1 1 0 001-1v-4a1 1 0 011-1h2a1 1 0 011 1v4a1 1 0 001 1m-6 0h6" />

                                </svg>

                                <span>Dashboard</span>

                            </a>

                        </li>

                    <?php endif; ?>


                    <!-- Customers -->

                    <?php if (isSuperAdmin()): ?>

                        <li>

                            <a href="<?= escapeHtml(adminUrl('customers')) ?>"
                                class="flex items-center gap-3 px-3.5 py-2.5
                                       rounded-xl text-sm font-medium
                                       transition-colors duration-150
                                       <?= activeMenu(['customers','customerview']) ?>">

                                <svg class="w-4 h-4 shrink-0
                                            <?= activeIcon(['customers','customerview']) ?>"
                                    fill="none"
                                    stroke="currentColor"
                                    stroke-width="1.9"
                                    viewBox="0 0 24 24">

                                    <path
                                        stroke-linecap="round"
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

                <p class="px-3.5 mb-2 text-[10.5px]
                          font-semibold uppercase
                          tracking-[0.1em] text-stone-400">

                    Astrology &amp; Jathagam

                </p>

                <ul class="space-y-1">

                    <li>

                        <a href="<?= escapeHtml(adminUrl('astro-domains')) ?>"
                            class="flex items-center gap-3 px-3.5 py-2.5
                                   rounded-xl text-sm font-medium
                                   transition-colors duration-150
                                   <?= activeMenu($astroPages) ?>">

                            <svg class="w-4 h-4 shrink-0
                                        <?= activeIcon($astroPages) ?>"
                                fill="none"
                                stroke="currentColor"
                                stroke-width="1.9"
                                viewBox="0 0 24 24">

                                <path
                                    stroke-linecap="round"
                                    stroke-linejoin="round"
                                    d="M2 12s3.5-7 10-7 10 7 10 7-3.5 7-10 7S2 12 2 12z" />

                                <circle cx="12" cy="12" r="3" />

                            </svg>

                            <span>Astro Domains</span>

                        </a>

                    </li>

                </ul>

            </div>

        <?php endif; ?>


        <!-- ======================================
             OFFERS & CONTENT
        ======================================= -->

        <?php if (
            isSuperAdmin() ||
            canAccessPage('discounts')
        ): ?>

            <div>

                <p class="px-3.5 mb-2 text-[10.5px]
                          font-semibold uppercase
                          tracking-[0.1em] text-stone-400">

                    Offers &amp; Content

                </p>

                <ul class="space-y-1">

                    <!-- Discounts -->

                    <li>

                        <a href="<?= escapeHtml(adminUrl('discounts')) ?>"
                            class="flex items-center gap-3 px-3.5 py-2.5
                                   rounded-xl text-sm font-medium
                                   transition-colors duration-150
                                   <?= activeMenu('discounts') ?>">

                            <svg class="w-4 h-4 shrink-0
                                        <?= activeIcon('discounts') ?>"
                                fill="none"
                                stroke="currentColor"
                                stroke-width="1.9"
                                viewBox="0 0 24 24">

                                <path
                                    stroke-linecap="round"
                                    stroke-linejoin="round"
                                    d="M7 7h.01M7 3h5a1.99 1.99 0 011.414.586l7 7a2 2 0 010 2.828l-7 7a2 2 0 01-2.828 0l-7-7A1.994 1.994 0 013 12V7a4 4 0 014-4z" />

                            </svg>

                            <span>Discounts</span>

                        </a>

                    </li>

                </ul>

            </div>

        <?php endif; ?>


        <!-- ======================================
             WEBSITE MANAGEMENT DROPDOWN
        ======================================= -->

        <?php if ($showWebsiteManagement): ?>

            <div>

                <p class="px-3.5 mb-2 text-[10.5px]
                          font-semibold uppercase
                          tracking-[0.1em] text-stone-400">

                    Website

                </p>

                <ul class="space-y-1">

                    <li>

                        <!-- Dropdown Toggle -->

                        <button
                            type="button"
                            id="websiteDropdownToggle"
                            aria-controls="websiteDropdownContent"
                            aria-expanded="<?= $websiteOpen ? 'true' : 'false' ?>"
                            class="website-dropdown-toggle
                                   flex items-center gap-3
                                   px-3.5 py-2.5 rounded-xl
                                   text-sm font-medium
                                   transition-colors duration-150
                                   <?= $websiteOpen
                                        ? 'bg-amber-50 text-amber-800'
                                        : 'text-stone-600 hover:bg-stone-100' ?>">

                            <svg class="w-4 h-4 shrink-0"
                                fill="none"
                                stroke="currentColor"
                                stroke-width="1.8"
                                viewBox="0 0 24 24">

                                <rect
                                    x="3"
                                    y="4"
                                    width="18"
                                    height="16"
                                    rx="2" />

                                <path
                                    stroke-linecap="round"
                                    stroke-linejoin="round"
                                    d="M3 9h18M9 9v11" />

                            </svg>

                            <span class="flex-1">

                                Website Management

                            </span>

                            <svg
                                id="websiteDropdownArrow"
                                class="website-dropdown-arrow
                                       w-3.5 h-3.5 shrink-0
                                       <?= $websiteOpen ? 'is-open' : '' ?>"
                                fill="none"
                                stroke="currentColor"
                                stroke-width="2"
                                viewBox="0 0 24 24">

                                <path
                                    stroke-linecap="round"
                                    stroke-linejoin="round"
                                    d="m6 9 6 6 6-6" />

                            </svg>

                        </button>


                        <!-- Dropdown Content -->

                        <div
                            id="websiteDropdownContent"
                            class="website-dropdown-content
                                   <?= $websiteOpen ? 'is-open' : '' ?>"
                            <?= $websiteOpen ? '' : 'inert' ?>>

                            <div class="website-dropdown-inner">

                                <ul class="ml-5 pl-3 mt-1 space-y-1
                                           border-l border-stone-200">


                                    <!-- Pages -->

                                    <?php if (
                                        isSuperAdmin() ||
                                        canAccessPage('pages')
                                    ): ?>

                                        <li>

                                            <a href="<?= escapeHtml(adminUrl('pages')) ?>"
                                                class="flex items-center gap-2.5
                                                       px-3 py-2.5 rounded-lg
                                                       text-[13px] font-medium
                                                       transition-colors duration-150
                                                       <?= activeMenu('pages') ?>">

                                                <svg class="w-4 h-4 shrink-0
                                                            <?= activeIcon('pages') ?>"
                                                    fill="none"
                                                    stroke="currentColor"
                                                    stroke-width="1.8"
                                                    viewBox="0 0 24 24">

                                                    <path
                                                        stroke-linecap="round"
                                                        stroke-linejoin="round"
                                                        d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z" />

                                                </svg>

                                                <span>Pages</span>

                                            </a>

                                        </li>

                                    <?php endif; ?>


                                    <!-- Website Basic Settings -->

                                    <?php if (
                                        isSuperAdmin() ||
                                        canAccessPage('website-basic-settings')
                                    ): ?>

                                        <li>

                                            <a href="<?= escapeHtml(adminUrl('website-basic-settings')) ?>"
                                                class="flex items-center gap-2.5
                                                       px-3 py-2.5 rounded-lg
                                                       text-[13px] font-medium
                                                       transition-colors duration-150
                                                       <?= activeMenu('website-basic-settings') ?>">

                                                <svg class="w-4 h-4 shrink-0
                                                            <?= activeIcon('website-basic-settings') ?>"
                                                    fill="none"
                                                    stroke="currentColor"
                                                    stroke-width="1.8"
                                                    viewBox="0 0 24 24">

                                                    <path
                                                        stroke-linecap="round"
                                                        stroke-linejoin="round"
                                                        d="M12 3a9 9 0 100 18h1a2 2 0 001-3.5 2 2 0 011.5-3.5H18a3 3 0 003-3c0-4.4-4-8-9-8z" />

                                                    <circle cx="7.5" cy="10" r=".8" />
                                                    <circle cx="11" cy="6.5" r=".8" />
                                                    <circle cx="16" cy="8" r=".8" />

                                                </svg>

                                                <span>

                                                    Website Basic Settings

                                                </span>

                                            </a>

                                        </li>

                                    <?php endif; ?>


                                    <!-- Website Builder -->

                                    <?php if (
                                        isSuperAdmin() ||
                                        canAccessPage('website-builder')
                                    ): ?>

                                        <li>

                                            <a href="<?= escapeHtml(adminUrl('website-builder')) ?>"
                                                class="flex items-center gap-2.5
                                                       px-3 py-2.5 rounded-lg
                                                       text-[13px] font-medium
                                                       transition-colors duration-150
                                                       <?= activeMenu('website-builder') ?>">

                                                <svg class="w-4 h-4 shrink-0
                                                            <?= activeIcon('website-builder') ?>"
                                                    fill="none"
                                                    stroke="currentColor"
                                                    stroke-width="1.8"
                                                    viewBox="0 0 24 24">

                                                    <rect
                                                        x="3"
                                                        y="4"
                                                        width="18"
                                                        height="16"
                                                        rx="2" />

                                                    <path
                                                        stroke-linecap="round"
                                                        stroke-linejoin="round"
                                                        d="M3 9h18M9 9v11" />

                                                </svg>

                                                <span>Website Builder</span>

                                            </a>

                                        </li>

                                    <?php endif; ?>

                                </ul>

                            </div>

                        </div>

                    </li>

                </ul>

            </div>

        <?php endif; ?>


        <?php if (isSuperAdmin()): ?>
<div>
    <p class="px-3.5 mb-2 text-[10.5px] font-semibold uppercase tracking-[0.1em] text-stone-400">Report Management</p>
    <ul class="space-y-1">
    <?php
    $reportNav = [
        ['Subscription History','subscription-history',['subscription-history'],'M6 3h12v18l-3-2-3 2-3-2-3 2V3z M9 8h6 M9 12h6',[]],
        ['Report Data','report-data',['report-data','data-view'],'M4 6c0-4 16-4 16 0s-16 4-16 0v12c0 4 16 4 16 0V6 M4 12c0 4 16 4 16 0',[]],
        ['AI Errors','ai-errors',['ai-errors','ai-rework'],'M12 3 2 21h20L12 3z M12 9v5 M12 17h.01',[]],
        ['Trash','astro-domains-trash',['astro-domains-trash'],'M3 6h18 M9 6V3h6v3 M5 6l1 15h12l1-15 M10 10v7 M14 10v7',[]]
    ];
    foreach ($reportNav as [$label,$route,$pages,$path,$children]):
        $opened = in_array($currentPage,$pages,true);
        $id = 'report-nav-' . $pages[0];
    ?>
    <li>
    <?php if (!$children): ?>
        <a href="<?= escapeHtml(adminUrl($route)) ?>" class="flex items-center gap-3 px-3.5 py-2.5 rounded-xl text-sm font-medium transition-colors <?= activeMenu($pages) ?>">
    <?php else: ?>
        <button type="button" data-report-toggle aria-controls="<?= $id ?>" aria-expanded="<?= $opened?'true':'false' ?>" class="website-dropdown-toggle flex items-center gap-3 px-3.5 py-2.5 rounded-xl text-sm font-medium transition-colors <?= $opened?'bg-amber-50 text-amber-800':'text-stone-600 hover:bg-stone-100' ?>">
    <?php endif; ?>
        <svg class="w-4 h-4 shrink-0 <?= activeIcon($pages) ?>" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="<?= $path ?>"/></svg>
        <span class="flex-1 min-w-0"><?= escapeHtml($label) ?></span>
    <?php if (!$children): ?></a><?php else: ?>
        <svg class="website-dropdown-arrow w-3.5 h-3.5 shrink-0 <?= $opened?'is-open':'' ?>" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="m6 9 6 6 6-6"/></svg></button>
        <div id="<?= $id ?>" class="website-dropdown-content <?= $opened?'is-open':'' ?>" <?= $opened?'':'inert' ?>>
            <div class="website-dropdown-inner"><ul class="ml-5 pl-3 mt-1 space-y-1 border-l border-stone-200">
            <?php foreach ($children as [$child,$link,$active]): ?>
                <li><a href="<?= escapeHtml(adminUrl($link)) ?>" class="flex items-center gap-2.5 px-3 py-2.5 rounded-lg text-[13px] font-medium transition-colors <?= activeMenu($active) ?>"><svg class="w-4 h-4 shrink-0 <?= activeIcon($active) ?>" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><path d="M6 3h8l4 4v14H6z M14 3v5h4 M9 12h6 M9 16h6"/></svg><span class="min-w-0"><?= escapeHtml($child) ?></span></a></li>
            <?php endforeach; ?>
            </ul></div>
        </div>
    <?php endif; ?>
    </li>
    <?php endforeach; ?>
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

                <p class="px-3.5 mb-2 text-[10.5px]
                          font-semibold uppercase
                          tracking-[0.1em] text-stone-400">

                    Administration

                </p>

                <ul class="space-y-1">


                    <!-- Staff - Super Admin Only -->

                    <?php if (isSuperAdmin()): ?>

                        <li>

                            <a href="<?= escapeHtml(adminUrl('staff')) ?>"
                                class="flex items-center gap-3 px-3.5 py-2.5
                                       rounded-xl text-sm font-medium
                                       transition-colors duration-150
                                       <?= activeMenu('staff') ?>">

                                <svg class="w-4 h-4 shrink-0
                                            <?= activeIcon('staff') ?>"
                                    fill="none"
                                    stroke="currentColor"
                                    stroke-width="1.9"
                                    viewBox="0 0 24 24">

                                    <path
                                        stroke-linecap="round"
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
                                class="flex items-center gap-3 px-3.5 py-2.5
                                       rounded-xl text-sm font-medium
                                       transition-colors duration-150
                                       <?= activeMenu('settings') ?>">

                                <svg class="w-4 h-4 shrink-0
                                            <?= activeIcon('settings') ?>"
                                    fill="none"
                                    stroke="currentColor"
                                    stroke-width="1.8"
                                    stroke-linecap="round"
                                    stroke-linejoin="round"
                                    viewBox="0 0 24 24">

                                    <path d="M12 8a4 4 0 100 8 4 4 0 000-8z" />

                                    <path d="M19.4 15a1.65 1.65 0 00.33 1.82l.06.06a2 2 0 01-2.83 2.83l-.06-.06a1.65 1.65 0 00-1.82-.33 1.65 1.65 0 00-1 1.51V21a2 2 0 01-4 0v-.08a1.65 1.65 0 00-1.08-1.52 1.65 1.65 0 00-1.82.33l-.06.06a2 2 0 01-2.83-2.83l.06-.06a1.65 1.65 0 00.33-1.82 1.65 1.65 0 00-1.51-1H3a2 2 0 010-4h.08A1.65 1.65 0 004.6 9a1.65 1.65 0 00-.33-1.82l-.06-.06a2 2 0 012.83-2.83l.06.06a1.65 1.65 0 001.82.33 1.65 1.65 0 001-1.51V3a2 2 0 014 0v.08A1.65 1.65 0 0015 4.6a1.65 1.65 0 001.82-.33l.06-.06a2 2 0 012.83 2.83l-.06.06a1.65 1.65 0 00-.33 1.82 1.65 1.65 0 001.51 1H21a2 2 0 010 4h-.08A1.65 1.65 0 0019.4 15z" />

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


<!-- ======================================
     WEBSITE DROPDOWN JAVASCRIPT
======================================= -->

<script>
    (() => {

        const toggle = document.getElementById(
            'websiteDropdownToggle'
        );

        const content = document.getElementById(
            'websiteDropdownContent'
        );

        const arrow = document.getElementById(
            'websiteDropdownArrow'
        );

        if (!toggle || !content || !arrow) return;

        toggle.addEventListener('click', () => {

            const isOpen = content.classList.toggle(
                'is-open'
            );

            arrow.classList.toggle(
                'is-open',
                isOpen
            );

            toggle.setAttribute(
                'aria-expanded',
                String(isOpen)
            );

            content.inert = !isOpen;

        });

    })();
</script>
<script>
document.querySelectorAll('[data-report-toggle]').forEach(button => {
    const panel = document.getElementById(button.getAttribute('aria-controls'));
    if (!panel) return;
    button.addEventListener('click', () => {
        const open = panel.classList.toggle('is-open');
        button.setAttribute('aria-expanded', String(open));
        panel.inert = !open;
        button.querySelector('.website-dropdown-arrow')?.classList.toggle('is-open', open);
    });
});
</script>
