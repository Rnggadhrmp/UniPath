@extends('layouts.admin-auth')

@section('title', 'Akses Ditolak')

@section('content')
@php
    $graphEditorLocked = request()->routeIs('admin.buildings.floors.editor', 'admin.buildings.floors.editor.save')
        && \Illuminate\Support\Facades\Gate::allows('use-admin-web-session');
@endphp
<main class="flex min-h-screen items-center justify-center px-4 py-10">
    <section class="w-full max-w-lg rounded-3xl border border-slate-200 bg-white p-7 text-center shadow-sm sm:p-10" aria-labelledby="forbidden-heading">
        <p class="text-sm font-semibold text-indigo-700">403 · Akses terbatas</p>
        <h1 id="forbidden-heading" class="mt-3 text-2xl font-semibold tracking-tight">{{ $graphEditorLocked ? 'Editor navigasi tidak tersedia' : 'Halaman ini khusus admin' }}</h1>
        <p class="mt-3 text-sm leading-6 text-slate-600">{{ $graphEditorLocked ? 'Editor hanya tersedia untuk lantai nonaktif pada gedung draf yang dapat dikelola.' : 'Akun Anda tidak memiliki akses ke ruang administrasi UniPath.' }}</p>
        <a href="{{ $graphEditorLocked ? route('admin.buildings.index') : url('/') }}" class="mt-6 inline-flex min-h-12 items-center justify-center rounded-xl bg-indigo-600 px-5 text-sm font-semibold text-white hover:bg-indigo-700 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-indigo-700">{{ $graphEditorLocked ? 'Kembali ke daftar gedung' : 'Kembali' }}</a>
    </section>
</main>
@endsection
