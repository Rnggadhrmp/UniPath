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
    themeToggle.addEventListener('click', () => {
        root.dataset.theme = themeToggle.dataset.themeMode === 'dark' ? 'light' : 'dark';
        updateThemeState();
        try {
            localStorage.setItem(preferenceKey, root.dataset.theme);
        } catch {
            // Pilihan tetap berlaku selama halaman ini terbuka.
        }
    });
}

const header = document.querySelector('[data-portal-header]');

if (header) {
    const navigation = header.querySelector('#portal-navigation');
    const toggle = header.querySelector('[data-portal-menu-toggle]');
    const groups = [...header.querySelectorAll('[data-portal-disclosure]')];
    const desktop = window.matchMedia('(min-width: 88rem)');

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
for (const assistantForm of document.querySelectorAll('[data-assistant-form]')) {
    const status = assistantForm.querySelector('[data-assistant-status]');
    const submit = assistantForm.querySelector('[type="submit"]');
    assistantForm.addEventListener('submit', (event) => {
        if (!status.hidden) {
            event.preventDefault();
            return;
        }
        status.hidden = false;
        submit.disabled = true;
        assistantForm.setAttribute('aria-busy', 'true');
    });
    window.addEventListener('pageshow', () => {
        status.hidden = true;
        submit.disabled = false;
        assistantForm.removeAttribute('aria-busy');
    });
}

const assistantExamples = document.querySelector('[data-assistant-examples]');
const assistantQuestion = document.getElementById('assistant-question');
if (assistantExamples && assistantQuestion) {
    assistantExamples.hidden = false;
    assistantExamples.addEventListener('click', (event) => {
        const example = event.target.closest('[data-assistant-example]');
        if (example) {
            assistantQuestion.value = example.dataset.assistantExample;
            assistantQuestion.focus();
        }
    });
    assistantQuestion.addEventListener('keydown', (event) => {
        if (event.key === 'Enter' && !event.shiftKey && !event.isComposing && !event.repeat) {
            event.preventDefault();
            assistantQuestion.form.requestSubmit();
        }
    });
}

document.querySelector('[data-assistant-reply]')?.focus();
