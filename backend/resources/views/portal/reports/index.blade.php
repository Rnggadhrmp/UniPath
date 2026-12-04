@extends('layouts.portal')

@section('title', 'Riwayat laporan fasilitas · UniPath')

@section('content')
    <div class="shell events-page report-page">
        <header class="events-heading">
            <h1>Riwayat laporan fasilitas</h1>
            <p class="intro">Lihat status laporan yang sudah Anda kirim, mulai dari yang terbaru.</p>
            <a class="button" href="{{ route('portal.reports.create') }}">Laporkan masalah fasilitas</a>
        </header>

        @if ($reports->isEmpty())
            <p class="agenda-message">{{ $reports->onFirstPage() ? 'Anda belum pernah mengirim laporan fasilitas.' : 'Tidak ada laporan di halaman ini.' }}</p>
        @else
            <ul class="event-list event-results report-list">
                @foreach ($reports as $report)
                    <li class="event-row">
                        <div>
                            <p class="event-category">{{ $report->category?->name ?? 'Kategori tidak tersedia' }}</p>
                            <h2><a href="{{ route('portal.reports.show', $report->public_id) }}">{{ $report->title }}</a></h2>
                            <p>@include('portal.reports.date', ['date' => $report->created_at])</p>
                        </div>
                        @include('portal.reports.status')
                    </li>
                @endforeach
            </ul>
        @endif

        @if ($reports->hasPages())
            <nav class="event-pagination" aria-label="Halaman riwayat laporan">
                @if ($reports->previousPageUrl())
                    <a class="event-action" href="{{ $reports->previousPageUrl() }}" rel="prev">Sebelumnya</a>
                @endif
                <span>Halaman {{ $reports->currentPage() }}</span>
                @if ($reports->nextPageUrl())
                    <a class="event-action" href="{{ $reports->nextPageUrl() }}" rel="next">Berikutnya</a>
                @endif
            </nav>
        @endif
    </div>
@endsection
