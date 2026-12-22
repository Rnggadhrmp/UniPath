@extends('layouts.admin-auth')

@section('title', $report->title)

@php
    $createdWib = $report->created_at->timezone('Asia/Jakarta');
    $resolvedWib = $report->resolved_at?->timezone('Asia/Jakarta');
    $statusLabel = $labels[$report->status] ?? $report->status;
    $categoryName = $report->category?->name ?? 'Kategori tidak tersedia';
    $buildingName = $report->room?->floor?->building?->name ?? $report->building?->name;
    $floorLabel = $report->room?->floor?->label ?? $report->floor?->label;
    $roomLabel = $report->room ? \App\Services\ExhibitionDirectory::historicalName($report).($report->room->code ? ' ('.$report->room->code.')' : '') : null;
    $primaryLocation = \App\Services\ExhibitionDirectory::historicalName($report) ?? $report->location_detail ?? $buildingName ?? 'Lokasi belum dirinci';
    $secondaryLocation = collect([$buildingName, $floorLabel])->filter(fn ($v) => filled($v) && $v !== $primaryLocation)->implode(' · ') ?: 'Area fasilitas kampus';
    $reporterRoleLabel = match ($report->reporter?->role) {
        'student' => 'Mahasiswa',
        'lecturer' => 'Dosen',
        'admin' => 'Administrator',
        default => 'Akun pelapor',
    };
    $heroPillClass = match ($report->status) {
        'pending_verification' => 'cm-hero-pill--warning',
        'verified' => 'cm-hero-pill--indigo',
        'in_repair' => 'cm-hero-pill--sky',
        'completed' => 'cm-hero-pill--positive',
        'rejected' => 'cm-hero-pill--danger',
        default => '',
    };
    $statusBadgeClass = match ($report->status) {
        'pending_verification' => 'dash-badge-dot--warning',
        'verified' => 'res-badge--reviewing',
        'in_repair' => 'rep-badge--repair',
        'completed' => 'dash-badge-dot--positive',
        'rejected' => 'res-badge--danger',
        default => '',
    };
    $histories = $report->statusHistories->sortBy('changed_at');
@endphp

@section('content')
@include('admin.partials.shell-start', ['localErrorSummary' => true])

