@extends('layouts.portal')

@section('title', 'Detail klaim saya · UniPath')

@section('content')
    <article class="shell events-page student-service report-page lf-edition">
        <x-portal.back-link :href="route('portal.lost-found.claims')">Kembali ke klaim saya</x-portal.back-link>
        <header class="events-heading lf-heading lf-personal">
            @include('portal.lost-found.illustration', ['category' => 'documents'])
            <p class="eyebrow">Lost &amp; Found pribadi</p>
            <h1>Detail klaim</h1>
            @if ($claim->item)
                <p class="intro">{{ $claim->item->title }}</p>
            @endif
            <span class="event-status" data-lf-status="{{ $claim->status }}">{{ \App\Models\LostFoundClaim::STATUSES[$claim->status] ?? 'Status tidak tersedia' }}</span>
        </header>
        <dl class="event-facts lf-card">
            <dt>Referensi klaim</dt>
            <dd>{{ $claim->public_id }}</dd>
            <dt>Diajukan</dt>
            <dd>@include('portal.reports.date', ['date' => $claim->created_at])</dd>
            @if ($claim->reviewed_at)
                <dt>Terakhir ditinjau</dt>
                <dd>@include('portal.reports.date', ['date' => $claim->reviewed_at])</dd>
            @elseif ($claim->updated_at && $claim->created_at && $claim->updated_at->gt($claim->created_at))
                <dt>Terakhir diperbarui</dt>
                <dd>@include('portal.reports.date', ['date' => $claim->updated_at])</dd>
            @endif
            <dt>Referensi barang</dt>
            <dd>{{ $claim->item?->public_id ?? 'Informasi barang tidak tersedia.' }}</dd>
        </dl>
        <nav class="event-filters lf-tabs" aria-label="Layanan Lost &amp; Found pribadi">
            <a href="{{ route('portal.lost-found.mine') }}">Laporan Saya</a>
            <a href="{{ route('portal.lost-found.claims') }}" aria-current="page">Klaim Saya</a>
        </nav>
    </article>
@endsection
