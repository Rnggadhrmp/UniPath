@extends('layouts.admin-auth')

@section('title', $event->title)

@section('content')
@include('admin.partials.shell-start')
@include('admin.partials.breadcrumb', ['crumbs' => [['Kegiatan Kampus', route('admin.events.index')]], 'current' => $event->title])
<x-admin.page-heading :title="$event->title" :description="$event->category" />

<x-admin.panel title="Informasi kegiatan" heading-id="event-information">
    <x-slot:trailing>@include('admin.events.status')</x-slot:trailing>
    <div class="mt-4 flex flex-wrap items-start gap-5">
        @if ($event->poster_path)
            <img src="{{ route('admin.events.poster', $event) }}" class="h-auto max-h-96 w-full max-w-64 rounded-lg object-contain" alt="Poster {{ $event->title }}">
        @endif
        <div class="min-w-0 flex-1">
            <dl class="grid gap-3 sm:grid-cols-2">
                <div><dt class="admin-table-caption">Penyelenggara</dt><dd class="break-words">{{ $event->organizer }}</dd></div>
                <div><dt class="admin-table-caption">Lokasi</dt><dd class="break-words">{{ $event->location }}</dd></div>
                @foreach (['Mulai' => $event->starts_at, 'Selesai' => $event->ends_at] as $label => $time)
                    <div><dt class="admin-table-caption">{{ $label }}</dt><dd><time datetime="{{ $time->toIso8601String() }}">{{ $time->timezone(\App\Models\Event::TIMEZONE)->locale('id')->translatedFormat('d F Y, H:i') }} WIB</time></dd></div>
                @endforeach
                @if ($event->building)
                    <div><dt class="admin-table-caption">Gedung terkait</dt><dd><a class="admin-link" href="{{ route('admin.buildings.show', $event->building) }}">{{ $event->building->name }}</a></dd></div>
                @endif
            </dl>
            <h3 class="mt-5 font-bold">Deskripsi</h3>
            <p class="mt-1 whitespace-pre-wrap break-words">{{ $event->description }}</p>
            @if ($event->information_url)
                <a class="admin-link mt-3 inline-flex min-h-11 items-center" href="{{ $event->information_url }}" rel="external">Buka tautan pendaftaran atau informasi</a>
            @endif
        </div>
    </div>
</x-admin.panel>

<div class="mt-4 flex flex-wrap gap-2">
    <a class="admin-action" href="{{ route('admin.events.edit', $event) }}">Edit kegiatan</a>
    <form method="POST" action="{{ route('admin.events.publication', $event) }}">
        @csrf
        @method('PATCH')
        <input type="hidden" name="status" value="{{ $event->status === 'published' ? 'draft' : 'published' }}">
        <button class="admin-action" type="submit">{{ $event->status === 'published' ? 'Kembalikan ke draf' : 'Terbitkan kegiatan' }}</button>
    </form>
    <a class="admin-action" href="{{ route('admin.events.confirm-delete', $event) }}">Hapus kegiatan</a>
    <a class="admin-action" href="{{ route('admin.events.index') }}">Kembali ke daftar</a>
</div>

@include('admin.partials.shell-end')
@endsection
