@extends('layouts.portal')

@section('title', 'Laporan tidak ditemukan · UniPath')

@section('content')
    <section class="care-v4">
        @include('portal.reports.back')
        <header class="care-hero">
            <div>
                <h1>Laporan tidak ditemukan</h1>
                <p>Buka riwayat laporan untuk melihat laporan yang tersedia di akun Anda.</p>
            </div>
            <div class="care-art" aria-hidden="true"></div>
        </header>
    </section>
@endsection
