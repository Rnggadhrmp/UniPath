@extends('layouts.admin-auth')

@section('title', 'Tinjau Laporan Barang')

@php
    $isFound = $item->item_type === 'found';
    $typeLabel = \App\Models\LostFoundItem::TYPES[$item->item_type] ?? 'Jenis lain';
    $categoryLabel = \App\Models\LostFoundItem::CATEGORIES[$item->category] ?? $item->category;
    $statusLabel = \App\Models\LostFoundItem::STATUSES[$item->status] ?? 'Status lain';
    $createdWib = $item->created_at->timezone('Asia/Jakarta');
    $reviewedWib = $item->reviewed_at?->timezone('Asia/Jakarta');
    $resolvedWib = $item->resolved_at?->timezone('Asia/Jakarta');
    $pendingClaimCount = $item->claims->where('status', 'pending')->count();
    $isPubliclyVisible = $item->status === 'published' && $approvedClaimCount === 0;
    $canConfirmHandover = $isFound && $item->status === 'published' && $approvedClaimCount === 1;
    $hasBlockingClaimsForArchive = $item->claims->whereIn('status', ['pending', 'approved'])->isNotEmpty();

    $visibilityLabel = match (true) {
        $isPubliclyVisible => 'Tampil di daftar publik',
        $item->status === 'published' && $approvedClaimCount > 0 => 'Disembunyikan (klaim disetujui)',
        default => 'Privat · Tidak tampil publik',
    };
    $visibilitySub = match (true) {
        $isPubliclyVisible => 'Ringkasan terlihat pada halaman publik',
        $item->status === 'published' && $approvedClaimCount > 0 => 'Menunggu konfirmasi serah terima fisik',
        default => 'Hanya dapat dilihat pelapor dan Admin',
    };

    $reporterRoleLabel = match ($item->reporter?->role) {
        'student' => 'Mahasiswa',
        'lecturer' => 'Dosen',
        'admin' => 'Administrator',
        default => $item->reporter?->role ?? 'Peran tidak tersedia',
    };

    $heroStatusPill = match ($item->status) {
        'submitted' => 'cm-hero-pill--warning',
        'published' => 'cm-hero-pill--positive',
        'resolved' => 'cm-hero-pill--indigo',
        'rejected' => 'cm-hero-pill--danger',
        default => '',
    };
    $statusBadgeClass = match ($item->status) {
        'submitted' => 'dash-badge-dot--warning',
        'published' => 'dash-badge-dot--positive',
        'resolved' => 'res-badge--reviewing',
        'rejected' => 'res-badge--danger',
        default => '',
    };
@endphp

@section('content')
@include('admin.partials.shell-start', ['localErrorSummary' => true])

