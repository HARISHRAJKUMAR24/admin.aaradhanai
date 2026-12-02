(function () {
    // Mobile Sidebar Toggle
    const sidebar = document.getElementById('sidebar');
    const overlay = document.getElementById('sidebarOverlay');
    const openBtn = document.getElementById('openSidebarBtn');
    const closeBtn = document.getElementById('closeSidebarBtn');

    function openSidebar() {
        if (!sidebar || !overlay) return;
        sidebar.classList.remove('-translate-x-full');
        overlay.classList.remove('hidden');
    }

    function closeSidebar() {
        if (!sidebar || !overlay) return;
        sidebar.classList.add('-translate-x-full');
        overlay.classList.add('hidden');
    }

    if (openBtn) openBtn.addEventListener('click', openSidebar);
    if (closeBtn) closeBtn.addEventListener('click', closeSidebar);
    if (overlay) overlay.addEventListener('click', closeSidebar);

    // Top-Right Admin Profile Dropdown Toggle
    const dropdownWrapper = document.getElementById('adminDropdownWrapper');
    const dropdownBtn = document.getElementById('adminDropdownBtn');
    const dropdownMenu = document.getElementById('adminDropdownMenu');
    const dropdownChevron = document.getElementById('adminDropdownChevron');

    function toggleDropdown(forceState) {
        if (!dropdownMenu || !dropdownBtn) return;
        const isOpen = typeof forceState === 'boolean' ?
            forceState :
            dropdownMenu.classList.contains('hidden');

        dropdownMenu.classList.toggle('hidden', !isOpen);
        dropdownBtn.setAttribute('aria-expanded', isOpen ? 'true' : 'false');
        if (dropdownChevron) {
            dropdownChevron.classList.toggle('rotate-180', isOpen);
        }
    }

    if (dropdownBtn) {
        dropdownBtn.addEventListener('click', function (e) {
            e.stopPropagation();
            toggleDropdown();
        });
    }

    // Close dropdown when clicking outside or pressing Escape
    document.addEventListener('click', function (e) {
        if (dropdownWrapper && !dropdownWrapper.contains(e.target)) {
            toggleDropdown(false);
        }
    });

    document.addEventListener('keydown', function (e) {
        if (e.key === 'Escape') {
            toggleDropdown(false);
        }
    });
})();


const ADMIN_URL = "<?= rtrim(ADMIN_URL, '/') ?>/";
