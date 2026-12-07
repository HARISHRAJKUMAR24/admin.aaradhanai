<?php
require_once __DIR__ . '/config/autoload.php';
requireAdminLogin();

if (!isSuperAdmin() && !canAccessPage('discounts')) {
    http_response_code(403);
    exit('Access Denied.');
}

$admin = getAuthenticatedUser();

if (session_status() !== PHP_SESSION_ACTIVE) {
    session_start();
}
$_SESSION['discount_csrf'] ??= bin2hex(random_bytes(32));

$domainsStmt =$db->query("
    SELECT `id`, `name`, `slug`, `actual_price`, `is_free`
    FROM `astro_domains`
    ORDER BY `name` ASC
");
$astroDomains =$domainsStmt->fetchAll(PDO::FETCH_ASSOC);
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <?php include __DIR__ . '/includes/header.php'; ?>
    <title><?= getPageTitle('Discounts & Coupons') ?></title>
    <style>
        html,
        body {
            overflow: hidden;
            overscroll-behavior: none;
        }

        .dc-input {
            width: 100%;
            border: 1px solid #d6d3d1;
            border-radius: 10px;
            padding: 10px 12px;
            background: #fcfbf9;
            font-size: 14px;
            color: #292524;
        }

        .dc-input:focus {
            outline: 2px solid #f59e0b;
            outline-offset: 1px;
        }

        .dc-input:disabled {
            background: #f5f5f4;
            color: #a8a29e;
            cursor: not-allowed;
        }

        .dc-label {
            display: block;
            font-size: 12px;
            font-weight: 700;
            margin-bottom: 6px;
            color: #44403c;
        }

        .dc-btn {
            border: 1px solid #e7e5e4;
            border-radius: 8px;
            padding: 8px 12px;
            font-size: 12px;
            font-weight: 600;
            background: #ffffff;
            color: #292524;
            cursor: pointer;
        }

        .dc-btn:hover {
            background: #fffbeb;
        }

        .dc-card {
            background: #ffffff;
            border: 1px solid #e7e5e4;
            border-radius: 16px;
            padding: 20px;
        }

        .dc-checklist {
            max-height: 185px;
            overflow-y: auto;
            border: 1px solid #e5dfd7;
            border-radius: 12px;
            background: #ffffff;
            padding: 6px;
            display: flex;
            flex-direction: column;
            gap: 2px;
        }

        .dc-check-item {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 8px;
            padding: 7px 9px;
            font-size: 13px;
            color: #292524;
            cursor: pointer;
            border-radius: 8px;
            transition: background-color 0.15s ease;
        }

        .dc-check-item:hover {
            background: #fffbeb;
        }

        .dc-check-item.is-checked {
            background: #fef3c7;
            font-weight: 600;
        }

        .dc-check-item.is-blocked {
            opacity: 0.48;
            background: #f5f5f4;
            cursor: not-allowed;
        }

        .dc-check-left {
            display: flex;
            align-items: center;
            gap: 9px;
            min-width: 0;
        }

        .dc-check-item input[type="checkbox"] {
            width: 15px;
            height: 15px;
            accent-color: #b45309;
            cursor: pointer;
            flex-shrink: 0;
        }

        .dc-check-item.is-blocked input[type="checkbox"] {
            cursor: not-allowed;
        }

        .dc-blocked-tag {
            font-size: 10px;
            font-weight: 700;
            color: #92400e;
            background: #fde68a;
            padding: 2px 6px;
            border-radius: 999px;
            white-space: nowrap;
            flex-shrink: 0;
        }

        .dc-hidden {
            display: none !important;
        }

        dialog.dc-modal::backdrop {
            background: rgba(0, 0, 0, 0.55);
        }
    </style>
</head>

<body class="h-screen overflow-hidden flex bg-[#f6f4f0] text-[#1f242d]">
    <div id="sidebarOverlay" class="fixed inset-0 bg-black/50 z-30 hidden lg:hidden"></div>
    <?php include __DIR__ . '/includes/sidebar.php'; ?>

    <div class="flex-1 h-screen flex flex-col min-w-0 overflow-hidden">
        <?php include __DIR__ . '/includes/topbar.php'; ?>

        <main class="flex-1 overflow-y-auto p-4 sm:p-7">
            <div class="max-w-[1500px] mx-auto space-y-5 pb-10">
                <div class="flex flex-wrap items-center justify-between gap-3">
                    <div>
                        <h1 class="text-2xl font-bold text-stone-900">Discounts & Coupons</h1>
                        <p class="text-sm text-stone-500 mt-0.5">Create and manage offers for all customers, loyalty tiers, or Astro Domain bundle offers.</p>
                    </div>
                    <button type="button" id="openAddModalBtn" class="bg-amber-700 hover:bg-amber-800 text-white rounded-xl px-5 py-2.5 text-sm font-bold cursor-pointer">
                        + Add Discount
                    </button>
                </div>

                <!-- Summary Stats -->
                <div class="grid grid-cols-2 lg:grid-cols-4 gap-4">
                    <div class="dc-card">
                        <div class="text-xs font-semibold text-stone-500">Total Coupons</div>
                        <div id="statTotal" class="text-2xl font-bold text-stone-900 mt-1">0</div>
                    </div>
                    <div class="dc-card">
                        <div class="text-xs font-semibold text-stone-500">Active & Live Now</div>
                        <div id="statLive" class="text-2xl font-bold text-emerald-700 mt-1">0</div>
                    </div>
                    <div class="dc-card">
                        <div class="text-xs font-semibold text-stone-500">Scheduled</div>
                        <div id="statScheduled" class="text-2xl font-bold text-amber-700 mt-1">0</div>
                    </div>
                    <div class="dc-card">
                        <div class="text-xs font-semibold text-stone-500">Expired / Inactive</div>
                        <div id="statExpired" class="text-2xl font-bold text-stone-600 mt-1">0</div>
                    </div>
                </div>

                <!-- List & Filters -->
                <div class="dc-card space-y-4">
                    <div class="flex flex-wrap items-center gap-3">
                        <input type="search" id="searchInput" class="dc-input max-w-xs" placeholder="Search coupon name or code...">
                        <select id="customerFilter" class="dc-input max-w-[230px]">
                            <option value="">All Customer Rules</option>
                            <option value="all">All Customers</option>
                            <option value="loyalty">Loyalty Based</option>
                            <option value="domain_bundle">Astro What Taken -> This Taken</option>
                        </select>
                        <select id="scopeFilter" class="dc-input max-w-[200px]">
                            <option value="">All Domain Scopes</option>
                            <option value="all">All Astro Domains</option>
                            <option value="domain">Specific Astro Domain</option>
                        </select>
                        <span id="pageStatus" role="status" class="text-xs text-stone-500 ml-auto"></span>
                    </div>

                    <div class="overflow-x-auto">
                        <table class="w-full text-left border-collapse text-sm">
                            <thead>
                                <tr class="border-b border-stone-200 text-xs uppercase text-stone-500 bg-stone-50">
                                    <th class="py-3 px-3">Coupon Name</th>
                                    <th class="py-3 px-3">Code</th>
                                    <th class="py-3 px-3">Discount</th>
                                    <th class="py-3 px-3">Customer / Offer Rule</th>
                                    <th class="py-3 px-3">Astro Domain</th>
                                    <th class="py-3 px-3">Offer Period</th>
                                    <th class="py-3 px-3">Usage</th>
                                    <th class="py-3 px-3">Status</th>
                                    <th class="py-3 px-3 text-right">Actions</th>
                                </tr>
                            </thead>
                            <tbody id="discountsTableBody" class="divide-y divide-stone-100">
                                <tr>
                                    <td colspan="9" class="py-8 text-center text-stone-500">Loading discounts...</td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </main>
    </div>

    <!-- Add / Edit Popup Modal -->
    <dialog id="discountModal" class="dc-modal rounded-2xl p-0 w-[95%] max-w-2xl shadow-2xl border border-stone-200 overflow-hidden m-auto">
        <form id="discountForm" class="bg-white" novalidate>
            <input type="hidden" name="csrf" value="<?= htmlspecialchars($_SESSION['discount_csrf'], ENT_QUOTES, 'UTF-8') ?>">
            <input type="hidden" name="action" id="formAction" value="create">
            <input type="hidden" name="id" id="discountId" value="">

            <div class="flex items-center justify-between px-6 py-4 border-b border-stone-200 bg-stone-50">
                <h2 id="modalTitle" class="text-lg font-bold text-stone-900">Add Discount Coupon</h2>
                <button type="button" id="closeModalBtn" class="dc-btn" aria-label="Close popup">✕</button>
            </div>

            <div class="p-6 max-h-[75vh] overflow-y-auto space-y-4">
                <div class="grid sm:grid-cols-2 gap-4">
                    <label>
                        <span class="dc-label">Coupon Name *</span>
                        <input type="text" name="coupon_name" id="couponName" class="dc-input" maxlength="150" required placeholder="e.g. Domain Combo Offer">
                    </label>
                    <label>
                        <span class="dc-label">Coupon Code *</span>
                        <div class="flex gap-2">
                            <input type="text" name="coupon_code" id="couponCode" class="dc-input uppercase font-mono font-bold" maxlength="50" required placeholder="e.g. COMBO20">
                            <button type="button" id="genCodeBtn" class="dc-btn whitespace-nowrap">Auto Code</button>
                        </div>
                    </label>
                </div>

                <div class="grid sm:grid-cols-2 gap-4">
                    <label>
                        <span class="dc-label">Discount Type *</span>
                        <select name="discount_type" id="discountType" class="dc-input">
                            <option value="percentage">Percentage (%)</option>
                            <option value="fixed">Fixed Amount (₹)</option>
                        </select>
                    </label>
                    <label>
                        <span class="dc-label" id="discountValueLabel">Discount Value (%) *</span>
                        <input type="number" name="discount_value" id="discountValue" class="dc-input" step="0.01" min="0.01" max="100" required placeholder="e.g. 20">
                    </label>
                </div>

                <div class="grid sm:grid-cols-2 gap-4">
                    <label>
                        <span class="dc-label">Customer / Offer Rule *</span>
                        <select name="customer_type" id="customerType" class="dc-input">
                            <option value="all">All Customers</option>
                            <option value="loyalty">Loyalty Based</option>
                            <option value="domain_bundle">Astro What Taken -> This Taken Offer</option>
                        </select>
                    </label>
                    <label>
                        <span class="dc-label">Min Order Amount (₹) <span class="font-normal text-stone-400">(Optional)</span></span>
                        <input type="number" name="min_order_amount" id="minOrderAmount" class="dc-input" step="0.01" min="0" max="99999999.99" placeholder="Optional">
                    </label>
                </div>

                <!-- Loyalty Based Orders Range (Shown ONLY when customer_type === 'loyalty') -->
                <div id="loyaltyBox" class="dc-hidden grid sm:grid-cols-2 gap-4 rounded-xl border border-stone-200 bg-stone-50 p-4">
                    <label>
                        <span class="dc-label">Loyalty Min Orders</span>
                        <input type="number" name="loyalty_min_orders" id="loyaltyMinOrders" class="dc-input" min="0" step="1" placeholder="e.g. 1 or 2">
                    </label>
                    <label>
                        <span class="dc-label">Loyalty Max Orders</span>
                        <input type="number" name="loyalty_max_orders" id="loyaltyMaxOrders" class="dc-input" min="1" step="1" placeholder="e.g. 3 (Optional)">
                    </label>
                </div>

                <!-- Astro Domain Scope (Shown for 'all' and 'loyalty'; hidden for 'domain_bundle') -->
                <div id="scopeBox" class="grid sm:grid-cols-2 gap-4">
                    <label>
                        <span class="dc-label">Astro Domain Scope *</span>
                        <select name="scope_type" id="scopeType" class="dc-input">
                            <option value="all">All Astro Domains</option>
                            <option value="domain">Particular Astro Domain</option>
                        </select>
                    </label>
                    <label>
                        <span class="dc-label">Select Astro Domain *</span>
                        <select name="astro_domain_id" id="astroDomainId" class="dc-input" disabled>
                            <option value="">-- Choose Astro Domain --</option>
                            <?php foreach ($astroDomains as$dom): ?>
                                <option value="<?= (int)$dom['id'] ?>">
                                    <?= htmlspecialchars($dom['name'], ENT_QUOTES, 'UTF-8') ?>
                                    <?= (int)$dom['is_free'] === 1 ? ' (Free)' : ' (₹' . htmlspecialchars($dom['actual_price'], ENT_QUOTES, 'UTF-8') . ')' ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </label>
                </div>

                <!-- Two-Sided Checklist Domain Offer (Shown ONLY when customer_type === 'domain_bundle') -->
                <div id="domainBundleBox" class="dc-hidden grid sm:grid-cols-2 gap-4 rounded-xl border border-amber-200 bg-amber-50/40 p-4">
                    <div>
                        <div class="flex items-center justify-between gap-2 mb-1.5">
                            <span class="dc-label mb-0">Astro What Taken (Source) *</span>
                            <span id="fromCountBadge" class="text-[11px] font-semibold text-amber-800 bg-amber-100 px-2 py-0.5 rounded-full">0 selected</span>
                        </div>
                        <div id="fromDomainsList" class="dc-checklist">
                            <?php foreach ($astroDomains as$dom): ?>
                                <label class="dc-check-item" data-domain-id="<?= (int)$dom['id'] ?>">
                                    <span class="dc-check-left">
                                        <input type="checkbox" class="dc-from-domain" value="<?= (int)$dom['id'] ?>">
                                        <span><?= htmlspecialchars($dom['name'], ENT_QUOTES, 'UTF-8') ?></span>
                                    </span>
                                </label>
                            <?php endforeach; ?>
                        </div>
                        <p class="text-[11px] text-stone-500 mt-1">Domains customer already took.</p>
                    </div>
                    <div>
                        <div class="flex items-center justify-between gap-2 mb-1.5">
                            <span class="dc-label mb-0">This Taken Offer (Target) *</span>
                            <span id="toCountBadge" class="text-[11px] font-semibold text-emerald-800 bg-emerald-100 px-2 py-0.5 rounded-full">0 selected</span>
                        </div>
                        <div id="toDomainsList" class="dc-checklist">
                            <?php foreach ($astroDomains as$dom): ?>
                                <label class="dc-check-item" data-domain-id="<?= (int)$dom['id'] ?>">
                                    <span class="dc-check-left">
                                        <input type="checkbox" class="dc-to-domain" value="<?= (int)$dom['id'] ?>">
                                        <span><?= htmlspecialchars($dom['name'], ENT_QUOTES, 'UTF-8') ?></span>
                                    </span>
                                    <span class="dc-blocked-tag dc-hidden">Already taken</span>
                                </label>
                            <?php endforeach; ?>
                        </div>
                        <p class="text-[11px] text-stone-500 mt-1">Same domain cannot be picked on both sides.</p>
                    </div>
                </div>

                <div class="grid sm:grid-cols-2 gap-4">
                    <label>
                        <span class="dc-label">Offer From *</span>
                        <input type="datetime-local" name="valid_from" id="validFrom" class="dc-input" required>
                    </label>
                    <label>
                        <span class="dc-label">Offer To *</span>
                        <input type="datetime-local" name="valid_to" id="validTo" class="dc-input" required>
                    </label>
                </div>

                <div class="grid sm:grid-cols-2 gap-4">
                    <label>
                        <span class="dc-label">Total Usage Limit * <span class="font-normal text-stone-400">(0 = Unlimited)</span></span>
                        <input type="number" name="usage_limit" id="usageLimit" class="dc-input" min="0" step="1" value="0" required placeholder="0 = Unlimited">
                    </label>
                    <label>
                        <span class="dc-label">Status</span>
                        <select name="status" id="status" class="dc-input">
                            <option value="1">Active</option>
                            <option value="0">Inactive</option>
                        </select>
                    </label>
                </div>
            </div>

            <div class="flex items-center justify-end gap-3 px-6 py-4 border-t border-stone-200 bg-stone-50">
                <button type="button" id="cancelModalBtn" class="dc-btn px-4 py-2.5">Cancel</button>
                <button type="submit" id="saveDiscountBtn" class="bg-amber-700 hover:bg-amber-800 text-white rounded-xl px-5 py-2.5 text-sm font-bold cursor-pointer disabled:opacity-50">
                    Save Discount
                </button>
            </div>
        </form>
    </dialog>

    <!-- Alert / Confirm Dialog -->
    <dialog id="alertDialog" class="dc-modal rounded-2xl p-6 w-[90%] max-w-sm shadow-xl border border-stone-200 m-auto">
        <h3 id="alertTitle" class="font-bold text-lg text-stone-900"></h3>
        <p id="alertMessage" class="text-sm text-stone-600 mt-2 whitespace-pre-wrap"></p>
        <div id="alertActions" class="flex justify-end gap-2 mt-5">
            <button type="button" id="alertCloseBtn" class="dc-btn px-4 py-2">Done</button>
        </div>
    </dialog>

    <script src="<?= ADMIN_URL ?>/javascripts/discounts.js"></script>
</body>

</html>