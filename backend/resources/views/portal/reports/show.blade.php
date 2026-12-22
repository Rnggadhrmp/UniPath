@extends('layouts.portal')

@section('title', 'Detail laporan fasilitas · UniPath')

@section('content')
    <article class="care-v4">
        @include('portal.reports.back')
        <header class="care-hero">
            <div>
                <p class="care-kicker">{{ $report->category?->name ?? 'Kategori tidak tersedia' }}</p>
                <h1>{{ $report->title }}</h1>
            </div>
            <div class="care-art care-board" aria-hidden="true"></div>
        </header>
        @if (session('submittedFacilityReport') === $report->public_id)
            <p class="up-feedback" data-tone="success" role="status">Laporan fasilitas diterima dan menunggu verifikasi.</p>
        @endif
        <div class="care-panel care-detail">
            <dl class="care-data">
                <dt>Referensi laporan</dt>
                <dd>{{ $report->public_id }}</dd>
                <dt>Dikirim</dt>
                <dd>@include('portal.reports.date', ['date' => $report->created_at])</dd>
                @if ($report->updated_at && $report->updated_at > $report->created_at)
                    <dt>Terakhir diperbarui</dt>
                    <dd>@include('portal.reports.date', ['date' => $report->updated_at])</dd>
                @endif
                @if ($report->room_id && $report->room?->floor?->building?->name === \App\Services\ExhibitionDirectory::NAME && $report->room->is_active)
                    <dt>Direktori ruang</dt>
                    <dd><a href="{{ route('portal.locations.room', [$report->room->floor->building->code, $report->room_id]) }}">Lihat detail ruangan</a></dd>
                @endif
                @if (filled($report->location_detail))
                    <dt>Keterangan lokasi</dt>
                    <dd>{{ $report->location_detail }}</dd>
                @endif
            </dl>
            <section class="care-data" aria-labelledby="deskripsi-laporan">
                <div class="care-status">
                    <h2>Status laporan</h2>
                    @include('portal.reports.status')
                </div>
                <h2 id="deskripsi-laporan">Deskripsi laporan</h2>
                <p class="care-description">{{ filled($report->description) ? $report->description : 'Deskripsi laporan tidak tersedia.' }}</p>
            </section>
        </div>
    </article>
@endsection
