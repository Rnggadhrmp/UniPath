@extends('layouts.portal')

@section('title', 'Klaim Lost & Found saya · UniPath')

@section('content')
    <div class="shell events-page student-service report-page lf-edition">
        <header class="events-heading lf-heading">
            <p class="eyebrow">Lost &amp; Found pribadi</p>
            <h1>Klaim Lost &amp; Found saya</h1>
            <p class="intro">Riwayat klaim yang Anda ajukan. Informasi barang ditampilkan jika masih tersedia untuk publik.</p>
            <nav class="event-filters lf-tabs" aria-label="Layanan Lost &amp; Found pribadi">
                <a href="{{ route('portal.lost-found.mine') }}">Laporan Saya</a>
                <a href="{{ route('portal.lost-found.claims') }}" aria-current="page">Klaim Saya</a>
            </nav>
            <a class="event-action" href="{{ route('portal.lost-found.index') }}">Lihat daftar Lost &amp; Found publik</a>
        </header>

        <section class="lf-card" aria-labelledby="lf-history-title">
            <h2 id="lf-history-title">Daftar klaim</h2>
            @if ($claims->isEmpty())
                <p class="agenda-message student-message">{{ $claims->onFirstPage() ? 'Anda belum pernah mengajukan klaim.' : 'Tidak ada klaim di halaman ini.' }}</p>
            @else
                <ul class="event-list event-results report-list">
                    @foreach ($claims as $claim)
                        <li class="event-row">
                            <div>
                                <h3><a href="{{ route('portal.lost-found.claims.show', $claim->public_id) }}">
                                    {{ $claim->item?->title ?? 'Klaim barang · '.$claim->public_id }}
                                </a></h3>
                                <p>Diajukan @include('portal.reports.date', ['date' => $claim->created_at])</p>
                            </div>
                            <span class="event-status" data-lf-status="{{ $claim->status }}">{{ \App\Models\LostFoundClaim::STATUSES[$claim->status] ?? 'Status tidak tersedia' }}</span>
                        </li>
                    @endforeach
                </ul>
            @endif

            @include('portal.public-pagination', ['paginator' => $claims, 'label' => 'Halaman klaim saya'])
        </section>
        <p class="lf-guidance">Pengajuan klaim tersedia di aplikasi UniPath Android.</p>
    </div>
@endsection
