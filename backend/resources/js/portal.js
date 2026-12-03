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
