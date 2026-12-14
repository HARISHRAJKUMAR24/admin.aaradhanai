<?php

$siteName = getSiteSetting('site_name', 'AARADHANAI');
$siteLogo = getSiteImageUrl('logo_image');

$currentPage = basename(
    $_SERVER['SCRIPT_NAME'] ?? '',
    '.php'
);

$superAdmin = isSuperAdmin();

$sidebarCanAccess = static function ($page) use ($superAdmin) {
    return $superAdmin || canAccessPage($page);
};

/* ==========================================
   SIDEBAR ICONS
========================================== */

$sidebarIcons = [

    'calendar' => 'M3 5h18v16H3z M16 3v4 M8 3v4 M3 10h18 M8 14h2 M14 14h2 M8 17h2 M14 17h2',

    'ai-overview' => 'M12 3l2.5 6.5L21 12l-6.5 2.5L12 21l-2.5-6.5L3 12l6.5-2.5L12 3z M19 3v4 M17 5h4',

    'dashboard' => 'M3 12l9-9 9 9 M5 10v11h5v-7h4v7h5V10',

    'customers' => 'M16 21v-2a4 4 0 00-4-4H6a4 4 0 00-4 4v2 M9 3a4 4 0 100 8 4 4 0 000-8 M22 21v-2a4 4 0 00-3-3.87 M16 3.13a4 4 0 010 7.75',

    'activity' => 'M3 12h4l3-8 4 16 3-8h4',

    'subscription' => 'M6 3h12v18l-3-2-3 2-3-2-3 2V3z M9 8h6 M9 12h6',

    'revenue' => 'M3 3v18h18 M7 16v-4 M12 16V8 M17 16V5',

    'billing' => 'M4 3h16v18l-4-2-4 2-4-2-4 2V3z M8 7h8 M8 11h8 M8 15h4',

    'astro' => 'M2 12s3.5-7 10-7 10 7 10 7-3.5 7-10 7S2 12 2 12z M12 9a3 3 0 100 6 3 3 0 000-6',

    'tools' => 'M14.7 6.3a4 4 0 0 0-5.4 5.4L3 18l3 3 6.3-6.3a4 4 0 0 0 5.4-5.4l-3 3-3-3 3-3z',

    'database' => 'M4 6c0-4 16-4 16 0s-16 4-16 0v12c0 4 16 4 16 0V6 M4 12c0 4 16 4 16 0',

    'error' => 'M12 3 2 21h20L12 3z M12 9v5 M12 17h.01',

    'trash' => 'M3 6h18 M9 6V3h6v3 M5 6l1 15h12l1-15 M10 10v7 M14 10v7',

    'discount' => 'M7 7h.01 M7 3h5a1 1 0 011 1l8 8-9 9-9-9V7a4 4 0 014-4z',

    'guide' => 'M12 7v14 M12 7C9 4 5 4 2 5v14c4-1 7-1 10 2 3-3 6-3 10-2V5c-3-1-7-1-10 2z',

    'website' => 'M3 4h18v16H3z M3 9h18 M9 9v11',

    'pages' => 'M6 3h8l4 4v14H6z M14 3v5h4 M9 12h6 M9 16h6',

    'branding' => 'M12 3a9 9 0 100 18h1a2 2 0 001-3.5 2 2 0 011.5-3.5H18a3 3 0 003-3c0-4.4-4-8-9-8z',

    'builder' => 'M3 3h18v18H3z M3 9h18 M9 9v12',

    'staff' => 'M16 21v-2a4 4 0 00-4-4H6a4 4 0 00-4 4v2 M9 3a4 4 0 100 8 4 4 0 000-8 M22 21v-2a4 4 0 00-3-3.87',

    'settings' => 'M12 8a4 4 0 100 8 4 4 0 000-8z M19.4 15a1.65 1.65 0 00.33 1.82l.06.06a2 2 0 01-2.83 2.83l-.06-.06a1.65 1.65 0 00-1.82-.33 1.65 1.65 0 00-1 1.51V21a2 2 0 01-4 0v-.08a1.65 1.65 0 00-1.08-1.52 1.65 1.65 0 00-1.82.33l-.06.06a2 2 0 01-2.83-2.83l.06-.06a1.65 1.65 0 00.33-1.82 1.65 1.65 0 00-1.51-1H3a2 2 0 010-4h.08a1.65 1.65 0 001.52-1.08 1.65 1.65 0 00-.33-1.82l-.06-.06a2 2 0 012.83-2.83l.06.06a1.65 1.65 0 001.82.33H9a1.65 1.65 0 001-1.51V3a2 2 0 014 0v.08a1.65 1.65 0 001 1.52 1.65 1.65 0 001.82-.33l.06-.06a2 2 0 012.83 2.83l-.06.06a1.65 1.65 0 00-.33 1.82V9a1.65 1.65 0 001.51 1H21a2 2 0 010 4h-.08a1.65 1.65 0 00-1.52 1z'

];

