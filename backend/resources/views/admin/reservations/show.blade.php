@extends('layouts.admin-auth')

@section('title', 'Detail reservasi')

@php
    $startWib = $row->starts_at->timezone('Asia/Jakarta');
    $endWib = $row->ends_at->timezone('Asia/Jakarta');
    $durationMinutes = max(0, (int) $row->starts_at->diffInMinutes($row->ends_at));
    $statusLabel = \App\Services\ReservationWorkflow::LABELS[$row->status] ?? $row->status;
    $purposeLabel = \App\Services\ReservationWorkflow::PURPOSES[$row->purpose] ?? $row->purpose;
    $building = $row->room?->floor?->building;
    $floor = $row->room?->floor;
    $nextActions = array_values(array_diff(\App\Services\ReservationWorkflow::next($row->status), ['cancelled']));
    $heroPillClass = match ($row->status) {
        'pending' => 'cm-hero-pill--warning',
        'reviewing' => 'cm-hero-pill--indigo',
        'confirmed' => 'cm-hero-pill--positive',
        'rejected' => 'cm-hero-pill--danger',
        default => '',
    };
    $statusBadgeClass = match ($row->status) {
        'pending' => 'dash-badge-dot--warning',
        'reviewing' => 'res-badge--reviewing',
        'confirmed' => 'dash-badge-dot--positive',
        'rejected' => 'res-badge--danger',
        default => '',
    };
    $availabilityUrl = route('admin.schedules.preview', [
        'date' => $startWib->toDateString(),
        'start_time' => $startWib->format('H:i'),
        'end_time' => $endWib->format('H:i'),
    ]);
@endphp

@section('content')
@include('admin.partials.shell-start', ['localErrorSummary' => true])

