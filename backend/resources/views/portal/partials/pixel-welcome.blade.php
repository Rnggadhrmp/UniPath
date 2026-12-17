@if (request()->isMethod('GET') && !request()->getQueryString() && !request()->headers->has('referer'))
    @push('pixel-start')
        <style>
            html[data-pixel-pending] body { visibility: hidden; }
            html[data-pixel-pending]::before {
                content: "";
                position: fixed;
                inset: 0;
                z-index: 2147483647;
                background: linear-gradient(#9bcfee, #fff2ce 64%);
            }
            html[data-pixel-pending][data-theme="dark"]::before {
                background: linear-gradient(#1d183d, #554078 51%, #c67a94);
            }
            @media (prefers-color-scheme: dark) {
                html[data-pixel-pending]:not([data-theme])::before {
                    background: linear-gradient(#1d183d, #554078 51%, #c67a94);
                }
            }
        </style>
        <script>
            (() => {
                const root = document.documentElement;
                const key = 'unipath.portal.pixel.seen';
                const navigation = performance.getEntriesByType('navigation')[0];
                if (location.hash || document.referrer || navigation?.type !== 'navigate' ||
                    navigation.redirectCount || !window.HTMLDialogElement || !window.ResizeObserver) return;

                try {
                    if (sessionStorage.getItem(key)) return;
                    sessionStorage.setItem(key, '1');
                } catch {
                    return;
                }

                // Pulihkan Beranda jika modul gagal, terlalu lambat, atau halaman masuk cache navigasi.
                const release = () => {
                    delete root.dataset.pixelPending;
                    clearTimeout(timeout);
                    document.removeEventListener('DOMContentLoaded', release);
                    window.removeEventListener('pagehide', release);
                };
                const timeout = setTimeout(release, 6000);
                document.addEventListener('DOMContentLoaded', release);
                window.addEventListener('pagehide', release);
                root.dataset.pixelPending = '';
            })();
        </script>
    @endpush
    <template id="pixel-welcome">
        <dialog aria-label="Selamat datang di UniPath">
            <div class="intro" style="--day-logo: url('{{ asset('branding/unipath-symbol-light.png') }}'); --night-logo: url('{{ asset('branding/unipath-symbol-dark.png') }}')">
                <div class="sheet">
                    <svg hidden xmlns="http://www.w3.org/2000/svg"><symbol id="arrow" viewBox="0 0 24 24"><path d="M4 12h16m-7-7 7 7-7 7"/></symbol>
                    </svg>
                    <header><div class="logo"><i></i>UniPath</div><button id="theme" aria-label="Ganti tema" hidden><svg viewBox="0 0 24 24"><path class="moon" d="M21 13A9 9 0 1 1 11 3a8 8 0 0 0 10 10Z"/><g class="sun"><circle cx="12" cy="12" r="4"/><path d="M12 2v2m0 16v2M2 12h2m16 0h2M5 5l1 1m12 12 1 1M5 19l1-1M18 6l1-1"/></g></svg></button></header>
                    <section id="welcome" aria-label="Pengenalan UniPath">
                    {{-- Ilustrasi konseptual, bukan denah navigasi. --}}
                    <div id="world" aria-hidden="true"><canvas id="sky"></canvas><canvas id="land"></canvas><canvas id="actors"></canvas></div><canvas id="veil" aria-hidden="true"></canvas>
                    <div class="heading"><div class="eyebrow">Selamat datang di</div><h1 aria-label="UniPath"><canvas id="titleArt" aria-hidden="true"></canvas></h1></div>
                    <div id="stage">
                    <svg id="dome" aria-hidden="true" fill="none"><defs>
                    <linearGradient id="shade" x2="0" y2="1"><stop stop-color="var(--fill)"/><stop offset=".57" stop-color="var(--fill)" stop-opacity=".5"/><stop offset="1" stop-color="var(--fill)" stop-opacity="0"/></linearGradient></defs>
                    <path id="orbit" stroke="var(--tick)" opacity=".46"/><path id="bowl" fill="url(#shade)"/><path id="outer" stroke="var(--line)" stroke-width="1.5"/><path id="inner" stroke="var(--edge)" stroke-width="2"/><path id="ticks" stroke="var(--tick)" stroke-width="1.2"/></svg>
                    <div id="tiles"></div>
                    <canvas id="item" aria-hidden="true" width="48" height="40"></canvas><div class="center">
                    <div id="copy" aria-live="polite" aria-atomic="true"></div>
                    <button type="button" id="enter" autofocus>Masuk ke UniPath <i aria-hidden="true"></i><svg><use href="#arrow"/></svg></button>
                    </div>
                    </div>
                    <div class="controls"><div class="counter"><span id="num">01</span> / 05</div>
                    <nav aria-label="Pilih bagian"><button id="prev" aria-label="Sebelumnya"><svg><use href="#arrow"/></svg></button><div id="steps"></div><button id="next" aria-label="Selanjutnya"><svg><use href="#arrow"/></svg></button></nav>
                    <button id="play"><svg viewBox="0 0 24 24"><path id="playIcon"/></svg><span></span></button></div>
                    </section>
                </div>
            </div>
        </dialog>
    </template>
    @vite('resources/js/pixel-welcome.js')
@endif
