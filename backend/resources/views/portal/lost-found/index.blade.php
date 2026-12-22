@extends('layouts.portal')

@section('title', 'Barang hilang dan temuan · UniPath')

@section('content')
    <div class="shell events-page campus-public lf-edition">
        <header class="events-heading lf-heading lf-mast">
            <div>
                <p class="eyebrow">Direktori kampus</p>
                <h1>Barang hilang<br>dan <em>temuan</em></h1>
                <p class="intro">Telusuri laporan barang yang sudah dipublikasikan di UniPath.</p>
            </div>
            @include('portal.lost-found.illustration', ['category' => 'bags', 'secondary' => 'kunci'])
            @include('portal.lost-found.android')
        </header>

        <div class="lf-public-content">

            <section aria-labelledby="daftar-barang">
                <form class="location-search lost-found-search campus-search" method="get" action="{{ route('portal.lost-found.index') }}" role="search" aria-label="Cari laporan barang">
                    <div class="lost-found-keyword">
                        <label for="barang-q">Kata kunci</label>
                        <input placeholder="Cari nama, deskripsi, atau lokasi" id="barang-q" name="q" type="search" value="{{ $filters['q'] ?? '' }}" maxlength="80"
                            aria-describedby="barang-petunjuk{{ ($filterErrors ?? null)?->has('q') ? ' barang-error-q' : '' }}"
                            @if (($filterErrors ?? null)?->has('q')) aria-invalid="true" @endif>
                        <p class="lf-sr" id="barang-petunjuk">Cari menurut nama, deskripsi, atau lokasi kejadian.</p>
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

                <nav class="event-filters lf-tabs" aria-label="Jenis laporan barang">
                    @foreach (['' => 'Semua laporan', 'found' => 'Barang ditemukan', 'lost' => 'Barang hilang'] as $type => $label)
                        <a href="{{ route('portal.lost-found.index', array_merge(\Illuminate\Support\Arr::except($filters, ['type']), $type === '' ? [] : ['type' => $type])) }}"
                            @if (($filters['type'] ?? '') === $type) aria-current="page" @endif>{{ $label }}</a>
                    @endforeach
                </nav>
                <h2 class="lf-sr" id="daftar-barang">{{ $filters ? 'Hasil pencarian' : 'Daftar laporan barang' }}</h2>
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
                    <div class="lf-row lf-columns" aria-hidden="true">
                        <span>Barang</span><span>Jenis laporan</span><span>Lokasi kejadian</span><span>Tanggal kejadian</span>
                    </div>
                    <ul class="lf-directory">
                        @foreach ($items as $item)
                            <li>
                                <a class="lf-row" href="{{ route('portal.lost-found.show', $item->public_id) }}">
                                    <span class="lf-identity">
                                        @if ($first = $item->gallery()[0] ?? null)
                                            <img class="lf-item-photo" width="84" height="84" loading="lazy" src="{{ \App\Services\ExhibitionDemo::mediaUrl('api.v1.lost-found.gallery', [$item->public_id, $first['id'], 'thumb'=>1]) }}" alt="">
                                            <template>@include('portal.lost-found.illustration', ['category' => $item->category])</template>
                                        @else
                                            @include('portal.lost-found.illustration', ['category' => $item->category])
                                        @endif
                                        <span><b>{{ $item->title }}</b><small>{{ \App\Models\LostFoundItem::CATEGORIES[$item->category] ?? 'Lainnya' }}</small></span>
                                    </span>
                                    <strong data-kind="{{ $item->item_type }}">{{ \App\Models\LostFoundItem::TYPES[$item->item_type] ?? 'Laporan barang' }}</strong>
                                    <span>{{ filled($item->location_description) ? $item->location_description : 'Lokasi belum dicantumkan' }}</span>
                                    <span>
                                        @if ($item->incident_date)
                                            @include('portal.lost-found.date')
                                        @else
                                            Tanggal belum dicantumkan
                                        @endif
                                    </span>
                                    <span class="lf-more">Lihat detail →</span>
                                </a>
                            </li>
                        @endforeach
                    </ul>
                @endif

                @include('portal.public-pagination', ['paginator' => $items, 'label' => 'Halaman daftar barang'])
            </section>
        </div>
    </div>
@endsection
