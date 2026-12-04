const menu = document.querySelector('.mobile-nav');

menu?.addEventListener('keydown', (event) => {
    if (event.key === 'Escape' && menu.open) {
        menu.open = false;
        menu.querySelector('summary').focus();
    }
});

menu?.querySelectorAll('a[href*="#"]').forEach((link) => {
    link.addEventListener('click', () => {
        const section = document.getElementById(link.hash.slice(1));
        if (section) {
            menu.open = false;
            section.setAttribute('tabindex', '-1');
            section.focus();
        }
    });
});

const reportForm = document.querySelector('[data-portal-report-form]');

if (reportForm) {
    const submit = reportForm.querySelector('button[type="submit"]');
    const loading = reportForm.querySelector('[data-portal-report-loading]');

    reportForm.querySelector('[data-portal-report-error]')?.focus();
    reportForm.addEventListener('submit', (event) => {
        if (submit.disabled) {
            event.preventDefault();
            return;
        }

        submit.disabled = true;
        loading.textContent = 'Laporan sedang dikirim.';
    });
    window.addEventListener('pageshow', () => {
        submit.disabled = false;
        loading.textContent = '';
    });
}