<div class="cm-root lf-root">
    {{-- Back Navigation --}}
    <a class="ev-back-link" href="{{ route('admin.lost-found.index') }}">← Kembali ke daftar barang hilang &amp; temuan</a>

    {{-- 1. Signature Deep Plum Hero Banner --}}
    <header class="cm-detail-hero">
        <div class="cm-detail-hero-copy">
            <p class="cm-detail-eyebrow">Moderasi · {{ $typeLabel }} · {{ $item->public_id }}</p>
            <h1>{{ $item->title }}</h1>
            <p class="cm-detail-desc">{{ $categoryLabel }} · {{ $item->location_description }}</p>
            <div class="cm-detail-pills">
                <span class="cm-hero-pill {{ $isFound ? 'cm-hero-pill--sky' : 'cm-hero-pill--danger' }}">{{ $typeLabel }}</span>
                <span class="cm-hero-pill {{ $heroStatusPill }}">{{ $statusLabel }}</span>
                <span class="cm-hero-pill {{ $isPubliclyVisible ? 'cm-hero-pill--positive' : '' }}">{{ $visibilityLabel }}</span>
                @if ($isFound)
                    <span class="cm-hero-pill">{{ $item->claims->count() }} klaim</span>
                @endif
            </div>
        </div>

        <div class="cm-detail-hero-right">
            <svg class="cm-detail-schematic" viewBox="0 0 196 62" fill="none" aria-hidden="true">
                <rect x="14" y="12" width="66" height="38" rx="6" stroke="currentColor" stroke-width="1.4" />
                <path d="M14 25H80M47 12V25" stroke="currentColor" stroke-width="1.2" opacity="0.6" />
                <path d="M80 31H124" stroke="currentColor" stroke-width="1.4" stroke-dasharray="3 3" />
                <circle cx="152" cy="29" r="15" stroke="#a5b4fc" stroke-width="1.5" fill="rgb(165 180 252 / 0.14)" />
                <path d="M163 40L174 51" stroke="#f6bd75" stroke-width="2" stroke-linecap="round" />
                <circle cx="152" cy="29" r="4" fill="#34d399" opacity="0.85" />
            </svg>
        </div>
    </header>

    {{-- 2. 4-Column Key Facts Strip --}}
    <dl class="cm-summary-bar" aria-label="Ringkasan laporan barang">
        <div class="cm-summary-item">
            <dt class="cm-summary-kicker">Pelapor</dt>
            <dd class="cm-summary-val">{{ $item->reporter?->name ?? 'Pelapor tidak tersedia' }}</dd>
            <dd class="cm-summary-sub">{{ $reporterRoleLabel }}</dd>
        </div>
        <div class="cm-summary-item">
            <dt class="cm-summary-kicker">Tanggal Kejadian</dt>
            <dd class="cm-summary-val">
                <time datetime="{{ $item->incident_date->toDateString() }}">{{ $item->incident_date->locale('id')->translatedFormat('d M Y') }}</time>
            </dd>
            <dd class="cm-summary-sub">Diajukan {{ $createdWib->locale('id')->translatedFormat('d M Y, H:i') }} WIB</dd>
        </div>
        <div class="cm-summary-item">
            <dt class="cm-summary-kicker">Visibilitas Publik</dt>
            <dd class="cm-summary-val">{{ $isPubliclyVisible ? 'Terlihat publik' : 'Privat / internal' }}</dd>
            <dd class="cm-summary-sub">{{ $visibilitySub }}</dd>
        </div>
        <div class="cm-summary-item">
            <dt class="cm-summary-kicker">Klaim Kepemilikan</dt>
            <dd class="cm-summary-val">{{ $isFound ? $item->claims->count().' klaim' : 'Tidak berlaku' }}</dd>
            <dd class="cm-summary-sub">
                @if ($isFound)
                    {{ $approvedClaimCount }} disetujui · {{ $pendingClaimCount }} menunggu
                @else
                    Klaim hanya untuk barang temuan
                @endif
            </dd>
        </div>
    </dl>

    @include('admin.lost-found.photos')

    {{-- 3. Two-Column Main Workspace (Left: Details, Claims, Item History · Right: Moderation & Handover) --}}
    <div class="res-detail-grid">
        <div class="res-stack">
            {{-- 3A. Item Information & Private Photo --}}
            <section class="dash-card" aria-labelledby="lost-found-item-heading">
                <div class="dash-card-header">
                    <div>
                        <h2 id="lost-found-item-heading">Informasi barang</h2>
                        <p class="dash-card-sub">Detail laporan barang beserta lokasi perkiraan dan foto privat</p>
                    </div>
                    <span class="dash-badge-dot {{ $statusBadgeClass }}">{{ $statusLabel }}</span>
                </div>

                <div class="ev-editorial-rule" aria-hidden="true"></div>

                <p class="rep-desc-body">{{ $item->description }}</p>

                <dl class="ev-detail-meta">
                    <div>
                        <dt>Jenis Laporan</dt>
                        <dd>
                            <span class="lf-type-pill {{ $isFound ? 'lf-type-pill--found' : 'lf-type-pill--lost' }}">{{ $typeLabel }}</span>
                        </dd>
                    </div>
                    <div>
                        <dt>Kategori</dt>
                        <dd>{{ $categoryLabel }}</dd>
                    </div>
                    <div class="ev-form-wide">
                        <dt>Lokasi Perkiraan</dt>
                        <dd>{{ $item->location_description }}</dd>
                    </div>
                    @if ($reviewedWib)
                        <div>
                            <dt>Ditinjau Oleh</dt>
                            <dd>{{ $item->reviewer?->name ?? 'Admin tidak tersedia' }}</dd>
                        </div>
                        <div>
                            <dt>Waktu Tinjauan (WIB)</dt>
                            <dd class="tabular-nums">{{ $reviewedWib->locale('id')->translatedFormat('d M Y, H:i') }} WIB</dd>
                        </div>
                    @endif
                    @if ($resolvedWib)
                        <div class="ev-form-wide">
                            <dt>Waktu Konfirmasi Serah Terima (WIB)</dt>
                            <dd class="tabular-nums">{{ $resolvedWib->locale('id')->translatedFormat('d M Y, H:i') }} WIB</dd>
                        </div>
                    @endif
                </dl>

                @if ($item->rejection_reason)
                    <div class="cm-quiet-alert">
                        <strong>Alasan penolakan:</strong>
                        <p class="mt-1 whitespace-pre-line">{{ $item->rejection_reason }}</p>
                    </div>
                @endif

                @if ($item->resolution_note)
                    <div class="rep-quiet-success">
                        <strong>Catatan serah terima fisik:</strong>
                        <p class="mt-1 whitespace-pre-line">{{ $item->resolution_note }}</p>
                    </div>
                @endif

                @foreach($item->item_media['fields'] ?? [] as $key => $value)
                    <p><strong>{{ \App\Services\LostFoundMedia::LABELS[$key] }}</strong> — {{ $value }}</p>
                @endforeach
                @if ($item->photo_path)
                    <figure class="rep-photo-card">
                        <img src="{{ route('admin.lost-found.photo', $item) }}" alt="Foto barang yang dilaporkan" loading="lazy">
                        <figcaption>Foto barang privat — hanya dapat diakses oleh Admin dan tidak ditampilkan pada halaman publik.</figcaption>
                    </figure>
                @endif
            </section>

            {{-- 3B. Ownership Claims Review Panel --}}
            <section class="dash-card" aria-labelledby="lost-found-claims-heading">
                <div class="dash-card-header">
                    <div>
                        <h2 id="lost-found-claims-heading">Klaim kepemilikan</h2>
                        <p class="dash-card-sub">Bukti kepemilikan privat yang diajukan pemohon untuk barang temuan</p>
                    </div>
                    <span class="dash-badge-dot {{ $pendingClaimCount > 0 ? 'dash-badge-dot--warning' : '' }}">
                        {{ $item->claims->count() }} klaim
                    </span>
                </div>

                <div class="ev-editorial-rule" aria-hidden="true"></div>

                @if ($item->claims->isNotEmpty())
                    <div class="lf-claim-list">
                        @foreach ($item->claims as $claim)
                            @php
                                $claimStatusLabel = \App\Models\LostFoundClaim::STATUSES[$claim->status] ?? 'Status lain';
                                $claimStatusClass = match ($claim->status) {
                                    'pending' => 'dash-badge-dot--warning',
                                    'approved' => 'dash-badge-dot--positive',
                                    'returned' => 'res-badge--reviewing',
                                    'rejected' => 'res-badge--danger',
                                    default => '',
                                };
                                $claimRoleLabel = match ($claim->claimant?->role) {
                                    'student' => 'Mahasiswa',
                                    'lecturer' => 'Dosen',
                                    'admin' => 'Administrator',
                                    default => $claim->claimant?->role ?? 'Peran tidak tersedia',
                                };
                            @endphp
                            <article class="lf-claim-card">
                                <div class="lf-claim-head">
                                    <div>
                                        <h3>{{ $claim->claimant?->name ?? 'Pengaju tidak tersedia' }}</h3>
                                        <p class="lf-claim-role">{{ $claimRoleLabel }} · Diajukan {{ $claim->created_at->timezone('Asia/Jakarta')->locale('id')->translatedFormat('d M Y, H:i') }} WIB</p>
                                    </div>
                                    <span class="dash-badge-dot {{ $claimStatusClass }}">{{ $claimStatusLabel }}</span>
                                </div>

                                <p class="rep-desc-body">{{ $claim->evidence_description }}</p>

                                @if ($claim->evidence_photo_path)
                                    <figure class="rep-photo-card">
                                        <img src="{{ route('admin.lost-found.claim-evidence', $claim) }}" alt="Bukti foto klaim privat" loading="lazy">
                                        <figcaption>Bukti kepemilikan privat — akses terbatas untuk verifikasi Admin.</figcaption>
                                    </figure>
                                @endif

                                @if ($claim->rejection_reason)
                                    <div class="cm-quiet-alert">
                                        <strong>Alasan penolakan klaim:</strong> {{ $claim->rejection_reason }}
                                    </div>
                                @endif

                                @if ($claim->reviewed_at)
                                    <p class="ev-field-help">
                                        Ditinjau {{ $claim->reviewed_at->timezone('Asia/Jakarta')->locale('id')->translatedFormat('d M Y, H:i') }} WIB oleh <strong>{{ $claim->reviewer?->name ?? 'Admin tidak tersedia' }}</strong>.
                                    </p>
                                @endif

                                @if ($claim->histories->isNotEmpty())
                                    <div class="lf-claim-history">
                                        <ol class="res-timeline">
                                            @foreach ($claim->histories as $history)
                                                @php
                                                    $chLabel = \App\Models\LostFoundClaim::STATUSES[$history->to_status] ?? 'Status diperbarui';
                                                @endphp
                                                <li class="res-timeline-item">
                                                    <div class="res-timeline-rail" aria-hidden="true">
                                                        <span class="res-timeline-dot res-timeline-dot--{{ $history->to_status }}"></span>
                                                    </div>
                                                    <div class="res-timeline-content">
                                                        <div class="res-timeline-top">
                                                            <span class="res-timeline-actor">{{ $chLabel }} · {{ $history->actor?->name ?? 'Pengguna tidak tersedia' }}</span>
                                                            <span class="res-timeline-time">{{ $history->changed_at->timezone('Asia/Jakarta')->locale('id')->translatedFormat('d M Y, H:i') }} WIB</span>
                                                        </div>
                                                        @if ($history->note)
                                                            <p class="res-timeline-reason">{{ $history->note }}</p>
                                                        @endif
                                                    </div>
                                                </li>
                                            @endforeach
                                        </ol>
                                    </div>
                                @endif

                                @if ($claim->status === 'pending')
                                    <div class="lf-claim-actions">
                                        @if ($isFound && $item->status === 'published' && $approvedClaimCount === 0)
                                            <form method="POST" action="{{ route('admin.lost-found.claim-decision', $claim) }}">
                                                @csrf
                                                <input type="hidden" name="status" value="approved">
                                                <button class="admin-action admin-action-primary" type="submit">Setujui klaim</button>
                                            </form>
                                        @endif

                                        <form method="POST" action="{{ route('admin.lost-found.claim-decision', $claim) }}" class="lf-claim-reject-form">
                                            @csrf
                                            <input type="hidden" name="status" value="rejected">
                                            <div class="ev-form-field">
                                                <label for="claim-reason-{{ $claim->id }}">Alasan penolakan klaim *</label>
                                                <input class="admin-field" id="claim-reason-{{ $claim->id }}" name="reason" type="text" minlength="5" maxlength="2000" required placeholder="Minimal 5 karakter...">
                                            </div>
                                            <button class="admin-action ev-btn-danger" type="submit">Tolak klaim</button>
                                        </form>
                                    </div>
                                @endif
                            </article>
                        @endforeach
                    </div>
                @else
                    <div class="admin-empty events-empty">
                        <strong>Belum ada klaim kepemilikan untuk laporan ini.</strong>
                        <p class="mt-1">
                            {{ $isFound
                                ? 'Klaim kepemilikan dapat diajukan mahasiswa atau dosen saat laporan berstatus Dipublikasikan.'
                                : 'Laporan barang hilang tidak menerima pengajuan klaim kepemilikan.' }}
                        </p>
                    </div>
                @endif
            </section>

            {{-- 3C. Item Audit History Timeline --}}
            <section class="dash-card" aria-labelledby="lost-found-history-heading">
                <div class="dash-card-header">
                    <div>
                        <h2 id="lost-found-history-heading">Riwayat laporan</h2>
                        <p class="dash-card-sub">Jejak kronologis moderasi dan perubahan status barang</p>
                    </div>
                    <span class="dash-badge-dot">{{ $item->histories->count() }} catatan</span>
                </div>

                <div class="ev-editorial-rule" aria-hidden="true"></div>

                @if ($item->histories->isNotEmpty())
                    <ol class="res-timeline">
                        @foreach ($item->histories as $history)
                            @php
                                $hToLabel = \App\Models\LostFoundItem::STATUSES[$history->to_status] ?? 'Status diperbarui';
                                $hFromLabel = $history->from_status ? (\App\Models\LostFoundItem::STATUSES[$history->from_status] ?? 'status lain') : null;
                                $hClass = match ($history->to_status) {
                                    'submitted' => 'dash-badge-dot--warning',
                                    'published' => 'dash-badge-dot--positive',
                                    'resolved' => 'res-badge--reviewing',
                                    'rejected' => 'res-badge--danger',
                                    default => '',
                                };
                            @endphp
                            <li class="res-timeline-item">
                                <div class="res-timeline-rail" aria-hidden="true">
                                    <span class="res-timeline-dot res-timeline-dot--{{ $history->to_status }}"></span>
                                </div>
                                <div class="res-timeline-content">
                                    <div class="res-timeline-top">
                                        <span class="res-timeline-actor">{{ $history->actor?->name ?? 'Pengguna tidak tersedia' }}</span>
                                        <span class="res-timeline-time">{{ $history->changed_at->timezone('Asia/Jakarta')->locale('id')->translatedFormat('d M Y, H:i') }} WIB</span>
                                    </div>
                                    <div class="flex flex-wrap items-center gap-2">
                                        <span class="dash-badge-dot {{ $hClass }}">{{ $hToLabel }}</span>
                                        @if ($hFromLabel)
                                            <span class="cm-status-sub">sebelumnya {{ $hFromLabel }}</span>
                                        @endif
                                    </div>
                                    @if ($history->note)
                                        <p class="res-timeline-reason">{{ $history->note }}</p>
                                    @endif
                                </div>
                            </li>
                        @endforeach
                    </ol>
                @else
                    <div class="admin-empty events-empty">
                        <strong>Riwayat status belum tersedia.</strong>
                    </div>
                @endif
            </section>
        </div>

        {{-- 3D. Right Column: Handover Confirmation & Item Moderation Controls --}}
        <aside class="res-stack" aria-label="Panel moderasi dan serah terima barang">
            @if ($errors->any())
                <div class="cm-quiet-alert" role="alert">
                    <strong>Tindakan belum dapat disimpan.</strong>
                    <ul class="mt-2 list-disc space-y-1 pl-5">
                        @foreach ($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif

            {{-- Physical Handover Confirmation (Only when Found + Published + 1 Approved Claim) --}}
            @if ($canConfirmHandover)
                <form method="POST" action="{{ route('admin.lost-found.return-confirmation', $item) }}" class="dash-card res-decision-card">
                    @csrf
                    <h2 class="res-decision-heading res-decision-heading--approve">Konfirmasi serah terima fisik</h2>
                    <p class="ev-field-help">Persetujuan klaim tidak menandakan barang sudah diserahkan. Gunakan tindakan ini hanya setelah Admin memastikan serah terima benar-benar berlangsung.</p>

                    <label class="cm-check-label">
                        <input type="checkbox" name="handover_confirmed" value="1" required>
                        <span>Saya mengonfirmasi serah terima fisik telah dilakukan.</span>
                    </label>
                    @include('admin.buildings.field-error', ['name' => 'handover_confirmed'])

                    <div class="ev-form-field">
                        <label for="return-note">Catatan serah terima *</label>
                        <textarea class="admin-field" id="return-note" name="note" rows="3" minlength="5" maxlength="2000" required placeholder="Catat waktu, lokasi penyerahan, dan verifikasi penerima (minimal 5 karakter)...">{{ old('note') }}</textarea>
                        <p class="ev-field-help">Wajib diisi · 5–2.000 karakter.</p>
                        @include('admin.buildings.field-error', ['name' => 'note'])
                    </div>

                    <div>
                        <button class="admin-action admin-action-primary" type="submit">Konfirmasi serah terima</button>
                    </div>
                </form>
            @endif

            {{-- Item Moderation Panel --}}
            @if ($moderationTargets)
                <form id="lf-moderate" method="POST" action="{{ route('admin.lost-found.moderate', $item) }}" class="dash-card res-decision-card">
                    @csrf
                    <h2 id="lost-found-moderation-heading" class="res-decision-heading">Tindakan moderasi</h2>
                    <p class="ev-field-help">Penerbitan membuat ringkasan laporan terlihat pada daftar publik. Penolakan dan pengarsipan memerlukan alasan. Keputusan tidak dapat dibatalkan melalui alur ini.</p>

                    @if (array_key_exists('archived', $moderationTargets) && $hasBlockingClaimsForArchive)
                        <div class="cm-quiet-warn">
                            Pengarsipan tidak tersedia selama masih ada klaim aktif (Menunggu tinjauan atau Disetujui).
                        </div>
                    @endif

                    <div class="ev-form-field">
                        <label for="moderation-status">Tindakan *</label>
                        <select class="admin-field" id="moderation-status" name="status" required @error('status') aria-invalid="true" aria-describedby="status-error" @enderror>
                            <option value="">Pilih tindakan</option>
                            @foreach ($moderationTargets as $key => $label)
                                <option value="{{ $key }}" @selected(old('status') === $key)>{{ $label }}</option>
                            @endforeach
                        </select>
                        @include('admin.buildings.field-error', ['name' => 'status'])
                    </div>

                    <div class="ev-form-field">
                        <label for="moderation-reason">Alasan penolakan / pengarsipan</label>
                        <textarea class="admin-field" id="moderation-reason" name="reason" rows="3" maxlength="2000" placeholder="Wajib diisi (minimal 5 karakter) bila memilih Ditolak atau Diarsipkan...">{{ old('reason') }}</textarea>
                        <p class="ev-field-help">Wajib diisi untuk tindakan penolakan atau pengarsipan (5–2.000 karakter).</p>
                        @include('admin.buildings.field-error', ['name' => 'reason'])
                    </div>

                    @if (isset($moderationTargets['published']))
                        @include('admin.lost-found.review-confirmation')
                    @endif
                    <div>
                        <button class="admin-action admin-action-primary" type="submit">Simpan tindakan</button>
                    </div>
                </form>
            @elseif (! $canConfirmHandover)
                <section class="dash-card res-decision-card">
                    <div class="dash-card-header">
                        <div>
                            <h2>Moderasi selesai</h2>
                            <p class="dash-card-sub">Laporan telah berada pada status akhir</p>
                        </div>
                        <span class="dash-badge-dot {{ $statusBadgeClass }}">{{ $statusLabel }}</span>
                    </div>
                    <p class="ev-field-help">
                        Laporan berstatus <strong>{{ $statusLabel }}</strong> tidak memiliki tindakan moderasi lanjutan. Seluruh jejak perubahan tersimpan pada Riwayat Laporan.
                    </p>
                </section>
            @endif
        </aside>
    </div>
</div>

@include('admin.partials.shell-end')
@endsection
