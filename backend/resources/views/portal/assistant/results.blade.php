@if ($result !== null)
    <section aria-labelledby="assistant-results-title">
        <h2 id="assistant-results-title">Hasil pencarian</h2>
        @if ($result['message'])
            <p class="assistant-result-note">{{ $result['message'] }}</p>
        @endif
        @if (isset($result['coverage']))
            <p class="assistant-result-note">
                {{ $result['coverage']['with_schedule'] }} dari {{ $result['coverage']['eligible'] }}
                ruang yang memenuhi filter memiliki data jadwal pada periode ini.
                Kelengkapan jadwal belum terverifikasi. Hasil tidak menjamin ruang tersedia atau reservasi disetujui.
                Kandidat diurutkan dari kapasitas tercatat terkecil yang memenuhi jumlah peserta.
            </p>
        @endif
        @if ($result['items'])
            <ul class="assistant-results">
                @foreach ($result['items'] as $item)
                    <li class="assistant-panel" data-kind="{{ $item['label'] }}">
                        @if(!empty($item['photo']))
                            <img width="112" height="70" style="object-fit:cover;border-radius:12px" loading="lazy"
                                src="{{ asset('images/rooms/'.$item['photo']['thumb']) }}" alt="">

                        @endif
                        <p class="assistant-mode">{{ $item['label'] }}@if(!empty($item['photo'])) · {{ $item['photo']['classification'] }}@endif</p>
                        <h3>{{ $item['title'] }}</h3>
                        <p>{{ $item['detail'] }}</p>
                        @isset($item['url'])
                            <a href="{{ $item['url'] }}" aria-label="{{ $item['action'] }}: {{ $item['title'] }}">{{ $item['action'] }}</a>
                        @endisset
                    </li>
                @endforeach
            </ul>
        @endif
        @isset($result['searchUrl'])
            <a class="assistant-service-link" href="{{ $result['searchUrl'] }}">Lihat pencarian ruang dan opsi reservasi</a>
        @endisset
    </section>
@endif
