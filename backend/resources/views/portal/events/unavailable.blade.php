@extends('layouts.portal')

@php($title = ($serviceUnavailable ?? false) ? 'Acara belum bisa dimuat' : 'Acara tidak ditemukan')

@section('title', $title.' · UniPath')

@section('content')
    <div class="shell agenda-edition events-page">
        <header class="events-heading">
            <p class="eyebrow">Agenda kampus</p>
            <h1>{{ $title }}</h1>
            <p class="intro">{{ ($serviceUnavailable ?? false) ? 'Silakan coba lagi nanti.' : 'Periksa kembali tautan atau lihat daftar acara yang tersedia.' }}</p>
        </header>
        <a class="event-action" href="{{ route('portal.events.index') }}">Kembali ke agenda</a>
    </div>
@endsection
