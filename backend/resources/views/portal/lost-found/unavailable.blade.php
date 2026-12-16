@extends('layouts.portal')

@php($title = ($serviceUnavailable ?? false) ? 'Laporan barang belum bisa dimuat' : 'Laporan barang tidak ditemukan')

@section('title', $title.' · UniPath')

@section('content')
    <div class="shell events-page lf-edition">
        <header class="events-heading lf-heading">
            <p class="eyebrow">Barang hilang dan temuan</p>
            <h1>{{ $title }}</h1>
            <p class="intro">{{ ($serviceUnavailable ?? false) ? 'Silakan coba lagi nanti.' : 'Periksa tautan atau kembali ke daftar laporan yang tersedia untuk publik.' }}</p>
        </header>
        <x-portal.back-link :href="route('portal.lost-found.index')">Kembali ke daftar barang</x-portal.back-link>
    </div>
@endsection
