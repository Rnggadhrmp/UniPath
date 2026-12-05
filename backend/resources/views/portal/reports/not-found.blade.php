@extends('layouts.portal')

@section('title', 'Laporan tidak ditemukan · UniPath')

@section('content')
    <section class="shell events-page student-service facility-edition">
        <header class="events-heading facility-heading">
            <h1>Laporan tidak ditemukan</h1>
            <p class="intro">Buka riwayat laporan untuk melihat laporan yang tersedia di akun Anda.</p>
        </header>
        <a class="event-action" href="{{ route('portal.reports.index') }}">Kembali ke riwayat laporan</a>
    </section>
@endsection