<div class="cm-root res-root">
    {{-- Back Navigation --}}
    <a class="ev-back-link" href="{{ route('admin.reservations.index') }}">← Kembali ke reservasi</a>

    {{-- 1. Signature Deep Plum Hero Banner --}}
    <header class="cm-detail-hero">
        <div class="cm-detail-hero-copy">
            <p class="cm-detail-eyebrow">Layanan · Detail Reservasi · Pengajuan #{{ $row->id }}</p>
            <h1>Pengajuan #{{ $row->id }}</h1>
            <p class="cm-detail-desc">
                {{ \App\Services\ExhibitionDirectory::historicalName($row) ?? 'Ruang tidak tersedia' }}
                @if ($row->room?->code) ({{ $row->room->code }}) @endif
                · {{ $building?->name ?? 'Gedung tidak tersedia' }}
                @if ($floor?->label) · {{ $floor->label }} @endif
            </p>
            <div class="cm-detail-pills">
                <span class="cm-hero-pill {{ $heroPillClass }}">{{ $statusLabel }}</span>
                <span class="cm-hero-pill">{{ $purposeLabel }}</span>
                <span class="cm-hero-pill">{{ number_format($row->participant_count, 0, ',', '.') }} peserta</span>
            </div>
        </div>

        <div class="cm-detail-hero-right">
            <svg class="cm-detail-schematic" viewBox="0 0 196 62" fill="none" aria-hidden="true">
                <rect x="12" y="8" width="120" height="46" rx="6" stroke="currentColor" stroke-width="1.4" />
                <path d="M12 22H132M56 22V54M96 22V54" stroke="currentColor" stroke-width="1.2" opacity="0.55" />
                <path d="M132 31H150" stroke="currentColor" stroke-width="1.4" stroke-dasharray="3 3" />
                <circle cx="166" cy="31" r="15" stroke="#a5b4fc" stroke-width="1.5" fill="rgb(165 180 252 / 0.14)" />
                <path d="M160 31.5L164 35.5L172.5 26.5" stroke="#34d399" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" />
            </svg>
            <div class="cm-detail-hero-actions">
                <a class="cm-hero-btn-glass" href="{{ $availabilityUrl }}">Cek ketersediaan slot ini</a>
            </div>
        </div>
    </header>

    {{-- 2. 4-Column Reservation Key Facts Strip --}}
    <dl class="cm-summary-bar" aria-label="Ringkasan waktu dan pemohon reservasi">
        <div class="cm-summary-item">
            <dt class="cm-summary-kicker">Tanggal Penggunaan</dt>
            <dd class="cm-summary-val">{{ $startWib->locale('id')->translatedFormat('d M Y') }}</dd>
            <dd class="cm-summary-sub">{{ $startWib->locale('id')->translatedFormat('l') }}</dd>
        </div>
        <div class="cm-summary-item">
            <dt class="cm-summary-kicker">Rentang Waktu (WIB)</dt>
            <dd class="cm-summary-val">{{ $startWib->format('H:i') }}–{{ $endWib->format('H:i') }} WIB</dd>
            <dd class="cm-summary-sub">Durasi {{ $durationMinutes }} menit</dd>
        </div>
        <div class="cm-summary-item">
            <dt class="cm-summary-kicker">Pemohon</dt>
            <dd class="cm-summary-val">{{ $row->user?->name ?? 'Pemohon tidak tersedia' }}</dd>
            <dd class="cm-summary-sub">{{ $row->user?->nim_or_nip ?: ($row->user?->email ?? 'Akun akademik') }}</dd>
        </div>
        <div class="cm-summary-item">
            <dt class="cm-summary-kicker">Status Saat Ini</dt>
            <dd class="cm-summary-val">
                <span class="dash-badge-dot {{ $statusBadgeClass }}">{{ $statusLabel }}</span>
            </dd>
            <dd class="cm-summary-sub">{{ number_format($row->participant_count, 0, ',', '.') }} peserta · {{ $purposeLabel }}</dd>
        </div>
    </dl>

    {{-- 3. Two-Column Detail & Audit (Left) + Decision Panel (Right) --}}
    <div class="res-detail-grid">
        <div class="res-stack">
            {{-- 3A. Detailed Specification Card --}}
            <section class="dash-card" aria-labelledby="res-spec-title">
                <div class="dash-card-header">
                    <div>
                        <h2 id="res-spec-title">Detail pengajuan &amp; ruangan</h2>
                        <p class="dash-card-sub">Informasi lokasi, keperluan, dan peserta dari pengajuan tercatat</p>
                    </div>
                    <span class="dash-badge-dot {{ $statusBadgeClass }}">{{ $statusLabel }}</span>
                </div>

                <div class="ev-editorial-rule" aria-hidden="true"></div>

                <dl class="ev-detail-meta">
                    <div>
                        <dt>Ruangan</dt>
                        <dd>{{ \App\Services\ExhibitionDirectory::historicalName($row) ?? 'Ruang tidak tersedia' }} @if ($row->room?->code) · {{ $row->room->code }} @endif</dd>
                    </div>
                    <div>
                        <dt>Gedung &amp; Lantai</dt>
                        <dd>{{ $building?->name ?? 'Gedung tidak tersedia' }} @if ($floor?->label) · {{ $floor->label }} @endif</dd>
                    </div>
                    <div>
                        <dt>Keperluan</dt>
                        <dd>{{ $purposeLabel }}</dd>
                    </div>
                    <div>
                        <dt>Jumlah Peserta</dt>
                        <dd>{{ number_format($row->participant_count, 0, ',', '.') }} peserta @if ($row->room?->capacity) (kapasitas ruang: {{ $row->room->capacity }}) @endif</dd>
                    </div>
                    <div>
                        <dt>Pemohon</dt>
                        <dd>{{ $row->user?->name ?? 'Pemohon tidak tersedia' }}</dd>
                    </div>
                    <div>
                        <dt>Waktu Pengajuan (WIB)</dt>
                        <dd class="tabular-nums">{{ $startWib->format('d/m/Y H:i') }}–{{ $endWib->format('H:i') }} WIB</dd>
                    </div>
                </dl>

                @if ($row->status === 'cancelled' && filled($row->cancellation_reason))
                    <div class="cm-quiet-warn">
                        <strong>Alasan pembatalan:</strong> {{ $row->cancellation_reason }}
                    </div>
                @endif
            </section>

            {{-- 3B. Audit Decision History Timeline --}}
            <section class="dash-card" aria-labelledby="res-history-title">
                <div class="dash-card-header">
                    <div>
                        <h2 id="res-history-title">Riwayat keputusan &amp; audit</h2>
                        <p class="dash-card-sub">Jejak kronologis perubahan status beserta pelaku tindakan</p>
                    </div>
                    <span class="dash-badge-dot">{{ $history->count() }} catatan</span>
                </div>

                <div class="ev-editorial-rule" aria-hidden="true"></div>

                @if ($history->isEmpty())
                    <div class="admin-empty events-empty">
                        <strong>Belum ada catatan riwayat keputusan.</strong>
                    </div>
                @else
                    <ol class="res-timeline">
                        @foreach ($history as $item)
                            @php
                                $itemLabel = \App\Services\ReservationWorkflow::LABELS[$item->status] ?? $item->status;
                                $itemBadgeClass = match ($item->status) {
                                    'pending' => 'dash-badge-dot--warning',
                                    'reviewing' => 'res-badge--reviewing',
                                    'confirmed' => 'dash-badge-dot--positive',
                                    'rejected' => 'res-badge--danger',
                                    default => '',
                                };
                                $itemTime = \Carbon\CarbonImmutable::parse($item->created_at, 'UTC')
                                    ->timezone('Asia/Jakarta')
                                    ->format('d/m/Y H:i').' WIB';
                            @endphp
                            <li class="res-timeline-item">
                                <div class="res-timeline-rail" aria-hidden="true">
                                    <span class="res-timeline-dot res-timeline-dot--{{ $item->status }}"></span>
                                </div>
                                <div class="res-timeline-content">
                                    <div class="res-timeline-top">
                                        <span class="res-timeline-actor">{{ $item->name }}</span>
                                        <span class="res-timeline-time">{{ $itemTime }}</span>
                                    </div>
                                    <div class="flex flex-wrap items-center gap-2">
                                        <span class="dash-badge-dot {{ $itemBadgeClass }}">{{ $itemLabel }}</span>
                                        @if (! empty($item->coverage_acknowledged))
                                            <span class="cm-node-pill">Cakupan jadwal dikonfirmasi</span>
                                        @endif
                                    </div>
                                    @if (filled($item->reason))
                                        <p class="res-timeline-reason">{{ $item->reason }}</p>
                                    @endif
                                </div>
                            </li>
                        @endforeach
                    </ol>
                @endif
            </section>
        </div>

        {{-- 3C. Right Column: Operational Decision Controls --}}
        <aside class="res-stack" aria-label="Panel keputusan reservasi">
            @if ($errors->any())
                <div class="cm-quiet-alert" role="alert">
                    <strong>Tindakan belum dapat diproses.</strong>
                    <ul class="mt-2 list-disc space-y-1 pl-5">
                        @foreach ($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif

            @if ($nextActions !== [])
                @foreach ($nextActions as $action)
                    @php
                        $verb = ['reviewing' => 'Mulai peninjauan', 'confirmed' => 'Setujui reservasi', 'rejected' => 'Tolak pengajuan'][$action];
                        $isReject = $action === 'rejected';
                        $isApprove = $action === 'confirmed';
                    @endphp
                    <form method="post" action="{{ route('admin.reservations.decide', $row) }}" class="dash-card res-decision-card {{ $isReject ? 'ev-danger-card' : '' }}">
                        @csrf
                        @method('PATCH')
                        <input type="hidden" name="status" value="{{ $action }}">

                        @if ($isReject)
                            <h2 class="ev-danger-heading">{{ $verb }}</h2>
                            <p class="ev-field-help">Penolakan bersifat final dan mengirimkan notifikasi beserta alasan ke pemohon.</p>
                        @elseif ($isApprove)
                            <h2 class="res-decision-heading res-decision-heading--approve">{{ $verb }}</h2>
                            <p class="ev-field-help">Sistem otomatis memvalidasi ulang kebijakan ruang, kapasitas, jam operasional, jeda waktu, serta bentrok jadwal, reservasi lain, dan penutupan ruang.</p>
                        @else
                            <h2 class="res-decision-heading">{{ $verb }}</h2>
                            <p class="ev-field-help">Tandai pengajuan sebagai <strong>Ditinjau</strong> terlebih dahulu sebelum mengambil keputusan persetujuan atau penolakan.</p>
                        @endif

                        @if ($isApprove)
                            <label class="cm-check-label">
                                <input required type="checkbox" name="coverage" value="1">
                                <span>Saya telah memeriksa penggunaan ruang. Cakupan jadwal belum terverifikasi lengkap.</span>
                            </label>
                        @elseif ($isReject)
                            <div class="ev-form-field">
                                <label for="reservation-reject-reason">Alasan penolakan *</label>
                                <textarea class="admin-field" id="reservation-reject-reason" required name="reason" maxlength="255" placeholder="Jelaskan alasan penolakan secara singkat dan jelas (maks. 255 karakter)...">{{ old('reason') }}</textarea>
                                <p class="ev-field-help">Wajib diisi saat menolak pengajuan (maksimal 255 karakter).</p>
                            </div>
                        @endif

                        <label class="cm-check-label">
                            <input required type="checkbox" name="confirmation" value="1">
                            <span>Saya mengonfirmasi tindakan “{{ $verb }}”.</span>
                        </label>

                        <div>
                            <button class="admin-action {{ $isReject ? 'ev-btn-danger' : 'admin-action-primary' }}" type="submit">{{ $verb }}</button>
                        </div>
                    </form>
                @endforeach
            @else
                <section class="dash-card res-decision-card">
                    <div class="dash-card-header">
                        <div>
                            <h2>Keputusan akhir tercatat</h2>
                            <p class="dash-card-sub">Alur persetujuan untuk pengajuan ini telah selesai</p>
                        </div>
                        <span class="dash-badge-dot {{ $statusBadgeClass }}">{{ $statusLabel }}</span>
                    </div>
                    <p class="ev-field-help">
                        Pengajuan berstatus <strong>{{ $statusLabel }}</strong> tidak memiliki transisi lanjutan pada Admin Web. Seluruh jejak keputusan tersimpan di panel Riwayat Keputusan.
                    </p>
                </section>
            @endif
        </aside>
    </div>
</div>

@include('admin.partials.shell-end')
@endsection