/* ==========================================
   SIDEBAR MENU CONFIGURATION

   label, route, active pages, icon, permission
========================================== */

$sidebarSections = [

    [
        'title' => 'Overview',

        'items' => [

            [
                'Dashboard',
                'index',
                ['index', ''],
                'dashboard',
                $sidebarCanAccess('index')
            ],

            [
                'Customers',
                'customers',
                ['customers', 'customerview'],
                'customers',
                $sidebarCanAccess('customers')
            ],

            [
                'Add-on Tool Customers',
                'addon-tool-customers',
                ['addon-tool-customers'],
                'customers',
                $sidebarCanAccess('addon-tool-customers')
            ],

            [
                'User Activity Tracking',
                'customer-tracking',
                [
                    'customer-tracking',
                    'customer-tracking-view'
                ],
                'activity',
                $sidebarCanAccess('customer-tracking')
            ]

        ]
    ],

    [
        'title' => 'Billing & Subscriptions',

        'items' => [

            [
                'Subscription History',
                'subscription-history',
                ['subscription-history'],
                'subscription',
                $sidebarCanAccess('subscription-history')
            ],

            [
                'Revenue Report',
                'revenue-report',
                ['revenue-report'],
                'revenue',
                $sidebarCanAccess('revenue-report')
            ],
            [
                'Manual Billing',
                'manual-billing',
                ['manual-billing'],
                'billing',
                $sidebarCanAccess('manual-billing')
            ]

        ]
    ],

    [
        'title' => 'Astrology & Reports',

        'items' => [

            [
                'Astro Domains',
                'astro-domains',
                [
                    'astro-domains',
                    'add-astro-domain',
                    'edit-astro-domain'
                ],
                'astro',
                $sidebarCanAccess('astro-domains')
            ],

            [
                'Daily Calendar',
                'daily-calendar',
                ['daily-calendar'],
                'calendar',
                $sidebarCanAccess('daily-calendar')
            ],

            [
                'Add-on Tools',
                'addon-tools',
                ['addon-tools', 'add-addon-tool', 'edit-addon-tool', 'tool-test'],
                'tools',
                $sidebarCanAccess('addon-tools')
            ],

            [
                'Report Data',
                'report-data',
                ['report-data', 'data-view'],
                'database',
                $sidebarCanAccess('report-data')
            ],

            [
                'AI Overview',
                'ai-overview',
                ['ai-overview'],
                'ai-overview',
                $sidebarCanAccess('ai-overview')
            ],

            [
                'AI Errors',
                'ai-errors',
                ['ai-errors', 'ai-rework'],
                'error',
                $sidebarCanAccess('ai-errors')
            ],

            [
                'Trash',
                'astro-domains-trash',
                ['astro-domains-trash'],
                'trash',
                $sidebarCanAccess('astro-domains-trash')
            ]

        ]
    ],



    [
        'title' => 'Offers & Content',

        'items' => [

            [
                'Discounts',
                'discounts',
                ['discounts'],
                'discount',
                $sidebarCanAccess('discounts')
            ]

        ]
    ]

];

/* ==========================================
   WEBSITE MANAGEMENT
========================================== */

$websiteItems = [

    [
        'Pages',
        'pages',
        ['pages'],
        'pages',
        $sidebarCanAccess('pages')
    ],

    [
        'Website Basic Settings',
        'website-basic-settings',
        ['website-basic-settings'],
        'branding',
        $sidebarCanAccess('website-basic-settings')
    ],

    [
        'Website Builder',
        'website-builder',
        ['website-builder'],
        'builder',
        $sidebarCanAccess('website-builder')
    ]

];

$websiteItems = array_values(
    array_filter(
        $websiteItems,
        static fn($item) => $item[4]
    )
);

$websiteOpen = false;

foreach ($websiteItems as $item) {

    if (in_array($currentPage, $item[2], true)) {
        $websiteOpen = true;
        break;
    }
}

