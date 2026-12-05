<?php
require_once __DIR__ . '/config/autoload.php';
requireAdminLogin();
requireSuperAdmin();

$admin = getAuthenticatedAdmin();
$csrfToken = generateCsrfToken();
$assignablePages = getAssignableAdminPages();

$stmt = $db->query("
    SELECT `id`, `name`, `email`, `mobile`, `role_label`, `allowed_pages`, `status`, `token_expires_at`, `last_login_at`, `created_at`
    FROM `staff`
    ORDER BY `id` DESC
");
$staffList = $stmt ? $stmt->fetchAll(PDO::FETCH_ASSOC) : [];

$activeCount = 0;
foreach ($staffList as $row) {
    if ((int)$row['status'] === 1) {
        $activeCount++;
    }
}
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <?php include_once './includes/header.php'; ?>
    <title><?= getPageTitle('Staff & Permissions') ?></title>
    <style>
        .mm-modal-overlay {
            opacity: 0;
            visibility: hidden;
            transition: opacity 0.18s ease, visibility 0.18s ease;
        }

        .mm-modal-overlay.show {
            opacity: 1;
            visibility: visible;
        }

        .btn-spinner {
            width: 14px;
            height: 14px;
            border: 2px solid rgba(255, 255, 255, 0.4);
            border-top-color: #fff;
            border-radius: 50%;
            animation: spin 0.7s linear infinite;
            display: inline-block;
        }

        @keyframes spin {
            to {
                transform: rotate(360deg);
            }
        }

        #staffTable {
            table-layout: fixed;
        }

        #staffTable td {
            overflow-wrap: anywhere;
            vertical-align: middle;
            white-space: normal;
        }

        #staffTable th:nth-child(1) {
            width: 25%;
        }

        #staffTable th:nth-child(2) {
            width: 20%;
        }

        #staffTable th:nth-child(3) {
            width: 18%;
        }

        #staffTable th:nth-child(4) {
            width: 18%;
        }

        #staffTable th:nth-child(5) {
            width: 19%;
        }

        #staffTable td:last-child>div {
            flex-wrap: wrap;
            justify-content: flex-end;
        }

        .view-pages-btn {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            padding: 8px 10px;
            border: 1px solid #e7d4b5;
            border-radius: 9px;
            background: #fffbeb;
            color: #92400e;
            font-size: 12px;
            font-weight: 600;
            cursor: pointer;
        }

        .view-pages-btn:hover {
            background: #fef3c7;
        }

        #pagesDialog {
            position: fixed;
            inset: 0;
            margin: auto;
            width: min(560px, calc(100% - 24px));
            max-height: 85dvh;
            border: 1px solid #e7e5e4;
            border-radius: 18px;
            background: white;
            color: #292524;
            padding: 0;
            box-shadow: 0 20px 60px #0003;
        }

        #pagesDialog::backdrop {
            background: #0008;
        }

        .permission-item {
            display: flex;
            flex-direction: column;
            gap: 3px;
            padding: 12px;
            border: 1px solid #e7e5e4;
            border-radius: 10px;
            overflow-wrap: anywhere;
            font-size: 13px;
        }

        .permission-item small {
            color: #78716c;
            font-size: 11px;
        }

        @media(max-width:1100px) {

            #staffTable,
            #staffTable tbody {
                display: block;
                width: 100%;
            }

            #staffTable thead {
                display: none;
            }

            #staffTable tbody {
                padding: 12px;
                display: grid;
                gap: 12px;
            }

            #staffTable tr {
                display: grid;
                grid-template-columns: minmax(0, 1fr) minmax(0, 1fr);
                border: 1px solid #e7e5e4;
                border-radius: 12px;
                padding: 12px;
                gap: 12px;
            }

            #staffTable td {
                display: block;
                padding: 0;
                min-width: 0;
                max-width: none;
                text-align: left;
            }

            #staffTable td:first-child,
            #staffTable td:last-child {
                grid-column: 1/-1;
            }

            #staffTable td:nth-child(2)::before,
            #staffTable td:nth-child(3)::before,
            #staffTable td:nth-child(4)::before {
                display: block;
                font-size: 11px;
                color: #78716c;
                margin-bottom: 6px;
                font-weight: 600;
            }

            #staffTable td:nth-child(2)::before {
                content: 'Role';
            }

            #staffTable td:nth-child(3)::before {
                content: 'Allowed Pages';
            }

            #staffTable td:nth-child(4)::before {
                content: 'Status & Session';
            }

            #staffTable td:last-child {
                border-top: 1px solid #e7e5e4;
                padding-top: 10px;
            }
        }

        @media(max-width:380px) {
            #staffTable tr {
                grid-template-columns: minmax(0, 1fr);
            }
        }
    </style>
