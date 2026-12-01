@extends('layouts.admin-auth')
@section('title', 'Pelaporan Kampus')
@section('content')
@include('admin.partials.shell-start')
<x-admin.page-heading title="Pelaporan Kampus" description="Tinjau laporan fasilitas yang masuk dan catat tindak lanjutnya." />
<form method="get" class="admin-panel admin-content-panel mb-4 grid gap-3 sm:grid-cols-2 lg:grid-cols-5">
    <label class="admin-field">Cari laporan<input name="q" value="{{ $filters['q'] ?? '' }}" maxlength="160"></label>
    <label class="admin-field">Status<select name="status"><option value="">Semua status</option>@foreach($labels as $key => $label)<option value="{{ $key }}" @selected(($filters['status'] ?? '') === $key)>{{ $label }}</option>@endforeach</select></label>
    <label class="admin-field">Kategori<select name="category"><option value="">Semua kategori</option>@foreach($categories as $id => $name)<option value="{{ $id }}" @selected(($filters['category'] ?? '') == $id)>{{ $name }}</option>@endforeach</select></label>
    <label class="admin-field">Gedung<select name="building"><option value="">Semua gedung</option>@foreach($buildings as $id => $name)<option value="{{ $id }}" @selected(($filters['building'] ?? '') == $id)>{{ $name }}</option>@endforeach</select></label>
    <label class="admin-field">Tanggal pengajuan<input type="date" name="date" value="{{ $filters['date'] ?? '' }}"></label>
    <div class="flex items-center gap-2"><button class="admin-action">Terapkan filter</button><a href="{{ route('admin.reports.index') }}">Bersihkan</a></div>
</form>
<section class="admin-panel admin-content-panel">
    @forelse($reports as $report)
        <article class="border-b border-slate-200 py-4 last:border-0">
            <div class="flex flex-wrap items-start justify-between gap-3">
                <div><h2 class="font-semibold"><a href="{{ route('admin.reports.show', $report) }}">{{ $report->title }}</a></h2>
                    <p class="text-sm text-slate-600">{{ $report->category?->name ?? 'Kategori tidak tersedia' }} · {{ $report->created_at->timezone('Asia/Jakarta')->locale('id')->translatedFormat('d M Y, H:i') }} WIB</p>
                    <p class="text-sm">{{ $report->room?->name ?? $report->location_detail ?? $report->building?->name ?? 'Lokasi belum dirinci' }}</p>
                </div>
                @if($report->attachments->first())
                    <img class="h-16 w-20 rounded-lg object-cover" src="{{ route('admin.reports.attachments.show', [$report, $report->attachments->first()]) }}" alt="Lampiran laporan">
                @endif
                <span class="rounded-full bg-violet-50 px-3 py-1 text-sm">{{ $labels[$report->status] ?? $report->status }}</span>
            </div>
        </article>
    @empty
        <div class="py-12 text-center"><h2 class="font-semibold">Belum ada laporan masuk</h2><p class="text-sm text-slate-600">Laporan fasilitas akan tampil di sini setelah diajukan.</p></div>
    @endforelse
    {{ $reports->links() }}
</section>
@include('admin.partials.shell-end')
@endsection
