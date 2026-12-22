import './portal-select.js';
import './portal-profile.js';
import './portal-campus-motion.js';
import './portal-location-assistant.js';
const themeToggle = document.querySelector('.portal-theme-toggle');

if (themeToggle) {
    const root = document.documentElement;
    const systemDark = window.matchMedia('(prefers-color-scheme: dark)');
    const preferenceKey = 'unipath.portal.theme';

    function updateThemeState() {
        const dark = root.dataset.theme ? root.dataset.theme === 'dark' : systemDark.matches;
        const nextAction = dark ? 'Aktifkan mode terang' : 'Aktifkan mode gelap';
        themeToggle.dataset.themeMode = dark ? 'dark' : 'light';
        themeToggle.setAttribute('aria-label', nextAction);
        themeToggle.title = nextAction;
        const summary = document.querySelector('[data-theme-summary]');
        if (summary) summary.textContent = dark ? 'Tema gelap' : 'Tema terang';
        const preferences = document.querySelector('[data-preferences]');
        if (preferences) preferences.elements.theme.value = themeToggle.dataset.themeMode;
    }

    updateThemeState();
    themeToggle.hidden = false;
    systemDark.addEventListener('change', updateThemeState);
    window.addEventListener('storage', (event) => {
        if (event.key !== preferenceKey && event.key !== null) return;
        if (event.newValue === 'light' || event.newValue === 'dark') root.dataset.theme = event.newValue;
        else delete root.dataset.theme;
        updateThemeState();
    });
    function setTheme(value) {
        root.dataset.theme = value;
        updateThemeState();
        try {
            localStorage.setItem(preferenceKey, root.dataset.theme);
        } catch {
            // Pilihan tetap berlaku selama halaman ini terbuka.
        }
    }
    themeToggle.addEventListener('click', () => setTheme(themeToggle.dataset.themeMode === 'dark' ? 'light' : 'dark'));
    document.querySelector('[data-preferences]')?.addEventListener('profile-theme', event => setTheme(event.detail));
}

const header = document.querySelector('[data-portal-header]');

if (header) {
    const navigation = header.querySelector('#portal-navigation');
    const toggle = header.querySelector('[data-portal-menu-toggle]');
    const groups = [...header.querySelectorAll('[data-portal-disclosure]')];
    const desktop = window.matchMedia('(min-width: 75rem)');

    function setMenu(open) {
        if (navigation.hasAttribute('data-open') === open) return;

        navigation.toggleAttribute('data-open', open);
        toggle.setAttribute('aria-expanded', String(open));
        toggle.textContent = open ? 'Tutup' : 'Menu';
        if (!open) groups.forEach(group => {
            if (navigation.contains(group)) group.open = false;
        });
    }

    toggle.hidden = false;
    header.setAttribute('data-menu-ready', '');

    toggle.addEventListener('click', () => {
        const open = !navigation.hasAttribute('data-open');
        setMenu(open);
        if (open) navigation.querySelector('a').focus();
    });

    header.querySelector('.portal-account-nav > summary')?.addEventListener('click', () => setMenu(false));

    // Close the innermost disclosure first so Escape returns focus to the correct control.
    header.addEventListener('keydown', (event) => {
        if (event.key !== 'Escape') return;

        const group = event.target.closest('[data-portal-disclosure][open]');
        if (group) {
            event.preventDefault();
            group.open = false;
            group.querySelector('summary').focus();
        } else if (navigation.hasAttribute('data-open')) {
            event.preventDefault();
            setMenu(false);
            toggle.focus();
        }
    });

    for (const eventName of ['focusin', 'click']) {
        document.addEventListener(eventName, ({ target }) => {
            if (!header.contains(target)) setMenu(false);
            groups.forEach(group => {
                if (!group.open || group.contains(target)) return;
                const restoreFocus = group.matches('.portal-account-nav') && group.contains(document.activeElement);
                group.open = false;
                if (restoreFocus) group.querySelector('summary').focus();
            });
        });
    }

    navigation.addEventListener('click', (event) => {
        const link = event.target.closest('a');
        if (!link?.hash || link.origin !== location.origin || link.pathname !== location.pathname) return;

        const section = document.getElementById(link.hash.slice(1));
        if (!section) return;

        setMenu(false);
        if (event.detail !== 0 || event.metaKey || event.ctrlKey || event.shiftKey || event.altKey) return;

        const heading = document.getElementById(section.getAttribute('aria-labelledby'));
        if (!heading) return;

        event.preventDefault();
        if (location.hash === link.hash) section.scrollIntoView();
        else location.hash = link.hash;
        heading.setAttribute('tabindex', '-1');
        heading.focus({ preventScroll: true });
    });

    desktop.addEventListener('change', () => {
        const active = document.activeElement;
        setMenu(false);
        if (!desktop.matches && navigation.contains(active)) toggle.focus();
        if (desktop.matches && active === toggle) navigation.querySelector('a').focus();
    });
}

