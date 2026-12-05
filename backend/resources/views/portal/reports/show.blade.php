@extends('layouts.portal')

@section('title', 'Detail laporan fasilitas · UniPath')

@section('content')
    <article class="shell events-page student-service event-detail report-page facility-edition">
        <a class="event-action student-back" href="{{ route('portal.reports.index') }}">
            <span aria-hidden="true">←</span> Kembali ke riwayat laporan
        </a>
        <header class="events-heading facility-heading">
            <p class="eyebrow">{{ $report->category?->name ?? 'Kategori tidak tersedia' }}</p>
            <h1>{{ $report->title }}</h1>
        </header>
        @if (session('submittedFacilityReport') === $report->public_id)
            <p class="agenda-message student-message student-success" role="status">Laporan fasilitas diterima dan menunggu verifikasi.</p>
        @endif
        <div class="event-detail-grid facility-card facility-detail">
            <dl class="event-facts">
                <dt>Referensi laporan</dt>
                <dd>{{ $report->public_id }}</dd>
                <dt>Dikirim</dt>
                <dd>@include('portal.reports.date', ['date' => $report->created_at])</dd>
                @if ($report->updated_at && $report->updated_at > $report->created_at)
                    <dt>Terakhir diperbarui</dt>
                    <dd>@include('portal.reports.date', ['date' => $report->updated_at])</dd>
                @endif
                @if (filled($report->location_detail))
                    <dt>Keterangan lokasi</dt>
                    <dd>{{ $report->location_detail }}</dd>
                @endif
            </dl>
            <section class="campus-reading" aria-labelledby="deskripsi-laporan">
                <div class="facility-current-status">
                    <h2>Status laporan</h2>
                    @include('portal.reports.status')
                </div>
                <h2 id="deskripsi-laporan">Deskripsi laporan</h2>
                <p class="event-description">{{ filled($report->description) ? $report->description : 'Deskripsi laporan tidak tersedia.' }}</p>
            </section>
        </div>
    </article>
@endsection
