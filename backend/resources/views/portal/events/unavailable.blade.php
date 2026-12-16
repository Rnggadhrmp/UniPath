@extends('layouts.portal')

@php
    $isUnavailable = (bool) ($serviceUnavailable ?? false);
    $title = $isUnavailable ? 'Acara belum bisa dimuat' : 'Acara tidak ditemukan';
    $kicker = $isUnavailable ? 'Gangguan sementara' : 'Tidak ditemukan';
    $intro = $isUnavailable
        ? 'Silakan coba lagi nanti.'
        : 'Periksa kembali tautan atau lihat daftar acara yang tersedia.';
@endphp

@section('title', $title.' · UniPath')

@section('content')
    <x-portal.campus-motion />
    <div class="agenda-edition ag-v4 ag-unavailable-page events-page" data-ag-error-state="{{ $isUnavailable ? '503' : '404' }}">
        <div class="ag-v4-shell">
            <section class="ag-unavailable-card{{ $isUnavailable ? ' ag-unavailable-card--error' : '' }}" aria-labelledby="ag-unavailable-title">
                <p class="ag-unavailable-kicker">{{ $kicker }}</p>
                <h1 id="ag-unavailable-title" class="ag-unavailable-title">{{ $title }}</h1>
                <p class="ag-unavailable-intro">{{ $intro }}</p>
                <div class="ag-unavailable-actions">
                    <x-portal.back-link :href="route('portal.events.index')">Kembali ke agenda</x-portal.back-link>
                    <a class="ag-action ag-action--secondary" href="{{ route('portal.events.index', ['periode' => 'lampau']) }}">
                        <span>Lihat arsip agenda</span>
                    </a>
                </div>
            </section>
        </div>
    </div>
@endsection
