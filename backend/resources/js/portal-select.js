// Pilihan dan validasi tetap berasal dari select Laravel.
function enhanceSelect(select) {
    const label = select.labels[0];
    if (!label || !select.id || select.disabled || select.multiple || select.size > 1) return;

    const id = select.id;
    const building = select.name === 'building_id';
    const trigger = document.createElement('button');
    const list = document.createElement('div');
    const value = document.createElement('span');
    const options = Array.from(select.options);
    const icon = (path) => {
        const svg = document.createElementNS('http://www.w3.org/2000/svg', 'svg');
        const line = document.createElementNS(svg.namespaceURI, 'path');
        svg.setAttribute('viewBox', '0 0 24 24');
        svg.setAttribute('aria-hidden', 'true');
        line.setAttribute('d', path);
        svg.append(line);
        return svg;
    };

    label.id ||= id + '-label';
    list.id = id + '-options';
    list.className = 'v4-options';
    list.popover = 'auto';
    list.setAttribute('role', 'listbox');
    list.setAttribute('aria-labelledby', label.id);
    trigger.type = 'button';
    trigger.className = 'v4-select';
    trigger.setAttribute('role', 'combobox');
    trigger.setAttribute('aria-expanded', 'false');
    trigger.setAttribute('aria-controls', list.id);
    trigger.setAttribute('aria-labelledby', label.id);
    if (select.required) trigger.setAttribute('aria-required', 'true');
    for (const attr of ['aria-describedby', 'aria-invalid']) {
        if (select.hasAttribute(attr)) trigger.setAttribute(attr, select.getAttribute(attr));
    }
    if (building) trigger.append(icon('M3 21h18M5 21V4h11v17M16 10h4v11M9 8h3M9 12h3M9 21v-5h3v5'));
    trigger.append(value, icon('m6 9 6 6 6-6'));

    let active = -1;
    let prefix = '';
    let lastKey = 0;
    const rows = options.map((option, index) => {
        const row = document.createElement('div');
        row.id = id + '-option-' + index;
        row.setAttribute('role', 'option');
        if (option.disabled) row.setAttribute('aria-disabled', 'true');
        row.hidden = option.hidden;
        row.append(option.label, icon('m5 12 4 4L19 6'));
        row.addEventListener('click', () => choose(index));
        list.append(row);
        return row;
    });
    const enabled = options.map((_, i) => i).filter(i => !options[i].disabled && !options[i].hidden);
    if (!enabled.length) return;

    function sync() {
        value.textContent = options[select.selectedIndex]?.label ?? '';
        rows.forEach((row, i) => row.setAttribute('aria-selected', String(i === select.selectedIndex)));
    }

    function highlight(index) {
        rows[active]?.classList.remove('is-current');
        active = index;
        rows[index].classList.add('is-current');
        trigger.setAttribute('aria-activedescendant', rows[index].id);
        rows[index].scrollIntoView({ block: 'nearest' });
    }

    function choose(index) {
        if (!enabled.includes(index)) return;
        list.hidePopover();
        trigger.focus({ preventScroll: true });
        if (select.selectedIndex === index) return;
        select.selectedIndex = index;
        sync();
        if (select.validity.valid) {
            trigger.removeAttribute('aria-invalid');
            error.hidden = true;
        }
        select.dispatchEvent(new Event('input', { bubbles: true }));
        select.dispatchEvent(new Event('change', { bubbles: true }));
    }

    function position() {
        const rect = trigger.getBoundingClientRect();
        const viewport = document.documentElement.clientWidth;
        const width = Math.min(viewport - 32, Math.max(rect.width, building ? 352 : 272));
        list.style.width = width + 'px';
        const below = innerHeight - rect.bottom;
        const above = below < Math.min(340, list.scrollHeight + 24) && rect.top > below;
        list.style.left = Math.max(16, Math.min(rect.left, viewport - width - 16)) + 'px';
        list.style.maxHeight = Math.max(0, Math.min(356, (above ? rect.top : below) - 22)) + 'px';
        list.style.top = (above ? rect.top - list.offsetHeight - 8 : rect.bottom + 8) + 'px';
    }

    function open() {
        list.showPopover();
        position();
        trigger.setAttribute('aria-expanded', 'true');
        highlight(enabled.includes(select.selectedIndex) ? select.selectedIndex : enabled[0]);
    }

    const isOpen = () => list.matches(':popover-open');
    list.addEventListener('beforetoggle', event => {
        if (event.newState === 'closed') {
            trigger.setAttribute('aria-expanded', 'false');
            trigger.removeAttribute('aria-activedescendant');
            prefix = '';
        }
    });
    list.addEventListener('mousedown', event => event.preventDefault());
    trigger.popoverTargetElement = list;
    trigger.addEventListener('click', event => {
        event.preventDefault();
        if (isOpen()) list.hidePopover();
        else open();
    });
    trigger.addEventListener('keydown', event => {
        const key = event.key;
        if (key === 'Tab' || key === 'Escape') {
            if (isOpen()) list.hidePopover();
            return;
        }
        if (event.ctrlKey || event.metaKey || event.altKey) return;
        if (key === 'Enter' || key === ' ') {
            event.preventDefault();
            if (isOpen()) choose(active);
            else open();
            return;
        }
        const arrow = key === 'ArrowDown' || key === 'ArrowUp';
        if (!arrow && key !== 'Home' && key !== 'End' && key.length !== 1) return;
        event.preventDefault();
        if (!isOpen()) open();
        if (arrow) {
            const next = enabled.indexOf(active) + (key === 'ArrowDown' ? 1 : -1);
            highlight(enabled[next] ?? active);
        } else if (key === 'Home' || key === 'End') {
            highlight(key === 'Home' ? enabled[0] : enabled.at(-1));
        } else {
            const now = performance.now();
            prefix = (now - lastKey < 700 ? prefix : '') + key.toLowerCase();
            lastKey = now;
            const match = enabled.find(i => options[i].label.toLowerCase().startsWith(prefix));
            if (match !== undefined) highlight(match);
        }
    });
    window.addEventListener('resize', () => { if (isOpen()) position(); });
    document.addEventListener('scroll', event => {
        if (isOpen() && event.target !== list) position();
    }, true);
    select.addEventListener('change', sync);
    select.form?.addEventListener('reset', () => requestAnimationFrame(sync));
    window.addEventListener('pageshow', sync);
    const error = document.createElement('p');
    error.className = 'portal-auth-error';
    error.hidden = true;
    error.setAttribute('role', 'alert');
    select.addEventListener('invalid', event => {
        event.preventDefault();
        trigger.setAttribute('aria-invalid', 'true');
        error.hidden = false;
        error.textContent = 'Pilih salah satu opsi untuk melanjutkan.';
        if (select.form?.querySelector(':invalid') === select) {
            trigger.focus();
            if (!isOpen()) open();
        }
    });
    sync();
    select.id = id + '-native';
    trigger.id = id;
    select.classList.add('v4-native');
    select.after(trigger, list, error);
}

if ('showPopover' in HTMLElement.prototype && 'popoverTargetElement' in HTMLButtonElement.prototype) {
    document.querySelectorAll('#konten :is(.room-v4, .care-v4, .lf-edition, .ew) select').forEach(enhanceSelect);
}
