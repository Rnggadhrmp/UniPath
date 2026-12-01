@extends('layouts.admin-auth')
@section('title', $report->title)
@section('content')
@include('admin.partials.shell-start')
@include('admin.partials.breadcrumb', ['crumbs' => [['Pelaporan Kampus', route('admin.reports.index')]], 'current' => 'Detail laporan'])
<x-admin.page-heading :title="$report->title" :description="$report->category?->name ?? 'Kategori tidak tersedia'" />
<div class="grid gap-4 xl:grid-cols-[minmax(0,1.4fr)_minmax(18rem,.8fr)]">
    <section class="admin-panel admin-content-panel space-y-4">
        <p class="whitespace-pre-line">{{ $report->description }}</p>
        <dl class="grid gap-3 sm:grid-cols-2">
            <div><dt class="text-sm text-slate-600">Pelapor</dt><dd>{{ $report->reporter?->name ?? 'Akun tidak tersedia' }}</dd></div>
            <div><dt class="text-sm text-slate-600">Diajukan</dt><dd>{{ $report->created_at->timezone('Asia/Jakarta')->locale('id')->translatedFormat('d M Y, H:i') }} WIB</dd></div>
            <div><dt class="text-sm text-slate-600">Lokasi</dt><dd>{{ $report->room?->name ?? $report->location_detail ?? 'Lokasi belum dirinci' }}</dd></div>
            <div><dt class="text-sm text-slate-600">Status</dt><dd>{{ $labels[$report->status] ?? $report->status }}</dd></div>
        </dl>
        @if($report->rejection_reason)<p><strong>Alasan penolakan</strong><br>{{ $report->rejection_reason }}</p>@endif
        @if($report->resolution_note)<p><strong>Catatan penyelesaian</strong><br>{{ $report->resolution_note }}</p>@endif
        @foreach($report->attachments as $attachment)
            <figure><img class="max-h-96 rounded-xl" src="{{ route('admin.reports.attachments.show', [$report, $attachment]) }}" alt="Lampiran foto laporan"><figcaption class="text-sm">Foto laporan</figcaption></figure>
        @endforeach
    </section>
    <aside class="space-y-4">
        @if($next)
            <form method="post" action="{{ route('admin.reports.transition', $report) }}" class="admin-panel admin-content-panel space-y-3">
                @csrf
                <h2 class="font-semibold">Tindak lanjuti laporan</h2>
                <label class="admin-field">Perubahan status<select name="status" required>@foreach($next as $status => $label)<option value="{{ $status }}">{{ $label }}</option>@endforeach</select></label>
                <label class="admin-field">Catatan<textarea name="note" rows="3" maxlength="2000"></textarea></label>
                <label class="admin-field">Alasan penolakan<textarea name="reason" rows="3" minlength="5" maxlength="2000"></textarea></label>
                <label class="admin-field">Catatan penyelesaian<textarea name="resolution_note" rows="3" minlength="5" maxlength="2000"></textarea></label>
                <button class="admin-action">Simpan tindak lanjut</button>
                <p class="text-sm text-slate-600">Perubahan status dan catatan akan dicatat dalam riwayat laporan.</p>
            </form>
        @endif
        <section class="admin-panel admin-content-panel"><h2 class="font-semibold">Riwayat status</h2><ol class="mt-3 space-y-4">
            @foreach($report->statusHistories->sortBy('changed_at') as $history)
                <li class="border-l-2 border-violet-300 pl-3">
                    <p class="font-medium">{{ $labels[$history->to_status] ?? $history->to_status }}</p>
                    <p class="text-sm text-slate-600">{{ $history->actor?->name ?? 'Sistem' }} · {{ $history->changed_at->timezone('Asia/Jakarta')->locale('id')->translatedFormat('d M Y, H:i') }} WIB</p>
                    @if($history->note)<p class="mt-1">{{ $history->note }}</p>@endif
                </li>
            @endforeach
        </ol></section>
    </aside>
</div>
@include('admin.partials.shell-end')
@endsection
