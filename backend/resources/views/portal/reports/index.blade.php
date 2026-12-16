@extends('layouts.portal')

@section('title', 'Riwayat laporan fasilitas · UniPath')

@section('content')
    <div class="care-v4">
        <header class="care-hero">
            <div>
                <p class="care-kicker">Layanan mahasiswa &nbsp; / &nbsp; Fasilitas</p>
                <h1>Laporan fasilitas</h1>
                <p>Pantau laporan Anda, dari pengajuan hingga penanganan.</p>
            </div>
            <div class="care-art" aria-hidden="true"></div>
        </header>
        <section aria-labelledby="daftar-laporan">
            <div class="care-bar">
                <h2 id="daftar-laporan">Riwayat laporan</h2>
                @unless ($reports->isEmpty())
                    @include('portal.reports.action')
                @endunless
            </div>
            @if ($reports->isEmpty())
                <div class="care-panel care-empty">
                    <div class="care-art" aria-hidden="true"></div>
                    <div>
                        <h3>{{ $reports->onFirstPage() ? 'Belum ada laporan' : 'Tidak ada laporan di halaman ini.' }}</h3>
                        @if ($reports->onFirstPage())
                            <p>Anda belum pernah mengirim laporan fasilitas. Jika menemukan fasilitas yang perlu diperbaiki, laporkan di sini.</p>
                        @endif
                        @include('portal.reports.action')
                    </div>
                </div>
            @else
                <div class="care-panel">
                    <div class="care-row care-labels" aria-hidden="true"><span>Laporan</span><span>Dikirim</span><span>Status</span></div>
                    <ul>
                        @foreach ($reports as $report)
                            <li class="care-row">
                                <div>
                                    <h3><a href="{{ route('portal.reports.show', $report->public_id) }}">{{ $report->title }}
                                        <span aria-hidden="true">Detail <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M4 12h16m-7-7 7 7-7 7"/></svg></span>
                                    </a></h3>
                                    <p>{{ $report->category?->name ?? 'Kategori tidak tersedia' }}</p>
                                </div>
                                <div>@include('portal.reports.date', ['date' => $report->created_at])</div>
                                @include('portal.reports.status')
                            </li>
                        @endforeach
                    </ul>
                </div>
            @endif

            @include('portal.public-pagination', ['paginator' => $reports, 'label' => 'Halaman riwayat laporan'])
        </section>
    </div>
@endsection
