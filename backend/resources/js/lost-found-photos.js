const box = document.querySelector('[data-lf-upload]');
if (box && window.DataTransfer) {
    const picker = box.querySelector('input');
    const form = picker.form;
    const list = box.querySelector('.lf-picks');
    const error = box.querySelector('[data-lf-error]');
    const progress = box.querySelector('progress');
    const submit = form.querySelector('[type=submit]');
    let files = [];
    let replace = -1;
    const clone = name => box.querySelector(`[data-lf-${name}]`).content.firstElementChild.cloneNode(true);
    function render(focusIndex = -1) {
        const dt = new DataTransfer();
        list.querySelectorAll('img').forEach(img => URL.revokeObjectURL(img.src));
        list.replaceChildren();
        files.forEach((file, i) => {
            dt.items.add(file);
            const tile = clone('card');
            const image = tile.querySelector('img');
            image.src = URL.createObjectURL(file);
            image.alt = 'Foto ' + (i + 1);
            const change = tile.querySelector('[data-replace]');
            const remove = tile.querySelector('[data-remove]');
            for (const [button, label] of [[change, 'Ganti'], [remove, 'Hapus']]) {
                button.title = label + ' foto ' + (i + 1);
                button.setAttribute('aria-label', button.title);
            }
            change.onclick = () => {
                replace = i;
                picker.multiple = false;
                picker.click();
            };
            remove.onclick = () => {
                error.textContent = '';
                files.splice(i, 1);
                render(i);
            };
            list.append(tile);
        });
        for (let i = files.length; i < 3; i++) {
            const slot = clone('slot');
            slot.setAttribute('aria-label', 'Tambah foto ' + (i + 1));
            slot.onclick = () => picker.click();
            list.append(slot);
        }
        box.querySelector('[data-lf-count]').textContent = files.length + ' dari 3 foto';
        box.querySelector('.lf-drop').hidden = files.length === 3;
        picker.multiple = true;
        picker.files = dt.files;
        replace = -1;
        if (focusIndex >= 0) {
            const target = list.children[focusIndex];
            (target.querySelector('[data-replace]') || target).focus({preventScroll: true});
        }
    }
    render();
    function add(batch) {
        const next = [...files];
        if (replace < 0) next.push(...batch);
        else if (batch.length) next[replace] = batch[0];
        error.textContent = '';
        if (next.length > 3) error.textContent = 'Pilih paling banyak tiga foto.';
        else if (next.some(f => !['image/jpeg','image/png','image/webp'].includes(f.type) || f.size > 5242880))
            error.textContent = 'Gunakan JPG, PNG atau WebP hingga 5 MB per foto.';
        else files = next;
        render(replace >= 0 ? replace : files.length === 3 ? 2 : -1);
    }
    picker.onchange = () => add([...picker.files]);
    picker.oncancel = () => render(replace);
    box.ondragover = e => e.preventDefault();
    box.ondrop = e => {
        e.preventDefault();
        if (!submit.disabled) add([...e.dataTransfer.files]);
    };
    form.addEventListener('submit', e => {
        if (!files.length) return;
        e.preventDefault();
        if (submit.disabled) return;
        const data = new FormData(form);
        const xhr = new XMLHttpRequest();
        xhr.open('POST', form.action);
        xhr.setRequestHeader('Accept', 'application/json');
        submit.disabled = true;
        box.inert = true;
        progress.hidden = false;
        progress.value = 0;
        error.textContent = '';
        xhr.upload.onprogress = e => { if (e.lengthComputable) progress.value = e.loaded / e.total * 100; };
        xhr.timeout = 120000;
        xhr.onloadend = () => {
            submit.disabled = false;
            box.inert = false;
            progress.hidden = true;
            if (xhr.status === 200) {
                try {
                    const target = new URL(JSON.parse(xhr.responseText).redirect);
                    if (target.origin === location.origin) { location.assign(target.href); return; }
                } catch {}
            }
            const html = new DOMParser().parseFromString(xhr.responseText, 'text/html');
            const msg = html.querySelector('[data-portal-form-error]');
            error.textContent = msg?.textContent.trim() || (xhr.status === 419 ? 'Sesi berakhir. Muat ulang halaman.' : 'Laporan belum terkirim. Periksa isian dan coba lagi.');
            error.scrollIntoView({block:'center'});
        };
        xhr.send(data);
    }, true);
}

function onPhotoFailure(img, recover) {
    img.addEventListener('error', recover, {once: true});
    if (img.complete && !img.naturalWidth) recover();
}
for (const img of document.querySelectorAll('.lf-item-photo')) {
    const fallback = img.nextElementSibling;
    if (fallback instanceof HTMLTemplateElement) {
        onPhotoFailure(img, () => img.replaceWith(fallback.content.cloneNode(true)));
    }
}

const gallery = document.querySelector('.lf-photos');
if (gallery) {
    const links = [...gallery.querySelectorAll('[data-slide]')];
    const main = gallery.querySelector('.lf-full');
    const view = gallery.querySelector('dialog');
    const [close, prev, next] = view.querySelectorAll('button');
    let index = 0;
    function show(n) {
        index = (n + links.length) % links.length;
        main.href = main.querySelector('img').src = view.querySelector('img').src = links[index].href;
        links.forEach((link, i) => link.setAttribute('aria-current', String(i === index)));
    }
    links.forEach((a, i) => a.onclick = e => {e.preventDefault(); show(i);});
    main.onclick = e => {e.preventDefault(); view.showModal();};
    close.onclick = () => view.close();
    prev.onclick = () => show(index - 1);
    next.onclick = () => show(index + 1);
    if (links.length === 1) prev.hidden = next.hidden = true;
    gallery.onkeydown = e => {
        if (e.key === 'ArrowRight') show(index + 1);
        if (e.key === 'ArrowLeft') show(index - 1);
    };
    for (const area of [main, view.querySelector('img')]) {
        let start;
        area.ontouchstart = e => start = e.touches.length === 1 ? e.touches[0] : null;
        area.ontouchend = e => {
            if (!start) return;
            const dx = e.changedTouches[0].clientX - start.clientX;
            if (Math.abs(dx) > 45 && Math.abs(dx) > Math.abs(e.changedTouches[0].clientY - start.clientY)) {
                if (e.cancelable) e.preventDefault();
                show(index + (dx < 0 ? 1 : -1));
            }
        };
    }
    show(0);
    onPhotoFailure(main.querySelector('img'), function failed() {
        const broken = links.splice(index, 1)[0];
        broken.remove();
        if (!links.length) {
            view.close();
            gallery.hidden = true;
            gallery.nextElementSibling.hidden = false;
            return;
        }
        prev.hidden = next.hidden = links.length < 2;
        main.querySelector('img').addEventListener('error', failed, {once: true});
        show(index);
    });
    for (const link of links) {
        const thumb = link.querySelector('img');
        onPhotoFailure(thumb, () => { thumb.src = link.href; });
    }
}
