@php
    $context = ($context ?? 'index') === 'detail' ? 'detail' : 'index';
    $webCapabilities = $context === 'detail'
        ? [
            'Deskripsi publik gedung',
            'Daftar lantai dan ruang (nama dan kode)',
        ]
        : [
            'Direktori gedung terpublikasi FT UNP',
            'Pencarian cepat nama atau kode gedung',
            'Daftar lantai dan ruang per gedung',
        ];
    $androidCapabilities = $context === 'detail'
        ? [
            'Denah lantai 2D interaktif',
            'Rute antarruang dan pemindaian QR lokasi',
        ]
        : [
            'Denah lantai 2D interaktif per gedung',
            'Panduan rute antarruang berbasis graf',
            'Pemindaian QR checkpoint lokasi fisik',
        ];
@endphp

<aside class="location-note loc-android" aria-labelledby="lokasi-android">
    <div class="loc-android-head">
        <span class="loc-android-icon" aria-hidden="true">
            <svg class="loc-icon" viewBox="0 0 24 24" width="18" height="18" fill="none" aria-hidden="true" focusable="false">
                <rect x="6" y="2.75" width="12" height="18.5" rx="2.2" stroke="currentColor" stroke-width="1.5" />
                <rect x="10" y="17.75" width="4" height="1.5" rx="0.75" fill="currentColor" />
            </svg>
        </span>
        <div class="loc-android-copy">
            <h2 id="lokasi-android">Petunjuk arah di dalam gedung</h2>
            <p>Untuk rute antarruang, denah 2D interaktif, dan pemindaian QR lokasi, gunakan aplikasi UniPath Android.</p>
        </div>
    </div>
    <div class="loc-android-scope">
        <div class="loc-android-col loc-android-col-web">
            <span class="loc-android-col-title">{{ $context === 'detail' ? 'Di halaman web ini' : 'Tersedia di Web UniPath' }}</span>
            <ul class="loc-android-list">
                @foreach ($webCapabilities as $item)
                    <li>{{ $item }}</li>
                @endforeach
            </ul>
        </div>
        <div class="loc-android-col loc-android-col-mobile">
            <span class="loc-android-col-title">Eksklusif di UniPath Android</span>
            <ul class="loc-android-list">
                @foreach ($androidCapabilities as $item)
                    <li>{{ $item }}</li>
                @endforeach
            </ul>
        </div>
    </div>
</aside>
