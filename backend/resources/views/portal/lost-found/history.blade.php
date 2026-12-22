@php($firstVisit = $history->isEmpty() && $history->onFirstPage())
<div class="shell events-page student-service lf-edition lf-history">
    <header>
        <x-portal.back-link :href="route('portal.lost-found.index')">Kembali ke daftar barang</x-portal.back-link>
        <div class="lf-history-heading">
            <div>
                <p class="eyebrow">Lost &amp; Found &nbsp; / &nbsp; Mahasiswa</p>
                <h1>{{ $isClaim ? 'Klaim saya' : 'Laporan saya' }}</h1>
            </div>
            @include('portal.lost-found.illustration', [
                'category' => $isClaim ? 'documents' : 'bags',
                'secondary' => $isClaim ? 'tas' : 'kunci',
            ])
            <p>{{ $isClaim ? 'Pantau status klaim dan hasil peninjauan barang Anda.' : 'Pantau laporan kehilangan dan temuan pribadi Anda.' }}</p>
        </div>
        <div class="lf-history-tools">
            <nav aria-label="Layanan Lost &amp; Found pribadi">
                <a href="{{ route('portal.lost-found.mine') }}" @if (! $isClaim) aria-current="page" @endif>Laporan Saya</a>
                <a href="{{ route('portal.lost-found.claims') }}" @if ($isClaim) aria-current="page" @endif>Klaim Saya</a>
            </nav>
            @if (! $isClaim && ! $firstVisit)
                @include('portal.lost-found.history-actions')
            @endif
        </div>
    </header>

    <section class="lf-card" aria-labelledby="lf-history-title">
        @if ($firstVisit)
            <div class="lf-history-empty">
                @include('portal.lost-found.illustration', [
                    'category' => $isClaim ? 'documents' : 'other',
                    'secondary' => $isClaim ? 'kunci' : 'dokumen',
                ])
                <div>
                    <h2 id="lf-history-title">{{ $isClaim ? 'Belum ada klaim' : 'Belum ada laporan' }}</h2>
                    @if ($isClaim)
                        <p>Anda belum pernah mengajukan klaim. Klaim yang diajukan melalui aplikasi UniPath Android akan muncul di sini.</p>
                    @else
                        <p>Anda belum pernah melaporkan barang hilang atau temuan. Pilih jenis laporan untuk memulai.</p>
                    @endif
                    @include('portal.lost-found.history-actions')
                </div>
            </div>
        @else
            <h2 id="lf-history-title" class="lf-sr">{{ $isClaim ? 'Daftar klaim' : 'Daftar laporan' }}</h2>
            @if ($history->isEmpty())
                <p>{{ $isClaim ? 'Tidak ada klaim di halaman ini.' : 'Tidak ada laporan di halaman ini.' }}</p>
            @else
                <div class="lf-record lf-headings" aria-hidden="true">
                    <span>{{ $isClaim ? 'Barang' : 'Laporan' }}</span>
                    <span>{{ $isClaim ? 'Diajukan' : 'Tanggal kejadian' }}</span>
                    <span>Status</span>
                </div>
                <ul>
                    @foreach ($history as $entry)
                        <li>
                            <a class="lf-record" href="{{ route($isClaim ? 'portal.lost-found.claims.show' : 'portal.lost-found.mine.show', $entry->public_id) }}">
                                @if ($isClaim)
                                    <b>{{ $entry->item?->title ?? 'Klaim barang · '.$entry->public_id }}</b>
                                    <span><span class="lf-sr">Diajukan </span>@include('portal.reports.date', ['date' => $entry->created_at])</span>
                                @else
                                    <span class="lf-record-title">
                                        @if ($cover = $entry->visibleGallery()[0] ?? null)
                                            <img class="lf-item-photo" width="64" height="64" alt="" loading="lazy" src="{{ \App\Services\ExhibitionDemo::mediaUrl('api.v1.lost-found.gallery', [$entry->public_id, $cover['id'], 'thumb'=>1]) }}">
                                            <template>@include('portal.lost-found.illustration', ['category' => $entry->category])</template>
                                        @else
                                            @include('portal.lost-found.illustration', ['category' => $entry->category])
                                        @endif
                                        <span>
                                            <b>{{ $entry->title }}</b>
                                            <small>{{ \App\Models\LostFoundItem::TYPES[$entry->item_type] ?? 'Laporan barang' }} · {{ \App\Models\LostFoundItem::CATEGORIES[$entry->category] ?? 'Lainnya' }}</small>
                                        </span>
                                    </span>
                                    <span>
                                        <span class="lf-sr">Tanggal kejadian </span>
                                        @if ($entry->incident_date)
                                            @include('portal.lost-found.date', ['item' => $entry])
                                        @else
                                            Belum dicantumkan
                                        @endif
                                    </span>
                                @endif
                                <strong data-lf-status="{{ $entry->status }}">
                                    {{ ($isClaim ? \App\Models\LostFoundClaim::STATUSES : \App\Models\LostFoundItem::STATUSES)[$entry->status] ?? 'Status tidak tersedia' }}
                                </strong>
                                <span class="lf-more">Detail →</span>
                            </a>
                        </li>
                    @endforeach
                </ul>
            @endif
            @include('portal.public-pagination', ['paginator' => $history, 'label' => $isClaim ? 'Halaman klaim saya' : 'Halaman laporan barang saya'])
        @endif
    </section>
    @if ($isClaim && ! $firstVisit)
        <p>Pengajuan klaim tersedia di aplikasi UniPath Android.</p>
    @endif
</div>
