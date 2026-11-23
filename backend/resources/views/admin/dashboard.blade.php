@extends('layouts.admin-auth')

@section('title', 'Beranda Admin')

@section('content')
<main class="mx-auto min-h-screen max-w-5xl px-4 py-6 sm:px-6 lg:py-10">
    <header class="flex flex-wrap items-center justify-between gap-4 border-b border-slate-200 pb-5">
        <a href="{{ route('admin.dashboard') }}" class="inline-flex min-h-12 items-center gap-3 rounded-lg focus-visible:outline-2 focus-visible:outline-offset-4 focus-visible:outline-indigo-600">
            <span class="grid size-11 place-items-center rounded-2xl bg-indigo-600 text-xl font-bold text-white" aria-hidden="true">U</span>
            <span><span class="block text-lg font-semibold tracking-tight">UniPath</span><span class="block text-xs text-slate-500">Ruang Admin</span></span>
        </a>
        <form method="POST" action="{{ route('admin.logout') }}">
            @csrf
            <button type="submit" class="min-h-12 rounded-xl border border-slate-300 bg-white px-4 text-sm font-semibold text-slate-700 hover:bg-slate-100 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-indigo-600">Keluar</button>
        </form>
    </header>

    <section class="py-10" aria-labelledby="admin-heading">
        <p class="text-sm font-semibold text-indigo-700">Halo, {{ auth('web')->user()->name }}</p>
        <h1 id="admin-heading" class="mt-2 text-3xl font-semibold tracking-tight sm:text-4xl">Fondasi Admin UniPath</h1>
        <p class="mt-3 max-w-2xl text-base leading-7 text-slate-600">Sesi administrator aktif. Area ini menjadi titik awal pengelolaan web UniPath.</p>

        <div class="mt-8 max-w-2xl rounded-2xl border border-amber-200 bg-amber-50 p-5 sm:p-6" role="note">
            <div class="flex items-start gap-3">
                <span class="mt-0.5 rounded-full bg-amber-100 px-3 py-1 text-xs font-bold tracking-wide text-amber-900">SIMULASI</span>
                <div>
                    <h2 class="font-semibold text-amber-950">Data contoh untuk demonstrasi</h2>
                    <p class="mt-1 text-sm leading-6 text-amber-900">Informasi UniPath yang tersedia saat ini adalah data simulasi dan bukan inventaris resmi Universitas Negeri Padang.</p>
                </div>
            </div>
        </div>

        <div class="mt-8 rounded-2xl border border-slate-200 bg-white p-5 sm:p-6">
            <h2 class="text-lg font-semibold">Dashboard sedang disiapkan</h2>
            <p class="mt-2 text-sm leading-6 text-slate-600">Fondasi autentikasi web telah tersedia. Halaman ini belum menampilkan statistik atau menyediakan perubahan data.</p>
        </div>
    </section>
</main>
@endsection
