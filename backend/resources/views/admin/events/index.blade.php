@extends('layouts.admin-auth')

@section('title', 'Kegiatan Kampus')

@section('content')
@include('admin.partials.shell-start')

@php
    $hasActiveFilter = (bool) array_filter($filters, fn ($value) => $value !== null && $value !== '');
    $pageCollection = $events->getCollection();
    $workflow = \App\Models\EventRegistrationSetting::enabled();
    $managed = $workflow ? \App\Models\EventRegistrationSetting::whereIn('event_id', $pageCollection->pluck('id'))->pluck('event_id') : collect();
    $pagePublished = $pageCollection->where('status', 'published')->count();
    $pageDraft = $pageCollection->where('status', 'draft')->count();
@endphp

<div class="ev-root">
    {{-- 1. UniPath Editorial Hero Banner --}}
    <header class="dash-hero">
        <div class="dash-hero-copy">
            <p class="dash-eyebrow">Layanan kampus · Kegiatan Kampus</p>
            <h1>Kegiatan Kampus</h1>
            <p>Kelola jadwal, poster, informasi, dan publikasi kegiatan kampus dalam waktu WIB.</p>
        </div>
        <div class="ev-hero-actions">
            <svg class="dash-hero-motif" viewBox="0 0 184 64" fill="none" aria-hidden="true" focusable="false">
                <path d="M18 16H94M18 16V48H118M18 32H74V48M74 32H138M118 48H164" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round" opacity="0.72"/>
                <circle cx="138" cy="32" r="3.5" stroke="currentColor" stroke-width="1.5" fill="none"/>
                <circle cx="164" cy="48" r="4" stroke="currentColor" stroke-width="1.5" fill="none"/>
                <circle cx="94" cy="16" r="2.5" fill="currentColor" opacity="0.7"/>
            </svg>
            @if($workflow)
            <a class="admin-action" href="{{ route('admin.agenda.submissions') }}">Verifikasi agenda ({{ \App\Models\EventSubmission::whereStatus('pending')->count() }})</a>
            @endif
            <a href="{{ route('admin.events.create') }}" class="admin-action admin-action-primary">Tambah kegiatan</a>
        </div>
    </header>

    {{-- 2. Summary Metrics Ribbon --}}
    <section class="ev-summary-bar" aria-label="Ringkasan daftar kegiatan">
        <div class="ev-summary-item">
            <p class="ev-summary-kicker">Total kegiatan</p>
            <p class="ev-summary-val">{{ number_format($events->total(), 0, ',', '.') }} kegiatan <span>· {{ $hasActiveFilter ? 'Sesuai filter aktif' : 'Tersimpan di sistem' }}</span></p>
        </div>
        <div class="ev-summary-item">
            <p class="ev-summary-kicker">Terbit publik (halaman ini)</p>
            <p class="ev-summary-val">{{ number_format($pagePublished, 0, ',', '.') }} terbit <span>· Tampil di Agenda Kampus</span></p>
        </div>
        <div class="ev-summary-item">
            <p class="ev-summary-kicker">Menunggu publikasi (halaman ini)</p>
            <p class="ev-summary-val">{{ number_format($pageDraft, 0, ',', '.') }} draf <span>· Dapat diterbitkan via Detail</span></p>
        </div>
    </section>

    {{-- 3. Single-Row Search & Filter Toolbar --}}
    <form action="{{ route('admin.events.index') }}" method="GET" class="ev-filter-bar" aria-label="Cari dan filter kegiatan">
        <div class="ev-filter-row">
            <div class="ev-filter-field">
                <label for="q">Cari kegiatan</label>
                <input class="admin-field" id="q" name="q" type="search" maxlength="180" value="{{ $filters['q'] ?? '' }}" placeholder="Nama atau penyelenggara...">
            </div>
            <div class="ev-filter-field">
                <label for="category">Kategori</label>
                <select class="admin-field" id="category" name="category">
                    <option value="">Semua kategori</option>
                    @foreach ($categories as $category)
                        <option value="{{ $category }}" @selected(($filters['category'] ?? '') === $category)>{{ $category }}</option>
                    @endforeach
                </select>
            </div>
            <div class="ev-filter-field">
                <label for="status">Status publikasi</label>
                <select class="admin-field" id="status" name="status">
                    <option value="">Semua status</option>
                    @foreach (\App\Models\Event::STATUSES as $value => $label)
                        <option value="{{ $value }}" @selected(($filters['status'] ?? '') === $value)>{{ $label }}</option>
                    @endforeach
                </select>
            </div>
            <div class="ev-filter-actions">
                <button class="admin-action admin-action-primary" type="submit">Terapkan filter</button>
                @if ($hasActiveFilter)
                    <a class="admin-action" href="{{ route('admin.events.index') }}">Hapus</a>
                @endif
            </div>
        </div>
    </form>

    {{-- 4. Editorial Event Listing Card --}}
    <section class="dash-card" aria-labelledby="event-list-title">
        <header class="dash-card-head">
            <h2 id="event-list-title">Daftar kegiatan</h2>
            <p class="dash-card-meta">{{ number_format($events->total(), 0, ',', '.') }} kegiatan · urut menurut waktu mulai (WIB)</p>
        </header>
        <div class="ev-editorial-rule" aria-hidden="true"></div>

        @if ($events->isNotEmpty())
            <ul class="ev-list">
                @foreach ($events as $event)
                    @php
                        $startWib = $event->starts_at->timezone(\App\Models\Event::TIMEZONE)->locale('id');
                        $endWib = $event->ends_at->timezone(\App\Models\Event::TIMEZONE)->locale('id');
                        $sameDay = $startWib->toDateString() === $endWib->toDateString();
                        $timeRange = $sameDay
                            ? $startWib->format('H.i').' – '.$endWib->format('H.i').' WIB'
                            : $startWib->translatedFormat('d M, H.i').' – '.$endWib->translatedFormat('d M, H.i').' WIB';
                    @endphp
                    <li class="ev-row">
                        <div class="ev-date-box {{ $event->status === 'published' ? 'ev-date-box--published' : '' }}" aria-hidden="true">
                            <span class="ev-date-day">{{ $startWib->format('d') }}</span>
                            <span class="ev-date-month">{{ mb_strtoupper($startWib->translatedFormat('M')) }}</span>
                        </div>

                        <div class="ev-thumb" aria-hidden="true">
                            @if ($event->poster_path)
                                <img src="{{ route('admin.events.poster', $event) }}" alt="" width="52" height="56" loading="lazy">
                            @else
                                <span>—</span>
                            @endif
                        </div>

                        <div class="ev-row-main">
                            <h3>
                                <a class="ev-row-title" href="{{ route('admin.events.show', $event) }}">{{ $event->title }}</a>
                            </h3>
                            <p class="ev-row-sub">{{ $event->category }} · {{ $event->organizer }}</p>
                        </div>

                        <div class="ev-row-schedule">
                            <time class="ev-row-time" datetime="{{ $event->starts_at->toIso8601String() }}">{{ $timeRange }}</time>
                            <p class="ev-row-loc">{{ $event->location }}</p>
                        </div>

                        <div class="ev-row-actions">
                            @include('admin.events.status')
                            @if($managed->contains($event->id))
                            <a class="admin-action" href="{{ route('admin.agenda.participants',$event->public_id) }}">Kelola</a>
                            @else
                            <a class="admin-action" href="{{ route('admin.events.edit', $event) }}" aria-label="Edit {{ $event->title }}">Edit</a>
                            @endif
                            <a class="ev-detail-link" href="{{ route('admin.events.show', $event) }}">Detail <span aria-hidden="true">→</span></a>
                        </div>
                    </li>
                @endforeach
            </ul>

            <div class="ev-list-footer">
                <span>Menampilkan {{ $events->firstItem() }}–{{ $events->lastItem() }} dari {{ number_format($events->total(), 0, ',', '.') }} kegiatan (Poster bersifat opsional).</span>
                <div>{{ $events->links('admin.partials.pagination', ['resourceLabel' => 'kegiatan']) }}</div>
            </div>
        @else
            @if ($events->total())
                <div class="admin-empty events-empty">
                    <strong>Tidak ada kegiatan di halaman ini.</strong>
                    <a class="admin-action mt-3" href="{{ route('admin.events.index') }}">Kembali ke halaman pertama</a>
                </div>
            @elseif ($hasActiveFilter)
                <div class="admin-empty events-empty">
                    <strong>Tidak ada kegiatan yang cocok.</strong>
                    <p class="mt-1">Ubah pencarian atau filter, atau tampilkan kembali semua kegiatan.</p>
                    <a class="admin-action mt-3" href="{{ route('admin.events.index') }}">Hapus filter</a>
                </div>
            @else
                <div class="admin-empty events-empty">
                    <strong>Belum ada kegiatan.</strong>
                    <p class="mt-1">Tambahkan kegiatan kampus untuk mulai mengelola jadwal dan informasinya.</p>
                    <a class="admin-action admin-action-primary mt-3" href="{{ route('admin.events.create') }}">Tambah kegiatan</a>
                </div>
            @endif
        @endif
    </section>
</div>

@include('admin.partials.shell-end')
@endsection
