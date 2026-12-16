const route = document.querySelector('#konten > .campus-motion svg');
const control = document.querySelector('#konten > .motion-switch');

// Sampel sekali dalam koordinat viewBox. Browser menginterpolasi transform
// tanpa menghitung ulang geometri jalur pada setiap frame.
function animateRoutes(route) {
    return Array.from(route.querySelectorAll('.traveller'), node => {
        const path = route.querySelector(node.dataset.path);
        const length = path.getTotalLength();
        const steps = Math.ceil(length / 6);
        const frames = Array.from({ length: steps + 1 }, (_, i) => {
            const { x, y } = path.getPointAtLength(length * i / steps);
            return { transform: `translate(${x}px, ${y}px)` };
        });
        return node.animate(frames, {
            duration: Number(node.dataset.duration) * 1000,
            delay: -Number(node.dataset.offset) * 1000,
            iterations: Infinity,
        });
    });
}

if (route && control && typeof route.animate === 'function') {
    const reduce = matchMedia('(prefers-reduced-motion: reduce)');
    let visible = false;
    let paused = false;
    let animations;

    function syncMotion() {
        if (!visible || document.hidden || reduce.matches || paused) {
            animations?.forEach(animation => animation.pause());
            return;
        }

        if (!animations) animations = animateRoutes(route);
        else animations.forEach(animation => animation.play());
    }

    const key = 'unipath.portal.paused';
    function updateControl() {
        const summary = document.querySelector('[data-motion-summary]');
        if (summary) summary.textContent = paused || reduce.matches ? 'Gerak jalur nonaktif' : 'Gerak jalur aktif';
        const field = document.querySelector('[data-preferences] [name=motion]');
        if (field) {
            field.checked = !paused && !reduce.matches;
            field.disabled = reduce.matches;
            document.querySelector('[data-motion-note]').textContent = reduce.matches
                ? 'Animasi dinonaktifkan oleh pengaturan perangkat.' : 'Pilihan disimpan di peramban ini.';
        }

        const label = paused ? 'Lanjutkan animasi' : 'Jeda animasi';
        control.classList.toggle('paused', paused);
        control.setAttribute('aria-label', label);
        control.title = label;
        syncMotion();
    }
    try { paused = localStorage.getItem(key) === 'true'; } catch {}
    updateControl();
    control.addEventListener('click', () => {
        paused = !paused;
        try { localStorage.setItem(key, String(paused)); } catch {}
        updateControl();
    });
    window.addEventListener('storage', event => {
        if (event.key !== key && event.key !== null) return;
        paused = event.newValue === 'true';
        updateControl();
    });
    reduce.addEventListener('change', updateControl);
    document.addEventListener('visibilitychange', syncMotion);
    new IntersectionObserver(([entry]) => {
        visible = entry.isIntersecting;
        syncMotion();
    }).observe(route);
    control.title = control.getAttribute('aria-label');
    control.hidden = false;
}