const reportForm = document.querySelector('[data-portal-report-form]');
const formError = document.querySelector('[data-portal-form-error]');

if (formError) {
    formError.focus();
    // Focus the input itself so keyboard users can immediately correct its value.
    formError.addEventListener('click', (event) => {
        const link = event.target.closest('a[href^="#"]');
        const field = link && document.getElementById(link.hash.slice(1));

        if (field) {
            event.preventDefault();
            field.focus();
        }
    });
}

if (reportForm) {
    const submit = reportForm.querySelector('button[type="submit"]');
    const loading = reportForm.querySelector('[data-portal-report-loading]');

    reportForm.addEventListener('submit', (event) => {
        if (event.defaultPrevented) return;
        if (submit.disabled) {
            event.preventDefault();
            return;
        }

        submit.disabled = true;
        loading.textContent = reportForm.dataset.submissionMessage || 'Laporan sedang dikirim.';
    });
    window.addEventListener('pageshow', () => {
        submit.disabled = false;
        loading.textContent = '';
    });
}

for (const toggle of document.querySelectorAll('[data-recovery] .login-password-toggle')) {
    const input = toggle.previousElementSibling;
    const label = input.labels[0].textContent.toLowerCase();
    toggle.hidden = false;
    toggle.addEventListener('click', () => {
        const show = input.type === 'password';
        input.type = show ? 'text' : 'password';
        toggle.textContent = (show ? 'Sembunyikan ' : 'Tampilkan ') + label;
    });
}

const loginForm = document.querySelector('[data-portal-login]');

