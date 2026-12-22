const section = document.querySelector('.android-showcase');
if (section && window.IntersectionObserver && window.ResizeObserver) {
    setup(section);
}

function setup(root) {
    const stage = root.querySelector('.as-stage');
    const screen = root.querySelector('.as-screen');
    const controls = root.querySelector('.as-controls');
    const dots = [...controls.querySelectorAll('.as-dots button')];
    const slides = [...root.querySelectorAll('.as-copy > div')];
    const count = slides.length;
    const wrap = n => ((n % count) + count) % count;
    const offset = n => wrap(n + count / 2) - count / 2;
    const reduced = matchMedia('(prefers-reduced-motion: reduce)');
    const system = matchMedia('(prefers-color-scheme: dark)');
    const theme = () => document.documentElement.dataset.theme || (system.matches ? 'dark' : 'light');
    let target = slides.findIndex(slide => !slide.hidden);
    let x = target, step = 0, raf = 0, last = 0;
    let drag, near = false, visible = false, loaded, pending;
    let skipClick = false;
    const cards = [];

    function draw() {
        cards.forEach(({ button, image }, i) => {
            const delta = offset(i - x);
            const a = Math.abs(delta);
            const scale = 1 - .13 * Math.min(3, a);
            button.style.transform = `translateX(${delta * step * (1 - .058 * a)}px) scale(${scale})`;
            button.style.opacity = Math.max(0, Math.min(1, a * 1.6, 1.17 - .24 * a, 3.5 - a));
            button.style.zIndex = 5 - Math.round(a);
            button.style.pointerEvents = a < .52 || a >= 3.5 ? 'none' : 'auto';
            image.style.opacity = Math.max(0, 1 - a);
            image.style.visibility = a >= 1 ? 'hidden' : 'visible';
            image.style.transform = `translateX(${delta * 18}%) scale(${1 + Math.min(a, 1) * .06})`;
            image.setAttribute('aria-hidden', i !== wrap(target));
        });
    }

    function settle() {
        cancelAnimationFrame(raf);
        raf = 0;
        drag = null;
        x = target = wrap(target);
        draw();
    }

    function tick(time) {
        x += (target - x) * (1 - Math.exp(-Math.max(1, time - last) / 105));
        last = time;
        if (Math.abs(target - x) < .002) return settle();
        draw();
        raf = requestAnimationFrame(tick);
    }

    function go(n) {
        target = Math.round(n);
        slides.forEach((slide, i) => {
            slide.hidden = i !== wrap(target);
            dots[i].setAttribute('aria-current', !slide.hidden);
        });
        if (!visible || document.hidden || reduced.matches) return settle();
        if (!raf) {
            last = performance.now();
            raf = requestAnimationFrame(tick);
        }
    }

    function enable(images) {
        images.forEach((image, i) => {
            const button = document.createElement('button');
            button.type = 'button';
            button.className = 'as-card';
            button.tabIndex = -1;
            button.setAttribute('aria-label', dots[i].getAttribute('aria-label'));
            const choose = () => go(target + offset(i - target));
            button.onclick = () => { if (!skipClick) choose(); };
            dots[i].onclick = choose;
            stage.append(button);
            cards.push({ button, image });
        });
        controls.hidden = false;
        stage.dataset.ready = '';
        const resize = () => {
            step = screen.offsetWidth * 1.09;
            draw();
        };
        resize();
        new ResizeObserver(resize).observe(screen);
        controls.firstElementChild.onclick = () => go(target - 1);
        controls.lastElementChild.onclick = () => go(target + 1);
        root.addEventListener('keydown', event => {
            if (!['ArrowRight', 'ArrowLeft'].includes(event.key) || event.altKey || event.ctrlKey) return;
            event.preventDefault();
            go(target + (event.key === 'ArrowRight' ? 1 : -1));
        });

        stage.onpointerdown = e => {
            if (e.button || !e.isPrimary) return;
            skipClick = false;
            drag = { id: e.pointerId, start: e.clientX, y: e.clientY, from: x };
        };
        stage.onpointermove = e => {
            if (drag?.id !== e.pointerId) return;
            const dx = drag.start - e.clientX;
            if (!skipClick) {
                if (Math.abs(dx) < 9) return;
                if (Math.abs(dx) < Math.abs(e.clientY - drag.y)) {
                    drag = null;
                    return;
                }
                skipClick = true;
                stage.setPointerCapture(e.pointerId);
                cancelAnimationFrame(raf);
                raf = 0;
            }
            x = drag.from + dx / step;
            draw();
        };
        stage.onpointerup = e => {
            if (drag?.id !== e.pointerId) return;
            if (skipClick) {
                const diff = x - drag.from;
                go(Math.abs(diff) > .17 && Math.abs(diff) < .5 ? target + Math.sign(diff) : x);
            }
            drag = null;
        };
        stage.onpointercancel = () => { if (drag) { drag = null; go(target); } };
        stage.onpointerleave = () => { if (!skipClick) drag = null; };
    }

    // Keep the previous set visible until the replacement screens can be painted together.
    async function load() {
        const mode = theme();
        if (!near || document.hidden || pending || loaded === mode) return;
        pending = mode;
        const images = slides.map(slide => {
            const image = new Image();
            image.alt = slide.querySelector('h3').textContent;
            image.src = slide.dataset[mode];
            return image;
        });
        try {
            await Promise.all(images.map(image => image.decode()));
            if (mode !== theme()) return;
            if (!loaded) enable(images);
            images.forEach((image, i) => {
                const card = cards[i];
                card.image = image;
                const copy = new Image();
                copy.src = image.src;
                copy.alt = '';
                card.button.replaceChildren(copy);
            });
            draw();
            screen.replaceChildren(...images);
            loaded = mode;
        } catch {
            // An incomplete set leaves the static illustration or previous theme usable.
            const fallback = screen.querySelector('source');
            if (fallback) fallback.media = mode === 'dark' ? 'all' : 'not all';
        } finally {
            pending = null;
            if (theme() !== mode) load();
        }
    }

    function observe() {
        new IntersectionObserver(([entry]) => {
            near = entry.isIntersecting;
            if (near) load();
        }, { rootMargin: '400px 0px' }).observe(root);
        new IntersectionObserver(([entry]) => {
            visible = entry.isIntersecting;
            if (!visible) settle();
        }).observe(stage);
        new MutationObserver(load).observe(document.documentElement, { attributes: true, attributeFilter: ['data-theme'] });
        system.addEventListener('change', load);
        reduced.addEventListener('change', settle);
        document.addEventListener('visibilitychange', () => document.hidden ? settle() : load());
    }

    // The existing intro owns a modal in an open shadow root until dismissal.
    const intro = [...document.body.children].find(node => node.shadowRoot?.querySelector('dialog[open]'));
    if (!intro) return observe();
    const dismissal = new MutationObserver(() => {
        if (intro.isConnected) return;
        dismissal.disconnect();
        observe();
    });
    dismissal.observe(document.body, { childList: true });
}

