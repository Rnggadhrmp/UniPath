@extends('layouts.portal')

@section('title', 'Barang hilang dan temuan · UniPath')

@section('content')
    <div class="shell events-page campus-public lf-edition">
        <header class="events-heading lf-heading lf-heading-action">
            <div>
                <p class="eyebrow">FT UNP</p>
                <h1>Barang hilang dan temuan</h1>
                <p class="intro">Telusuri laporan barang yang sudah dipublikasikan di UniPath.</p>
            </div>
            <a class="button" href="#tindakan-laporan-barang">Lapor dan pantau barang</a>
        </header>

        <div class="lf-public-content">

            <nav class="event-filters lf-tabs" aria-label="Jenis laporan barang">
                @foreach (['' => 'Semua laporan', 'found' => 'Barang ditemukan', 'lost' => 'Barang hilang'] as $type => $label)
                    <a href="{{ route('portal.lost-found.index', array_merge(\Illuminate\Support\Arr::except($filters, ['type']), $type === '' ? [] : ['type' => $type])) }}"
                        @if (($filters['type'] ?? '') === $type) aria-current="page" @endif>{{ $label }}</a>
                @endforeach
            </nav>
            <section aria-labelledby="daftar-barang">
                <form class="location-search lost-found-search campus-search" method="get" action="{{ route('portal.lost-found.index') }}" role="search" aria-label="Cari laporan barang">
                    <div class="lost-found-keyword">
                        <label for="barang-q">Kata kunci</label>
                        <input id="barang-q" name="q" type="search" value="{{ $filters['q'] ?? '' }}" maxlength="80"
                            aria-describedby="barang-petunjuk{{ ($filterErrors ?? null)?->has('q') ? ' barang-error-q' : '' }}"
                            @if (($filterErrors ?? null)?->has('q')) aria-invalid="true" @endif>
                        <p id="barang-petunjuk">Cari menurut nama, deskripsi, atau lokasi kejadian.</p>
                        @if (($filterErrors ?? null)?->has('q'))
                            <p class="campus-input-error" id="barang-error-q">{{ $filterErrors->first('q') }}</p>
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
                                    <p class="campus-input-error" id="barang-error-{{ $field }}">{{ $filterErrors->first($field) }}</p>
                                @endif
                            </div>
                        @endforeach
                    </div>
                    <div class="lost-found-actions portal-filter-actions">
                        <button class="button" type="submit">Cari barang</button>
                        <x-portal.filter-reset :href="route('portal.lost-found.index', \Illuminate\Support\Arr::only($filters, ['type']))" label="Hapus filter" />
                    </div>
                </form>

                <h2 id="daftar-barang">{{ $filters ? 'Hasil pencarian' : 'Daftar laporan barang' }}</h2>
                @if (isset($filterErrors))
                    <div class="agenda-message campus-empty">
                        @if ($filterErrors->has('page'))
                            <p>{{ $filterErrors->first('page') }}</p>
                        @endif
                        <p>Perbaiki filter atau gunakan Hapus filter untuk memulai kembali dari tab aktif.</p>
                    </div>
                @elseif ($items === null)
                    <p class="agenda-message campus-empty">Daftar barang belum bisa dimuat. Silakan coba lagi nanti.</p>
                @elseif ($items->isEmpty())
                    <p class="agenda-message campus-empty">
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
                                    <span class="lf-symbol" aria-hidden="true"></span>
                                    <div class="lf-item-copy">
                                        @include('portal.lost-found.public-labels')
                                        <h3><a href="{{ route('portal.lost-found.show', $item->public_id) }}">{{ $item->title }}</a></h3>
                                        @if ($item->incident_date || filled($item->location_description))
                                            <p class="campus-item-context">
                                                @if ($item->incident_date)
                                                    @include('portal.lost-found.date')
                                                @endif
                                                @if (filled($item->location_description))
                                                    <span>{{ $item->location_description }}</span>
                                                @endif
                                            </p>
                                        @endif
                                    </div>
                                </article>
                            </li>
                        @endforeach
                    </ul>
                @endif

                @include('portal.public-pagination', ['paginator' => $items, 'label' => 'Halaman daftar barang'])
            </section>
            @include('portal.lost-found.android')
        </div>
    </div>
@endsection
