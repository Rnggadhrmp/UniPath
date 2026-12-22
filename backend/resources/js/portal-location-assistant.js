const shortcut = document.querySelector('#konten > .loc-assistant-fab');

if (shortcut) {
    // Cari celah paling bawah di sisi kanan tanpa memindahkan isi direktori.
    const obstacles = document.querySelectorAll(
        '.loc-v4 form, .loc-v4 a, .loc-v4 h1, .loc-v4 h2, .loc-v4 p, .loc-android li, ' +
        '.dash-v4 a, .dash-v4 h1, .dash-v4 h2, .dash-v4 p, .dash-v4 dl, .dv-items h3, .dv-items img, ' +
        '.loc-command-meta, .loc-pane-count, .loc-android h3, .loc-android .as-demo-trigger, .loc-ar figcaption, .site-footer a, .site-footer p'
    );
    let scheduled = false;

    function placeShortcut() {
        scheduled = false;
        const { left } = shortcut.getBoundingClientRect();
        const height = shortcut.offsetHeight;
        const bottom = innerHeight - parseFloat(getComputedStyle(shortcut).bottom);
        const occupied = Array.from(obstacles, element => element.getBoundingClientRect())
            .filter(rect => rect.right > left - 6 && rect.bottom > 0 && rect.top < bottom + 6)
            .sort((a, b) => b.bottom - a.bottom);
        let edge = bottom;
        for (const rect of occupied) {
            if (rect.bottom + 6 <= edge - height) break;
            if (rect.top < edge + 6) edge = rect.top - 6;
        }
        const fits = edge - height > 76;
        shortcut.style.translate = fits ? `0 ${edge - bottom}px` : 'none';
        shortcut.classList.toggle('loc-crowded', !fits);
    }

    function schedulePlacement() {
        if (scheduled) return;
        scheduled = true;
        requestAnimationFrame(placeShortcut);
    }

    window.addEventListener('scroll', schedulePlacement, { passive: true });
    window.addEventListener('resize', schedulePlacement);
    new ResizeObserver(schedulePlacement).observe(document.querySelector('.loc-v4, .dash-v4') ?? shortcut.parentElement);
    placeShortcut();
}
