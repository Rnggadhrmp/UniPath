<dialog id="android-demo" aria-labelledby="android-demo-title" aria-describedby="android-demo-description">
    <button type="button" aria-label="Tutup" autofocus>
        <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" aria-hidden="true"><path d="M6 6l12 12M18 6 6 18"/></svg>
    </button>
    <div class="as-demo-art" aria-hidden="true"></div>
    <strong>Versi demonstrasi</strong>
    <h2 id="android-demo-title">UniPath dalam genggamanmu</h2>
    <p id="android-demo-description">UniPath Android tersedia untuk demonstrasi langsung dan belum dirilis untuk umum. Coba simulasi AR menuju Lab Multimedia FTK61 lewat delapan foto kampus, tanpa tayangan kamera langsung.</p>
    <dl>
        <div><dt>Platform</dt><dd>Android</dd></div>
        <div><dt>Koneksi</dt><dd>Lingkungan server lokal</dd></div>
    </dl>
    <p>Kunjungi booth UniPath untuk mencoba aplikasi secara langsung.</p>
    <a href="{{ route('portal.locations.index') }}">Jelajahi UniPath Web
        <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M4 12h16m-7-7 7 7-7 7"/></svg>
    </a>
</dialog>
@vite('resources/js/android-showcase.js')