if (loginForm) {
    const toggle = loginForm.querySelector('[data-login-password-toggle]');
    const password = loginForm.querySelector('[name="password"]');
    const submit = loginForm.querySelector('[type="submit"]');
    const status = loginForm.querySelector('[data-login-status]');

    function showPassword(visible) {
        password.type = visible ? 'text' : 'password';
        toggle.textContent = visible ? 'Sembunyikan kata sandi' : 'Tampilkan kata sandi';
    }

    toggle.hidden = false;
    toggle.addEventListener('click', () => showPassword(password.type === 'password'));
    loginForm.addEventListener('submit', (event) => {
        if (submit.disabled) {
            event.preventDefault();
            return;
        }

        showPassword(false);
        submit.disabled = true;
        status.textContent = 'Sedang masuk ke UniPath.';
    });
    window.addEventListener('pageshow', () => {
        showPassword(false);
        submit.disabled = false;
        status.textContent = '';
    });
}
function bindAssistant(chat) {
    const examples = chat.querySelector('[data-assistant-examples]');
    const input = chat.querySelector('#assistant-question');
    if (examples && input) {
        examples.hidden = false;
        examples.addEventListener('click', (event) => {
            const example = event.target.closest('[data-assistant-example]');
            if (example) {
                input.value = example.dataset.assistantExample;
                input.focus();
            }
        });
        input.addEventListener('keydown', (event) => {
            if (event.key === 'Enter' && !event.shiftKey && !event.isComposing && !event.repeat) {
                event.preventDefault();
                input.form.requestSubmit();
            }
        });
    }

    const dialog = chat.querySelector('.av-permission');
    if (dialog?.showModal) {
        dialog.close();
        dialog.showModal();
        dialog.addEventListener('cancel', (event) => {
            event.preventDefault();
            const cancel = dialog.querySelector('[name="cancel"]');
            cancel.form.requestSubmit(cancel);
        });
    }
    chat.querySelector('[data-assistant-reply]')?.focus();
    chat.addEventListener('submit', async (event) => {
        const form = event.target;
        if (form.method !== 'post' || new URL(form.action).origin !== location.origin) return;
        event.preventDefault();
        if (chat.hasAttribute('aria-busy')) return;
        const body = new FormData(form, event.submitter);
        const status = document.createElement('p');
        status.className = 'av-wait';
        status.setAttribute('role', 'status');
        chat.querySelector('.av-wait')?.remove();
        form.append(status);
        status.textContent = 'Sedang memproses…';
        chat.setAttribute('aria-busy', 'true');
        const controls = chat.querySelectorAll('button:enabled, textarea:enabled, input:enabled');
        controls.forEach(control => control.disabled = true);
        try {
            const response = await fetch(form.action, { method: 'POST', body, mode: 'same-origin',
                signal: AbortSignal.timeout(30000) });
            const page = new DOMParser().parseFromString(await response.text(), 'text/html');
            const next = page.querySelector('.assistant-edition.av4');
            if (!next) throw new Error();
            dialog?.close();
            chat.replaceWith(next);
            bindAssistant(next);
            if (!next.querySelector('[data-assistant-reply]')) {
                next.querySelector('.assistant-errors')?.scrollIntoView({ block: 'nearest' });
            }
        } catch {
            status.textContent = 'Respons belum diterima. Periksa koneksi atau muat ulang untuk memeriksa sesi.';
        } finally {
            chat.removeAttribute('aria-busy');
            controls.forEach(control => control.disabled = false);
        }
    });
}

const chat = document.querySelector('.assistant-edition.av4');
if (chat) bindAssistant(chat);

// Penanganan progresif gambar poster gagal muat/dekode khusus modul Agenda V3.
for (const posterImg of document.querySelectorAll('.agenda-edition [data-ag-poster-img]')) {
    let fallbackShown = false;
    const isLazy = posterImg.getAttribute('loading') === 'lazy';

    const revealPosterFallback = () => {
        if (fallbackShown) return;
        fallbackShown = true;

        posterImg.hidden = true;
        posterImg.removeAttribute('src');

        const stage = posterImg.closest('.ag-poster-stage');
        if (stage) {
            stage.classList.add('ag-poster-stage--empty');
            stage.dataset.agPosterState = 'unavailable';
            const fallbackSlot = stage.querySelector('[data-ag-poster-fallback-slot]');
            if (fallbackSlot) fallbackSlot.hidden = false;
        }

        const panel = posterImg.closest('.ag-poster-panel');
        if (panel) {
            panel.dataset.agPosterState = 'unavailable';
            const action = panel.querySelector('[data-ag-poster-action]');
            if (action) action.hidden = true;
        }
    };

    const verifyLoadedImage = () => {
        if (posterImg.naturalWidth === 0) {
            revealPosterFallback();
            return;
        }

        if (!isLazy && typeof posterImg.decode === 'function') {
            posterImg.decode().catch(revealPosterFallback);
        }
    };

    posterImg.addEventListener('error', revealPosterFallback, { once: true });
    posterImg.addEventListener('load', verifyLoadedImage, { once: true });

    // Jangan mengklasifikasikan gambar lazy yang belum mulai diminta (currentSrc kosong) sebagai rusak.
    if (posterImg.complete && posterImg.currentSrc !== '') {
        verifyLoadedImage();
    }
}

