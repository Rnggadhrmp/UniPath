const review = document.querySelector('#kelola-foto');
const confirmation = document.querySelector('[data-lf-confirm]');
if (confirmation) {
    const form = confirmation.closest('form');
    const status = form.querySelector('[name=status]');
    const checks = [...document.querySelectorAll('[name="approved_images[]"]')];
    const radios = [...document.querySelectorAll('[name=main_image]')];
    const reviewed = confirmation.querySelector('[name=reviewed]');
    const warning = confirmation.querySelector('[data-no-selection]');
    const submit = form.querySelector('[type=submit]');
    function sync() {
        const publishing = !status || status.value === 'published';
        const selected = checks.filter(input => input.checked);
        confirmation.hidden = !publishing;
        reviewed.required = publishing;
        reviewed.checked = false;
        if (status) submit.textContent = publishing ? 'Terbitkan laporan dan pilihan foto' : 'Simpan tindakan';
        if (!warning) return;
        const empty = selected.length === 0;
        warning.hidden = !empty;
        const ack = warning.querySelector('input');
        ack.checked = false;
        ack.required = publishing && empty;
        confirmation.querySelector('[data-photo-summary]').textContent =
            empty ? 'Tidak ada foto yang akan tampil di publik.' : selected.length + ' foto akan terlihat oleh publik.';
        radios.forEach((radio, i) => {
            radio.disabled = !checks[i].checked;
            if (radio.disabled) radio.checked = false;
        });
        if (!empty && !radios.some(r => r.checked)) radios.find(r => !r.disabled).checked = true;
    }
    for (const field of [...checks, ...radios, status]) field?.addEventListener('change', sync);
    sync();
}
if (review) {
    const dialog = review.querySelector('dialog');
    const img = dialog.querySelector('img');
    for (const link of review.querySelectorAll('[data-photo-preview]')) {
        link.addEventListener('click', e => {
            if (!dialog.showModal || e.ctrlKey || e.metaKey) return;
            e.preventDefault();
            img.src = link.href;
            img.alt = link.querySelector('img').alt;
            dialog.showModal();
        });
    }
    dialog.addEventListener('close', () => img.removeAttribute('src'));
}
