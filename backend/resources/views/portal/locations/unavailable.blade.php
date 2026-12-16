@extends('layouts.portal')

@php
    $isUnavailable = (bool) ($serviceUnavailable ?? false);
    $title = $isUnavailable ? 'Informasi lokasi belum bisa dimuat' : 'Gedung tidak ditemukan';
    $statusBadge = $isUnavailable ? 'HTTP 503 · Layanan sementara tidak tersedia' : 'HTTP 404 · Lokasi tidak ditemukan';
    $message = $isUnavailable
        ? 'Silakan coba lagi nanti.'
        : 'Periksa tautan atau lihat daftar gedung yang tersedia untuk publik.';
@endphp

@section('title', $title.' · UniPath')

@section('content')
    <x-portal.campus-motion />
    <div class="location-edition location-edition-unavailable loc-v4">
        <div class="loc-v4-shell">
            <div class="loc-unavailable-wrap">
                <section @class([
                    'loc-unavailable-card',
                    'loc-unavailable-card-503' => $isUnavailable,
                    'loc-unavailable-card-404' => ! $isUnavailable,
                ]) aria-labelledby="loc-unavailable-heading" role="{{ $isUnavailable ? 'alert' : 'status' }}">
                    <div class="loc-unavailable-actions">
                        <x-portal.back-link :href="route('portal.locations.index')">Kembali ke daftar gedung</x-portal.back-link>
                    </div>
                    <div class="loc-unavailable-head">
                        <p class="loc-eyebrow">Lokasi kampus</p>
                        <span @class([
                            'loc-status-pill',
                            'loc-status-pill-error' => $isUnavailable,
                            'loc-status-pill-neutral' => ! $isUnavailable,
                        ])>{{ $statusBadge }}</span>
                    </div>

                    <h1 id="loc-unavailable-heading">{{ $title }}</h1>
                    <p class="loc-unavailable-copy">{{ $message }}</p>
                </section>
            </div>
        </div>
    </div>
@endsection
