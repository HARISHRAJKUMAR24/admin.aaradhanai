<header class="bg-white border-b border-stone-200/80 px-4 sm:px-8 py-3.5 flex items-center justify-between gap-4 shrink-0">
    <button id="openSidebarBtn" type="button" class="lg:hidden p-2 rounded-xl bg-stone-100 border" aria-label="Open navigation"><svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
            <path d="M4 6h16M4 12h16M4 18h16" />
        </svg></button>
    <div class="flex items-center gap-3 ml-auto"><a href="http://localhost/aaradhanai.in/" target="_blank" rel="noopener noreferrer" class="flex items-center gap-2 rounded-xl border border-amber-200 bg-amber-50 px-3 py-2 text-xs font-semibold text-amber-900"><svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24">
                <path d="M3 9l2-5h14l2 5v2a3 3 0 01-6 0 3 3 0 01-6 0 3 3 0 01-6 0V9 M5 14v6h14v-6 M10 20v-5h4v5" />
            </svg>Visit Store <span aria-hidden="true">↗</span></a>
        <div class="relative pl-3 border-l border-stone-200" id="adminDropdownWrapper"><button type="button" id="adminDropdownBtn" aria-expanded="false" aria-haspopup="true" aria-controls="adminDropdownMenu" class="flex items-center gap-2 rounded-xl p-1.5 hover:bg-stone-100">
                <div class="hidden sm:block text-right">
                    <p class="text-xs font-semibold"><?= escapeHtml(authUserName()) ?></p>
                    <p class="text-[11px] text-stone-500"><?= escapeHtml(authUserEmail()) ?></p>
                </div><span class="w-9 h-9 rounded-full bg-amber-700 text-white flex items-center justify-center font-bold"><?= escapeHtml(authUserInitial()) ?></span><svg id="adminDropdownChevron" class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                    <path d="m6 9 6 6 6-6" />
                </svg>
            </button>
            <div id="adminDropdownMenu" role="menu" class="hidden absolute right-0 mt-2 w-60 rounded-2xl bg-white border shadow-lg py-2 z-50">
                <div class="px-4 py-3 border-b">
                    <p class="text-xs font-semibold truncate"><?= escapeHtml(authUserName()) ?></p>
                    <p class="text-xs text-stone-500 truncate"><?= escapeHtml(authUserEmail()) ?></p>
                    <p class="text-xs text-amber-800 mt-2"><?= escapeHtml(authUserRole()) ?></p>
                </div><?php foreach (['profile' => 'My Profile', 'settings' => 'Account Settings'] as $route => $label): if (isSuperAdmin() || canAccessPage($route)): ?><a role="menuitem" class="block px-4 py-2 text-sm hover:bg-amber-50" href="<?= escapeHtml(adminUrl($route)) ?>"><?= escapeHtml($label) ?></a><?php endif;
                                                                                                                                                                                                                                                                                                endforeach; ?><a role="menuitem" class="block px-4 py-2 text-sm text-red-600 border-t" href="<?= escapeHtml(adminUrl('logout')) ?>">Sign Out</a>
            </div>
        </div>
    </div>
</header>