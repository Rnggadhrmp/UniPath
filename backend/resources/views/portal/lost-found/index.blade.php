@extends('layouts.portal')

@section('title', 'Barang hilang dan temuan · UniPath')

@section('content')
    <div class="shell events-page">
        <header class="events-heading">
            <p class="eyebrow">FT UNP</p>
            <h1>Barang hilang dan temuan</h1>
            <p class="intro">Telusuri laporan barang yang sudah dipublikasikan di UniPath.</p>
        </header>

        <div class="location-layout">
            <section aria-labelledby="daftar-barang">
                <form class="location-search lost-found-search" method="get" action="{{ route('portal.lost-found.index') }}" role="search" aria-label="Cari laporan barang">
                    <div class="lost-found-keyword">
                        <label for="barang-q">Kata kunci</label>
                        <input id="barang-q" name="q" type="search" value="{{ $filters['q'] ?? '' }}" maxlength="80"
                            aria-describedby="barang-petunjuk{{ ($filterErrors ?? null)?->has('q') ? ' barang-error-q' : '' }}"
                            @if (($filterErrors ?? null)?->has('q')) aria-invalid="true" @endif>
                        <p id="barang-petunjuk">Cari menurut nama, deskripsi, atau lokasi kejadian.</p>
                        @if (($filterErrors ?? null)?->has('q'))
                            <p id="barang-error-q">{{ $filterErrors->first('q') }}</p>
                        @endif
                    </div>
                    <div class="lost-found-filters">
                        @foreach ([
                            'type' => ['Jenis barang', 'Semua jenis', \App\Models\LostFoundItem::TYPES],
                            'category' => ['Kategori', 'Semua kategori', \App\Models\LostFoundItem::CATEGORIES],
                        ] as $field => [$label, $default, $options])
                            <div>
                                <label for="barang-{{ $field }}">{{ $label }}</label>
                                <select id="barang-{{ $field }}" name="{{ $field }}"
                                    @if (($filterErrors ?? null)?->has($field)) aria-invalid="true" aria-describedby="barang-error-{{ $field }}" @endif>
                                    <option value="">{{ $default }}</option>
                                    @foreach ($options as $value => $option)
                                        <option value="{{ $value }}" @selected(($filters[$field] ?? null) === $value)>{{ $option }}</option>
                                    @endforeach
                                </select>
                                @if (($filterErrors ?? null)?->has($field))
                                    <p id="barang-error-{{ $field }}">{{ $filterErrors->first($field) }}</p>
                                @endif
                            </div>
                        @endforeach
                    </div>
                    <div class="lost-found-actions">
                        <button class="button" type="submit">Cari barang</button>
                        @if ($filters)
                            <a class="event-action" href="{{ route('portal.lost-found.index') }}">Hapus filter</a>
                        @endif
                    </div>
                </form>

                <h2 id="daftar-barang">{{ $filters ? 'Hasil pencarian' : 'Daftar laporan barang' }}</h2>
                @if (isset($filterErrors))
                    <p class="agenda-message">Perbaiki kata kunci atau filter untuk menampilkan hasil.</p>
                @elseif ($items === null)
                    <p class="agenda-message">Daftar barang belum bisa dimuat. Silakan coba lagi nanti.</p>
                @elseif ($items->isEmpty())
                    <p class="agenda-message">
                        @if (! $items->onFirstPage())
                            Tidak ada laporan di halaman ini.
                        @elseif ($filters)
                            Tidak ada laporan publik yang cocok. Coba kata kunci atau filter lain.
                        @else
                            Belum ada laporan barang yang tersedia untuk publik.
                        @endif
                    </p>
                @else
                    <ul class="lost-found-list">
                        @foreach ($items as $item)
                            <li>
                                <article>
                                    <p class="eyebrow">@include('portal.lost-found.labels')</p>
                                    <h3><a href="{{ route('portal.lost-found.show', $item->public_id) }}">{{ $item->title }}</a></h3>
                                    @if ($item->incident_date)
                                        <p>@include('portal.lost-found.date')</p>
                                    @endif
                                    @if (filled($item->location_description))
                                        <p>{{ $item->location_description }}</p>
                                    @endif
                                </article>
                            </li>
                        @endforeach
                    </ul>
                @endif

                @if ($items?->hasPages())
                    <nav class="event-pagination" aria-label="Halaman daftar barang">
                        @if ($items->previousPageUrl())
                            <a class="event-action" href="{{ $items->previousPageUrl() }}" rel="prev">Sebelumnya</a>
                        @endif
                        <span>Halaman {{ $items->currentPage() }}</span>
                        @if ($items->nextPageUrl())
                            <a class="event-action" href="{{ $items->nextPageUrl() }}" rel="next">Berikutnya</a>
                        @endif
                    </nav>
                @endif
            </section>

            @include('portal.lost-found.android')
        </div>
    </div>
@endsection
