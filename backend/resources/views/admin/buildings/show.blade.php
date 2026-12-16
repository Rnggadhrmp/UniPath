@extends('layouts.admin-auth')

@section('title', 'Detail gedung')

@php
    $activeFloorsCount = $floors->where('is_active', true)->count();
    $coordState = ! $building->hasValidCoordinates()
        ? 'missing'
        : ($building->hasVerifiedCoordinates() ? 'verified' : 'pending');
    $coordLabel = match ($coordState) {
        'verified' => 'Terverifikasi',
        'pending' => 'Menunggu verifikasi',
        default => 'Belum diisi',
    };
    $floorRatioPct = (! $isArchived && ($readiness['floor_count'] ?? 0) > 0)
        ? (int) round(($readiness['active_floor_count'] / $readiness['floor_count']) * 100)
        : 0;
    $roomRatioPct = (! $isArchived && ($readiness['room_count'] ?? 0) > 0)
        ? (int) round(($readiness['active_room_count'] / $readiness['room_count']) * 100)
        : 0;
    $linkedRatioPct = (! $isArchived && ($readiness['active_room_count'] ?? 0) > 0)
        ? (int) round(($readiness['linked_room_count'] / $readiness['active_room_count']) * 100)
        : 0;
@endphp

@section('content')
@include('admin.partials.shell-start')

