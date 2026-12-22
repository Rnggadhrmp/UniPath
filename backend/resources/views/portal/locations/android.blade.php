<aside class="loc-android" aria-labelledby="lokasi-android">
    <div class="loc-android-copy">
        <span>UniPath Android</span>
        <h2 id="lokasi-android">Jelajahi kampus dengan navigasi interaktif</h2>
        <p>Temukan ruangan dengan panduan navigasi 2D, pemindaian QR, dan pengalaman navigasi berbasis AR melalui aplikasi UniPath Android.</p>
    </div>
    <figure class="loc-ar">
        <picture class="as-phone">
            <source media="(prefers-color-scheme: dark)" srcset="{{ asset('branding/android-showcase/stairs-dark.webp') }}">
            <img src="{{ asset('branding/android-showcase/stairs-light.webp') }}" alt="Panah rute pada foto tangga menuju Lab Multimedia FTK61" loading="lazy" decoding="async">
        </picture>
        <figcaption>Simulasi AR · Multimedia FTK61</figcaption>
    </figure>
    <div class="loc-android-scope">
        <div>
            <h3>Tersedia di Web UniPath</h3>
            <ul>
                <li>Direktori gedung dan ruangan.</li>
                <li>Pencarian lokasi kampus.</li>
                <li>Detail ruangan dan fasilitas.</li>
                <li>Pencarian lokasi melalui Asisten AI.</li>
            </ul>
        </div>
        <div>
            <h3>Eksklusif di UniPath Android</h3>
            <ul>
                <li><strong>Simulasi navigasi AR berbasis foto kampus.</strong></li>
                <li>Denah lantai 2D interaktif.</li>
                <li>Panduan rute antarruang berbasis Dijkstra.</li>
                <li>Pemindaian QR checkpoint.</li>
            </ul>
        </div>
    </div>
    @include('portal.partials.android-trigger')
</aside>
