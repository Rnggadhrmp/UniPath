for (const img of document.querySelectorAll('[data-student-photo]')) {
    img.addEventListener('error', () => img.remove(), {once:true});
    if (img.complete && !img.naturalWidth) img.remove();
}

const panel = document.querySelector('.pm-panel');
if (panel) {
    const dialog = panel.querySelector('dialog');
    panel.querySelector('[data-remove-photo]')?.addEventListener('click', () => dialog.showModal());
    panel.querySelector('[data-cancel]')?.addEventListener('click', () => dialog.close());
    for (const button of panel.querySelectorAll('.pm-secret button')) {
        button.addEventListener('click', () => {
            const input = button.previousElementSibling;
            const show = input.type === 'password';
            input.type = show ? 'text' : 'password';
            button.textContent = show ? 'Sembunyikan' : 'Tampilkan';
            button.setAttribute('aria-pressed', String(show));
        });
    }
    const preview = panel.querySelector('.pm-preview > img');
    panel.querySelector('[name=photo]')?.addEventListener('change', event => {
        const field = event.target;
        const file = field.files[0];
        if (preview.src) URL.revokeObjectURL(preview.src);
        preview.hidden = true;
        field.setCustomValidity('');
        if (!file) return;
        const invalid = () => {
            preview.hidden = true;
            field.setCustomValidity('Pilih JPG atau PNG yang valid, maksimal 2 MB dan 4096 × 4096 piksel.');
            field.reportValidity();
        };
        if (!['image/jpeg','image/png'].includes(file.type) || file.size > 2097152) return invalid();
        preview.onload = () => {
            if (Math.max(preview.naturalWidth, preview.naturalHeight) > 4096) return invalid();
            preview.hidden = false;
        };
        preview.onerror = invalid;
        preview.src = URL.createObjectURL(file);
    });
}

const form = document.querySelector('[data-preferences]');
form?.addEventListener('submit', event => {
    event.preventDefault();

    const motion = document.querySelector('.motion-switch');
    const desired = form.elements.theme.value;
    const enabled = form.elements.motion.checked;
    form.dispatchEvent(new CustomEvent('profile-theme', { detail: desired }));
    if (!form.elements.motion.disabled && motion.classList.contains('paused') === enabled) motion.click();
    let stored = false;
    try {
        stored = localStorage.getItem('unipath.portal.theme') === desired
            && (form.elements.motion.disabled || (localStorage.getItem('unipath.portal.paused') === 'true') !== enabled);
    } catch { /* Penyimpanan dibatasi oleh peramban. */ }
    form.querySelector('[role=status]').textContent = stored ? 'Tampilan disimpan di peramban ini.' : 'Pilihan berlaku selama halaman ini terbuka.';
});
