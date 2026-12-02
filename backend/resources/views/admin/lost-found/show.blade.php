@extends('layouts.admin-auth')

@section('title', 'Tinjau Laporan Barang')

@section('content')
@include('admin.partials.shell-start')

<x-admin.page-heading title="Tinjau Laporan Barang" description="Periksa informasi laporan, riwayat moderasi, dan klaim sebelum mengambil keputusan.">
    <a class="admin-action" href="{{ route('admin.lost-found.index') }}">Kembali ke daftar</a>
</x-admin.page-heading>

<x-admin.panel title="Informasi barang" heading-id="lost-found-item-heading" class="mt-4">
    <dl class="grid min-w-0 gap-4 sm:grid-cols-2">
        <div><dt class="font-semibold">Nama barang</dt><dd class="mt-1 break-words">{{ $item->title }}</dd></div>
        <div><dt class="font-semibold">Jenis</dt><dd class="mt-1">{{ \App\Models\LostFoundItem::TYPES[$item->item_type] ?? 'Jenis lain' }}</dd></div>
        <div><dt class="font-semibold">Kategori</dt><dd class="mt-1">{{ \App\Models\LostFoundItem::CATEGORIES[$item->category] ?? $item->category }}</dd></div>
        <div><dt class="font-semibold">Status</dt><dd class="mt-1">@include('admin.partials.badge', ['label' => \App\Models\LostFoundItem::STATUSES[$item->status] ?? 'Status lain'])</dd></div>
        <div><dt class="font-semibold">Pelapor</dt><dd class="mt-1">{{ $item->reporter?->name ?? 'Pelapor tidak tersedia' }} ({{ $item->reporter?->role ?? 'peran tidak tersedia' }})</dd></div>
        <div><dt class="font-semibold">Tanggal kejadian</dt><dd class="mt-1"><time datetime="{{ $item->incident_date->toDateString() }}">{{ $item->incident_date->locale('id')->translatedFormat('d M Y') }}</time></dd></div>
        <div><dt class="font-semibold">Lokasi perkiraan</dt><dd class="mt-1 break-words">{{ $item->location_description }}</dd></div>
        <div><dt class="font-semibold">Diajukan</dt><dd class="mt-1"><time datetime="{{ $item->created_at->toIso8601String() }}">{{ $item->created_at->timezone('Asia/Jakarta')->locale('id')->translatedFormat('d M Y, H:i') }} WIB</time></dd></div>
        <div class="sm:col-span-2"><dt class="font-semibold">Deskripsi</dt><dd class="mt-1 whitespace-pre-line break-words">{{ $item->description }}</dd></div>
        @if ($item->rejection_reason)
            <div class="sm:col-span-2"><dt>Alasan penolakan</dt><dd class="whitespace-pre-line">{{ $item->rejection_reason }}</dd></div>
        @endif
        @if ($item->resolution_note)
            <div class="sm:col-span-2"><dt>Catatan serah terima</dt><dd class="whitespace-pre-line">{{ $item->resolution_note }}</dd></div>
        @endif
        @if ($item->reviewed_at)
            <div><dt>Ditinjau oleh</dt><dd>{{ $item->reviewer?->name ?? 'Admin tidak tersedia' }}</dd></div>
            <div><dt>Waktu tinjauan</dt><dd>{{ $item->reviewed_at->timezone('Asia/Jakarta')->locale('id')->translatedFormat('d M Y, H:i') }} WIB</dd></div>
        @endif
    </dl>
    @if ($item->photo_path)
        <div class="mt-4">
            <h3 class="font-semibold">Foto barang privat</h3>
            <img class="mt-2 max-h-80 max-w-full rounded-xl object-contain" src="{{ route('admin.lost-found.photo', $item) }}" alt="Foto barang yang dilaporkan" loading="lazy">
        </div>
    @endif
</x-admin.panel>

@if ($moderationTargets)
    <x-admin.panel title="Tindakan moderasi" heading-id="lost-found-moderation-heading" class="mt-4">
        <p class="mb-3 text-sm">Penerbitan membuat ringkasan laporan terlihat pada daftar publik. Penolakan dan pengarsipan memerlukan alasan. Keputusan tidak dapat dibatalkan melalui alur ini.</p>
        <form method="POST" action="{{ route('admin.lost-found.moderate', $item) }}" class="space-y-3">
            @csrf
            <label for="moderation-status">Tindakan
                <select class="admin-field" id="moderation-status" name="status" required>
                    <option value="">Pilih tindakan</option>
                    @foreach ($moderationTargets as $key => $label)
                        <option value="{{ $key }}" @selected(old('status') === $key)>{{ $label }}</option>
                    @endforeach
                </select>
            </label>
            <label for="moderation-reason">Alasan penolakan/pengarsipan (wajib untuk tindakan tersebut)
                <textarea class="admin-field" id="moderation-reason" name="reason" rows="3" maxlength="2000">{{ old('reason') }}</textarea>
            </label>
            <button class="admin-action admin-action-primary" type="submit">Simpan tindakan</button>
        </form>
    </x-admin.panel>
@endif

