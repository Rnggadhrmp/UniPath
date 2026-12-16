@extends('layouts.admin-auth')

@section('title', 'Detail lantai')

@php
    $isArchived = $building->isLegacyNavigationArchive();
    $floorHeading = $floor->label ?: 'Lantai '.$floor->floor_number;
    $canOpenGraphEditor = ! $isArchived && $building->status === 'draft' && ! $building->published_at && ! $floor->is_active;
    $dimensionText = ($floor->width_m !== null && $floor->height_m !== null)
        ? $floor->width_m.' × '.$floor->height_m.' m'
        : 'Dimensi fisik belum tercatat';
@endphp

@section('content')
@include('admin.partials.shell-start')

<div class="cm-root">
    {{-- Back Navigation --}}
    <a class="ev-back-link" href="{{ route('admin.buildings.show', $building) }}">← Kembali ke detail gedung {{ $building->code }}</a>

    {{-- 1. Signature Deep Plum Hero Banner (Phase 10.7 Visual Standard) --}}
    <header class="cm-detail-hero">
        <div class="cm-detail-hero-copy">
            <p class="cm-detail-eyebrow">Data Kampus · Detail Lantai · {{ $building->code }}</p>
            <h1>{{ $floorHeading }}</h1>
            <p class="cm-detail-desc">{{ $building->name }} · Lantai {{ $floor->floor_number }} · Ringkasan metrik, denah 2D, aktivasi lantai, dan node navigasi.</p>
            <div class="cm-detail-pills">
                <span class="cm-hero-pill {{ $floor->is_active ? 'cm-hero-pill--positive' : '' }}">
                    {{ $floor->is_active ? 'Lantai aktif' : 'Lantai nonaktif' }}
                </span>
                <span class="cm-hero-pill {{ $floor->floorplan_available ? 'cm-hero-pill--positive' : 'cm-hero-pill--warning' }}">
                    {{ $floor->floorplan_available ? 'Denah tercatat' : 'Denah belum tercatat' }}
                </span>
                @if ($isArchived)
                    <span class="cm-hero-pill cm-hero-pill--warning">Arsip · Baca saja</span>
                @endif
            </div>
        </div>

        <div class="cm-detail-hero-right">
            <svg class="cm-detail-schematic" viewBox="0 0 196 62" fill="none" aria-hidden="true">
                <rect x="12" y="10" width="172" height="42" rx="4" stroke="currentColor" stroke-width="1.4" />
                <path d="M62 10V52M134 10V52M62 31H134" stroke="currentColor" stroke-width="1.2" opacity="0.6" />
                <path d="M34 31H162" stroke="currentColor" stroke-width="1.3" stroke-dasharray="4 3" />
                <circle cx="34" cy="31" r="3" fill="#f6bd75" />
                <circle cx="98" cy="31" r="4.5" fill="currentColor" opacity="0.28" />
                <circle cx="98" cy="31" r="2.2" fill="currentColor" />
                <circle cx="162" cy="31" r="3" fill="#34d399" />
            </svg>

            @unless ($isArchived)
                <div class="cm-detail-hero-actions">
                    <a class="admin-action admin-action-primary" href="{{ route('admin.rooms.create', ['building_id' => $building->id, 'floor_id' => $floor->id]) }}">Tambah Ruangan</a>
                    <a class="cm-hero-btn-glass" href="{{ route('admin.buildings.floors.edit', [$building, $floor]) }}">Edit Lantai</a>
                </div>
            @endunless
        </div>
    </header>

    @include('admin.partials.legacy-mapping-notice', ['building' => $building])

    @if ($floor->rooms_count === 0)
        <div class="cm-info-banner">
            <strong>Belum ada ruangan yang tercatat di lantai ini.</strong>
            <p>Tambahkan inventaris ruangan untuk mulai menghubungkan node tujuan navigasi pada lantai ini.</p>
        </div>
    @endif

    {{-- 2. 4-Column Operational Summary Strip --}}
    <dl class="cm-summary-bar" aria-label="Ringkasan metrik lantai">
        <div class="cm-summary-item">
            <dt class="cm-summary-kicker">Metadata Denah</dt>
            <dd class="cm-summary-val">{{ $floor->floorplan_available ? 'Tercatat' : 'Belum tercatat' }}</dd>
            <dd class="cm-summary-sub tabular-nums">{{ $dimensionText }}</dd>
        </div>
        <div class="cm-summary-item">
            <dt class="cm-summary-kicker">Ruangan Aktif</dt>
            <dd class="cm-summary-val cm-summary-val--lg">{{ $floor->active_rooms_count }}</dd>
            <dd class="cm-summary-sub">Dari {{ $floor->rooms_count }} ruangan tercatat</dd>
        </div>
        <div class="cm-summary-item">
            <dt class="cm-summary-kicker">Node Navigasi Aktif</dt>
            <dd class="cm-summary-val cm-summary-val--lg">{{ $floor->active_nodes_count }}</dd>
            <dd class="cm-summary-sub">Node aktif pada graf lokal</dd>
        </div>
        <div class="cm-summary-item">
            <dt class="cm-summary-kicker">Checkpoint QR Tercatat</dt>
            <dd class="cm-summary-val cm-summary-val--lg">{{ $checkpointCount }}</dd>
            <dd class="cm-summary-sub">Titik pindai pada lantai ini</dd>
        </div>
    </dl>

    {{-- 3. Contextual Floor Navigation Shortcuts --}}
    <div class="fl-toolbar-bar" role="region" aria-label="Tautan navigasi terkait lantai">
        <div class="fl-toolbar-links">
            <a href="{{ route('admin.rooms.index', ['building_id' => $building->id, 'floor_id' => $floor->id]) }}" class="admin-action">
                Ruangan di lantai ini
            </a>
            <a href="{{ route('admin.qr-checkpoints.index', ['building_id' => $building->id, 'floor_id' => $floor->id]) }}" class="admin-action">
                Checkpoint QR di lantai ini
            </a>
            @unless ($isArchived)
                <a href="{{ route('admin.buildings.inter-floor-connections.index', $building) }}" class="admin-action">
                    Koneksi antarlantai
                </a>
                <a href="{{ route('admin.buildings.survey', $building) }}" class="admin-action">
                    Lembar survei gedung
                </a>
            @endunless
        </div>
        @if ($canOpenGraphEditor)
            <a class="admin-action admin-action-primary shrink-0" href="{{ route('admin.buildings.floors.editor', [$building, $floor]) }}">Editor Navigasi</a>
        @endif
    </div>

    {{-- 4. 2-Column Workspace: Floorplan 2D Management & Floor Activation Status --}}
    <div class="fl-workspace-grid {{ $isArchived ? 'fl-workspace-grid--single' : '' }}">
        @include('admin.buildings.floorplan')

        @unless ($isArchived)
            <section class="dash-card cm-workflow-card" aria-labelledby="floor-activation-title">
                <div class="dash-card-header">
                    <div>
                        <h2 id="floor-activation-title">Status navigasi lantai</h2>
                        <p class="dash-card-sub">Kontrol aktivasi lantai, node, dan koneksi lokal</p>
                    </div>
                    <span class="dash-badge-dot {{ $floor->is_active ? 'dash-badge-dot--positive' : '' }}">
                        {{ $floor->is_active ? 'Aktif' : 'Nonaktif' }}
                    </span>
                </div>

                <div class="ev-editorial-rule" aria-hidden="true"></div>

                @if ($errors->has('activation'))
                    <ul class="cm-quiet-alert list-disc space-y-1 pl-6" role="alert">
                        @foreach ($errors->get('activation') as $message)
                            <li>{{ $message }}</li>
                        @endforeach
                    </ul>
                @endif

                @if ($building->status !== 'draft' || $building->published_at !== null)
                    <div class="cm-quiet-warn">
                        <strong>Gedung berstatus terbit.</strong> Tarik gedung ke draf sebelum mengubah status lantai.
                    </div>
                    <div>
                        <a class="admin-action" href="{{ route('admin.buildings.show', $building) }}">Buka Detail Gedung</a>
                    </div>
                @elseif ($deactivationBlocker)
                    <div class="cm-quiet-warn">
                        {{ $deactivationBlocker }}
                    </div>
                @elseif ($activationBlockers)
                    <p class="ev-field-help">Lengkapi persyaratan berikut untuk mengaktifkan lantai:</p>
                    <ul class="cm-quiet-alert list-disc space-y-1 pl-6">
                        @foreach ($activationBlockers as $blocker)
                            <li>{{ $blocker }}</li>
                        @endforeach
                    </ul>
                @else
                    <p class="ev-field-help">
                        {{ $floor->is_active
                            ? 'Lantai saat ini aktif pada gedung berstatus draf. Penonaktifan akan menonaktifkan lantai, node, dan koneksi lokal; versi graf bertambah otomatis.'
                            : 'Seluruh prasyarat lantai terpenuhi pada gedung draf. Aktivasi akan mengaktifkan lantai, node, koneksi lokal, serta ruang tertaut.' }}
                    </p>
                    <form class="grid gap-3" action="{{ route('admin.buildings.floors.activation', [$building, $floor]) }}" method="POST">
                        @csrf
                        @method('PATCH')
                        <input type="hidden" name="action" value="{{ $floor->is_active ? 'deactivate' : 'activate' }}">
                        <label class="cm-check-label">
                            <input type="checkbox" name="confirmation" value="1" required>
                            <span>{{ $floor->is_active
                                ? 'Saya menyetujui penonaktifan lantai, node, dan koneksi lokalnya. Ruang tertaut tetap tercatat aktif.'
                                : 'Saya telah meninjau denah dan graf. Aktifkan lantai, node, koneksi lokal, dan ruang tertaut. Gedung tetap draf.' }}</span>
                        </label>
                        @include('admin.buildings.field-error', ['name' => 'confirmation'])
                        <div>
                            <button class="admin-action {{ $floor->is_active ? '' : 'admin-action-primary' }}" type="submit">
                                {{ $floor->is_active ? 'Nonaktifkan lantai' : 'Aktifkan lantai' }}
                            </button>
                        </div>
                    </form>
                @endif

                @if ($floor->is_active)
                    <p class="fl-lock-note">Editor graf terkunci selama lantai aktif. Koneksi antarlantai &amp; lembar survei tetap dapat diakses dari Detail Gedung.</p>
                @elseif ($canOpenGraphEditor)
                    <p class="fl-lock-note">Lantai nonaktif pada gedung draf — Anda dapat memperbarui titik dan jalur melalui tombol <strong>Editor Navigasi</strong> di atas.</p>
                @endif
            </section>
        @endunless
    </div>

    {{-- 5. Floor Navigation Nodes Editorial Table --}}
    <section class="dash-card" aria-labelledby="floor-nodes-title">
        <div class="dash-card-header">
            <div>
                <h2 id="floor-nodes-title">Node navigasi</h2>
                <p class="dash-card-sub">{{ $nodes->total() }} node tercatat pada lantai {{ $floor->floor_number }}</p>
            </div>
            <span class="dash-badge-dot {{ $floor->active_nodes_count > 0 ? 'dash-badge-dot--positive' : '' }}">
                {{ $floor->active_nodes_count }} aktif
            </span>
        </div>

        <div class="ev-editorial-rule" aria-hidden="true"></div>

        @if ($nodes->isEmpty())
            <div class="admin-empty events-empty">
                <strong>{{ $nodes->total() ? 'Tidak ada node pada halaman ini.' : 'Belum ada node yang tercatat pada lantai ini.' }}</strong>
                @if ($nodes->total() === 0 && $canOpenGraphEditor)
                    <p class="mt-1">Unggah denah 2D dan buka Editor Navigasi untuk mencatat titik masuk, koridor, dan tujuan ruang.</p>
                @endif
            </div>
        @else
            <div role="region" aria-label="Daftar node navigasi lantai" tabindex="0" class="cm-table-wrap">
                <table class="cm-table">
                    <caption class="sr-only">Daftar node navigasi, jenis titik, ruangan terkait, dan status aktif</caption>
                    <thead>
                        <tr>
                            <th scope="col">Node</th>
                            <th scope="col">Jenis Titik</th>
                            <th scope="col">Ruangan Terkait</th>
                            <th scope="col">Status</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($nodes as $node)
                            @php
                                [$nodeTypeLabel, $nodeMono, $nodeTone] = match ($node->node_type) {
                                    'corridor' => ['Koridor', 'KR', 'cm-mono--slate'],
                                    'room' => ['Ruangan', 'RG', 'cm-mono--indigo'],
                                    'entrance' => ['Pintu masuk', 'PM', 'cm-mono--sky'],
                                    'stairs' => ['Tangga', 'TG', 'cm-mono--amber'],
                                    'lift' => ['Lift', 'LF', 'cm-mono--emerald'],
                                    'junction' => ['Persimpangan', 'PS', 'cm-mono--indigo'],
                                    'area' => ['Area', 'AR', 'cm-mono--slate'],
                                    default => ['Jenis tidak diketahui', 'ND', 'cm-mono--slate'],
                                };
                            @endphp
                            <tr>
                                <th scope="row">
                                    <div class="cm-entity-cell">
                                        <span class="cm-mono {{ $nodeTone }}" aria-hidden="true">{{ $nodeMono }}</span>
                                        <div class="cm-entity-copy">
                                            <div class="cm-cell-title">{{ $node->name ?: $node->code }}</div>
                                            <div class="cm-cell-code">{{ $node->code }}</div>
                                        </div>
                                    </div>
                                </th>
                                <td>
                                    <span class="cm-node-pill">{{ $nodeTypeLabel }}</span>
                                </td>
                                <td>
                                    @if ($node->room)
                                        <div class="cm-cell-num">{{ $node->room->name }}</div>
                                        <div class="cm-cell-code">Ruangan {{ $node->room->code }}</div>
                                    @elseif ($node->room_id !== null)
                                        <span class="cm-status-sub">Ruangan terkait tidak tersedia di lantai ini</span>
                                    @else
                                        <span class="cm-status-sub">Tanpa ruangan terkait</span>
                                    @endif
                                </td>
                                <td>
                                    <div class="cm-cell-actions">
                                        <span class="dash-badge-dot {{ $node->is_active ? 'dash-badge-dot--positive' : '' }}">
                                            {{ $node->is_active ? 'Aktif' : 'Nonaktif' }}
                                        </span>
                                    </div>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            <div class="ev-list-footer">
                <span>Menampilkan {{ $nodes->firstItem() }}–{{ $nodes->lastItem() }} dari {{ $nodes->total() }} node navigasi</span>
                <div>{{ $nodes->onEachSide(1)->links('admin.partials.pagination', ['resourceLabel' => 'node navigasi']) }}</div>
            </div>
        @endif
    </section>
</div>

@include('admin.partials.shell-end')
@endsection
