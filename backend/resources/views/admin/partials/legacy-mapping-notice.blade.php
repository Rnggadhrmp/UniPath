@if (isset($building) && str_starts_with($building->code, \App\Models\Building::LEGACY_NAVIGATION_PREFIX))
    <aside class="admin-notice" aria-label="Keterkaitan lokasi belum diverifikasi">
        <strong>Arsip navigasi.</strong> Pemetaan pada gedung fisik belum diverifikasi. Data ini dipertahankan, dipisahkan dari inventaris utama, dan tidak disajikan oleh endpoint navigasi publik.
    </aside>
@endif
