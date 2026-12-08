@extends('layouts.portal')

@section('title', 'Lokasi kampus · UniPath')

@section('content')
    <div class="shell events-page location-edition location-edition-index campus-public">
        <header class="events-heading">
            <p class="eyebrow">Direktori lokasi</p>
            <h1>Gedung dan ruang FT UNP</h1>
            <p class="intro">Cari gedung yang sudah dipublikasikan dan lihat informasi lantai serta ruang yang tersedia.</p>
        </header>

        <div class="location-layout">
            <section aria-labelledby="daftar-gedung">
                <form class="location-search campus-search" method="get" action="{{ route('portal.locations.index') }}" role="search" aria-label="Cari gedung kampus">
                    <label for="pencarian-gedung">Nama atau kode gedung</label>
                    <div class="location-search-controls">
                        <input id="pencarian-gedung" name="q" type="search" value="{{ $term }}" maxlength="120"
                            @if ($invalidSearch ?? false) aria-invalid="true" aria-describedby="pesan-pencarian" @endif>
                        <div class="portal-filter-actions">
                            <button class="button" type="submit">Cari gedung</button>
                            @if ($term !== '' || ($invalidSearch ?? false) || ($invalidPage ?? false) || ($buildings && ! $buildings->onFirstPage()))
                                <x-portal.filter-reset :href="route('portal.locations.index')" label="Hapus pencarian" />
                            @endif
                        </div>
                    </div>
                    @if ($invalidSearch ?? false)
                        <p class="campus-input-error" id="pesan-pencarian">Masukkan satu kata kunci berupa teks, maksimal 120 karakter.</p>
                    @endif
                    @if ($invalidPage ?? false)
                        <p class="campus-input-error">Nomor halaman harus berupa bilangan bulat minimal satu.</p>
                    @endif
                </form>

                <h2 id="daftar-gedung">{{ $term === '' ? 'Daftar gedung' : 'Hasil pencarian gedung' }}</h2>
                @if (($invalidSearch ?? false) || ($invalidPage ?? false))
                    <p class="agenda-message campus-empty">Perbaiki kata kunci atau gunakan Hapus pencarian untuk kembali ke daftar gedung.</p>
                @elseif ($buildings === null)
                    <p class="agenda-message campus-empty">Direktori belum bisa dimuat. Silakan coba lagi nanti.</p>
                @elseif ($buildings->isEmpty())
                    <p class="agenda-message campus-empty">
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
                                    <span class="location-result-arrow" aria-hidden="true">Lihat detail →</span>
                                </a>
                            </li>
                        @endforeach
                    </ul>
                @endif

                @include('portal.public-pagination', ['paginator' => $buildings, 'label' => 'Halaman daftar gedung'])
            </section>

            @include('portal.locations.android')
        </div>
    </div>
@endsection
