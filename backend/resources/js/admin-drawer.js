const drawer = document.querySelector('#admin-drawer');
const opener = document.querySelector('[data-admin-drawer-open]');

if (drawer?.showModal && opener) {
    const workspace = drawer.closest('.admin-workspace');
    const desktop = window.matchMedia('(min-width: 64rem)');
    const closer = drawer.querySelector('[data-admin-drawer-close]');

    opener.hidden = false;
    workspace.classList.add('admin-drawer-ready');

    opener.addEventListener('click', () => {
        drawer.showModal();
        opener.setAttribute('aria-expanded', 'true');
    });
    closer.addEventListener('click', () => drawer.close());
    drawer.addEventListener('close', () => {
        opener.setAttribute('aria-expanded', 'false');
        if (desktop.matches) {
            workspace.querySelector('.admin-sidebar [aria-current]')?.focus();
        } else {
            opener.focus();
        }
    });
    desktop.addEventListener('change', () => {
        if (desktop.matches && drawer.open) {
            drawer.close();
        }
    });
}
