@extends('layouts.portal')

@section('title', 'Lokasi kampus · UniPath')

@section('content')
    <div class="shell events-page">
        <header class="events-heading">
            <p class="eyebrow">FT UNP</p>
            <h1>Lokasi kampus</h1>
            <p class="intro">Cari gedung yang sudah dipublikasikan dan lihat informasi lantai serta ruang yang tersedia.</p>
        </header>

        <div class="location-layout">
            <section aria-labelledby="daftar-gedung">
                <form class="location-search" method="get" action="{{ route('portal.locations.index') }}" role="search" aria-label="Cari gedung kampus">
                    <label for="pencarian-gedung">Nama atau kode gedung</label>
                    <div class="location-search-controls">
                        <input id="pencarian-gedung" name="q" type="search" value="{{ $term }}" maxlength="120"
                            @if ($invalidSearch ?? false) aria-invalid="true" aria-describedby="pesan-pencarian" @endif>
                        <button class="button" type="submit">Cari gedung</button>
                    </div>
                    @if ($invalidSearch ?? false)
                        <p id="pesan-pencarian">Masukkan satu kata kunci berupa teks, maksimal 120 karakter.</p>
                    @endif
                    @if ($term !== '')
                        <a class="event-action" href="{{ route('portal.locations.index') }}">Hapus pencarian</a>
                    @endif
                </form>

                <h2 id="daftar-gedung">{{ $term === '' ? 'Daftar gedung' : 'Hasil pencarian gedung' }}</h2>
                @if ($invalidSearch ?? false)
                    <p class="agenda-message">Perbaiki kata kunci untuk menampilkan hasil.</p>
                @elseif ($buildings === null)
                    <p class="agenda-message">Direktori belum bisa dimuat. Silakan coba lagi nanti.</p>
                @elseif ($buildings->isEmpty())
                    <p class="agenda-message">
                        @if (! $buildings->onFirstPage())
                            Tidak ada gedung di halaman ini.
                        @elseif ($term !== '')
                            Tidak ada gedung publik yang cocok. Coba nama atau kode lain.
                        @else
                            Belum ada gedung kampus yang tersedia untuk publik.
                        @endif
                    </p>
                @else
                    <ul class="location-results">
                        @foreach ($buildings as $building)
                            <li>
                                <a href="{{ route('portal.locations.show', $building->code) }}">
                                    <span class="eyebrow">{{ $building->code }}</span>
                                    <strong>{{ $building->name }}</strong>
                                    <span class="location-result-arrow" aria-hidden="true">↗</span>
                                </a>
                            </li>
                        @endforeach
                    </ul>
                @endif

                @if ($buildings?->hasPages())
                    <nav class="event-pagination" aria-label="Halaman daftar gedung">
                        @if ($buildings->previousPageUrl())
                            <a class="event-action" href="{{ $buildings->previousPageUrl() }}" rel="prev">Sebelumnya</a>
                        @endif
                        <span>Halaman {{ $buildings->currentPage() }}</span>
                        @if ($buildings->nextPageUrl())
                            <a class="event-action" href="{{ $buildings->nextPageUrl() }}" rel="next">Berikutnya</a>
                        @endif
                    </nav>
                @endif
            </section>

            @include('portal.locations.android')
        </div>
    </div>
@endsection
