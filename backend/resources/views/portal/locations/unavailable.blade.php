@extends('layouts.portal')

@php($title = ($serviceUnavailable ?? false) ? 'Informasi lokasi belum bisa dimuat' : 'Gedung tidak ditemukan')

@section('title', $title.' · UniPath')

@section('content')
    <div class="shell events-page location-edition">
        <header class="events-heading">
            <p class="eyebrow">Lokasi kampus</p>
            <h1>{{ $title }}</h1>
            <p class="intro">{{ ($serviceUnavailable ?? false) ? 'Silakan coba lagi nanti.' : 'Periksa tautan atau lihat daftar gedung yang tersedia untuk publik.' }}</p>
        </header>
        <a class="event-action" href="{{ route('portal.locations.index') }}">Kembali ke daftar gedung</a>
    </div>
@endsection
