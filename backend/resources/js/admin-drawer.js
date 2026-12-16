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

const themeButtons = document.querySelectorAll('[data-admin-theme-toggle]');
if (themeButtons.length > 0) {
    const system = matchMedia('(prefers-color-scheme: dark)');
    const root = document.documentElement;
    let explicit;
    try { explicit = localStorage.getItem('unipath.admin.theme'); } catch {}

    function renderTheme() {
        const dark = explicit === 'dark' || (explicit !== 'light' && system.matches);
        root.dataset.adminTheme = dark ? 'dark' : 'light';
        const label = dark ? 'Mode terang' : 'Mode gelap';
        themeButtons.forEach((btn) => {
            const labelEl = btn.querySelector('.admin-theme-label');
            if (labelEl) {
                labelEl.textContent = label;
            }
            btn.setAttribute('aria-label', 'Aktifkan ' + label.toLowerCase());
            btn.setAttribute('aria-pressed', dark ? 'true' : 'false');
            btn.hidden = false;
        });
    }

    themeButtons.forEach((btn) => {
        btn.addEventListener('click', () => {
            explicit = root.dataset.adminTheme === 'dark' ? 'light' : 'dark';
            try { localStorage.setItem('unipath.admin.theme', explicit); } catch {}
            renderTheme();
        });
    });

    system.addEventListener('change', renderTheme);
    renderTheme();
}

document.querySelectorAll('[data-password-toggle]').forEach((toggle) => {
    const targetId = toggle.getAttribute('data-password-toggle');
    const input = targetId ? document.getElementById(targetId) : null;
    if (!input) {
        return;
    }

    toggle.hidden = false;
    toggle.addEventListener('click', () => {
        const revealing = input.type === 'password';
        input.type = revealing ? 'text' : 'password';
        toggle.textContent = revealing ? 'Sembunyikan' : 'Tampilkan';
        toggle.setAttribute('aria-pressed', revealing ? 'true' : 'false');
        toggle.setAttribute('aria-label', revealing ? 'Sembunyikan kata sandi' : 'Tampilkan kata sandi');
    });
});
