const posterFields = document.querySelectorAll('[data-event-poster]');

for (const field of posterFields) {
    const input = field.querySelector('[data-event-poster-input]');
    const fileName = field.querySelector('[data-event-poster-name]');
    const preview = field.querySelector('[data-event-poster-preview]');
    const image = field.querySelector('[data-event-poster-image]');
    const clear = field.querySelector('[data-event-poster-clear]');
    let previewUrl;

    if (!input || !fileName || !preview || !image || !clear) {
        continue;
    }

    input.addEventListener('change', () => {
        const file = input.files?.[0];

        if (previewUrl) {
            URL.revokeObjectURL(previewUrl);
            previewUrl = undefined;
        }

        if (!file) {
            fileName.textContent = 'Belum ada berkas dipilih';
            preview.hidden = true;
            image.removeAttribute('src');
            return;
        }

        fileName.textContent = file.name;

        if (!file.type.startsWith('image/')) {
            preview.hidden = true;
            image.removeAttribute('src');
            return;
        }

        previewUrl = URL.createObjectURL(file);
        image.src = previewUrl;
        preview.hidden = false;
    });

    clear.addEventListener('click', () => {
        input.value = '';
        input.dispatchEvent(new Event('change', { bubbles: true }));
        input.focus();
    });

    window.addEventListener('pagehide', () => {
        if (previewUrl) {
            URL.revokeObjectURL(previewUrl);
        }
    }, { once: true });
}
