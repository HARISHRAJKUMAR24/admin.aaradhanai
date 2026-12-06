(() => {
    'use strict';

    const $ = id => document.getElementById(id);
    const form = $('discountForm');
    const modal = $('discountModal');
    const alertDialog = $('alertDialog');

    const SAVE_ENDPOINT = (() => {
        const src = document.currentScript?.src;
        try {
            return src
                ? new URL('../ajax/discounts.php', src).href
                : 'ajax/discounts.php';
        } catch {
            return 'ajax/discounts.php';
        }
    })();

    if (!form) return;

    let allDiscounts = [];

    function domainNameMap() {
        const map = {};
        Array.from($('astroDomainId')?.options || []).forEach(opt => {
            if (opt.value) {
                map[String(opt.value)] = opt.text.replace(/\s*\((Free|₹[^)]+)\)\s*$/, '').trim();
            }
        });
        return map;
    }

    function getCheckedValues(selector) {
        return Array.from(document.querySelectorAll(selector))
            .filter(cb => cb.checked && !cb.disabled)
            .map(cb => Number(cb.value))
            .filter(n => n > 0);
    }

    function syncBundleChecklistStates() {
        const fromSet = new Set(
            Array.from(document.querySelectorAll('.dc-from-domain'))
                .filter(cb => cb.checked)
                .map(cb => String(cb.value))
        );

        document.querySelectorAll('#fromDomainsList .dc-check-item').forEach(row => {
            const cb = row.querySelector('.dc-from-domain');
            row.classList.toggle('is-checked', Boolean(cb?.checked));
        });

        document.querySelectorAll('#toDomainsList .dc-check-item').forEach(row => {
            const cb = row.querySelector('.dc-to-domain');
            const badge = row.querySelector('.dc-blocked-tag');
            const idStr = String(cb?.value || '');
            const isBlocked = fromSet.has(idStr);

            if (cb) {
                if (isBlocked) cb.checked = false;
                cb.disabled = isBlocked;
            }
            if (badge) {
                badge.classList.toggle('dc-hidden', !isBlocked);
            }
            row.classList.toggle('is-blocked', isBlocked);
            row.classList.toggle('is-checked', Boolean(cb?.checked && !isBlocked));
        });

        const fromCount = getCheckedValues('.dc-from-domain').length;
        const toCount = getCheckedValues('.dc-to-domain').length;
        if ($('fromCountBadge')) $('fromCountBadge').textContent = `${fromCount} selected`;
        if ($('toCountBadge')) $('toCountBadge').textContent = `${toCount} selected`;
    }

    function setCheckedValues(selector, ids) {
        const set = new Set((Array.isArray(ids) ? ids : []).map(Number));
        document.querySelectorAll(selector).forEach(cb => {
            cb.checked = set.has(Number(cb.value));
        });
        syncBundleChecklistStates();
    }

    function dialog(title, message) {
        if (!alertDialog || !$('alertTitle') || !$('alertMessage')) {
            alert(title + '\n\n' + message);
            return;
        }
        $('alertTitle').textContent = title;
        $('alertMessage').textContent = message;
        $('alertActions').innerHTML = '';

        const ok = document.createElement('button');
        ok.type = 'button';
        ok.className = 'dc-btn px-4 py-2 font-bold';
        ok.textContent = 'Done';
        ok.onclick = () => alertDialog.close();

        $('alertActions').append(ok);
        if (!alertDialog.open) alertDialog.showModal();
    }

    function confirmBox(title, message, onConfirm) {
        if (!alertDialog) {
            if (confirm(title + '\n\n' + message)) onConfirm();
            return;
        }
        $('alertTitle').textContent = title;
        $('alertMessage').textContent = message;
        $('alertActions').innerHTML = '';

        const cancel = document.createElement('button');
        cancel.type = 'button';
        cancel.className = 'dc-btn px-4 py-2';
        cancel.textContent = 'Cancel';
        cancel.onclick = () => alertDialog.close();

        const confirmBtn = document.createElement('button');
        confirmBtn.type = 'button';
        confirmBtn.className = 'bg-red-700 hover:bg-red-800 text-white rounded-lg px-4 py-2 text-xs font-bold cursor-pointer';
        confirmBtn.textContent = 'Confirm';
        confirmBtn.onclick = async () => {
            alertDialog.close();
            await onConfirm();
        };

        $('alertActions').append(cancel, confirmBtn);
        if (!alertDialog.open) alertDialog.showModal();
    }

    async function postApi(payload) {
        const body = payload instanceof FormData ? payload : new URLSearchParams(payload);
        if (!(payload instanceof FormData)) {
            body.set('csrf', form.elements.csrf.value);
        }

        const response = await fetch(SAVE_ENDPOINT, {
            method: 'POST',
            body,
            credentials: 'same-origin'
        });

        const raw = await response.text();
        let result;
        try {
            result = JSON.parse(raw);
        } catch {
            throw new Error(
                'Server returned HTTP ' + response.status +
                ' (not JSON) from ' + SAVE_ENDPOINT
            );
        }

        if (!response.ok || !result.success) {
            throw new Error(result.message || 'Unable to process request.');
        }

        return result;
    }

    function toInputDateTime(sqlDt) {
        if (!sqlDt) return '';
        return String(sqlDt).replace(' ', 'T').slice(0, 16);
    }

    function formatDate(sqlDt) {
        if (!sqlDt) return '-';
        const d = new Date(String(sqlDt).replace(' ', 'T'));
        if (Number.isNaN(d.getTime())) return sqlDt;
        return d.toLocaleString('en-IN', {
            day: '2-digit',
            month: 'short',
            year: 'numeric',
            hour: '2-digit',
            minute: '2-digit'
        });
    }

    function syncScopeField() {
        const isDomain = $('scopeType').value === 'domain';
        $('astroDomainId').disabled = !isDomain;
        $('astroDomainId').required = isDomain;
        if (!isDomain) {
            $('astroDomainId').value = '';
        }
    }

    function syncCustomerRuleFields() {
        const type = $('customerType').value;
        const isLoyalty = type === 'loyalty';
        const isBundle = type === 'domain_bundle';

        $('loyaltyBox').classList.toggle('dc-hidden', !isLoyalty);
        $('scopeBox').classList.toggle('dc-hidden', isBundle);
        $('domainBundleBox').classList.toggle('dc-hidden', !isBundle);

        if (!isLoyalty) {
            $('loyaltyMinOrders').value = '';
            $('loyaltyMaxOrders').value = '';
        }

        if (isBundle) {
            $('scopeType').value = 'all';
            $('astroDomainId').value = '';
            $('astroDomainId').disabled = true;
            $('astroDomainId').required = false;
            syncBundleChecklistStates();
        } else {
            setCheckedValues('.dc-from-domain', []);
            setCheckedValues('.dc-to-domain', []);
            syncScopeField();
        }
    }

    function syncDiscountType() {
        const isPct = $('discountType').value === 'percentage';
        $('discountValueLabel').textContent = isPct ? 'Discount Value (%) *' : 'Discount Amount (₹) *';
        $('discountValue').max = isPct ? '100' : '99999999.99';
    }

    function openAddModal() {
        form.reset();
        $('formAction').value = 'create';
        $('discountId').value = '';
        $('modalTitle').textContent = 'Add Discount Coupon';
        $('discountType').value = 'percentage';
        $('customerType').value = 'all';
        $('scopeType').value = 'all';
        $('minOrderAmount').value = '';
        $('usageLimit').value = '0';
        $('status').value = '1';

        const now = new Date();
        const nextWeek = new Date(now.getTime() + 7 * 24 * 60 * 60 * 1000);
        const pad = n => String(n).padStart(2, '0');
        const fmt = dt =>
            `${dt.getFullYear()}-${pad(dt.getMonth() + 1)}-${pad(dt.getDate())}T${pad(dt.getHours())}:${pad(dt.getMinutes())}`;

        $('validFrom').value = fmt(now);
        $('validTo').value = fmt(nextWeek);

        syncDiscountType();
        syncCustomerRuleFields();
        if (modal && !modal.open) modal.showModal();
    }

    function openEditModal(item) {
        form.reset();
        $('formAction').value = 'update';
        $('discountId').value = item.id;
        $('modalTitle').textContent = 'Edit Discount Coupon #' + item.id;
        $('couponName').value = item.coupon_name || '';
        $('couponCode').value = item.coupon_code || '';
        $('discountType').value = item.discount_type || 'percentage';
        $('discountValue').value = item.discount_value ?? '';
        $('minOrderAmount').value = item.min_order_amount ?? '';
        $('customerType').value = item.customer_type || 'all';
        $('loyaltyMinOrders').value = item.loyalty_min_orders ?? '';
        $('loyaltyMaxOrders').value = item.loyalty_max_orders ?? '';
        $('scopeType').value = item.scope_type || 'all';
        $('validFrom').value = toInputDateTime(item.valid_from);
        $('validTo').value = toInputDateTime(item.valid_to);
        $('usageLimit').value = String(item.usage_limit ?? 0);
        $('status').value = String(item.status ?? 1);

        syncDiscountType();
        syncCustomerRuleFields();

        if (item.customer_type !== 'domain_bundle' && item.scope_type === 'domain' && item.astro_domain_id) {
            $('astroDomainId').value = String(item.astro_domain_id);
        }

        if (item.customer_type === 'domain_bundle' && item.domain_offers_json) {
            try {
                const parsed = typeof item.domain_offers_json === 'string'
                    ? JSON.parse(item.domain_offers_json)
                    : item.domain_offers_json;
                setCheckedValues('.dc-from-domain', parsed?.from_domain_ids || []);
                setCheckedValues('.dc-to-domain', parsed?.to_domain_ids || []);
            } catch {
                setCheckedValues('.dc-from-domain', []);
                setCheckedValues('.dc-to-domain', []);
            }
        }

        if (modal && !modal.open) modal.showModal();
    }

    function renderStats(items) {
        const now = Date.now();
        let live = 0;
        let scheduled = 0;
        let expired = 0;

        items.forEach(item => {
            const active = Number(item.status) === 1;
            const from = new Date(String(item.valid_from).replace(' ', 'T')).getTime();
            const to = new Date(String(item.valid_to).replace(' ', 'T')).getTime();

            if (!active || now > to) {
                expired++;
            } else if (now < from) {
                scheduled++;
            } else {
                live++;
            }
        });

        $('statTotal').textContent = String(items.length);
        $('statLive').textContent = String(live);
        $('statScheduled').textContent = String(scheduled);
        $('statExpired').textContent = String(expired);
    }

    function ruleDisplay(item, dMap) {
        if (item.customer_type === 'loyalty') {
            const min = item.loyalty_min_orders;
            const max = item.loyalty_max_orders;
            let range = 'Any orders';
            if (min !== null && min !== '' && max !== null && max !== '') {
                range = `Orders ${min} to ${max}`;
            } else if (min !== null && min !== '') {
                range = `Min ${min} orders`;
            } else if (max !== null && max !== '') {
                range = `Up to ${max} orders`;
            }
            return { base: 'Loyalty Based', detail: range };
        }

        if (item.customer_type === 'domain_bundle') {
            let fromIds = [];
            let toIds = [];
            try {
                const parsed = typeof item.domain_offers_json === 'string'
                    ? JSON.parse(item.domain_offers_json)
                    : (item.domain_offers_json || {});
                fromIds = Array.isArray(parsed.from_domain_ids) ? parsed.from_domain_ids : [];
                toIds = Array.isArray(parsed.to_domain_ids) ? parsed.to_domain_ids : [];
            } catch {
                // ignore
            }
            const fromText = fromIds.map(id => dMap[String(id)] || `#${id}`).join(', ') || '-';
            const toText = toIds.map(id => dMap[String(id)] || `#${id}`).join(', ') || '-';
            return {
                base: 'Domain Bundle Offer',
                detail: `Taken: ${fromText} -> Offer: ${toText}`
            };
        }

        return { base: 'All Customers', detail: 'No customer restriction' };
    }

    function renderTable() {
        const q = $('searchInput').value.trim().toLowerCase();
        const custFilter = $('customerFilter').value;
        const scopeFilter = $('scopeFilter').value;
        const dMap = domainNameMap();

        const filtered = allDiscounts.filter(item => {
            if (custFilter && item.customer_type !== custFilter) return false;
            if (scopeFilter && item.scope_type !== scopeFilter) return false;
            if (!q) return true;
            return (item.coupon_name || '').toLowerCase().includes(q) ||
                (item.coupon_code || '').toLowerCase().includes(q);
        });

        const tbody = $('discountsTableBody');
        if (!filtered.length) {
            tbody.innerHTML = '<tr><td colspan="9" class="py-8 text-center text-stone-500">No matching discounts found.</td></tr>';
            return;
        }

        const now = Date.now();
        tbody.innerHTML = '';

        filtered.forEach(item => {
            const tr = document.createElement('tr');
            tr.className = 'hover:bg-stone-50/80';

            const discText = item.discount_type === 'percentage'
                ? `${Number(item.discount_value)}% OFF`
                : `₹${Number(item.discount_value)} OFF`;

            const rule = ruleDisplay(item, dMap);
            const domainText = item.customer_type === 'domain_bundle'
                ? 'Bundle Target Domains'
                : (item.scope_type === 'domain'
                    ? (item.domain_name || `Domain #${item.astro_domain_id}`)
                    : 'All Astro Domains');

            const limitNum = Number(item.usage_limit || 0);
            const usageText = limitNum > 0
                ? `${item.used_count || 0} / ${limitNum}`
                : `${item.used_count || 0} / ∞`;

            const isActive = Number(item.status) === 1;
            const toMs = new Date(String(item.valid_to).replace(' ', 'T')).getTime();
            const isExpired = now > toMs;

            let statusBadge;
            if (!isActive) {
                statusBadge = '<span class="px-2 py-0.5 rounded-full text-xs font-semibold bg-stone-200 text-stone-700">Inactive</span>';
            } else if (isExpired) {
                statusBadge = '<span class="px-2 py-0.5 rounded-full text-xs font-semibold bg-red-100 text-red-700">Expired</span>';
            } else {
                statusBadge = '<span class="px-2 py-0.5 rounded-full text-xs font-semibold bg-emerald-100 text-emerald-800">Active</span>';
            }

            tr.innerHTML = `
                <td class="py-3 px-3">
                    <div class="font-semibold text-stone-900"></div>
                    <div class="text-xs text-stone-500"></div>
                </td>
                <td class="py-3 px-3">
                    <span class="font-mono font-bold text-xs bg-amber-50 border border-amber-200 text-amber-900 px-2.5 py-1 rounded-md"></span>
                </td>
                <td class="py-3 px-3 font-semibold text-stone-800"></td>
                <td class="py-3 px-3">
                    <div class="font-semibold text-stone-800"></div>
                    <div class="text-xs text-stone-500"></div>
                </td>
                <td class="py-3 px-3 text-stone-700"></td>
                <td class="py-3 px-3 text-xs text-stone-600">
                    <div><strong>From:</strong> ${formatDate(item.valid_from)}</div>
                    <div><strong>To:</strong> ${formatDate(item.valid_to)}</div>
                </td>
                <td class="py-3 px-3 text-xs font-medium text-stone-700"></td>
                <td class="py-3 px-3">${statusBadge}</td>
                <td class="py-3 px-3 text-right whitespace-nowrap space-x-1"></td>
            `;

            tr.children[0].children[0].textContent = item.coupon_name;
            tr.children[0].children[1].textContent = item.min_order_amount !== null && item.min_order_amount !== '' && Number(item.min_order_amount) > 0
                ? `Min order ₹${Number(item.min_order_amount)}`
                : 'Any order amount';
            tr.children[1].firstElementChild.textContent = item.coupon_code;
            tr.children[2].textContent = discText;
            tr.children[3].children[0].textContent = rule.base;
            tr.children[3].children[1].textContent = rule.detail;
            tr.children[4].textContent = domainText;
            tr.children[6].textContent = usageText;

            const actions = tr.children[8];

            const editBtn = document.createElement('button');
            editBtn.type = 'button';
            editBtn.className = 'dc-btn';
            editBtn.textContent = 'Edit';
            editBtn.onclick = () => openEditModal(item);

            const toggleBtn = document.createElement('button');
            toggleBtn.type = 'button';
            toggleBtn.className = 'dc-btn';
            toggleBtn.textContent = isActive ? 'Disable' : 'Enable';
            toggleBtn.onclick = async () => {
                try {
                    await postApi({
                        action: 'toggle_status',
                        id: item.id,
                        status: isActive ? '0' : '1'
                    });
                    await loadDiscounts();
                } catch (err) {
                    dialog('Error', err.message);
                }
            };

            const delBtn = document.createElement('button');
            delBtn.type = 'button';
            delBtn.className = 'dc-btn text-red-700 hover:bg-red-50';
            delBtn.textContent = 'Delete';
            delBtn.onclick = () => {
                confirmBox(
                    'Delete Discount',
                    `Delete coupon "${item.coupon_code}"?`,
                    async () => {
                        try {
                            await postApi({ action: 'delete', id: item.id });
                            await loadDiscounts();
                            dialog('Deleted', 'Discount coupon deleted.');
                        } catch (err) {
                            dialog('Error', err.message);
                        }
                    }
                );
            };

            actions.append(editBtn, toggleBtn, delBtn);
            tbody.append(tr);
        });
    }

    async function loadDiscounts() {
        $('pageStatus').textContent = 'Refreshing...';
        try {
            const data = await postApi({ action: 'list' });
            allDiscounts = Array.isArray(data.discounts) ? data.discounts : [];
            renderStats(allDiscounts);
            renderTable();
            $('pageStatus').textContent = `${allDiscounts.length} total`;
        } catch (err) {
            $('pageStatus').textContent = '';
            $('discountsTableBody').innerHTML =
                `<tr><td colspan="9" class="py-8 text-center text-red-600">${err.message}</td></tr>`;
        }
    }

    $('openAddModalBtn').onclick = openAddModal;
    $('closeModalBtn')?.addEventListener('click', () => modal?.close());
    $('cancelModalBtn')?.addEventListener('click', () => modal?.close());
    $('alertCloseBtn')?.addEventListener('click', () => alertDialog?.close());

    $('customerType').onchange = syncCustomerRuleFields;
    $('scopeType').onchange = syncScopeField;
    $('discountType').onchange = syncDiscountType;

    document.querySelectorAll('.dc-from-domain, .dc-to-domain').forEach(cb => {
        cb.addEventListener('change', syncBundleChecklistStates);
    });

    $('couponCode').oninput = () => {
        $('couponCode').value = $('couponCode').value.toUpperCase().replace(/\s+/g, '');
    };

    $('genCodeBtn').onclick = () => {
        const prefix = ($('couponName').value || 'ASTRO')
            .toUpperCase()
            .replace(/[^A-Z0-9]+/g, '')
            .slice(0, 8) || 'ASTRO';
        $('couponCode').value = `${prefix}${Math.floor(100 + Math.random() * 900)}`;
    };

    $('searchInput').oninput = renderTable;
    $('customerFilter').onchange = renderTable;
    $('scopeFilter').onchange = renderTable;

    form.onsubmit = async event => {
        event.preventDefault();
        const saveBtn = $('saveDiscountBtn');
        if (saveBtn) saveBtn.disabled = true;

        try {
            const usageRaw = $('usageLimit').value.trim();
            if (!/^\d+$/.test(usageRaw)) {
                throw new Error('Total Usage Limit is required (enter 0 for unlimited or a positive number).');
            }

            const fd = new FormData(form);
            const cType = $('customerType').value;

            if (cType === 'domain_bundle') {
                const fromIds = getCheckedValues('.dc-from-domain');
                const toIds = getCheckedValues('.dc-to-domain');
                if (!fromIds.length || !toIds.length) {
                    throw new Error('Check at least one domain in both "Astro What Taken" and "This Taken Offer".');
                }
                if (fromIds.some(id => toIds.includes(id))) {
                    throw new Error('Source and offer domains cannot contain the same Astro Domain.');
                }
                fd.set('scope_type', 'all');
                fd.set('astro_domain_id', '');
                fd.set('domain_offers_json', JSON.stringify({
                    from_domain_ids: fromIds,
                    to_domain_ids: toIds
                }));
            } else {
                fd.set('domain_offers_json', '');
            }

            const result = await postApi(fd);
            modal?.close();
            await loadDiscounts();
            dialog('Success', result.message || 'Discount saved.');
        } catch (err) {
            dialog('Validation Error', err.message);
        } finally {
            if (saveBtn) saveBtn.disabled = false;
        }
    };

    $('openSidebarBtn')?.addEventListener('click', () => {
        $('sidebar')?.classList.remove('-translate-x-full');
        $('sidebarOverlay')?.classList.remove('hidden');
    });

    function closeSidebar() {
        $('sidebar')?.classList.add('-translate-x-full');
        $('sidebarOverlay')?.classList.add('hidden');
    }

    $('closeSidebarBtn')?.addEventListener('click', closeSidebar);
    $('sidebarOverlay')?.addEventListener('click', closeSidebar);
    $('adminDropdownBtn')?.addEventListener('click', () => {
        $('adminDropdownMenu')?.classList.toggle('hidden');
    });

    syncCustomerRuleFields();
    loadDiscounts();
})();