</head>

<body class="h-screen overflow-hidden flex bg-[#f6f4f0] text-[#1f242d] selection:bg-amber-200 selection:text-amber-950">

    <div id="sidebarOverlay" class="fixed inset-0 bg-black/50 z-30 hidden lg:hidden"></div>

    <?php include_once './includes/sidebar.php'; ?>

    <div class="flex-1 h-screen flex flex-col min-w-0 overflow-hidden">

        <?php include_once './includes/topbar.php'; ?>

        <main class="flex-1 overflow-y-auto custom-scroll p-4 sm:p-8">
            <div class="max-w-6xl w-full mx-auto space-y-6 pb-10">

                <!-- Top Header & Add Button -->
                <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
                    <div>
                        <h1 class="font-temple text-2xl sm:text-[28px] font-bold text-stone-900">
                            Staff &amp; Page Permissions
                        </h1>
                        <p class="text-xs text-stone-500 mt-1">
                            Create staff logins and restrict access to specific admin pages only.
                        </p>
                    </div>

                    <button type="button" id="openAddStaffBtn"
                        class="inline-flex items-center justify-center gap-2 px-5 py-2.5 rounded-xl bg-amber-600 hover:bg-amber-700 text-white text-xs font-bold uppercase tracking-wider shadow-xs transition cursor-pointer">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2.4" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M12 4v16m8-8H4" />
                        </svg>
                        <span>Add New Staff</span>
                    </button>
                </div>

                <!-- Summary Bar -->
                <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
                    <div class="bg-white border border-stone-200/90 rounded-2xl p-4 flex items-center justify-between">
                        <div>
                            <p class="text-[11px] font-bold uppercase tracking-wider text-stone-400">Total Staff</p>
                            <p class="text-2xl font-extrabold text-stone-900 mt-0.5"><?= count($staffList) ?></p>
                        </div>
                        <div class="w-10 h-10 rounded-xl bg-amber-50 border border-amber-200/80 text-amber-700 flex items-center justify-center">
                            <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0z" />
                            </svg>
                        </div>
                    </div>

                    <div class="bg-white border border-stone-200/90 rounded-2xl p-4 flex items-center justify-between">
                        <div>
                            <p class="text-[11px] font-bold uppercase tracking-wider text-stone-400">Active Accounts</p>
                            <p class="text-2xl font-extrabold text-emerald-700 mt-0.5"><?= $activeCount ?></p>
                        </div>
                        <div class="w-10 h-10 rounded-xl bg-emerald-50 border border-emerald-200 text-emerald-700 flex items-center justify-center">
                            <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z" />
                            </svg>
                        </div>
                    </div>

                    <div class="bg-white border border-stone-200/90 rounded-2xl p-4 flex items-center justify-between">
                        <div>
                            <p class="text-[11px] font-bold uppercase tracking-wider text-stone-400">Folder Pages Found</p>
                            <p class="text-2xl font-extrabold text-stone-900 mt-0.5"><?= count($assignablePages) ?></p>
                        </div>
                        <div class="w-10 h-10 rounded-xl bg-stone-100 border border-stone-200 text-stone-700 flex items-center justify-center">
                            <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z" />
                            </svg>
                        </div>
                    </div>
                </div>

                <!-- Search & Staff Table Card -->
                <div class="bg-white border border-stone-200/90 rounded-2xl shadow-xs overflow-hidden">
                    <div class="p-4 sm:p-5 border-b border-stone-100 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                        <h2 class="text-sm font-bold text-stone-900">Registered Staff Accounts</h2>
                        <div class="relative w-full sm:w-72">
                            <input type="text" id="staffSearch" placeholder="Search name, email, role or page..."
                                class="w-full h-9 rounded-xl border border-stone-200 bg-[#fcfbf9] pl-9 pr-3 text-xs text-stone-900 focus:border-amber-500 focus:bg-white focus:outline-none">
                            <svg class="w-4 h-4 text-stone-400 absolute left-3 top-1/2 -translate-y-1/2" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M21 21l-4.35-4.35M17 11a6 6 0 11-12 0 6 6 0 0112 0z" />
                            </svg>
                        </div>
                    </div>

                    <?php if (empty($staffList)): ?>
                        <div class="p-12 text-center">
                            <div class="w-12 h-12 rounded-2xl bg-amber-50 border border-amber-200/80 text-amber-700 flex items-center justify-center mx-auto mb-3">
                                <svg class="w-6 h-6" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M18 9v3m0 0v3m0-3h3m-3 0h-3m-2-5a4 4 0 11-8 0 4 4 0 018 0zM3 20a6 6 0 0112 0v1H3v-1z" />
                                </svg>
                            </div>
                            <h3 class="text-sm font-bold text-stone-900">No Staff Accounts Yet</h3>
                            <p class="text-xs text-stone-500 mt-1 mb-4">Click <strong>Add New Staff</strong> to create a restricted login for your team.</p>
                        </div>
                    <?php else: ?>
                        <div class="overflow-x-auto">
                            <table class="w-full text-left border-collapse" id="staffTable">
                                <thead>
                                    <tr class="bg-[#fcfbf9] border-b border-stone-200/80 text-[11px] font-bold uppercase tracking-wider text-stone-500">
                                        <th class="py-3.5 px-4">Staff Member</th>
                                        <th class="py-3.5 px-4">Role</th>
                                        <th class="py-3.5 px-4">Allowed Pages</th>
                                        <th class="py-3.5 px-4">Status &amp; Session</th>
                                        <th class="py-3.5 px-4 text-right">Actions</th>
                                    </tr>
                                </thead>
                                <tbody class="divide-y divide-stone-100 text-xs">
                                    <?php foreach ($staffList as $s):
                                        $pages = json_decode((string)($s['allowed_pages'] ?? '[]'), true);
                                        $pages = is_array($pages) ? $pages : [];
                                        $isOnline = !empty($s['token_expires_at']) && strtotime($s['token_expires_at']) > time();
                                        $payloadJson = htmlspecialchars(json_encode([
                                            'id'            => (int)$s['id'],
                                            'name'          => $s['name'],
                                            'email'         => $s['email'],
                                            'mobile'        => $s['mobile'] ?? '',
                                            'role_label'    => $s['role_label'] ?? 'Staff',
                                            'allowed_pages' => $pages,
                                            'status'        => (int)$s['status'],
                                        ], JSON_UNESCAPED_UNICODE), ENT_QUOTES, 'UTF-8');
                                    ?>
                                        <tr class="staff-row hover:bg-stone-50/80 transition"
                                            data-search="<?= htmlspecialchars(strtolower($s['name'] . ' ' . $s['email'] . ' ' . $s['role_label'] . ' ' . implode(' ', $pages)), ENT_QUOTES, 'UTF-8') ?>">
                                            <td class="py-3.5 px-4 align-top">
                                                <p class="font-bold text-stone-900 text-sm"><?= htmlspecialchars($s['name']) ?></p>
                                                <p class="text-stone-500 mt-0.5"><?= htmlspecialchars($s['email']) ?></p>
                                                <?php if (!empty($s['mobile'])): ?>
                                                    <p class="text-[11px] text-stone-400 mt-0.5"><?= htmlspecialchars($s['mobile']) ?></p>
                                                <?php endif; ?>
                                            </td>

                                            <td class="py-3.5 px-4 align-top">
                                                <span class="inline-flex items-center px-2.5 py-1 rounded-lg bg-amber-50 border border-amber-200/80 text-amber-900 font-semibold text-[11px]">
                                                    <?= htmlspecialchars($s['role_label'] ?: 'Staff') ?>
                                                </span>
                                            </td>

                                            <td class="py-3.5 px-4 align-top max-w-md">
                                                <?php if (empty($pages)): ?>
                                                    <span class="text-red-600 font-semibold">No pages assigned</span>
                                                <?php else: ?>
                                                    <button type="button" class="view-pages-btn" data-staff="<?= $payloadJson ?>">
                                                        <?= count($pages) ?> pages · View Pages <span aria-hidden="true">↗</span>
                                                    </button>
                                                    <template class="assigned-pages">
                                                        <?php foreach ($pages as $slug): ?>
                                                            <div class="permission-item">
                                                                <strong><?= htmlspecialchars($assignablePages[$slug] ?? $slug, ENT_QUOTES, 'UTF-8') ?></strong>
                                                                <small><?= htmlspecialchars($slug, ENT_QUOTES, 'UTF-8') ?></small>
                                                            </div>
                                                        <?php endforeach; ?>
                                                    </template>
                                                <?php endif; ?>
                                            </td>

                                            <td class="py-3.5 px-4 align-top whitespace-nowrap">
                                                <?php if ((int)$s['status'] === 1): ?>
                                                    <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full bg-emerald-50 border border-emerald-200 text-emerald-700 font-bold text-[11px]">
                                                        <span class="w-1.5 h-1.5 rounded-full bg-emerald-600"></span> Active
                                                    </span>
                                                <?php else: ?>
                                                    <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full bg-red-50 border border-red-200 text-red-700 font-bold text-[11px]">
                                                        <span class="w-1.5 h-1.5 rounded-full bg-red-600"></span> Disabled
                                                    </span>
                                                <?php endif; ?>

                                                <p class="text-[11px] text-stone-400 mt-1.5">
                                                    <?= $isOnline ? '<span class="text-emerald-600 font-semibold">Session Active</span>' : (!empty($s['last_login_at']) ? 'Last: ' . date('d M Y, h:i A', strtotime($s['last_login_at'])) : 'Never logged in') ?>
                                                </p>
                                            </td>

                                            <td class="py-3.5 px-4 align-top text-right whitespace-nowrap">
                                                <div class="inline-flex items-center gap-1.5">
                                                    <button type="button"
                                                        class="edit-staff-btn px-3 py-1.5 rounded-lg bg-amber-50 border border-amber-200 text-amber-900 font-bold text-[11px] hover:bg-amber-100 transition cursor-pointer"
                                                        data-staff="<?= $payloadJson ?>">
                                                        Edit
                                                    </button>

                                                    <?php if ($isOnline): ?>
                                                        <button type="button"
                                                            class="kick-staff-btn px-2.5 py-1.5 rounded-lg bg-stone-100 border border-stone-200 text-stone-700 font-semibold text-[11px] hover:bg-stone-200 transition cursor-pointer"
                                                            data-id="<?= (int)$s['id'] ?>"
                                                            data-name="<?= htmlspecialchars($s['name']) ?>"
                                                            title="Invalidate active cookie immediately">
                                                            Force Logout
                                                        </button>
                                                    <?php endif; ?>

                                                    <button type="button"
                                                        class="delete-staff-btn px-2.5 py-1.5 rounded-lg bg-red-50 border border-red-200 text-red-700 font-bold text-[11px] hover:bg-red-100 transition cursor-pointer"
                                                        data-id="<?= (int)$s['id'] ?>"
                                                        data-name="<?= htmlspecialchars($s['name']) ?>">
                                                        Delete
                                                    </button>
                                                </div>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    <?php endif; ?>
                </div>

            </div>
        </main>
    </div>

    <!-- =====================================================================
         ADD / EDIT STAFF MODAL
    ====================================================================== -->
    <div id="staffModalOverlay" class="mm-modal-overlay fixed inset-0 bg-black/50 z-50 flex items-center justify-center p-4" aria-hidden="true">
        <div class="bg-white rounded-2xl max-w-2xl w-full max-h-[92vh] flex flex-col shadow-2xl overflow-hidden">

            <div class="px-6 py-4 border-b border-stone-100 flex items-center justify-between shrink-0 bg-[#fcfbf9]">
                <div>
                    <h3 id="staffModalTitle" class="text-base font-bold text-stone-900">Add New Staff Account</h3>
                    <p class="text-[11px] text-stone-500 mt-0.5">Select the exact admin pages this staff member is allowed to open.</p>
                </div>
                <button type="button" id="closeStaffModalBtn" class="p-1.5 rounded-lg text-stone-400 hover:text-stone-700 hover:bg-stone-100 cursor-pointer">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12" />
                    </svg>
                </button>
            </div>

            <form
                id="staffForm"
                action="<?= escapeHtml(adminUrl('ajax/staff.php')) ?>"
                method="POST"
                novalidate
                class="flex-1 overflow-y-auto custom-scroll p-6 space-y-5">
                <input type="hidden" name="csrf_token" id="csrf_token" value="<?= htmlspecialchars($csrfToken) ?>">
                <input type="hidden" name="action" id="formAction" value="save">
                <input type="hidden" name="staff_id" id="staff_id" value="0">

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div>
                        <label for="staff_name" class="block text-xs font-bold text-stone-700 mb-1.5">
                            Full Name <span class="text-red-600">*</span>
                        </label>
                        <input type="text" name="name" id="staff_name" required maxlength="120"
                            placeholder="Eg: Karthik Subramanian"
                            class="w-full h-10 rounded-xl border border-stone-200 bg-[#fcfbf9] px-3.5 text-sm text-stone-900 focus:border-amber-500 focus:bg-white focus:outline-none">
                    </div>

                    <div>
                        <label for="staff_role" class="block text-xs font-bold text-stone-700 mb-1.5">
                            Role / Designation <span class="text-red-600">*</span>
                        </label>
                        <input type="text" name="role_label" id="staff_role" required maxlength="80"
                            placeholder="Eg: Astrologer / Booking Desk"
                            class="w-full h-10 rounded-xl border border-stone-200 bg-[#fcfbf9] px-3.5 text-sm text-stone-900 focus:border-amber-500 focus:bg-white focus:outline-none">
                    </div>
                    <div>
                        <label for="staff_email" class="block text-xs font-bold text-stone-700 mb-1.5">
                            Login Email <span class="text-red-600">*</span>
                        </label>
                        <input type="email" name="email" id="staff_email" required maxlength="190" autocomplete="off"
                            placeholder="staff@aaradhanai.in"
                            class="w-full h-10 rounded-xl border border-stone-200 bg-[#fcfbf9] px-3.5 text-sm text-stone-900 focus:border-amber-500 focus:bg-white focus:outline-none">
                    </div>

                    <div>
                        <label for="staff_mobile" class="block text-xs font-bold text-stone-700 mb-1.5">
                            Mobile Number <span class="text-stone-400 font-normal">(optional)</span>
                        </label>
                        <input type="tel" name="mobile" id="staff_mobile" maxlength="30"
                            placeholder="+91 98765 43210"
                            class="w-full h-10 rounded-xl border border-stone-200 bg-[#fcfbf9] px-3.5 text-sm text-stone-900 focus:border-amber-500 focus:bg-white focus:outline-none">
                    </div>

                    <div class="sm:col-span-2">
                        <label for="staff_password" class="block text-xs font-bold text-stone-700 mb-1.5">
                            Password <span id="pwdReqStar" class="text-red-600">*</span>
                            <span id="pwdEditHint" class="hidden text-stone-400 font-normal">(leave blank to keep current password)</span>
                        </label>
                        <div class="relative">
                            <input type="password" name="password" id="staff_password" minlength="8" maxlength="128" autocomplete="new-password"
                                placeholder="Strong password (e.g. Aaradhanai@2026)"
                                class="w-full h-10 rounded-xl border border-stone-200 bg-[#fcfbf9] pl-3.5 pr-12 text-sm text-stone-900 focus:border-amber-500 focus:bg-white focus:outline-none">
                            <button type="button" id="toggleStaffPwd" class="absolute right-3 top-1/2 -translate-y-1/2 text-stone-400 hover:text-stone-700 text-xs font-bold cursor-pointer">
                                Show
                            </button>
                        </div>

                        <!-- Live Password Strength Bar & Checklist -->
                        <div id="pwdStrengthBox" class="mt-2.5 p-3 rounded-xl border border-stone-200 bg-[#fcfbf9] space-y-2 hidden">
                            <div class="flex items-center justify-between text-[11px] font-bold">
                                <span class="text-stone-500">Password Strength</span>
                                <span id="pwdStrengthLabel" class="text-red-600">Weak</span>
                            </div>
                            <div class="w-full h-1.5 bg-stone-200 rounded-full overflow-hidden">
                                <div id="pwdStrengthBar" class="h-full w-0 bg-red-500 transition-all duration-200"></div>
                            </div>
                            <ul class="grid grid-cols-1 sm:grid-cols-2 gap-1 text-[11px] pt-1">
                                <li id="rule-len" class="text-stone-400 flex items-center gap-1.5"><span>○</span> Minimum 8 characters</li>
                                <li id="rule-upper" class="text-stone-400 flex items-center gap-1.5"><span>○</span> 1 Uppercase letter (A–Z)</li>
                                <li id="rule-lower" class="text-stone-400 flex items-center gap-1.5"><span>○</span> 1 Lowercase letter (a–z)</li>
                                <li id="rule-num" class="text-stone-400 flex items-center gap-1.5"><span>○</span> 1 Number (0–9)</li>
                                <li id="rule-sym" class="text-stone-400 flex items-center gap-1.5 sm:col-span-2"><span>○</span> 1 Special symbol (!@#$%^&amp;*)</li>
                            </ul>
                        </div>
                    </div>
                </div>

                <!-- PAGE ACCESS PERMISSIONS (FROM ADMIN FOLDER) -->
                <div class="rounded-2xl border border-stone-200 bg-[#fcfbf9] p-4">
                    <div class="flex flex-wrap items-center justify-between gap-2 pb-3 mb-3 border-b border-stone-200/80">
                        <div>
                            <h4 class="text-xs font-bold uppercase tracking-wider text-stone-800">
                                Allowed Pages Access <span class="text-red-600">*</span>
                            </h4>
                            <p class="text-[11px] text-stone-500 mt-0.5">
                                Only checked files in <code class="text-amber-800">admin.aaradhanai.in/</code> will open for this staff account.
                            </p>
                        </div>
                        <div class="flex items-center gap-2">
                            <button type="button" id="selectAllPagesBtn" class="px-2.5 py-1 rounded-lg bg-amber-50 border border-amber-200 text-amber-900 text-[11px] font-bold hover:bg-amber-100 cursor-pointer">
                                Select All
                            </button>
                            <button type="button" id="clearAllPagesBtn" class="px-2.5 py-1 rounded-lg bg-white border border-stone-200 text-stone-600 text-[11px] font-bold hover:bg-stone-100 cursor-pointer">
                                Clear
                            </button>
                        </div>
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-2.5 max-h-56 overflow-y-auto custom-scroll pr-1">
                        <?php foreach ($assignablePages as $slug => $label): ?>
                            <label class="flex items-start gap-2.5 p-2.5 rounded-xl border border-stone-200 bg-white hover:border-amber-400 cursor-pointer transition">
                                <input type="checkbox" name="allowed_pages[]" value="<?= htmlspecialchars($slug) ?>"
                                    class="page-perm-cb mt-0.5 w-4 h-4 rounded border-stone-300 text-amber-600 focus:ring-amber-500">
                                <span class="min-w-0">
                                    <span class="block text-xs font-bold text-stone-900 truncate"><?= htmlspecialchars($label) ?></span>
                                    <span class="block text-[11px] text-stone-400 font-mono"><?= htmlspecialchars($slug . '.php') ?></span>
                                </span>
                            </label>
                        <?php endforeach; ?>
                    </div>
                </div>

                <!-- ACCOUNT STATUS -->
                <div class="flex items-center justify-between p-3.5 rounded-xl border border-stone-200 bg-[#fcfbf9]">
                    <div>
                        <p class="text-xs font-bold text-stone-900">Account Active Status</p>
                        <p class="text-[11px] text-stone-500">Disabling immediately revokes active login cookies.</p>
                    </div>
                    <label class="relative inline-flex items-center cursor-pointer">
                        <input type="checkbox" id="staff_status" name="status" value="1" checked class="sr-only peer">
                        <div class="w-11 h-6 bg-stone-300 rounded-full peer peer-checked:after:translate-x-full peer-checked:after:border-white after:content-[''] after:absolute after:top-[2px] after:left-[2px] after:bg-white after:border-stone-300 after:border after:rounded-full after:h-5 after:w-5 after:transition-all peer-checked:bg-emerald-600"></div>
                    </label>
                </div>

                <div class="pt-2 flex items-center justify-end gap-2.5 border-t border-stone-100">
                    <button type="button" id="cancelStaffModalBtn" class="px-4 py-2.5 rounded-xl border border-stone-200 text-xs font-bold text-stone-700 hover:bg-stone-50 cursor-pointer">
                        Cancel
                    </button>
                    <button type="submit" id="saveStaffBtn" class="inline-flex items-center gap-2 px-5 py-2.5 rounded-xl bg-amber-600 hover:bg-amber-700 text-white text-xs font-bold uppercase tracking-wider cursor-pointer disabled:opacity-60">
                        <span id="saveStaffBtnText">Save Staff Account</span>
                    </button>
                </div>
            </form>
        </div>
    </div>

    <!-- CONFIRM ACTION MODAL (DELETE / FORCE LOGOUT) -->
    <div id="confirmModalOverlay" class="mm-modal-overlay fixed inset-0 bg-black/50 z-50 flex items-center justify-center p-4" aria-hidden="true">
        <div class="bg-white rounded-2xl max-w-sm w-full p-6 text-center shadow-xl">
            <h3 id="confirmModalTitle" class="text-base font-bold text-stone-900">Confirm Action</h3>
            <p id="confirmModalText" class="text-xs text-stone-500 mt-1.5 mb-5"></p>
            <div class="flex gap-2.5">
                <button type="button" id="confirmModalCancel" class="flex-1 py-2.5 rounded-xl border border-stone-200 text-xs font-bold text-stone-700 hover:bg-stone-50 cursor-pointer">Cancel</button>
                <button type="button" id="confirmModalYes" class="flex-1 py-2.5 rounded-xl bg-red-600 hover:bg-red-700 text-white text-xs font-bold cursor-pointer">Confirm</button>
            </div>
        </div>
    </div>

    <!-- FEEDBACK MODAL -->
    <div id="msgModalOverlay" class="mm-modal-overlay fixed inset-0 bg-black/50 z-50 flex items-center justify-center p-4" aria-hidden="true">
        <div class="bg-white rounded-2xl max-w-sm w-full p-6 text-center shadow-xl">
            <h3 id="msgModalTitle" class="text-base font-bold text-stone-900">Notice</h3>
            <p id="msgModalText" class="text-xs text-stone-500 mt-1.5 mb-5"></p>
            <button type="button" id="msgModalOk" class="w-full py-2.5 rounded-xl bg-amber-600 hover:bg-amber-700 text-white text-xs font-bold cursor-pointer">OK</button>
        </div>
    </div>

    <dialog id="pagesDialog" aria-labelledby="pagesTitle">
        <div class="flex flex-col max-h-[85dvh]">
            <header class="flex items-center justify-between gap-3 p-4 border-b border-stone-200">
                <div class="min-w-0">
                    <h2 id="pagesTitle" class="font-bold">Allowed Pages</h2>
                    <p id="pagesSubtitle" class="text-xs text-stone-500 break-words"></p>
                </div>
                <button type="button" id="closePagesDialog" aria-label="Close" class="p-2 rounded-lg bg-stone-100">✕</button>
            </header>
            <div id="pagesList" class="grid grid-cols-1 sm:grid-cols-2 gap-2 p-4 overflow-y-auto min-h-0"></div>
            <footer class="p-4 border-t border-stone-200"><button type="button" id="donePagesDialog" class="w-full rounded-xl bg-amber-600 text-white py-2.5 font-semibold text-sm">Close</button></footer>
        </div>
    </dialog>
    <script src="<?= ADMIN_URL ?>/javascripts/staff.js"></script>
</body>

</html>