@extends('layouts.portal')

@section('title', 'Lokasi kampus · UniPath')

@section('content')
    <x-portal.campus-motion />
    @php
        $hasInvalidSearch = (bool) ($invalidSearch ?? false);
        $hasInvalidPage = (bool) ($invalidPage ?? false);
        $hasValidationError = $hasInvalidSearch || $hasInvalidPage;
        $hasResetCondition = $term !== '' || $hasInvalidSearch || $hasInvalidPage || ($buildings && ! $buildings->onFirstPage());
        $currentPage = $buildings ? $buildings->currentPage() : 1;
        $perPage = $buildings ? $buildings->perPage() : 8;
        $returnQuery = ($term !== '' ? ['q' => $term] : []) + ($currentPage > 1 ? ['page' => $currentPage] : []);
        $visibleCount = $buildings ? $buildings->count() : 0;
    @endphp

    <div class="location-edition location-edition-index loc-v4">
        <div class="loc-v4-shell">
            <header class="loc-command-bar">
                <div class="loc-command-main">
                    <div class="loc-command-title">
                        <p class="loc-eyebrow">Direktori / FT UNP</p>
                        <h1>Gedung dan ruang</h1>
                        <p>Temukan gedung, lalu lihat daftar lantai dan ruang yang dipublikasikan.</p>
                    </div>

                    <form class="loc-search-form" method="get" action="{{ route('portal.locations.index') }}" role="search" aria-label="Cari gedung kampus">
                        <label class="loc-sr-only" for="pencarian-gedung">Nama atau kode gedung</label>
                        <div class="loc-search-row">
                            <div @class(['loc-search-box', 'loc-search-box-invalid' => $hasInvalidSearch])>
                                <span class="loc-search-icon" aria-hidden="true">
                                    <svg class="loc-icon" viewBox="0 0 24 24" width="18" height="18" fill="none" aria-hidden="true" focusable="false">
                                        <circle cx="10.5" cy="10.5" r="6.25" stroke="currentColor" stroke-width="1.7" />
                                        <path d="M15.2 15.2L20 20" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" />
                                    </svg>
                                </span>
                                <input id="pencarian-gedung"
                                    class="loc-search-input"
                                    name="q"
                                    type="search"
                                    value="{{ $term }}"
                                    maxlength="120"
                                    placeholder="Nama atau kode gedung / ruang"
                                    @if ($hasInvalidSearch) aria-invalid="true" aria-describedby="pesan-pencarian" @endif>
                                <button class="loc-search-submit" type="submit">Cari gedung</button>
                            </div>

                            @if ($hasResetCondition)
                                <div class="loc-search-reset-wrap">
                                    <x-portal.filter-reset :href="route('portal.locations.index')" label="Hapus pencarian" />
                                </div>
                            @endif
                        </div>

                        @if ($hasInvalidSearch)
                            <p class="loc-input-error" id="pesan-pencarian" role="alert">Masukkan satu kata kunci berupa teks, maksimal 120 karakter.</p>
                        @endif
                        @if ($hasInvalidPage)
                            <p class="loc-input-error" role="alert">Nomor halaman harus berupa bilangan bulat minimal satu.</p>
                        @endif
                    </form>
                </div>

                <div class="loc-command-meta">
                    <span class="loc-meta-summary">Urut abjad · 8 gedung/halaman</span>
                </div>
                <figure class="loc-campus">
                    <figcaption>ILUSTRATIF · BUKAN PETA FAKTUAL</figcaption>
                </figure>
            </header>

            <div class="loc-workspace">
                <section class="loc-directory-pane" aria-labelledby="daftar-gedung">
                    <div class="loc-pane-subheader">
                        <div class="loc-pane-heading-group">
                            <h2 id="daftar-gedung">{{ $term === '' ? 'Daftar gedung' : 'Hasil pencarian gedung' }}</h2>
                            @if (! $hasValidationError && $buildings !== null && $visibleCount > 0)
                                <span class="loc-pane-count">Halaman {{ $currentPage }} · {{ $visibleCount }} gedung</span>
                            @endif
                        </div>
                        <p class="loc-pane-disclaimer">Ilustrasi arsitektur gedung</p>
                    </div>

                    <div class="loc-directory-body">
                        @if ($hasValidationError)
                            <div class="loc-state-panel loc-state-warning" role="status">
                                <p class="loc-state-title">Kata kunci atau nomor halaman tidak valid</p>
                                <p>Perbaiki kata kunci atau gunakan Hapus pencarian untuk kembali ke daftar gedung.</p>
                            </div>
                        @elseif ($buildings === null)
                            <div class="loc-state-panel loc-state-error" role="alert">
                                <p class="loc-state-title">Direktori sementara tidak dapat dimuat</p>
                                <p>Direktori belum bisa dimuat. Silakan coba lagi nanti.</p>
                            </div>
                        @elseif ($buildings->isEmpty())
                            <div class="loc-state-panel loc-state-empty" role="status">
                                <p class="loc-state-title">
                                    @if (! $buildings->onFirstPage())
                                        Halaman di luar jangkauan daftar
                                    @elseif ($term !== '')
                                        Tidak ada gedung yang cocok
                                    @else
                                        Direktori gedung belum tersedia
                                    @endif
                                </p>
                                <p>
                                    @if (! $buildings->onFirstPage())
                                        Tidak ada gedung di halaman ini.
                                    @elseif ($term !== '')
                                        Tidak ada gedung publik yang cocok. Coba nama atau kode lain.
                                    @else
                                        Belum ada gedung kampus yang tersedia untuk publik.
                                    @endif
                                </p>
                                @if ($term !== '' || ! $buildings->onFirstPage())
                                    <x-portal.back-link :href="route('portal.locations.index')">Kembali ke seluruh daftar gedung</x-portal.back-link>
                                @endif
                            </div>
                        @else
                            @foreach($matches ?? [] as $match)
                                @if ($match['building_name'] === \App\Services\ExhibitionDirectory::NAME)
                                    @php
                                        $thumb = \App\Services\ExhibitionDirectory::photo($match['code'], $match['name']);
                                    @endphp
                                    <a class="ft-result" href="{{ route('portal.locations.room', [\App\Models\Building::EXHIBITION_NAVIGATION_CODE, $match['id'], 'q' => $term]) }}">
                                        @if($thumb)
                                            <img width="110" height="74" loading="lazy" src="{{ asset('images/rooms/'.$thumb['thumb']) }}" alt="">
                                        @endif
                                        <span><strong>{{ $match['name'] }}</strong><br>{{ $match['floor_label'] }} · Simulasi<br>{{ $thumb['classification'] ?? '' }}</span>
                                    </a>
                                @endif
                            @endforeach
                            <ul class="loc-building-grid">
                                @foreach ($buildings as $building)
                                    @php
                                        $itemNumber = (($currentPage - 1) * $perPage) + $loop->iteration;
                                    @endphp
                                    <li>
                                        <a class="loc-building-card" href="{{ route('portal.locations.show', ['code' => $building->code] + $returnQuery) }}">
                                            @include('portal.locations.partials.building-thumb', ['code' => $building->code, 'showCodeBadge' => false])

                                            <div class="loc-card-info">
                                                <span class="loc-card-code">{{ sprintf('%02d', $itemNumber) }} · {{ $building->code === 'PUSAT-PAMERAN' ? 'FAKULTAS TEKNIK' : 'KODE '.$building->code }}</span>
                                                <strong class="loc-card-name">{{ $building->name }}</strong>
                                            </div>
                                            <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                                <path d="M4 12h16m-7-7 7 7-7 7"/>
                                            </svg>
                                        </a>
                                    </li>
                                @endforeach
                            </ul>
                        @endif
                    </div>

                    @if ($buildings?->hasPages())
                        <div class="loc-pagination-bar">
                            <p class="loc-pagination-meta">Halaman {{ $currentPage }} · Menampilkan hingga 8 gedung per halaman</p>
                            @include('portal.public-pagination', ['paginator' => $buildings, 'label' => 'Halaman daftar gedung'])
                        </div>
                    @endif
                </section>

                <div class="loc-support-pane">
                    @include('portal.locations.android')
                    @include('portal.partials.android-demo')
                </div>
            </div>
        </div>
    </div>
    <a class="loc-assistant-fab" href="{{ route('portal.assistant.index') }}" aria-label="Tanya Asisten Kampus">
        <span aria-hidden="true">Tanya Asisten Kampus</span>
    </a>
@endsection
