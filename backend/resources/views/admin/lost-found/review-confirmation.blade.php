<div class="lf-confirm" data-lf-confirm>
    @if ($item->gallery(false))
        <input type="hidden" name="photo_revision" value="{{ $item->photoRevision() }}">
        <p data-photo-summary></p>
        <label class="cm-quiet-warn" data-no-selection>
            <input type="checkbox" name="private_only" value="1">
            Jika tidak ada foto dipilih, saya setuju semua foto tetap privat dan publik melihat ilustrasi kategori.
        </label>
    @endif
    <label><input type="checkbox" name="reviewed" value="1">
        Saya sudah meninjau laporan dan pilihan foto. Semua yang dipilih aman ditampilkan kepada publik.
    </label>
    @foreach (['reviewed', 'private_only', 'photo_revision', 'approved_images', 'main_image'] as $field)
        @include('admin.buildings.field-error', ['name' => $field])
    @endforeach
</div>
