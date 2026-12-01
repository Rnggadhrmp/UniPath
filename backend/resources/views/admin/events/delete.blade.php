@extends('layouts.admin-auth')

@section('title', 'Konfirmasi penghapusan kegiatan')

@section('content')
@include('admin.partials.shell-start')
@include('admin.partials.breadcrumb', ['crumbs' => [
    ['Kegiatan Kampus', route('admin.events.index')],
    [$event->title, route('admin.events.show', $event)],
], 'current' => 'Konfirmasi penghapusan'])

<x-admin.page-heading title="Hapus kegiatan" />
<div class="admin-panel admin-content-panel">
    <p>Kegiatan <strong class="break-words">{{ $event->title }}</strong> dan posternya akan dihapus permanen.</p>
    <form class="mt-4 flex flex-wrap gap-2" action="{{ route('admin.events.destroy', $event) }}" method="POST">
        @csrf
        @method('DELETE')
        <button class="admin-action font-bold text-red-800" type="submit">Ya, hapus kegiatan</button>
        <a class="admin-action" href="{{ route('admin.events.show', $event) }}">Batal</a>
    </form>
</div>

@include('admin.partials.shell-end')
@endsection