const eventMethod = document.querySelector('[data-event-form] select[name=mode]');
if (eventMethod) {
    const updateFields = () => {
        for (const group of eventMethod.form.querySelectorAll('[data-method]')) {
            group.hidden = group.disabled = group.dataset.method !== eventMethod.value;
        }
    };
    eventMethod.addEventListener('change', updateFields);
    window.addEventListener('pageshow', updateFields);
    updateFields();
}

const directoryFilters = document.querySelector('.ft-filters');
if (directoryFilters) {
    const search = directoryFilters.querySelector('input');
    const category = directoryFilters.querySelector('select');
    const rooms = document.querySelectorAll('.ft-room');
    const state = new URL(location.href);
    if (state.searchParams.has('cari')) search.value = state.searchParams.get('cari');
    category.value = state.searchParams.get('kategori') || '';
    const filterRooms = () => {
        for (const [key, value] of [['cari', search.value], ['kategori', category.value]]) {
            if (value || key === 'cari' && search.defaultValue) state.searchParams.set(key, value);
            else state.searchParams.delete(key);
        }
        if (state.href !== location.href) history.replaceState(history.state, '', state.pathname + state.search + location.hash);
        for (const link of directoryFilters.closest('article').querySelectorAll('.ft-photo-link')) {
            const url = new URL(link.href);
            url.search = state.search;
            link.href = url.href;
        }
        const term = search.value.trim().toLowerCase().replace(/^lab\b\.?/, 'laboratorium').replace('mushola', 'musala');
        let total = 0;
        for (const room of rooms) {
            const match = category.value === 'featured' ? room.dataset.featured === '1'
                : !category.value || category.value === room.dataset.category;
            room.hidden = !match || !room.querySelector('.ft-title').textContent.toLowerCase().includes(term);
            if (!room.hidden) total++;
        }
        for (const floor of document.querySelectorAll('.loc-floor-section')) {
            const shown = floor.querySelectorAll('.ft-room:not([hidden])').length;
            floor.hidden = !shown;
            floor.querySelector('.loc-floor-room-count').textContent = '· ' + shown + ' ruang';
            const anchor = document.querySelector('.loc-detail-anchors a[href="#' + floor.id + '"]');
            if (anchor) anchor.hidden = !shown;
        }
        directoryFilters.querySelector('output').textContent = total ? total + ' ruang' : 'Tidak ada ruang yang cocok.';
    };
    const target = document.getElementById(location.hash.slice(1));
    if (target?.matches('.ft-room')) target.scrollIntoView({block: 'center'});
    directoryFilters.hidden = false;
    search.addEventListener('input', filterRooms);
    category.addEventListener('change', filterRooms);
    filterRooms();
}

const roomPage = document.querySelector('.rd-layout')?.closest('.rd');
if (roomPage) {
    const viewer = roomPage.querySelector('.rd-view');
    roomPage.querySelectorAll('[data-preview]').forEach(link => {
        link.addEventListener('click', event => {
            if (!viewer.showModal || event.ctrlKey || event.metaKey) return;
            event.preventDefault();
            const image = viewer.querySelector('img');
            image.alt = link.querySelector('img').alt;
            image.src = link.href;
            viewer.showModal();
        });
    });
    const guide = roomPage.querySelector('dialog:not(.rd-view)');
    roomPage.querySelector('[data-guide]')?.addEventListener('click', () => guide.showModal());
    for (const dialog of [guide, viewer]) {
        dialog.querySelector('button').addEventListener('click', () => dialog.close());
        dialog.addEventListener('click', event => {
            if (event.target === dialog || dialog === viewer) dialog.close();
        });
    }
}

import './lost-found-photos.js';
