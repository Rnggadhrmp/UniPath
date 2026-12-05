@extends('layouts.portal')

@section('title', 'Riwayat laporan fasilitas · UniPath')

@section('content')
    <div class="shell events-page student-service report-page facility-edition">
        <header class="events-heading facility-heading facility-heading-action">
            <div>
                <h1>Riwayat laporan fasilitas</h1>
                <p class="intro">Lihat status laporan yang sudah Anda kirim, mulai dari yang terbaru.</p>
            </div>
            <a class="button facility-primary" href="{{ route('portal.reports.create') }}">Laporkan masalah fasilitas</a>
        </header>

        <section class="facility-card" aria-labelledby="daftar-laporan">
            <h2 id="daftar-laporan">Daftar laporan</h2>
            @if ($reports->isEmpty())
                <p class="agenda-message student-message">{{ $reports->onFirstPage() ? 'Anda belum pernah mengirim laporan fasilitas.' : 'Tidak ada laporan di halaman ini.' }}</p>
            @else
                <ul class="event-list event-results report-list">
                    @foreach ($reports as $report)
                        <li class="event-row facility-row">
                            <span class="facility-row-icon" aria-hidden="true"></span>
                            <div>
                                <p class="event-category">{{ $report->category?->name ?? 'Kategori tidak tersedia' }}</p>
                                <h3><a href="{{ route('portal.reports.show', $report->public_id) }}">{{ $report->title }}</a></h3>
                                <p>@include('portal.reports.date', ['date' => $report->created_at])</p>
                            </div>
                            @include('portal.reports.status')
                        </li>
                    @endforeach
                </ul>
            @endif

            @include('portal.public-pagination', ['paginator' => $reports, 'label' => 'Halaman riwayat laporan'])
        </section>
    </div>
@endsection
