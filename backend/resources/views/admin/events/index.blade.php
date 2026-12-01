@extends('layouts.admin-auth')

@section('title', 'Kegiatan Kampus')

@section('content')
@include('admin.partials.shell-start')

<x-admin.page-heading title="Kegiatan Kampus" description="Kelola jadwal, informasi, dan publikasi kegiatan kampus." />

<form action="{{ route('admin.events.index') }}" method="GET" class="admin-panel admin-content-panel events-filter">
    <fieldset>
        <legend class="events-filter-title">Cari dan filter kegiatan</legend>
        <div class="admin-filter-fields events-filter-fields">
        <label for="q">Cari kegiatan
            <input class="admin-field" id="q" name="q" type="search" maxlength="180" value="{{ $filters['q'] ?? '' }}" placeholder="Nama atau penyelenggara">
        </label>
        <label for="category">Kategori
            <select class="admin-field" id="category" name="category">
                <option value="">Semua kategori</option>
                @foreach ($categories as $category)
                    <option value="{{ $category }}" @selected(($filters['category'] ?? '') === $category)>{{ $category }}</option>
                @endforeach
            </select>
        </label>
        <label for="status">Status publikasi
            <select class="admin-field" id="status" name="status">
                <option value="">Semua status</option>
                @foreach (\App\Models\Event::STATUSES as $value => $label)
                    <option value="{{ $value }}" @selected(($filters['status'] ?? '') === $value)>{{ $label }}</option>
                @endforeach
            </select>
        </label>
        </div>
        <div class="mt-3 flex flex-wrap items-center gap-2">
            <button class="admin-action admin-action-primary" type="submit">Terapkan filter</button>
            @if (array_filter($filters, fn ($value) => $value !== null && $value !== ''))
                <a class="admin-action" href="{{ route('admin.events.index') }}">Hapus filter</a>
            @endif
        </div>
    </fieldset>
</form>

<section class="admin-panel admin-content-panel mt-5" aria-labelledby="event-list-title">
    <header class="admin-panel-header">
        <div>
            <h2 id="event-list-title">Daftar kegiatan</h2>
            <p class="admin-panel-meta">{{ $events->total() }} kegiatan ditemukan</p>
        </div>
        @if ($events->isNotEmpty())
            <a href="{{ route('admin.events.create') }}" class="admin-action admin-action-primary">Tambah kegiatan</a>
        @endif
    </header>
    @if ($events->isNotEmpty())
        <ul class="mt-4 divide-y divide-[var(--admin-border)]">
            @foreach ($events as $event)
                <li class="grid gap-3 py-4 sm:grid-cols-[minmax(0,1fr)_auto] sm:items-center">
                    <div class="flex min-w-0 items-start gap-3">
                        @if ($event->poster_path)
                            <img class="h-20 w-16 shrink-0 rounded-lg object-cover" src="{{ route('admin.events.poster', $event) }}" alt="" width="64" height="80" loading="lazy">
                        @endif
                        <div class="min-w-0 break-words">
                            <h3><a class="admin-link font-bold" href="{{ route('admin.events.show', $event) }}">{{ $event->title }}</a></h3>
                            <p class="admin-table-caption mt-1">{{ $event->category }} · {{ $event->organizer }}</p>
                            <p class="mt-1 text-sm">
                                <time datetime="{{ $event->starts_at->toIso8601String() }}">{{ $event->starts_at->timezone(\App\Models\Event::TIMEZONE)->locale('id')->translatedFormat('d M Y, H:i') }} WIB</time>
                                · {{ $event->location }}
                            </p>
                        </div>
                    </div>
                    <div class="flex flex-wrap items-center gap-2">
                        @include('admin.events.status')
                        <a class="admin-action" href="{{ route('admin.events.edit', $event) }}" aria-label="Edit {{ $event->title }}">Edit</a>
                    </div>
                </li>
            @endforeach
        </ul>
    @else
        @if ($events->total())
            <p class="admin-empty mt-3">Tidak ada kegiatan di halaman ini.</p>
        @elseif (array_filter($filters, fn ($value) => $value !== null && $value !== ''))
            <div class="admin-empty events-empty mt-3">
                <strong>Tidak ada kegiatan yang cocok.</strong>
                <p class="mt-1">Ubah pencarian atau filter, atau tampilkan kembali semua kegiatan.</p>
                <a class="admin-action mt-3" href="{{ route('admin.events.index') }}">Hapus filter</a>
            </div>
        @else
            <div class="admin-empty events-empty mt-3">
                <strong>Belum ada kegiatan.</strong>
                <p class="mt-1">Tambahkan kegiatan kampus untuk mulai mengelola jadwal dan informasinya.</p>
                <a class="admin-action admin-action-primary mt-3" href="{{ route('admin.events.create') }}">Tambah kegiatan</a>
            </div>
        @endif
    @endif
    {{ $events->links('admin.partials.pagination', ['resourceLabel' => 'kegiatan']) }}
</section>

@include('admin.partials.shell-end')
@endsection