<div class="cm-root rep-root">
    {{-- Back Navigation --}}
    <a class="ev-back-link" href="{{ route('admin.reports.index') }}">← Kembali ke pelaporan kampus</a>

    {{-- 1. Signature Deep Plum Hero Banner --}}
    <header class="cm-detail-hero">
        <div class="cm-detail-hero-copy">
            <p class="cm-detail-eyebrow">Moderasi · Detail Laporan{{ $report->public_id ? ' · '.$report->public_id : ' · #'.$report->id }}</p>
            <h1>{{ $report->title }}</h1>
            <p class="cm-detail-desc">{{ $categoryName }} · {{ $primaryLocation }} @if ($buildingName && $buildingName !== $primaryLocation) · {{ $buildingName }} @endif</p>
            <div class="cm-detail-pills">
                <span class="cm-hero-pill {{ $heroPillClass }}">{{ $statusLabel }}</span>
                <span class="cm-hero-pill">{{ $categoryName }}</span>
                @if (filled($report->urgency))
                    <span class="cm-hero-pill">Urgensi: {{ ucfirst((string) $report->urgency) }}</span>
                @endif
                <span class="cm-hero-pill">{{ $report->attachments->count() }} lampiran foto</span>
            </div>
        </div>

        <div class="cm-detail-hero-right">
            <svg class="cm-detail-schematic" viewBox="0 0 196 62" fill="none" aria-hidden="true">
                <rect x="12" y="10" width="106" height="42" rx="6" stroke="currentColor" stroke-width="1.4" />
                <path d="M26 23H100M26 33H84M26 42H64" stroke="currentColor" stroke-width="1.3" stroke-linecap="round" opacity="0.65" />
                <path d="M118 31H142" stroke="currentColor" stroke-width="1.3" stroke-dasharray="3 3" />
                <circle cx="164" cy="31" r="17" stroke="#a5b4fc" stroke-width="1.5" fill="rgb(165 180 252 / 0.14)" />
                <path d="M158 37L170 25M167 23.5C169 22.5 171.5 23 172.5 25C173.5 27 172.5 29 170.5 29.5" stroke="#f6bd75" stroke-width="1.7" stroke-linecap="round" />
            </svg>
        </div>
    </header>

    {{-- 2. 4-Column Key Facts Strip --}}
    <dl class="cm-summary-bar" aria-label="Ringkasan laporan fasilitas">
        <div class="cm-summary-item">
            <dt class="cm-summary-kicker">Pelapor</dt>
            <dd class="cm-summary-val">{{ $report->reporter?->name ?? 'Akun tidak tersedia' }}</dd>
            <dd class="cm-summary-sub">{{ $reporterRoleLabel }}</dd>
        </div>
        <div class="cm-summary-item">
            <dt class="cm-summary-kicker">Diajukan (WIB)</dt>
            <dd class="cm-summary-val">{{ $createdWib->locale('id')->translatedFormat('d M Y') }}</dd>
            <dd class="cm-summary-sub">Pukul {{ $createdWib->format('H:i') }} WIB</dd>
        </div>
        <div class="cm-summary-item">
            <dt class="cm-summary-kicker">Lokasi Fasilitas</dt>
            <dd class="cm-summary-val">{{ $primaryLocation }}</dd>
            <dd class="cm-summary-sub">{{ $secondaryLocation }}</dd>
        </div>
        <div class="cm-summary-item">
            <dt class="cm-summary-kicker">Status Saat Ini</dt>
            <dd class="cm-summary-val">
                <span class="dash-badge-dot {{ $statusBadgeClass }}">{{ $statusLabel }}</span>
            </dd>
            <dd class="cm-summary-sub">
                @if ($resolvedWib)
                    Selesai {{ $resolvedWib->locale('id')->translatedFormat('d M Y, H:i') }} WIB
                @else
                    Alur verifikasi &amp; perbaikan
                @endif
            </dd>
        </div>
    </dl>

    {{-- 3. Two-Column Main Workspace (Left: Details, Photos, History · Right: Follow-Up Actions) --}}
    <div class="res-detail-grid">
        <div class="res-stack">
            {{-- 3A. Description & Structured Location Details --}}
            <section class="dash-card" aria-labelledby="rep-detail-title">
                <div class="dash-card-header">
                    <div>
                        <h2 id="rep-detail-title">Uraian laporan &amp; lokasi</h2>
                        <p class="dash-card-sub">Detail kerusakan atau kendala fasilitas yang disampaikan pelapor</p>
                    </div>
                    <span class="dash-badge-dot {{ $statusBadgeClass }}">{{ $statusLabel }}</span>
                </div>

                <div class="ev-editorial-rule" aria-hidden="true"></div>

                <p class="rep-desc-body">{{ $report->description }}</p>

                <dl class="ev-detail-meta">
                    <div>
                        <dt>Kategori</dt>
                        <dd>{{ $categoryName }}</dd>
                    </div>
                    <div>
                        <dt>Gedung</dt>
                        <dd>{{ $buildingName ?? 'Tidak ditentukan' }}</dd>
                    </div>
                    <div>
                        <dt>Lantai</dt>
                        <dd>{{ $floorLabel ?? 'Tidak ditentukan' }}</dd>
                    </div>
                    <div>
                        <dt>Ruangan</dt>
                        <dd>{{ $roomLabel ?? 'Tidak ditentukan' }}</dd>
                    </div>
                    @if (filled($report->location_detail))
                        <div class="ev-form-wide">
                            <dt>Rincian Lokasi Pelapor</dt>
                            <dd>{{ $report->location_detail }}</dd>
                        </div>
                    @endif
                </dl>

                @if (filled($report->rejection_reason))
                    <div class="cm-quiet-alert">
                        <strong>Alasan penolakan:</strong>
                        <p class="mt-1 whitespace-pre-line">{{ $report->rejection_reason }}</p>
                    </div>
                @endif

                @if (filled($report->resolution_note))
                    <div class="rep-quiet-success">
                        <strong>Catatan penyelesaian:</strong>
                        <p class="mt-1 whitespace-pre-line">{{ $report->resolution_note }}</p>
                    </div>
                @endif
            </section>

            {{-- 3B. Evidence Photos Gallery --}}
            <section class="dash-card" aria-labelledby="rep-photos-title">
                <div class="dash-card-header">
                    <div>
                        <h2 id="rep-photos-title">Lampiran foto laporan</h2>
                        <p class="dash-card-sub">Dokumentasi visual kondisi fasilitas yang diunggah pelapor</p>
                    </div>
                    <span class="dash-badge-dot">{{ $report->attachments->count() }} foto</span>
                </div>

                <div class="ev-editorial-rule" aria-hidden="true"></div>

                @if ($report->attachments->isEmpty())
                    <div class="admin-empty events-empty">
                        <strong>Tidak ada lampiran foto pada laporan ini.</strong>
                        <p class="mt-1">Pelapor mengirimkan laporan tanpa unggahan gambar.</p>
                    </div>
                @else
                    <div class="rep-gallery">
                        @foreach ($report->attachments as $index => $attachment)
                            <figure class="rep-photo-card">
                                <img src="{{ route('admin.reports.attachments.show', [$report, $attachment]) }}" alt="Lampiran foto laporan {{ $index + 1 }}">
                                <figcaption>Foto laporan #{{ $index + 1 }}</figcaption>
                            </figure>
                        @endforeach
                    </div>
                @endif
            </section>

            {{-- 3C. Chronological Status History --}}
            <section class="dash-card" aria-labelledby="rep-history-title">
                <div class="dash-card-header">
                    <div>
                        <h2 id="rep-history-title">Riwayat status</h2>
                        <p class="dash-card-sub">Jejak perubahan status dan catatan tindak lanjut internal</p>
                    </div>
                    <span class="dash-badge-dot">{{ $histories->count() }} catatan</span>
                </div>

                <div class="ev-editorial-rule" aria-hidden="true"></div>

                @if ($histories->isEmpty())
                    <div class="admin-empty events-empty">
                        <strong>Belum ada riwayat perubahan status.</strong>
                    </div>
                @else
                    <ol class="res-timeline">
                        @foreach ($histories as $history)
                            @php
                                $histLabel = $labels[$history->to_status] ?? $history->to_status;
                                $histClass = match ($history->to_status) {
                                    'pending_verification' => 'dash-badge-dot--warning',
                                    'verified' => 'res-badge--reviewing',
                                    'in_repair' => 'rep-badge--repair',
                                    'completed' => 'dash-badge-dot--positive',
                                    'rejected' => 'res-badge--danger',
                                    default => '',
                                };
                                $histTime = $history->changed_at->timezone('Asia/Jakarta')->locale('id')->translatedFormat('d M Y, H:i').' WIB';
                            @endphp
                            <li class="res-timeline-item">
                                <div class="res-timeline-rail" aria-hidden="true">
                                    <span class="res-timeline-dot res-timeline-dot--{{ $history->to_status }}"></span>
                                </div>
                                <div class="res-timeline-content">
                                    <div class="res-timeline-top">
                                        <span class="res-timeline-actor">{{ $history->actor?->name ?? 'Sistem' }}</span>
                                        <span class="res-timeline-time">{{ $histTime }}</span>
                                    </div>
                                    <div>
                                        <span class="dash-badge-dot {{ $histClass }}">{{ $histLabel }}</span>
                                    </div>
                                    @if (filled($history->note))
                                        <p class="res-timeline-reason">{{ $history->note }}</p>
                                    @endif
                                </div>
                            </li>
                        @endforeach
                    </ol>
                @endif
            </section>
        </div>

        {{-- 3D. Right Column: Operational Follow-Up Actions --}}
        <aside class="res-stack" aria-label="Tindak lanjut laporan fasilitas">
            @if ($errors->any())
                <div class="cm-quiet-alert" role="alert">
                    <strong>Perubahan status belum dapat disimpan.</strong>
                    <ul class="mt-2 list-disc space-y-1 pl-5">
                        @foreach ($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif

            @if ($next)
                @foreach ($next as $targetStatus => $actionLabel)
                    @php
                        $isReject = $targetStatus === 'rejected';
                        $isComplete = $targetStatus === 'completed';
                    @endphp
                    <form method="post" action="{{ route('admin.reports.transition', $report) }}" class="dash-card res-decision-card {{ $isReject ? 'ev-danger-card' : '' }}">
                        @csrf
                        <input type="hidden" name="status" value="{{ $targetStatus }}">

                        @if ($isReject)
                            <h2 class="ev-danger-heading">{{ $actionLabel }}</h2>
                            <p class="ev-field-help">Penolakan menutup laporan dan menyampaikan alasan penolakan kepada pelapor.</p>
                            <div class="ev-form-field">
                                <label for="report-reason">Alasan penolakan *</label>
                                <textarea class="admin-field" id="report-reason" name="reason" rows="3" minlength="5" maxlength="2000" required placeholder="Tuliskan alasan penolakan secara jelas (minimal 5 karakter)...">{{ old('reason') }}</textarea>
                                <p class="ev-field-help">Wajib diisi · 5–2.000 karakter.</p>
                                @include('admin.buildings.field-error', ['name' => 'reason'])
                            </div>
                        @elseif ($isComplete)
                            <h2 class="res-decision-heading res-decision-heading--approve">{{ $actionLabel }}</h2>
                            <p class="ev-field-help">Catat hasil perbaikan atau penyelesaian sebelum menutup laporan sebagai selesai.</p>
                            <div class="ev-form-field">
                                <label for="report-resolution-note">Catatan penyelesaian *</label>
                                <textarea class="admin-field" id="report-resolution-note" name="resolution_note" rows="3" minlength="5" maxlength="2000" required placeholder="Tuliskan ringkasan hasil perbaikan atau penyelesaian (minimal 5 karakter)...">{{ old('resolution_note') }}</textarea>
                                <p class="ev-field-help">Wajib diisi · 5–2.000 karakter.</p>
                                @include('admin.buildings.field-error', ['name' => 'resolution_note'])
                            </div>
                        @else
                            <h2 class="res-decision-heading">{{ $actionLabel }}</h2>
                            <p class="ev-field-help">
                                {{ $targetStatus === 'verified'
                                    ? 'Tandai laporan telah ditinjau agar dapat dilanjutkan ke tahap perbaikan.'
                                    : 'Mulai proses penanganan/perbaikan fasilitas di lapangan untuk laporan ini.' }}
                            </p>
                            <div class="ev-form-field">
                                <label for="report-note-{{ $targetStatus }}">Catatan internal <span class="font-normal text-[var(--admin-muted)]">(opsional)</span></label>
                                <textarea class="admin-field" id="report-note-{{ $targetStatus }}" name="note" rows="3" maxlength="2000" placeholder="Catatan internal tindak lanjut untuk riwayat admin (maks. 2.000 karakter)...">{{ old('note') }}</textarea>
                                @include('admin.buildings.field-error', ['name' => 'note'])
                            </div>
                        @endif

                        <div>
                            <button class="admin-action {{ $isReject ? 'ev-btn-danger' : 'admin-action-primary' }}" type="submit">{{ $actionLabel }}</button>
                        </div>

                        <p class="fl-lock-note">Perubahan status dan catatan akan dicatat dalam riwayat laporan.</p>
                    </form>
                @endforeach
            @else
                <section class="dash-card res-decision-card">
                    <div class="dash-card-header">
                        <div>
                            <h2>Tindak lanjut selesai</h2>
                            <p class="dash-card-sub">Laporan telah mencapai status akhir</p>
                        </div>
                        <span class="dash-badge-dot {{ $statusBadgeClass }}">{{ $statusLabel }}</span>
                    </div>
                    <p class="ev-field-help">
                        Laporan berstatus <strong>{{ $statusLabel }}</strong> tidak memiliki transisi tindak lanjut tambahan. Seluruh catatan tersimpan pada panel Riwayat Status.
                    </p>
                </section>
            @endif
        </aside>
    </div>
</div>

@include('admin.partials.shell-end')
@endsection