<div class="cm-root">
    {{-- Back Navigation --}}
    <a class="ev-back-link" href="{{ route('admin.buildings.index') }}">← Kembali ke daftar gedung</a>

    {{-- 1. Signature Deep Plum Hero Banner (Phase 10.7) --}}
    <header class="cm-detail-hero">
        <div class="cm-detail-hero-copy">
            <p class="cm-detail-eyebrow">Data Kampus · Detail Gedung · {{ $building->code }}</p>
            <h1>{{ $building->name }}</h1>
            @if (filled($building->description))
                <p class="cm-detail-desc">{{ $building->description }}</p>
            @endif
            <div class="cm-detail-pills">
                <span class="cm-hero-pill {{ $building->status === 'published' ? 'cm-hero-pill--positive' : '' }}">
                    {{ $building->status === 'published' ? 'Terbit' : 'Draf' }}
                </span>
                <span class="cm-hero-pill {{ $coordState === 'verified' ? 'cm-hero-pill--positive' : ($coordState === 'pending' ? 'cm-hero-pill--warning' : '') }}">
                    Koordinat: {{ $coordLabel }}
                </span>
                @if ($isArchived)
                    <span class="cm-hero-pill cm-hero-pill--warning">Arsip · Baca saja</span>
                @endif
            </div>
        </div>

        <div class="cm-detail-hero-right">
            <svg class="cm-detail-schematic" viewBox="0 0 196 62" fill="none" aria-hidden="true">
                <path d="M10 52V16H60V8H118V24H184V52H130V34H82V52H10Z" stroke="currentColor" stroke-width="1.5" stroke-linejoin="round" />
                <path d="M36 16V36H82M118 24V40H160" stroke="currentColor" stroke-width="1.2" stroke-dasharray="3 3" opacity="0.65" />
                <circle cx="60" cy="36" r="4.5" fill="currentColor" opacity="0.3" />
                <circle cx="60" cy="36" r="2.2" fill="#f6bd75" />
                <circle cx="118" cy="24" r="2.4" fill="currentColor" />
                <circle cx="160" cy="40" r="2.4" fill="#34d399" />
            </svg>

            @unless ($isArchived)
                <div class="cm-detail-hero-actions">
                    <a class="admin-action admin-action-primary" href="{{ route('admin.buildings.edit', $building) }}">Edit gedung</a>
                    <a class="cm-hero-btn-glass" href="#building-data-sequence-title">Persiapan survei</a>
                </div>
            @endunless
        </div>
    </header>

    @include('admin.partials.legacy-mapping-notice', ['building' => $building])

    {{-- 2. 4-Column Operational Facts Strip --}}
    <dl class="cm-summary-bar" aria-label="Ringkasan data gedung">
        <div class="cm-summary-item">
            <dt class="cm-summary-kicker">Publikasi Gedung</dt>
            <dd class="cm-summary-val">
                <span class="dash-badge-dot {{ $building->status === 'published' ? 'dash-badge-dot--positive' : '' }}">
                    {{ $building->status === 'published' ? 'Terbit' : 'Draf' }}
                </span>
            </dd>
            <dd class="cm-summary-sub">Memerlukan koordinat terverifikasi &amp; graf valid</dd>
        </div>
        <div class="cm-summary-item">
            <dt class="cm-summary-kicker">Status Koordinat</dt>
            <dd class="cm-summary-val">{{ $coordLabel }}</dd>
            @if ($building->hasValidCoordinates())
                <dd class="cm-summary-sub tabular-nums">{{ $building->latitude }}, {{ $building->longitude }}</dd>
            @else
                <dd class="cm-summary-sub">Belum dicatat di profil gedung</dd>
            @endif
        </div>
        <div class="cm-summary-item">
            <dt class="cm-summary-kicker">Versi Graf Tersimpan</dt>
            <dd class="cm-summary-val cm-summary-val--lg">v{{ $building->graph_version }}</dd>
            <dd class="cm-summary-sub">Nomor revisi graf aktif</dd>
        </div>
        <div class="cm-summary-item">
            <dt class="cm-summary-kicker">Lantai Aktif</dt>
            <dd class="cm-summary-val cm-summary-val--lg">{{ $activeFloorsCount }} lantai</dd>
            <dd class="cm-summary-sub">Dari {{ $floors->count() }} lantai tersimpan</dd>
        </div>
    </dl>

    @unless ($isArchived)
        {{-- 3. 2-Column Operational Workflow Cards --}}
        <div class="cm-workflow-grid">
            <section class="dash-card cm-workflow-card" aria-labelledby="coordinate-management-title">
                <div class="dash-card-header">
                    <div>
                        <h2 id="coordinate-management-title">Verifikasi koordinat</h2>
                        <p class="dash-card-sub">Pemeriksaan lokasi fisik secara mandiri oleh admin</p>
                    </div>
                    <span class="dash-badge-dot {{ $coordState === 'verified' ? 'dash-badge-dot--positive' : ($coordState === 'pending' ? 'dash-badge-dot--warning' : '') }}">
                        {{ $coordLabel }}
                    </span>
                </div>

                @if ($building->hasVerifiedCoordinates())
                    <p class="text-sm">
                        Koordinat dicatat telah diperiksa oleh admin pada
                        <strong class="tabular-nums">
                            <time datetime="{{ $building->coordinates_verified_at->toIso8601String() }}">{{ $building->coordinates_verified_at->timezone('Asia/Jakarta')->locale('id')->translatedFormat('d M Y, H:i') }} WIB</time>
                        </strong>.
                    </p>
                    <p class="ev-field-help">Verifikasi ini mencatat pemeriksaan admin; sistem tidak dapat membuktikan akurasi lokasi fisik secara otomatis.</p>
                @elseif ($building->hasValidCoordinates())
                    <p class="ev-field-help">Koordinat tersedia tetapi belum diverifikasi. Periksa secara mandiri dengan sumber lokasi kampus yang dapat dipercaya.</p>
                    <form action="{{ route('admin.buildings.coordinates.verify', $building) }}" method="POST" class="grid gap-3">
                        @csrf
                        <label class="cm-check-label">
                            <input type="checkbox" name="confirmation" value="1" required @checked(old('confirmation')) @error('confirmation') aria-invalid="true" aria-describedby="confirmation-error" @enderror>
                            <span>Saya telah memeriksa pasangan koordinat ini secara independen dari sumber yang dapat dipercaya.</span>
                        </label>
                        @include('admin.buildings.field-error', ['name' => 'confirmation'])
                        @include('admin.buildings.field-error', ['name' => 'coordinates'])
                        <div>
                            <button class="admin-action admin-action-primary" type="submit">Catat verifikasi koordinat</button>
                        </div>
                    </form>
                @else
                    <p class="ev-field-help">Lengkapi latitude dan longitude pada form edit sebelum koordinat dapat diperiksa.</p>
                    <div>
                        <a class="admin-action" href="{{ route('admin.buildings.edit', $building) }}">Lengkapi koordinat di Edit</a>
                    </div>
                    @error('coordinates')
                        <p class="cm-quiet-alert">{{ $message }}</p>
                    @enderror
                @endif
            </section>

            <section class="dash-card cm-workflow-card" aria-labelledby="publication-title">
                <div class="dash-card-header">
                    <div>
                        <h2 id="publication-title">Publikasi navigasi gedung</h2>
                        <p class="dash-card-sub">Kontrol ketersediaan titik gedung, denah, dan graf publik</p>
                    </div>
                    <span class="dash-badge-dot {{ $building->status === 'published' ? 'dash-badge-dot--positive' : '' }}">
                        {{ $building->status === 'published' ? 'Terbit' : 'Draf' }}
                    </span>
                </div>

                @if ($building->status === 'published')
                    <p class="ev-field-help">Graf dan denah tersedia melalui API publik selama struktur dan cakupan minimum rute memenuhi syarat.</p>
                    <form action="{{ route('admin.buildings.unpublish', $building) }}" method="POST" class="grid gap-3">
                        @csrf
                        <label class="cm-check-label">
                            <input type="checkbox" name="confirmation" value="1" required>
                            <span>Saya memahami gedung akan dikembalikan ke draf dan tidak lagi muncul pada daftar titik gedung publik.</span>
                        </label>
                        <div>
                            <button class="admin-action" type="submit">Kembalikan ke draf</button>
                        </div>
                    </form>
                @else
                    @if (! $readiness['publishable'])
                        <div class="cm-quiet-alert">
                            <strong>Belum dapat diterbitkan.</strong> Lihat persyaratan pada bagian kesiapan data gedung di bawah sebelum melakukan publikasi.
                        </div>
                    @else
                        <p class="ev-field-help">Koordinat terverifikasi dan graf memenuhi syarat teknis. Pastikan denah telah disetujui untuk diakses publik.</p>
                        <form action="{{ route('admin.buildings.publish', $building) }}" method="POST" class="grid gap-3">
                            @csrf
                            <label class="cm-check-label">
                                <input type="checkbox" name="confirmation" value="1" required>
                                <span>Saya menyetujui publikasi titik gedung, denah, dan graf lantai aktif melalui API.</span>
                            </label>
                            <div>
                                <button class="admin-action admin-action-primary" type="submit">Terbitkan navigasi gedung</button>
                            </div>
                        </form>
                    @endif
                @endif

                @if ($errors->has('publication'))
                    <ul class="cm-quiet-alert list-disc pl-5" role="alert">
                        @foreach ($errors->get('publication') as $message)
                            <li>{{ $message }}</li>
                        @endforeach
                    </ul>
                @endif
            </section>
        </div>

        {{-- 4. Building Data Readiness & Graph V2 Eligibility --}}
        <section class="dash-card" aria-labelledby="indoor-readiness-title">
            <div class="dash-card-header">
                <div>
                    <h2 id="indoor-readiness-title">Kesiapan data gedung</h2>
                    <p class="dash-card-sub">Ringkasan dihitung dari data tersimpan. Ini bukan persentase kesiapan atau pengesahan kondisi fisik.</p>
                </div>
                @if ($readiness['graph_eligible'])
                    <span class="dash-badge-dot dash-badge-dot--positive">Prasyarat Graph V2 terpenuhi</span>
                @else
                    <span class="dash-badge-dot dash-badge-dot--warning">Graph V2 belum memenuhi prasyarat</span>
                @endif
            </div>

            <div class="ev-editorial-rule" aria-hidden="true"></div>

            {{-- Compact Visual Data Ratios (100% Real Controller Counts) --}}
            <div class="cm-readiness-bars">
                <div class="cm-progress-tile">
                    <div class="cm-progress-top">
                        <span class="cm-progress-label">Lantai aktif</span>
                        <span class="cm-progress-val">{{ $readiness['active_floor_count'] }} / {{ $readiness['floor_count'] }}</span>
                    </div>
                    <div class="cm-progress-track" aria-hidden="true">
                        <div class="cm-progress-fill" style="width: {{ $floorRatioPct }}%;"></div>
                    </div>
                </div>
                <div class="cm-progress-tile">
                    <div class="cm-progress-top">
                        <span class="cm-progress-label">Ruang aktif</span>
                        <span class="cm-progress-val">{{ $readiness['active_room_count'] }} / {{ $readiness['room_count'] }}</span>
                    </div>
                    <div class="cm-progress-track" aria-hidden="true">
                        <div class="cm-progress-fill" style="width: {{ $roomRatioPct }}%;"></div>
                    </div>
                </div>
                <div class="cm-progress-tile">
                    <div class="cm-progress-top">
                        <span class="cm-progress-label">Ruang tertaut node</span>
                        <span class="cm-progress-val">{{ $readiness['linked_room_count'] }} / {{ $readiness['active_room_count'] }}</span>
                    </div>
                    <div class="cm-progress-track" aria-hidden="true">
                        <div class="cm-progress-fill" style="width: {{ $linkedRatioPct }}%;"></div>
                    </div>
                </div>
            </div>

            {{-- Operational Quick Shortcuts --}}
            <div class="cm-shortcut-row">
                <a class="admin-action" href="{{ route('admin.buildings.survey', $building) }}">Buka lembar survei untuk dicetak</a>
                <a class="admin-action" href="{{ route('admin.buildings.inter-floor-connections.index', $building) }}">Kelola koneksi antarlantai</a>
                <a class="admin-action" href="{{ route('admin.qr-checkpoints.index', ['building_id' => $building->id]) }}">Tinjau checkpoint QR</a>
                <a class="admin-action" href="{{ route('admin.rooms.index', ['building_id' => $building->id]) }}">Tinjau daftar ruang</a>
            </div>

            {{-- Complete Laravel Readiness Specification Grid --}}
            <dl class="cm-spec-grid cm-subpanel">
                <div>
                    <dt>Profil gedung</dt>
                    <dd>{{ $readiness['profile_complete'] ? 'Nama dan kode tercatat' : 'Perlu dilengkapi' }}</dd>
                </div>
                <div>
                    <dt>Koordinat geografis</dt>
                    <dd>{{ $readiness['coordinate_label'] }}</dd>
                </div>
                <div>
                    <dt>Titik gedung publik</dt>
                    <dd>
                        @if ($readiness['point_published'])
                            Terbit dan terverifikasi
                        @elseif ($readiness['publishable'])
                            Prasyarat terpenuhi; masih draf
                        @else
                            Belum memenuhi prasyarat publikasi
                        @endif
                    </dd>
                </div>
                <div>
                    <dt>Lantai terdaftar</dt>
                    <dd>{{ $readiness['active_floor_count'] }} aktif dari {{ $readiness['floor_count'] }} lantai</dd>
                </div>
                <div>
                    <dt>Ruang</dt>
                    <dd>{{ $readiness['active_room_count'] }} aktif dari {{ $readiness['room_count'] }} ruang</dd>
                </div>
                <div>
                    <dt>Denah dan dimensi lantai aktif</dt>
                    <dd>Admin: {{ $readiness['floorplan_ready_count'] }} terbaca · jalur Graph V2 publik: {{ $readiness['public_floorplan_ready_count'] }} dari {{ $readiness['active_floor_count'] }} lantai</dd>
                </div>
                <div>
                    <dt>Node dan edge aktif</dt>
                    <dd>{{ $readiness['active_node_count'] }} node · {{ $readiness['active_edge_count'] }} edge</dd>
                </div>
                <div>
                    <dt>Ruang tertaut ke node tujuan</dt>
                    <dd>{{ $readiness['linked_room_count'] }} dari {{ $readiness['active_room_count'] }} ruang aktif</dd>
                </div>
                <div>
                    <dt>Koneksi antarlantai</dt>
                    <dd>{{ $readiness['inter_floor_edge_count'] }} edge tangga/lift aktif yang valid</dd>
                </div>
                <div>
                    <dt>Checkpoint QR aktif</dt>
                    <dd>{{ $readiness['qr_checkpoint_count'] }} tercatat; checkpoint QR bukan syarat endpoint Graph V2 saat ini.</dd>
                </div>
            </dl>

            {{-- Graph V2 Prerequisite & Blockers --}}
            <div class="cm-subpanel" aria-labelledby="graph-prerequisite-title">
                <h3 id="graph-prerequisite-title">Kelayakan data untuk endpoint Graph V2</h3>
                @if ($readiness['graph_blockers'])
                    <p class="ev-field-help">Selesaikan kekurangan berikut sebelum gedung dan graf dapat disajikan oleh jalur navigasi publik:</p>
                    <ul class="cm-quiet-alert list-disc space-y-1 pl-6">
                        @foreach ($readiness['graph_blockers'] as $blocker)
                            <li>{{ $blocker }}</li>
                        @endforeach
                    </ul>
                @else
                    <p class="ev-field-help">Struktur graf dan cakupan minimum rute memenuhi syarat. Periksa cakupan tiap pintu masuk dan cocokkan jalurnya dengan kondisi lapangan.</p>
                @endif

                @if ($readiness['graph_warnings'])
                    <ul class="cm-quiet-warn list-disc space-y-1 pl-6" aria-label="Catatan cakupan navigasi">
                        @foreach ($readiness['graph_warnings'] as $warning)
                            <li>{{ $warning }}</li>
                        @endforeach
                    </ul>
                @endif
            </div>

            {{-- Route Coverage Analysis --}}
            <div class="cm-subpanel" aria-labelledby="route-coverage-title">
                <h3 id="route-coverage-title">Cakupan rute dari pintu masuk</h3>
                @if ($readiness['coverage'] === null)
                    <p class="ev-field-help">Cakupan dapat dihitung setelah struktur graf lantai aktif memenuhi syarat.</p>
                @else
                    @php
                        $coverage = $readiness['coverage'];
                    @endphp
                    <p class="ev-field-help">Kelompok graf dihitung tanpa memperhatikan arah. Jangkauan rute mengikuti arah koneksi. Tujuan publik harus dapat dicapai dari minimal satu pintu masuk.</p>
                    <dl class="cm-coverage-kpis">
                        <div class="cm-coverage-kpi"><dt>Kelompok graf</dt><dd>{{ $coverage['groups'] }}</dd></div>
                        <div class="cm-coverage-kpi"><dt>Node terisolasi</dt><dd>{{ count($coverage['isolated_codes']) }}</dd></div>
                        <div class="cm-coverage-kpi"><dt>Pintu masuk aktif</dt><dd>{{ count($coverage['entries']) }}</dd></div>
                        <div class="cm-coverage-kpi"><dt>Tujuan terjangkau</dt><dd>{{ count($coverage['reachable_room_ids']) }}</dd></div>
                        <div class="cm-coverage-kpi"><dt>Tak terjangkau</dt><dd>{{ count($coverage['unreachable_room_ids']) }}</dd></div>
                    </dl>
                    @if ($coverage['isolated_codes'])
                        <p class="text-sm wrap-anywhere">Periksa koneksi node {{ implode(', ', $coverage['isolated_codes']) }}.</p>
                    @endif
                    @if ($coverage['unreachable_room_ids'])
                        <ul class="list-disc pl-5 text-sm" aria-label="Ruang yang belum terjangkau">
                            @foreach ($coverage['unreachable_room_ids'] as $roomId)
                                <li>{{ $readiness['coverage_rooms'][$roomId]->code }} · {{ $readiness['coverage_rooms'][$roomId]->name }}</li>
                            @endforeach
                        </ul>
                    @endif
                    @foreach ($coverage['entries'] as $entry)
                        <div class="text-sm wrap-anywhere">
                            <p class="font-semibold">{{ $entry['code'] }} · {{ $readiness['coverage_floors'][$entry['floor_id']] }}</p>
                            <p class="ev-field-help">{{ count($entry['room_ids']) }} tujuan ruang terjangkau. Lantai lain: {{ collect($entry['other_floor_ids'])->map(fn ($id) => $readiness['coverage_floors'][$id])->implode(', ') ?: 'belum terjangkau' }}.</p>
                        </div>
                    @endforeach
                    <p class="ev-field-help">Untuk koreksi, tarik gedung terbit ke draf lalu nonaktifkan lantai. Koneksi aktif ke lantai lain harus ditinjau sebelum lantai dapat dinonaktifkan.</p>
                @endif
            </div>
        </section>

        {{-- 5. Navigation Survey Preparation Checklist --}}
        <section class="dash-card" aria-labelledby="building-data-sequence-title">
            <div class="dash-card-header">
                <div>
                    <h2 id="building-data-sequence-title">Persiapan survei navigasi</h2>
                    <p class="dash-card-sub">Gunakan data tersimpan sebagai titik awal. Nama, izin denah, dan kondisi jalur perlu dicocokkan dengan sumber resmi atau pengamatan lapangan.</p>
                </div>
                <a class="admin-action shrink-0" href="{{ route('admin.buildings.survey', $building) }}">Buka lembar survei untuk dicetak</a>
            </div>

            <div class="ev-editorial-rule" aria-hidden="true"></div>

            <ol class="cm-survey-grid">
                <li class="cm-survey-step">
                    <span class="cm-survey-num" aria-hidden="true">01</span>
                    <div class="cm-survey-body">
                        <h3>Identitas dan koordinat</h3>
                        <p>{{ $readiness['profile_complete'] ? 'Nama dan kode tercatat.' : 'Nama atau kode belum lengkap.' }} Status koordinat: {{ $readiness['coordinate_label'] }}.</p>
                        <div class="cm-survey-links">
                            <a class="admin-link" href="{{ route('admin.buildings.edit', $building) }}">Periksa profil gedung</a>
                            <a class="admin-link" href="#coordinate-management-title">Tinjau verifikasi koordinat</a>
                        </div>
                    </div>
                </li>
                <li class="cm-survey-step">
                    <span class="cm-survey-num" aria-hidden="true">02</span>
                    <div class="cm-survey-body">
                        <h3>Lantai, denah, dan ruang</h3>
                        @if ($floors->isEmpty())
                            <p>Belum ada lantai tercatat. Cocokkan nomor dan label lantai dengan papan penanda, lalu siapkan denah berizin dan inventaris ruang.</p>
                            <div class="cm-survey-links">
                                <a class="admin-link" href="{{ route('admin.buildings.floors.create', $building) }}">Tambah lantai setelah survei</a>
                            </div>
                        @else
                            <p>{{ $floors->count() }} lantai dan {{ $readiness['room_count'] }} ruang tercatat. Periksa izin, orientasi dan dimensi denah, serta kecocokan kode ruang dengan papan penanda.</p>
                            <div class="cm-survey-links">
                                <a class="admin-link" href="#floors-title">Tinjau rincian per lantai</a>
                                <a class="admin-link" href="{{ route('admin.rooms.index', ['building_id' => $building->id]) }}">Tinjau daftar ruang</a>
                            </div>
                        @endif
                    </div>
                </li>
                <li class="cm-survey-step">
                    <span class="cm-survey-num" aria-hidden="true">03</span>
                    <div class="cm-survey-body">
                        <h3>Titik, jalur, dan checkpoint QR</h3>
                        <p>Ukur jarak dari titik ke titik dan catat arah yang dapat dilalui. Jika ada beberapa lantai, periksa akses tangga atau lift. Jika QR diperlukan, cocokkan lokasi fisik dan titik tujuan.</p>
                        <div class="cm-survey-links">
                            <a class="admin-link" href="{{ route('admin.buildings.inter-floor-connections.index', $building) }}">Tinjau koneksi antarlantai</a>
                            <a class="admin-link" href="{{ route('admin.qr-checkpoints.index', ['building_id' => $building->id]) }}">Tinjau checkpoint QR</a>
                        </div>
                    </div>
                </li>
                <li class="cm-survey-step">
                    <span class="cm-survey-num" aria-hidden="true">04</span>
                    <div class="cm-survey-body">
                        <h3>Pemeriksaan teknis</h3>
                        <p>{{ $readiness['publishable'] ? 'Persyaratan teknis terpenuhi saat ini.' : 'Persyaratan teknis belum terpenuhi.' }} Status terbit tetap mengikuti tindakan publikasi yang terpisah.</p>
                        <div class="cm-survey-links">
                            <a class="admin-link" href="#graph-prerequisite-title">Lihat penghalang dan cakupan rute</a>
                        </div>
                    </div>
                </li>
            </ol>
        </section>
    @endunless

    {{-- 6. Stored Floors Directory --}}
    <section class="dash-card" aria-labelledby="floors-title">
        <div class="dash-card-header">
            <div>
                <h2 id="floors-title">Lantai tersimpan</h2>
                <p class="dash-card-sub">{{ $floors->count() }} lantai terdaftar pada gedung {{ $building->code }}</p>
            </div>
            @unless ($isArchived)
                <a class="admin-action admin-action-primary shrink-0" href="{{ route('admin.buildings.floors.create', $building) }}">Tambah Lantai</a>
            @endunless
        </div>

        <div class="ev-editorial-rule" aria-hidden="true"></div>

        @if ($floors->isEmpty())
            <div class="admin-empty events-empty">
                <strong>Gedung ini belum memiliki data lantai.</strong>
                @unless ($isArchived)
                    <p class="mt-1">Tambahkan lantai pertama setelah melakukan pencocokan nomor dan label lantai di lapangan.</p>
                @endunless
            </div>
        @else
            <div class="cm-floor-list">
                @foreach ($floors as $floor)
                    @php
                        $floorTitle = $floor['label'] ?: 'Lantai '.$floor['floor_number'];
                        $floorDim = $floor['dimensions_invalid']
                            ? 'Dimensi tidak valid'
                            : ($floor['dimensions_missing'] ? 'Dimensi belum tercatat' : $floor['width_m'].' × '.$floor['height_m'].' m');
                        $floorPlanLabel = $floor['floorplan_private'] && $floor['floorplan_admin_preview']
                            ? 'Denah tersedia · privat'
                            : ($floor['floorplan_available']
                                ? ($floor['floorplan_admin_preview'] ? 'Denah tersedia & terbaca' : 'Denah Graph V2 (perlu raster)')
                                : ($floor['floorplan_invalid'] ? 'Berkas denah perlu diperiksa' : 'Denah belum diunggah'));
                    @endphp
                    <article class="cm-floor-row" aria-labelledby="gedung-lantai-{{ $floor['id'] }}">
                        <span class="cm-mono {{ $floor['is_active'] ? 'cm-mono--indigo' : 'cm-mono--slate' }}" aria-hidden="true">
                            L{{ $floor['floor_number'] }}
                        </span>
                        <div class="cm-floor-title">
                            <h3 id="gedung-lantai-{{ $floor['id'] }}">{{ $floorTitle }}</h3>
                            <p>{{ $floorPlanLabel }} · {{ $floorDim }}</p>
                        </div>
                        <div class="cm-floor-stats">
                            <span><strong>{{ $floor['active_rooms_count'] }}/{{ $floor['rooms_count'] }}</strong> ruang aktif</span>
                            <span><strong>{{ $floor['active_nodes_count'] }}/{{ $floor['nodes_count'] }}</strong> node aktif</span>
                            @unless ($isArchived)
                                <span><strong>{{ $floor['local_edges_count'] }}</strong> koneksi</span>
                                <span><strong>{{ $floor['checkpoints_count'] }}</strong> QR</span>
                            @endunless
                        </div>
                        <div>
                            <span class="dash-badge-dot {{ $floor['is_active'] ? 'dash-badge-dot--positive' : '' }}">
                                {{ $floor['is_active'] ? 'Aktif' : 'Nonaktif' }}
                            </span>
                        </div>
                        <div>
                            <a href="{{ route('admin.buildings.floors.show', ['building' => $building, 'floor' => $floor['id']]) }}" class="ev-detail-link">
                                Lihat detail lantai →<span class="sr-only"> {{ $floor['label'] ?: $floor['floor_number'] }}</span>
                            </a>
                        </div>
                    </article>
                @endforeach
            </div>
        @endif
    </section>
</div>

@include('admin.partials.shell-end')
@endsection