/* ==========================================
   ADMINISTRATION
========================================== */

$administrationItems = [

    [
        'Staff',
        'staff',
        ['staff'],
        'staff',
        $superAdmin
    ],

    [
        'Settings',
        'settings',
        ['settings'],
        'settings',
        $sidebarCanAccess('settings')
    ]

];

/* ==========================================
   REUSABLE MENU RENDERER
========================================== */

$renderSidebarItem = static function (
    array $item,
    bool $nested = false
) use ($sidebarIcons, $currentPage) {

    [
        $label,
        $route,
        $pages,
        $icon,
        $allowed
    ] = $item;

    if (!$allowed) {
        return;
    }

    $isActive = in_array(
        $currentPage,
        $pages,
        true
    );

    $spacing = $nested
        ? 'gap-2.5 px-3 py-2.5 rounded-lg text-[13px]'
        : 'gap-3 px-3.5 py-2.5 rounded-xl text-sm';

?>

    <li>

        <a href="<?= escapeHtml(adminUrl($route)) ?>"

            <?= $isActive ? 'aria-current="page"' : '' ?>

            class="flex items-center
                   <?= $spacing ?>
                   font-medium
                   transition-colors duration-150
                   <?= activeMenu($pages) ?>">

            <svg
                class="w-4 h-4 shrink-0
                       <?= activeIcon($pages) ?>"
                fill="none"
                stroke="currentColor"
                stroke-width="1.8"
                stroke-linecap="round"
                stroke-linejoin="round"
                viewBox="0 0 24 24"
                aria-hidden="true">

                <path d="<?= escapeHtml(
                                $sidebarIcons[$icon]
                                    ?? $sidebarIcons['pages']
                            ) ?>" />

            </svg>

            <span class="flex-1 min-w-0 leading-snug">

                <?= escapeHtml($label) ?>

            </span>

        </a>

    </li>

<?php

};

/* ==========================================
   REUSABLE SECTION RENDERER
========================================== */

$renderSidebarSection = static function (
    string $title,
    array $items
) use ($renderSidebarItem) {

    $items = array_values(
        array_filter(
            $items,
            static fn($item) => $item[4]
        )
    );

    if (!$items) {
        return;
    }

?>

    <div>

        <p class="px-3.5 mb-2
                  text-[10.5px] font-semibold
                  uppercase tracking-[0.1em]
                  text-stone-400">

            <?= escapeHtml($title) ?>

        </p>

        <ul class="space-y-1">

            <?php foreach ($items as $item): ?>

                <?php $renderSidebarItem($item); ?>

            <?php endforeach; ?>

        </ul>

    </div>

<?php

};

?>

