(() => {
    'use strict';
    const toggle = document.getElementById('cms-navigation-toggle');
    const sidebar = document.getElementById('cms-sidebar');
    if (!toggle || !sidebar) return;
    const desktop = window.matchMedia('(min-width: 992px)');
    // Keep the W accessible while the mobile menu is open.
    const drawer = bootstrap.Offcanvas.getOrCreateInstance(sidebar, {backdrop: false, scroll: true});
    const update = () => {
        const expanded = desktop.matches
            ? !document.body.classList.contains('cms-sidebar-collapsed')
            : sidebar.classList.contains('show');
        toggle.setAttribute('aria-expanded', String(expanded));
        toggle.setAttribute('aria-label', expanded ? 'Collapse navigation' : 'Expand navigation');
    };
    toggle.addEventListener('click', () => {
        if (desktop.matches) {
            document.body.classList.toggle('cms-sidebar-collapsed');
            update();
        } else {
            drawer.toggle();
        }
    });
    sidebar.addEventListener('shown.bs.offcanvas', update);
    sidebar.addEventListener('hidden.bs.offcanvas', update);
    desktop.addEventListener('change', () => {
        drawer.hide();
        update();
    });
    update();
})();

// Shared table selection: all rows means the current page only.
document.querySelectorAll('[data-cms-table]').forEach(table => {
    const all = table.querySelector('[data-select-all]');
    const rows = Array.from(table.querySelectorAll('[data-select-row]'));
    const card = table.closest('.cms-table-card');
    const count = card.querySelector('.cms-selection-count');
    const buttons = card.querySelectorAll('[data-cms-select]');
    if (!all) return;
    const update = () => {
        const selected = rows.filter(row => row.checked).length;
        all.checked = rows.length > 0 && selected === rows.length;
        all.indeterminate = selected > 0 && selected < rows.length;
        all.disabled = rows.length === 0;
        buttons.forEach(button => { button.disabled = rows.length === 0; });
        rows.forEach(row => {
            const group = row.closest('[data-cms-row-group]');
            const lines = group ? group.querySelectorAll('tr') : [row.closest('tr')];
            lines.forEach(line => line.classList.toggle('cms-row-selected', row.checked));
        });
        if (count) count.textContent = selected ? ` · ${selected} Selected on This Page` : '';
    };
    all.addEventListener('change', () => {rows.forEach(row => {row.checked = all.checked;}); update();});
    buttons.forEach(button => button.addEventListener('click', () => {
        rows.forEach(row => { row.checked = button.dataset.cmsSelect === 'all'; });
        update();
    }));
    rows.forEach(row => row.addEventListener('change', update));
    update();
});