// The Explorer screenshot follows the portal override as well as the OS theme.
const arSource = document.querySelector('.loc-ar source');
if (arSource) {
    const updateTheme = () => {
        const mode = document.documentElement.dataset.theme;
        arSource.media = mode === 'dark' ? 'all' : mode === 'light' ? 'not all' : '(prefers-color-scheme: dark)';
    };
    updateTheme();
    new MutationObserver(updateTheme).observe(document.documentElement, { attributes: true, attributeFilter: ['data-theme'] });
}

// Independent of slide initialization and gesture handling.
const demo = document.getElementById('android-demo');
const demoTrigger = document.querySelector('.as-demo-trigger');
if (demo?.showModal && demoTrigger) {
    demoTrigger.hidden = false;
    const motion = matchMedia('(prefers-reduced-motion: reduce)');
    const frames = [{ opacity: 0, transform: 'translateY(10px) scale(.985)' }, { opacity: 1, transform: 'none' }];
    let closing = false;
    demoTrigger.addEventListener('click', () => {
        demo.showModal();
        if (!motion.matches) demo.animate(frames, { duration: 200, easing: 'ease-out' });
    });
    const dismiss = async () => {
        if (closing) return;
        closing = true;
        if (!motion.matches) {
            await demo.animate(frames, { direction: 'reverse', duration: 140, easing: 'ease-in' }).finished.catch(() => {});
        }
        demo.close();
        closing = false;
        demoTrigger.focus({ preventScroll: true });
    };
    demo.querySelector('button').addEventListener('click', dismiss);
    demo.addEventListener('cancel', event => {
        event.preventDefault();
        dismiss();
    });
    demo.addEventListener('click', event => {
        if (event.target !== demo) return;
        const { left, top, right, bottom } = demo.getBoundingClientRect();
        if (event.clientX < left || event.clientX > right || event.clientY < top || event.clientY > bottom) dismiss();
    });
    window.addEventListener('pagehide', () => demo.close());
}