<style>
    #sidebar {
        scrollbar-width: thin;
        scrollbar-color: #d6d3d1 transparent;
    }

    #sidebar .custom-scroll::-webkit-scrollbar {
        width: 4px;
    }

    #sidebar .custom-scroll::-webkit-scrollbar-thumb {
        background: #d6d3d1;
        border-radius: 20px;
    }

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

    class="fixed lg:static inset-y-0 left-0 z-40
           w-64 h-screen
           bg-[#fcfbf9]
           border-r border-stone-200/90
           flex flex-col
           transform -translate-x-full
           lg:translate-x-0
           transition-transform
           duration-200 ease-out shrink-0">

    <!-- ======================================
         SIDEBAR BRAND
    ======================================= -->

    <div class="px-4 py-4
                border-b border-stone-200/80
                flex items-center justify-between
                shrink-0 bg-white">

        <a href="<?= escapeHtml(
                        adminUrl(getFirstAllowedPage())
                    ) ?>"

            class="flex items-center gap-2.5 min-w-0">

            <div class="w-11 h-11 rounded-full p-0.5
                        bg-gradient-to-b
                        from-amber-300
                        via-amber-500
                        to-amber-700
                        shrink-0 shadow-sm">

                <img
                    src="<?= escapeHtml($siteLogo) ?>"
                    alt="<?= escapeHtml($siteName) ?> Logo"

                    class="w-full h-full object-cover
                           rounded-full bg-stone-900"

                    onerror="this.onerror=null;this.src='https://placehold.co/100x100/292524/f59e0b?text=<?= urlencode(strtoupper(substr($siteName, 0, 1))) ?>';">

            </div>

            <div class="min-w-0">

                <span class="block font-temple
                             text-base font-extrabold
                             tracking-[0.06em]
                             text-amber-800
                             leading-tight truncate">

                    <?= escapeHtml($siteName) ?>

                </span>

                <span class="block text-[9.5px]
                             uppercase tracking-[0.09em]
                             text-stone-500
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
                   hover:text-stone-800
                   hover:bg-stone-100
                   p-1.5 rounded-lg transition"

            aria-label="Close navigation">

            <svg
                class="w-4 h-4"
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
         MAIN NAVIGATION
    ======================================= -->

    <nav class="flex-1 min-h-0
                px-3 py-4 space-y-5
                overflow-y-auto custom-scroll"

        aria-label="Main navigation">

        <!--
            Overview
            Billing & Subscriptions
            Astrology & Reports
            Offers & Content
        -->

        <?php foreach ($sidebarSections as $section): ?>

            <?php

            $renderSidebarSection(
                $section['title'],
                $section['items']
            );

            ?>

        <?php endforeach; ?>

        <!-- ======================================
             WEBSITE MANAGEMENT
        ======================================= -->

        <?php if (!empty($websiteItems)): ?>

            <div>

                <p class="px-3.5 mb-2
                          text-[10.5px]
                          font-semibold uppercase
                          tracking-[0.1em]
                          text-stone-400">

                    Website

                </p>

                <ul class="space-y-1">

                    <li>

                        <button
                            type="button"
                            id="websiteDropdownToggle"

                            aria-controls="websiteDropdownContent"

                            aria-expanded="<?= $websiteOpen
                                                ? 'true'
                                                : 'false' ?>"

                            class="website-dropdown-toggle
                                   flex items-center gap-3
                                   px-3.5 py-2.5 rounded-xl
                                   text-sm font-medium
                                   transition-colors duration-150

                                   <?= $websiteOpen
                                        ? 'bg-amber-50 text-amber-800'
                                        : 'text-stone-600 hover:bg-stone-100' ?>">

                            <svg
                                class="w-4 h-4 shrink-0"
                                fill="none"
                                stroke="currentColor"
                                stroke-width="1.8"
                                stroke-linecap="round"
                                stroke-linejoin="round"
                                viewBox="0 0 24 24">

                                <path d="<?= escapeHtml(
                                                $sidebarIcons['website']
                                            ) ?>" />

                            </svg>

                            <span class="flex-1 min-w-0">

                                Website Management

                            </span>

                            <svg
                                id="websiteDropdownArrow"

                                class="website-dropdown-arrow
                                       w-3.5 h-3.5 shrink-0

                                       <?= $websiteOpen
                                            ? 'is-open'
                                            : '' ?>"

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

                        <div
                            id="websiteDropdownContent"

                            class="website-dropdown-content

                                   <?= $websiteOpen
                                        ? 'is-open'
                                        : '' ?>"

                            <?= $websiteOpen ? '' : 'inert' ?>>

                            <div class="website-dropdown-inner">

                                <ul class="ml-5 pl-3 mt-1
                                           space-y-1
                                           border-l border-stone-200">

                                    <?php foreach ($websiteItems as $item): ?>

                                        <?php
                                        $renderSidebarItem(
                                            $item,
                                            true
                                        );
                                        ?>

                                    <?php endforeach; ?>

                                </ul>

                            </div>

                        </div>

                    </li>

                </ul>

            </div>

        <?php endif; ?>

        <!-- ======================================
             ADMINISTRATION
        ======================================= -->

        <?php

        $renderSidebarSection(
            'Administration',
            $administrationItems
        );

        $renderSidebarSection(
            'Help & Documentation',
            [
                [
                    'User Guide',
                    'user-guide',
                    ['user-guide'],
                    'guide',
                    $sidebarCanAccess('user-guide')
                ]
            ]
        );

        ?>

    </nav>

</aside>

<!-- ======================================
     WEBSITE DROPDOWN JAVASCRIPT
======================================= -->

<script>
    (() => {

        'use strict';

        const toggle = document.getElementById(
            'websiteDropdownToggle'
        );

        const content = document.getElementById(
            'websiteDropdownContent'
        );

        const arrow = document.getElementById(
            'websiteDropdownArrow'
        );

        if (!toggle || !content || !arrow) {
            return;
        }

        if (toggle.dataset.initialized === '1') {
            return;
        }

        toggle.dataset.initialized = '1';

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