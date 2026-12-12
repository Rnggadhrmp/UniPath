@extends('layouts.portal')

@section('title', 'Lokasi kampus · UniPath')

@section('content')
    @php
        $hasInvalidSearch = (bool) ($invalidSearch ?? false);
        $hasInvalidPage = (bool) ($invalidPage ?? false);
        $hasValidationError = $hasInvalidSearch || $hasInvalidPage;
        $hasResetCondition = $term !== '' || $hasInvalidSearch || $hasInvalidPage || ($buildings && ! $buildings->onFirstPage());
        $currentPage = $buildings ? $buildings->currentPage() : 1;
        $perPage = $buildings ? $buildings->perPage() : 8;
        $visibleCount = $buildings ? $buildings->count() : 0;
    @endphp

    <div class="location-edition location-edition-index loc-v3">
        <div class="loc-v3-shell">
            <header class="loc-command-bar">
                <div class="loc-command-main">
                    <div class="loc-command-title">
                        <p class="loc-eyebrow">Direktori lokasi · Fakultas Teknik UNP</p>
                        <h1>Gedung dan ruang FT UNP</h1>
                    </div>

                    <span class="loc-vrule" aria-hidden="true"></span>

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
                                    placeholder="Cari nama atau kode gedung (mis. GDA, Teknik Elektro)..."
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
                    <span class="loc-vrule loc-vrule-sm" aria-hidden="true"></span>
                    <a class="loc-assistant-link" href="{{ route('portal.assistant.index') }}">Tanya Asisten Kampus <span aria-hidden="true">→</span></a>
                </div>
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
                        <p class="loc-pane-disclaimer">Thumbnail: ilustrasi arsitektural (bukan foto faktual FT UNP)</p>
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
                                    <a class="loc-state-recovery" href="{{ route('portal.locations.index') }}">Kembali ke seluruh daftar gedung</a>
                                @endif
                            </div>
                        @else
                            <ul class="loc-building-grid">
                                @foreach ($buildings as $building)
                                    @php
                                        $itemNumber = (($currentPage - 1) * $perPage) + $loop->iteration;
                                        $publicDescription = is_string($building->description ?? null) && trim($building->description) !== ''
                                            ? trim($building->description)
                                            : null;
                                    @endphp
                                    <li>
                                        <a class="loc-building-card" href="{{ route('portal.locations.show', $building->code) }}">
                                            @include('portal.locations.partials.building-thumb', ['code' => $building->code])

                                            <div class="loc-card-info">
                                                <div class="loc-card-top">
                                                    <div class="loc-card-meta">
                                                        <span class="loc-card-code">{{ sprintf('%02d', $itemNumber) }} · KODE {{ $building->code }}</span>
                                                        <span class="loc-card-slug" aria-hidden="true">/lokasi/{{ $building->code }}</span>
                                                    </div>
                                                    <strong class="loc-card-name">{{ $building->name }}</strong>
                                                    <p class="loc-card-desc">
                                                        {{ $publicDescription ?? 'Buka detail untuk melihat deskripsi publik, daftar lantai, dan daftar ruang.' }}
                                                    </p>
                                                </div>

                                                <div class="loc-card-foot">
                                                    <span class="loc-card-slug-mobile" aria-hidden="true">/lokasi/{{ $building->code }}</span>
                                                    <span class="loc-card-cta" aria-hidden="true">Lihat detail →</span>
                                                </div>
                                            </div>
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
                    <div class="loc-support-skyline">
                        @include('portal.locations.partials.campus-architecture')
                    </div>

                    @include('portal.locations.android', ['context' => 'index'])
                </div>
            </div>
        </div>
    </div>
@endsection