<x-admin.panel title="Klaim kepemilikan" heading-id="lost-found-claims-heading" class="mt-4">
    @if ($item->claims->isNotEmpty())
        <div class="space-y-4">
            @foreach ($item->claims as $claim)
                <article class="rounded-xl border border-[var(--admin-border)] p-4">
                    <div class="flex flex-wrap items-center justify-between gap-2">
                        <h3 class="font-semibold">{{ $claim->claimant?->name ?? 'Pengaju tidak tersedia' }} ({{ $claim->claimant?->role ?? 'peran tidak tersedia' }})</h3>
                        @include('admin.partials.badge', ['label' => \App\Models\LostFoundClaim::STATUSES[$claim->status] ?? 'Status lain'])
                    </div>
                    <p class="mt-3 whitespace-pre-line">{{ $claim->evidence_description }}</p>
                    @if ($claim->evidence_photo_path)
                        <div class="mt-3">
                            <p class="text-sm font-semibold">Bukti kepemilikan privat</p>
                            <img class="mt-2 max-h-72 max-w-full rounded-xl object-contain" src="{{ route('admin.lost-found.claim-evidence', $claim) }}" alt="Bukti foto klaim privat" loading="lazy">
                        </div>
                    @endif
                    @if ($claim->rejection_reason)
                        <p class="mt-3 text-sm"><strong>Alasan penolakan:</strong> {{ $claim->rejection_reason }}</p>
                    @endif
                    @if ($claim->reviewed_at)
                        <p class="mt-2 text-sm text-[var(--admin-muted)]">Ditinjau {{ $claim->reviewed_at->timezone('Asia/Jakarta')->locale('id')->translatedFormat('d M Y, H:i') }} WIB oleh {{ $claim->reviewer?->name ?? 'Admin tidak tersedia' }}</p>
                    @endif
                    @if ($claim->histories->isNotEmpty())
                        <ol class="mt-3 space-y-1 border-l-2 border-[var(--admin-border)] pl-3 text-sm">
                            @foreach ($claim->histories as $history)
                                <li><strong>{{ \App\Models\LostFoundClaim::STATUSES[$history->to_status] ?? 'Status diperbarui' }}</strong> · {{ $history->actor?->name ?? 'Pengguna tidak tersedia' }} · {{ $history->changed_at->timezone('Asia/Jakarta')->locale('id')->translatedFormat('d M Y, H:i') }} WIB @if ($history->note) <span class="block whitespace-pre-line">{{ $history->note }}</span> @endif</li>
                            @endforeach
                        </ol>
                    @endif
                    @if ($claim->status === 'pending')
                        <div class="mt-4 flex flex-wrap gap-2">
                            @if ($item->item_type === 'found' && $item->status === 'published' && $approvedClaimCount === 0)
                                <form method="POST" action="{{ route('admin.lost-found.claim-decision', $claim) }}">
                                    @csrf
                                    <input type="hidden" name="status" value="approved">
                                    <button class="admin-action admin-action-primary" type="submit">Setujui klaim</button>
                                </form>
                            @endif
                            <form method="POST" action="{{ route('admin.lost-found.claim-decision', $claim) }}" class="flex flex-wrap items-end gap-2">
                                @csrf
                                <input type="hidden" name="status" value="rejected">
                                <label for="claim-reason-{{ $claim->id }}">Alasan penolakan
                                    <input class="admin-field" id="claim-reason-{{ $claim->id }}" name="reason" type="text" minlength="5" maxlength="2000" required>
                                </label>
                                <button class="admin-action" type="submit">Tolak klaim</button>
                            </form>
                        </div>
                    @endif
                </article>
            @endforeach
        </div>
    @else
        <p class="admin-empty">Belum ada klaim kepemilikan untuk laporan ini.</p>
    @endif

    @if ($item->item_type === 'found' && $item->status === 'published' && $approvedClaimCount === 1)
        <form method="POST" action="{{ route('admin.lost-found.return-confirmation', $item) }}" class="mt-5 space-y-3 border-t border-[var(--admin-border)] pt-4">
            @csrf
            <h3 class="font-semibold">Konfirmasi serah terima fisik</h3>
            <p class="text-sm">Persetujuan klaim tidak menandakan barang sudah diserahkan. Gunakan tindakan ini hanya setelah Admin memastikan serah terima benar-benar berlangsung.</p>
            <label class="flex items-start gap-2"><input class="mt-1" type="checkbox" name="handover_confirmed" value="1" required> Saya mengonfirmasi serah terima fisik telah dilakukan.</label>
            <label for="return-note">Catatan serah terima
                <textarea class="admin-field" id="return-note" name="note" rows="3" minlength="5" maxlength="2000" required></textarea>
            </label>
            <button class="admin-action admin-action-primary" type="submit">Konfirmasi serah terima</button>
        </form>
    @endif
</x-admin.panel>

<x-admin.panel title="Riwayat laporan" heading-id="lost-found-history-heading" class="mt-4">
    @if ($item->histories->isNotEmpty())
        <ol class="space-y-2 border-l-2 border-[var(--admin-border)] pl-4">
            @foreach ($item->histories as $history)
                <li>
                    <strong>{{ \App\Models\LostFoundItem::STATUSES[$history->to_status] ?? 'Status diperbarui' }}</strong>
                    @if ($history->from_status) <span>· sebelumnya {{ \App\Models\LostFoundItem::STATUSES[$history->from_status] ?? 'status lain' }}</span> @endif
                    <span class="block text-sm text-[var(--admin-muted)]">{{ $history->actor?->name ?? 'Pengguna tidak tersedia' }} · {{ $history->changed_at->timezone('Asia/Jakarta')->locale('id')->translatedFormat('d M Y, H:i') }} WIB</span>
                    @if ($history->note) <p class="mt-1 whitespace-pre-line text-sm">{{ $history->note }}</p> @endif
                </li>
            @endforeach
        </ol>
    @else
        <p class="admin-empty">Riwayat status belum tersedia.</p>
    @endif
</x-admin.panel>

@include('admin.partials.shell-end')
@endsection
