<?php
require_once __DIR__ . '/config/autoload.php';
requireAdminLogin();

// CHANGED: allow both Super Admin and Staff
$admin = getAuthenticatedUser();

if (!canAccessPage('astro-domains') && !isSuperAdmin()) {
    http_response_code(403);
    exit('Access denied');
}
$canAdd = isSuperAdmin() || canAccessPage('add-astro-domain');
$canEdit = isSuperAdmin() || canAccessPage('edit-astro-domain');
$canDelete = isSuperAdmin();
$canSort = $canEdit;
if (session_status() !== PHP_SESSION_ACTIVE) session_start();
$_SESSION['domain_delete_csrf'] ??= bin2hex(random_bytes(32));
$notice = $_SESSION['domain_delete_notice'] ?? '';
unset($_SESSION['domain_delete_notice']);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (($_POST['action'] ?? '') === 'sort_domains') {
        if (!$canSort || !is_string($_POST['csrf'] ?? null) || !hash_equals($_SESSION['domain_delete_csrf'], $_POST['csrf'])) {
            http_response_code(403); exit('Access denied');
        }
        try {
            $raw = $_POST['order'] ?? '';
            if (!is_string($raw) || strlen($raw)>1000000) throw new RuntimeException('Invalid order');
            $ids = json_decode($raw, true, 8, JSON_THROW_ON_ERROR);
            if (!is_array($ids) || !array_is_list($ids) || !$ids) throw new RuntimeException('Invalid order');
            foreach ($ids as $id) if (!is_int($id) || $id<1) throw new RuntimeException('Invalid ID');
            $db->beginTransaction();
            $current = array_map('intval', $db->query('SELECT id FROM astro_domains WHERE trash_status=0 ORDER BY id FOR UPDATE')->fetchAll(PDO::FETCH_COLUMN));
            $check = $ids; sort($check, SORT_NUMERIC);
            if ($check !== $current) throw new RuntimeException('Domain list changed');
            $q = $db->prepare('UPDATE astro_domains SET sort_order=? WHERE id=? AND trash_status=0');
            foreach ($ids as $i=>$id) $q->execute([$i+1,$id]);
            $db->commit();
            $_SESSION['domain_delete_notice']='Display order saved.';
        } catch (Throwable $e) {
            if ($db->inTransaction()) $db->rollBack();
            error_log('Astro sort: '.$e->getMessage());
            $_SESSION['domain_delete_notice']='Unable to save order. Refresh and try again.';
        }
        header('Location: '.adminUrl('astro-domains'),true,303); exit;
    }

    if (!$canDelete || !is_string($_POST['csrf'] ?? null) || !hash_equals($_SESSION['domain_delete_csrf'], $_POST['csrf'])) {
        http_response_code(403);
        exit('Access denied');
    }
    $id = filter_var($_POST['domain_id'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
    if (!$id || ($_POST['action'] ?? '') !== 'delete_domain') {
        http_response_code(400);
        exit('Invalid request');
    }
    try {
        $q = $db->prepare('UPDATE astro_domains SET trash_status = 1 WHERE id = ? AND trash_status = 0');
        $q->execute([$id]);
        $_SESSION['domain_delete_notice'] = $q->rowCount() ? 'Domain moved to Trash.' : 'Domain not found or already in Trash.';
    } catch (Throwable $e) {
        error_log($e->getMessage());
        $_SESSION['domain_delete_notice'] = 'Unable to move domain to Trash.';
    }
    header('Location: ' . adminUrl('astro-domains'), true, 303);
    exit;
}
$trashCount = $canDelete ? (int)$db->query('SELECT COUNT(*) FROM astro_domains WHERE trash_status = 1')->fetchColumn() : 0;

// ==========================================
// FETCH ASTRO DOMAINS FROM DATABASE
// ==========================================
$sql = "SELECT 
            id,
            name,
            slug,
            short_description,
            mrp,
            actual_price,
            is_free,
            main_image,
            languages,
            ai_config,
            topics_config,
            status,
            publish_status,
            updated_at
        FROM astro_domains
        WHERE trash_status = 0
        ORDER BY (sort_order = 0), sort_order ASC, id DESC";

$stmt = $db->prepare($sql);
$stmt->execute();
$domains = $stmt->fetchAll(PDO::FETCH_ASSOC);

// ==========================================
// SUMMARY KPI COUNTS (OVERALL)
// ==========================================
$counts = $db->query("
    SELECT 
        COUNT(*) AS total,
        SUM(publish_status = 'published') AS published_count,
        SUM(publish_status = 'draft') AS draft_count,
        SUM(status = 1) AS active_count
    FROM astro_domains WHERE trash_status = 0
")->fetch(PDO::FETCH_ASSOC);

$langLabels = [
    'en' => 'EN',
    'ta' => 'தமிழ்',
    'hi' => 'हिन्दी',
    'te' => 'తెలుగు',
    'ml' => 'മലയാളം',
    'kn' => 'ಕನ್ನಡ',
];
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <?php include_once './includes/header.php'; ?>
    <title><?= getPageTitle('Astro Domains') ?></title>
</head>

<body class="h-screen overflow-hidden flex bg-[#f6f4f0] text-[#1f242d] selection:bg-amber-200 selection:text-amber-950">

    <!-- Mobile Sidebar Backdrop -->
    <div id="sidebarOverlay" class="fixed inset-0 bg-black/50 z-30 hidden lg:hidden"></div>

    <!-- LEFT SIDEBAR NAVIGATION -->
    <?php include_once './includes/sidebar.php'; ?>

    <!-- RIGHT SIDE: MAIN CONTENT AREA -->
    <div class="flex-1 h-screen flex flex-col min-w-0 overflow-hidden">

        <!-- Top Header Bar -->
        <?php include_once './includes/topbar.php'; ?>

        <!-- Scrollable Main Body -->
        <main class="flex-1 overflow-y-auto custom-scroll p-4 sm:p-6 lg:p-8">
            <div class="max-w-7xl w-full mx-auto space-y-5">
                <?php if ($notice !== ''): ?><div role="status" class="p-3 rounded-xl bg-amber-50 border border-amber-200 text-sm"><?= htmlspecialchars($notice, ENT_QUOTES, 'UTF-8') ?></div><?php endif; ?>

                <!-- Top Header Bar + Stats + Add Button -->
                <section class="rounded-2xl bg-white border border-stone-200/90 p-5 flex flex-col lg:flex-row lg:items-center justify-between gap-4 shadow-xs">
                    <div>
                        <div class="flex items-center gap-2">
                            <span class="text-[11px] uppercase tracking-[0.16em] text-amber-700 font-bold">
                                AARADHANAI • ASTRO ENGINE
                            </span>

                        </div>
                        <h1 class="font-temple text-xl font-bold text-stone-900 mt-1">
                            Astro Domains & Prediction Services
                        </h1>
                    </div>

                    <div class="flex flex-wrap items-center gap-3 shrink-0">
                        <?php if ($canDelete): ?>
                            <a href="<?= htmlspecialchars(adminUrl('astro-domains-trash'), ENT_QUOTES, 'UTF-8') ?>" class="inline-flex items-center gap-2 px-4 py-2 rounded-lg border border-red-200 bg-red-50 text-red-700 hover:bg-red-100 text-sm font-semibold">
                                <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M3 6h18M8 6V4h8v2M5 6l1 14h12l1-14M10 10v6M14 10v6" />
                                </svg> Trash (<?= $trashCount ?>)</a>
                        <?php endif; ?>
                        <?php if ($canAdd): ?>
                            <a href="add-astro-domain.php"
                                class="inline-flex items-center gap-2 px-4 py-2 rounded-md bg-amber-600 hover:bg-amber-700 text-white font-medium text-sm transition-colors duration-200">
                                <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M12 4v16m8-8H4" />
                                </svg>
                                Add Astro Domain
                            </a>
                        <?php endif; ?>
                    </div>
                </section>

                <!-- Compact Search & Filter Toolbar -->
                <section class="rounded-2xl bg-white border border-stone-200/90 p-3.5 sm:px-5 shadow-xs">
                    <form id="domainFilterForm" class="flex flex-wrap items-center justify-between gap-3">
                        <div class="flex flex-wrap items-center gap-2.5">
                            <!-- Reduced Width Search Input -->
                            <div class="relative w-full sm:w-64 md:w-72">
                                <span class="absolute inset-y-0 left-3 flex items-center text-stone-400 pointer-events-none">
                                    <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M21 21l-4.35-4.35m1.85-5.15a7 7 0 11-14 0 7 7 0 0114 0z" />
                                    </svg>
                                </span>
                                <input type="text"
                                    id="liveSearchInput"
                                    name="q"
                                    value=""
                                    placeholder="Search domain or slug..."
                                    class="w-full pl-8 pr-3 py-1.5 rounded-lg border border-stone-200 bg-stone-50/70 focus:bg-white focus:border-amber-500 focus:ring-2 focus:ring-amber-500/20 text-xs outline-none transition">
                            </div>

                            <!-- Publish Status Filter -->
                            <select name="publish_status"
                                id="publishFilter"
                                class="px-3 py-1.5 rounded-lg border border-stone-200 bg-stone-50/70 focus:bg-white focus:border-amber-500 text-xs text-stone-700 outline-none">
                                <option value="">All Publish</option>
                                <option value="published">Published</option>
                                <option value="draft">Draft</option>
                            </select>

                            <!-- Active Status Filter -->
                            <select name="status"
                                id="statusFilter"
                                class="px-3 py-1.5 rounded-lg border border-stone-200 bg-stone-50/70 focus:bg-white focus:border-amber-500 text-xs text-stone-700 outline-none">
                                <option value="">All Status</option>
                                <option value="1">Active</option>
                                <option value="0">Inactive</option>
                            </select>

                            <button type="submit"
                                class="px-3.5 py-1.5 rounded-lg bg-stone-900 hover:bg-stone-800 text-white text-xs font-semibold transition">
                                Filter
                            </button>

                            <button type="reset"
                                class="px-3 py-1.5 rounded-md border border-stone-200 hover:bg-stone-100 text-stone-600 text-xs font-medium transition">
                                Reset
                            </button>
                        </div>

                        <div class="text-xs text-stone-500">
                            Showing <strong id="visibleCount" class="text-stone-800"><?= count($domains) ?></strong> domain(s)
                        </div>
                    </form>
                </section>

                <?php if ($canSort && $domains): ?>
                <form id="sortForm" method="post" action="<?= htmlspecialchars(adminUrl('astro-domains'), ENT_QUOTES, 'UTF-8') ?>" class="flex flex-wrap items-center justify-between gap-3 rounded-xl border border-stone-200 bg-white p-4">
                    <div><strong class="text-sm">Main display order</strong><p class="text-xs text-stone-500">Drag cards or use arrows. Clear filters before sorting.</p></div>
                    <input type="hidden" name="action" value="sort_domains">
                    <input type="hidden" name="csrf" value="<?= htmlspecialchars($_SESSION['domain_delete_csrf'], ENT_QUOTES, 'UTF-8') ?>">
                    <input type="hidden" name="order" id="sortOrder">
                    <button id="sortSave" disabled class="rounded-lg bg-amber-700 text-white px-4 py-2 text-sm disabled:opacity-50">Save Order</button>
                </form>
                <?php endif; ?>
                <!-- Domains Grid -->
                <?php if (empty($domains)): ?>
                    <section class="rounded-2xl bg-white border border-stone-200/90 p-10 text-center shadow-xs">
                        <div class="w-12 h-12 mx-auto rounded-xl bg-amber-50 border border-amber-200 flex items-center justify-center text-amber-700 mb-3">
                            <svg class="w-6 h-6" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M9.75 17L9 20l-1 1h8l-1-1-.75-3M3 13h18M5 17h14a2 2 0 002-2V5a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z" />
                            </svg>
                        </div>
                        <h3 class="text-sm font-bold text-stone-900">No Astro Domains Found</h3>
                        <p class="text-xs text-stone-500 mt-1 max-w-sm mx-auto">
                            <?= $canAdd ? 'Create a new astro domain to get started.' : 'No domains are currently available.' ?>
                        </p>
                        <?php if ($canAdd): ?>
                            <a href="add-astro-domain.php"
                                class="inline-flex items-center gap-2 mt-4 px-4 py-2
          rounded-md bg-amber-600 hover:bg-amber-700
          text-white font-medium text-sm transition-colors duration-200">
                                <span class="text-lg leading-none">+</span>
                                Add Astro Domain
                            </a>
                        <?php endif; ?>
                    </section>
                <?php else: ?>
                    <section id="domainsGrid" class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 xl:grid-cols-4 gap-5">
                        <?php foreach ($domains as $position => $row): ?>
                            <?php
                            $id        = (int)$row['id'];
                            $editUrl   = 'edit-astro-domain.php?id=' . $id;
                            $langs     = json_decode($row['languages'] ?? '[]', true) ?: [];
                            $aiCfg     = json_decode($row['ai_config'] ?? '{}', true) ?: [];
                            $topics    = json_decode($row['topics_config'] ?? '[]', true) ?: [];
                            $isPub     = ($row['publish_status'] === 'published');
                            $isActive  = ((int)$row['status'] === 1);
                            $isFree    = ((int)$row['is_free'] === 1);
                            $searchStr = strtolower($row['name'] . ' ' . $row['slug'] . ' ' . ($row['short_description'] ?? ''));
                            ?>
                            <article data-id="<?= $id ?>" data-search="<?= htmlspecialchars($searchStr) ?>"
                                data-publish="<?= htmlspecialchars($row['publish_status']) ?>"
                                data-status="<?= (int)$row['status'] ?>"
                                class="domain-card group rounded-2xl bg-white border border-stone-200/90 hover:border-amber-400 hover:shadow-md transition-all flex flex-col justify-between overflow-hidden shadow-xs">

                                <div>
                                    <?php if ($canSort): ?>
                                    <div class="flex items-center gap-2 p-2 border-b border-stone-200 bg-amber-50 text-xs">
                                        <span class="sort-handle cursor-grab select-none" draggable="true" title="Drag to reorder">⠿ Drag</span>
                                        <strong class="sort-number"><?= $position+1 ?></strong>
                                        <button type="button" class="sort-up ml-auto border rounded px-2 py-1" aria-label="Move up">↑</button>
                                        <button type="button" class="sort-down border rounded px-2 py-1" aria-label="Move down">↓</button>
                                    </div>
                                    <?php endif; ?>
                                    <!-- Image Box with object-contain -->
                                    <<?= $canEdit ? 'a' : 'div' ?> <?= $canEdit ? 'href="' . htmlspecialchars($editUrl, ENT_QUOTES, 'UTF-8') . '"' : '' ?>
                                        class="block relative h-36 bg-gradient-to-b from-amber-50/80 to-stone-100/70 border-b border-stone-100 p-3 flex items-center justify-center overflow-hidden">
                                        <?php if (!empty($row['main_image'])): ?>
                                            <img src="<?= htmlspecialchars($row['main_image']) ?>"
                                                alt="<?= htmlspecialchars($row['name']) ?>"
                                                class="max-h-full max-w-full w-auto h-auto object-contain rounded-lg group-hover:scale-105 transition-transform duration-300"
                                                onerror="this.style.display='none'; this.nextElementSibling.style.display='flex';">
                                            <div class="hidden w-12 h-12 rounded-xl bg-amber-100/80 text-amber-800 items-center justify-center font-temple text-xl">
                                                ॐ
                                            </div>
                                        <?php else: ?>
                                            <div class="w-12 h-12 rounded-xl bg-amber-100/80 text-amber-800 flex items-center justify-center font-temple text-xl">
                                                ॐ
                                            </div>
                                        <?php endif; ?>

                                        <!-- Top Left Status Badge -->
                                        <div class="absolute top-2.5 left-2.5 flex items-center gap-1">
                                            <span class="px-2 py-0.5 rounded-md text-[10px] font-bold uppercase tracking-wider shadow-2xs <?= $isPub ? 'bg-emerald-600 text-white' : 'bg-stone-700 text-amber-100' ?>">
                                                <?= $isPub ? 'Published' : 'Draft' ?>
                                            </span>
                                            <?php if (!$isActive): ?>
                                                <span class="px-2 py-0.5 rounded-md text-[10px] font-bold uppercase tracking-wider bg-red-600 text-white">
                                                    Off
                                                </span>
                                            <?php endif; ?>
                                        </div>


                                    </<?= $canEdit ? 'a' : 'div' ?>>

                                    <!-- Card Body -->
                                    <div class="p-4">
                                        <<?= $canEdit ? 'a' : 'div' ?> <?= $canEdit ? 'href="' . htmlspecialchars($editUrl, ENT_QUOTES, 'UTF-8') . '"' : '' ?> class="block">
                                            <h2 class="font-temple text-sm font-bold text-stone-900 group-hover:text-amber-700 transition leading-snug line-clamp-1">
                                                <?= htmlspecialchars($row['name']) ?>
                                            </h2>
                                        </<?= $canEdit ? 'a' : 'div' ?>>

                                        <p class="font-mono text-[10px] text-stone-400 mt-0.5 truncate">
                                            /<?= htmlspecialchars($row['slug']) ?>
                                        </p>

                                        <?php if (!empty($row['short_description'])): ?>
                                            <p class="font-tamil text-[11px] text-stone-600 mt-2 line-clamp-2 leading-relaxed">
                                                <?= htmlspecialchars($row['short_description']) ?>
                                            </p>
                                        <?php endif; ?>

                                        <!-- Compact Metadata -->
                                        <div class="mt-3 pt-2.5 border-t border-stone-100 space-y-2">
                                            <div class="flex items-center justify-between text-[11px] text-stone-600">
                                                <span class="inline-flex items-center gap-1 truncate max-w-[140px]">
                                                    <span class="w-1.5 h-1.5 rounded-full bg-amber-500 shrink-0"></span>
                                                    <span class="truncate font-mono text-[10px]"><?= htmlspecialchars($aiCfg['model'] ?? 'AI') ?></span>
                                                </span>
                                                <span class="px-1.5 py-0.5 rounded bg-stone-100 text-stone-700 font-semibold text-[10px] shrink-0">
                                                    <?= count($topics) ?> Topics
                                                </span>
                                            </div>

                                            <!-- Languages -->
                                            <div class="flex flex-wrap items-center gap-1">
                                                <?php foreach ($langs as $code): ?>
                                                    <span class="px-1.5 py-0.5 rounded bg-amber-50 border border-amber-200/70 text-amber-900 text-[10px] font-medium">
                                                        <?= htmlspecialchars($langLabels[$code] ?? strtoupper($code)) ?>
                                                    </span>
                                                <?php endforeach; ?>
                                            </div>
                                        </div>
                                    </div>
                                </div>

                                <!-- Compact Card Footer -->
                                <div class="px-4 py-2.5 bg-stone-50/80 border-t border-stone-200/70 flex items-center justify-between gap-2">
                                    <div>
                                        <?php if ($isFree || (float)$row['actual_price'] <= 0): ?>
                                            <span class="inline-flex items-center px-2 py-0.5 rounded bg-emerald-50 border border-emerald-200 text-emerald-700 text-[10px] font-bold">
                                                FREE
                                            </span>
                                        <?php else: ?>
                                            <div class="flex items-baseline gap-1">
                                                <span class="text-xs font-bold text-stone-900">₹<?= number_format((float)$row['actual_price'], 0) ?></span>
                                                <?php if (!empty($row['mrp']) && (float)$row['mrp'] > (float)$row['actual_price']): ?>
                                                    <span class="text-[10px] text-stone-400 line-through">₹<?= number_format((float)$row['mrp'], 0) ?></span>
                                                <?php endif; ?>
                                            </div>
                                        <?php endif; ?>
                                    </div>

                                    <div class="flex flex-wrap justify-end gap-1">
                                        <?php if ($canEdit): ?><a href="<?= htmlspecialchars($editUrl) ?>"
                                                class="inline-flex items-center gap-1 px-3 py-1.5 rounded-lg bg-amber-600 hover:bg-amber-700 text-white text-[11px] font-semibold transition">
                                                <svg class="w-3 h-3" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                                    <path stroke-linecap="round" stroke-linejoin="round" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z" />
                                                </svg>
                                                Edit
                                            </a><?php endif; ?>
                                        <?php if ($canDelete): ?>
                                            <form method="post" action="<?= htmlspecialchars(adminUrl('astro-domains'), ENT_QUOTES, 'UTF-8') ?>" onsubmit="return confirm('Move this domain to Trash?');">
                                                <input type="hidden" name="csrf" value="<?= htmlspecialchars($_SESSION['domain_delete_csrf'], ENT_QUOTES, 'UTF-8') ?>">
                                                <input type="hidden" name="action" value="delete_domain">
                                                <input type="hidden" name="domain_id" value="<?= $id ?>">
                                                <button type="submit" class="px-3 py-1.5 rounded-lg bg-red-50 text-red-700 border border-red-200 hover:bg-red-100 text-[11px] font-semibold">Move to Trash</button>
                                            </form><?php endif; ?>
                                    </div>
                                </div>

                            </article>
                        <?php endforeach; ?>
                    </section>
                    <section id="noFilterResults" hidden class="rounded-xl bg-white border border-stone-200 p-10 text-center">
                        <h3 class="text-sm font-semibold text-stone-900">No matching domains</h3>
                        <p class="text-xs text-stone-500 mt-1">Try another search or reset the filters.</p>
                    </section>
                <?php endif; ?>

            </div>
        </main>
    </div>

    <script src="javascripts/main.js"></script>
    <script>
        (() => {
            const form = document.getElementById('domainFilterForm');
            const searchInput = document.getElementById('liveSearchInput');
            const publishFilter = document.getElementById('publishFilter');
            const statusFilter = document.getElementById('statusFilter');
            const cards = document.querySelectorAll('.domain-card');
            const visibleCount = document.getElementById('visibleCount');
            const noResults = document.getElementById('noFilterResults');

            function filterDomains() {
                const term = searchInput.value.trim().toLowerCase();
                const publish = publishFilter.value;
                const status = statusFilter.value;
                let count = 0;

                cards.forEach(card => {
                    const matches = (card.dataset.search || '').toLowerCase().includes(term) &&
                        (!publish || card.dataset.publish === publish) &&
                        (!status || card.dataset.status === status);
                    card.style.display = matches ? '' : 'none';
                    if (matches) count++;
                });

                visibleCount.textContent = count;
                if (noResults) noResults.hidden = count !== 0;
            }

            if (!form || !searchInput || !publishFilter || !statusFilter || !visibleCount) return;
            form.addEventListener('submit', event => {
                event.preventDefault();
                filterDomains();
            });
            searchInput.addEventListener('input', filterDomains);
            publishFilter.addEventListener('change', filterDomains);
            statusFilter.addEventListener('change', filterDomains);
            form.addEventListener('reset', () => setTimeout(filterDomains, 0));
            filterDomains();
        })();
    </script>
    <script>
    (()=>{
      const grid=document.getElementById('domainsGrid'), form=document.getElementById('sortForm');
      if(!grid||!form)return;
      const save=document.getElementById('sortSave'), order=document.getElementById('sortOrder');
      const cards=()=>Array.from(grid.querySelectorAll('.domain-card'));
      const filtered=()=>['liveSearchInput','publishFilter','statusFilter'].some(id=>document.getElementById(id).value.trim()!=='');
      const initial=JSON.stringify(cards().map(c=>Number(c.dataset.id)));
      let dragged=null;
      function sync(){const all=cards(), blocked=filtered();order.value=JSON.stringify(all.map(c=>Number(c.dataset.id)));save.disabled=blocked||order.value===initial;
        all.forEach((c,i)=>{c.querySelector('.sort-number').textContent=i+1;c.querySelector('.sort-up').disabled=blocked||i===0;c.querySelector('.sort-down').disabled=blocked||i===all.length-1;c.querySelector('.sort-handle').draggable=!blocked;});}
      cards().forEach(c=>{
        c.querySelector('.sort-up').onclick=()=>{if(!filtered()&&c.previousElementSibling)grid.insertBefore(c,c.previousElementSibling);sync();};
        c.querySelector('.sort-down').onclick=()=>{if(!filtered()&&c.nextElementSibling)grid.insertBefore(c.nextElementSibling,c);sync();};
        c.querySelector('.sort-handle').addEventListener('dragstart',e=>{if(filtered()){e.preventDefault();return;}dragged=c;e.dataTransfer.setData('text/plain',c.dataset.id);e.dataTransfer.effectAllowed='move';});
        c.addEventListener('dragover',e=>{if(dragged&&!filtered())e.preventDefault();});
        c.addEventListener('drop',e=>{if(!dragged||filtered())return;e.preventDefault();if(dragged!==c){const all=cards();grid.insertBefore(dragged,all.indexOf(dragged)<all.indexOf(c)?c.nextElementSibling:c);}dragged=null;sync();});
        c.addEventListener('dragend',()=>{dragged=null;});
      });
      const filter=document.getElementById('domainFilterForm');['input','change','submit'].forEach(ev=>filter.addEventListener(ev,sync));filter.addEventListener('reset',()=>setTimeout(sync,0));
      form.addEventListener('submit',e=>{sync();if(save.disabled)e.preventDefault();});sync();
    })();
    </script>
</body>

</html>