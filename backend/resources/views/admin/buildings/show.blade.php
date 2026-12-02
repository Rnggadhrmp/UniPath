@extends('layouts.admin-auth')

@section('title', 'Detail gedung')

@section('content')
@include('admin.partials.shell-start')
@include('admin.partials.breadcrumb', [
    'crumbs' => [['Ringkasan', route('admin.dashboard')], ['Gedung', route('admin.buildings.index')]],
    'current' => $building->code,
])

<div class="flex flex-wrap items-start justify-between gap-4">
    <x-admin.page-heading :title="$building->name" :description="$building->code" />
    @unless ($isArchived)
        <div class="flex flex-wrap gap-2">
            <a class="admin-action" href="{{ route('admin.buildings.edit', $building) }}">Edit gedung</a>
            <a class="admin-action" href="#building-data-sequence-title">Persiapan survei</a>
        </div>
    @endunless
</div>

@include('admin.partials.legacy-mapping-notice', ['building' => $building])

<dl class="admin-panel admin-metrics mt-5">
    <div>
        <dt>Publikasi gedung</dt>
        <dd>@include('admin.partials.badge', ['label' => $building->status === 'published' ? 'Terbit' : 'Draf', 'tone' => $building->status === 'published' ? 'positive' : null])</dd>
        <dd class="admin-metric-note">Publikasi memerlukan koordinat terverifikasi dan graf lantai aktif yang valid.</dd>
    </div>
    <div>
        <dt>Status koordinat</dt>
        <dd class="admin-metric-note">
            @if (! $building->hasValidCoordinates())
                Belum diisi
            @elseif (! $building->hasVerifiedCoordinates())
                Menunggu verifikasi
            @else
                Terverifikasi
            @endif
        </dd>
        @if ($building->hasValidCoordinates())
            <dd class="admin-metric-note tabular-nums">{{ $building->latitude }}, {{ $building->longitude }}</dd>
        @endif
    </div>
    <div><dt>Versi graf tersimpan</dt><dd class="admin-metric-value">{{ $building->graph_version }}</dd></div>
    <div><dt>Lantai aktif</dt><dd class="admin-metric-value">{{ $floors->where('is_active', true)->count() }}</dd></div>
</dl>

@unless ($isArchived)
    <div class="mt-5 grid gap-4 xl:grid-cols-2">
        <section class="admin-panel admin-content-panel" aria-labelledby="coordinate-management-title">
            <h2 id="coordinate-management-title" class="text-lg font-bold">Verifikasi koordinat</h2>
            @if ($building->hasVerifiedCoordinates())
                <p class="mt-2 text-sm">Koordinat dicatat telah diperiksa oleh admin pada
                    <time datetime="{{ $building->coordinates_verified_at->toIso8601String() }}">{{ $building->coordinates_verified_at->timezone('Asia/Jakarta')->locale('id')->translatedFormat('d M Y, H:i') }} WIB</time>.
                </p>
                <p class="admin-filter-help mt-1">Verifikasi ini mencatat pemeriksaan admin; sistem tidak dapat membuktikan akurasi lokasi fisik secara otomatis.</p>
            @elseif ($building->hasValidCoordinates())
                <p class="admin-filter-help mt-2">Koordinat tersedia tetapi belum diverifikasi. Periksa secara mandiri dengan sumber lokasi kampus yang dapat dipercaya.</p>
                <form action="{{ route('admin.buildings.coordinates.verify', $building) }}" method="POST" class="mt-4 grid gap-3">
                    @csrf
                    <label class="flex items-start gap-3 text-sm">
                        <input class="mt-1" type="checkbox" name="confirmation" value="1" required @checked(old('confirmation')) @error('confirmation') aria-invalid="true" aria-describedby="confirmation-error" @enderror>
                        <span>Saya telah memeriksa pasangan koordinat ini secara independen dari sumber yang dapat dipercaya.</span>
                    </label>
                    @include('admin.buildings.field-error', ['name' => 'confirmation'])
                    @include('admin.buildings.field-error', ['name' => 'coordinates'])
                    <button class="admin-action admin-action-primary justify-self-start" type="submit">Catat verifikasi koordinat</button>
                </form>
            @else
                <p class="admin-filter-help mt-2">Lengkapi latitude dan longitude pada form edit sebelum koordinat dapat diperiksa.</p>
                @error('coordinates')
                    <p class="admin-message mt-3">{{ $message }}</p>
                @enderror
            @endif
        </section>

        <section class="admin-panel admin-content-panel" aria-labelledby="publication-title">
            <h2 id="publication-title" class="text-lg font-bold">Publikasi navigasi gedung</h2>
            @if ($building->status === 'published')
                <p class="admin-filter-help mt-2">Graf dan denah tersedia melalui API publik selama struktur dan cakupan minimum rute memenuhi syarat.</p>
                <form action="{{ route('admin.buildings.unpublish', $building) }}" method="POST" class="mt-4 grid gap-3">
                    @csrf
                    <label class="flex items-start gap-3 text-sm">
                        <input class="mt-1" type="checkbox" name="confirmation" value="1" required>
                        <span>Saya memahami gedung akan dikembalikan ke draf dan tidak lagi muncul pada daftar titik gedung publik.</span>
                    </label>
                    <button class="admin-action justify-self-start" type="submit">Kembalikan ke draf</button>
                </form>
            @else
                @if (! $readiness['publishable'])
                    <p class="admin-notice mt-3">Belum dapat diterbitkan. Lihat persyaratan pada bagian kesiapan data gedung.</p>
                @else
                    <p class="admin-filter-help mt-2">Koordinat terverifikasi dan graf memenuhi syarat teknis. Pastikan denah telah disetujui untuk diakses publik.</p>
                    <form action="{{ route('admin.buildings.publish', $building) }}" method="POST" class="mt-4 grid gap-3">
                        @csrf
                        <label class="flex items-start gap-3 text-sm">
                            <input class="mt-1" type="checkbox" name="confirmation" value="1" required>
                            <span>Saya menyetujui publikasi titik gedung, denah, dan graf lantai aktif melalui API.</span>
                        </label>
                        <button class="admin-action admin-action-primary justify-self-start" type="submit">Terbitkan navigasi gedung</button>
                    </form>
                @endif
            @endif
            @if ($errors->has('publication'))
                <ul class="admin-notice mt-3" role="alert">
                    @foreach ($errors->get('publication') as $message)
                        <li>{{ $message }}</li>
                    @endforeach
                </ul>
            @endif
        </section>
    </div>

    <section class="admin-panel admin-content-panel mt-5" aria-labelledby="indoor-readiness-title">
        <div class="flex flex-wrap items-start justify-between gap-3">
            <div>
                <h2 id="indoor-readiness-title" class="text-lg font-bold">Kesiapan data gedung</h2>
                <p class="admin-filter-help mt-1">Ringkasan dihitung dari data tersimpan. Ini bukan persentase kesiapan atau pengesahan kondisi fisik.</p>
            </div>
            @if ($readiness['graph_eligible'])
                @include('admin.partials.badge', ['label' => 'Prasyarat Graph V2 terpenuhi', 'tone' => 'positive'])
            @else
                @include('admin.partials.badge', ['label' => 'Graph V2 belum memenuhi prasyarat', 'tone' => 'warning'])
            @endif
        </div>

        <dl class="mt-5 grid gap-x-8 gap-y-4 border-t border-[var(--admin-border)] pt-4 sm:grid-cols-2 xl:grid-cols-3">
            <div>
                <dt class="text-sm font-semibold">Profil gedung</dt>
                <dd class="mt-1 text-sm">{{ $readiness['profile_complete'] ? 'Nama dan kode tercatat' : 'Perlu dilengkapi' }}</dd>
            </div>
            <div>
                <dt class="text-sm font-semibold">Koordinat geografis</dt>
                <dd class="mt-1 text-sm">{{ $readiness['coordinate_label'] }}</dd>
            </div>
            <div>
                <dt class="text-sm font-semibold">Titik gedung publik</dt>
                <dd class="mt-1 text-sm">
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
                <dt class="text-sm font-semibold">Lantai terdaftar</dt>
                <dd class="mt-1 text-sm tabular-nums">{{ $readiness['active_floor_count'] }} aktif dari {{ $readiness['floor_count'] }} lantai</dd>
            </div>
            <div>
                <dt class="text-sm font-semibold">Ruang</dt>
                <dd class="mt-1 text-sm tabular-nums">{{ $readiness['active_room_count'] }} aktif dari {{ $readiness['room_count'] }} ruang</dd>
            </div>
            <div>
                <dt class="text-sm font-semibold">Denah dan dimensi lantai aktif</dt>
                <dd class="mt-1 text-sm tabular-nums">Admin: {{ $readiness['floorplan_ready_count'] }} terbaca · jalur Graph V2 publik: {{ $readiness['public_floorplan_ready_count'] }} dari {{ $readiness['active_floor_count'] }} lantai</dd>
            </div>
            <div>
                <dt class="text-sm font-semibold">Node dan edge aktif</dt>
                <dd class="mt-1 text-sm tabular-nums">{{ $readiness['active_node_count'] }} node · {{ $readiness['active_edge_count'] }} edge</dd>
            </div>
            <div>
                <dt class="text-sm font-semibold">Ruang tertaut ke node tujuan</dt>
                <dd class="mt-1 text-sm tabular-nums">{{ $readiness['linked_room_count'] }} dari {{ $readiness['active_room_count'] }} ruang aktif</dd>
            </div>
            <div>
                <dt class="text-sm font-semibold">Koneksi antarlantai</dt>
                <dd class="mt-1 text-sm tabular-nums">{{ $readiness['inter_floor_edge_count'] }} edge tangga/lift aktif yang valid</dd>
            </div>
            <div>
                <dt class="text-sm font-semibold">Checkpoint QR aktif</dt>
                <dd class="mt-1 text-sm">{{ $readiness['qr_checkpoint_count'] }} tercatat; checkpoint QR bukan syarat endpoint Graph V2 saat ini.</dd>
            </div>
        </dl>

        <div class="mt-5 border-t border-[var(--admin-border)] pt-4" aria-labelledby="graph-prerequisite-title">
            <h3 id="graph-prerequisite-title" class="font-semibold">Kelayakan data untuk endpoint Graph V2</h3>
            @if ($readiness['graph_blockers'])
                <p class="admin-filter-help mt-1">Selesaikan kekurangan berikut sebelum gedung dan graf dapat disajikan oleh jalur navigasi publik:</p>
                <ul class="mt-2 list-disc space-y-1 pl-5 text-sm">
                    @foreach ($readiness['graph_blockers'] as $blocker)
                        <li>{{ $blocker }}</li>
                    @endforeach
                </ul>
            @else
                <p class="admin-filter-help mt-1">Struktur graf dan cakupan minimum rute memenuhi syarat. Periksa cakupan tiap pintu masuk dan cocokkan jalurnya dengan kondisi lapangan.</p>
            @endif

            @if ($readiness['graph_warnings'])
                <ul class="admin-notice mt-3 space-y-1 pl-5" aria-label="Catatan cakupan navigasi">
                    @foreach ($readiness['graph_warnings'] as $warning)
                        <li class="list-disc">{{ $warning }}</li>
                    @endforeach
                </ul>
            @endif
        </div>
        <div class="mt-5 border-t border-[var(--admin-border)] pt-4" aria-labelledby="route-coverage-title">
            <h3 id="route-coverage-title" class="font-semibold">Cakupan rute dari pintu masuk</h3>
            @if ($readiness['coverage'] === null)
                <p class="admin-filter-help mt-1">Cakupan dapat dihitung setelah struktur graf lantai aktif memenuhi syarat.</p>
            @else
                @php($coverage = $readiness['coverage'])
                <p class="admin-filter-help mt-1">Kelompok graf dihitung tanpa memperhatikan arah. Jangkauan rute mengikuti arah koneksi. Tujuan publik harus dapat dicapai dari minimal satu pintu masuk.</p>
                <dl class="mt-3 grid gap-3 text-sm sm:grid-cols-2 xl:grid-cols-3">
                    <div><dt>Kelompok graf</dt><dd class="font-semibold">{{ $coverage['groups'] }}</dd></div>
                    <div><dt>Node terisolasi</dt><dd class="font-semibold">{{ count($coverage['isolated_codes']) }}</dd></div>
                    <div><dt>Pintu masuk aktif</dt><dd class="font-semibold">{{ count($coverage['entries']) }}</dd></div>
                    <div><dt>Tujuan ruang terjangkau</dt><dd class="font-semibold">{{ count($coverage['reachable_room_ids']) }}</dd></div>
                    <div><dt>Tujuan ruang tak terjangkau</dt><dd class="font-semibold">{{ count($coverage['unreachable_room_ids']) }}</dd></div>
                </dl>
                @if ($coverage['isolated_codes'])
                    <p class="mt-3 text-sm wrap-anywhere">Periksa koneksi node {{ implode(', ', $coverage['isolated_codes']) }}.</p>
                @endif
                @if ($coverage['unreachable_room_ids'])
                    <ul class="mt-3 list-disc pl-5 text-sm" aria-label="Ruang yang belum terjangkau">
                        @foreach ($coverage['unreachable_room_ids'] as $roomId)
                            <li>{{ $readiness['coverage_rooms'][$roomId]->code }} · {{ $readiness['coverage_rooms'][$roomId]->name }}</li>
                        @endforeach
                    </ul>
                @endif
                @foreach ($coverage['entries'] as $entry)
                    <div class="mt-3 text-sm wrap-anywhere">
                        <p class="font-semibold">{{ $entry['code'] }} · {{ $readiness['coverage_floors'][$entry['floor_id']] }}</p>
                        <p>{{ count($entry['room_ids']) }} tujuan ruang terjangkau. Lantai lain: {{ collect($entry['other_floor_ids'])->map(fn ($id) => $readiness['coverage_floors'][$id])->implode(', ') ?: 'belum terjangkau' }}.</p>
                    </div>
                @endforeach
                <p class="admin-filter-help mt-3">Untuk koreksi, tarik gedung terbit ke draf lalu nonaktifkan lantai. Koneksi aktif ke lantai lain harus ditinjau sebelum lantai dapat dinonaktifkan.</p>
            @endif
        </div>
    </section>

    <section class="admin-panel admin-content-panel admin-section" aria-labelledby="building-data-sequence-title">
        <div class="flex flex-wrap items-start justify-between gap-3">
            <div>
                <h2 id="building-data-sequence-title" class="text-lg font-bold">Persiapan survei navigasi</h2>
                <p class="admin-filter-help mt-1">Gunakan data tersimpan sebagai titik awal. Nama, izin denah, dan kondisi jalur perlu dicocokkan dengan sumber resmi atau pengamatan lapangan.</p>
            </div>
            <a class="admin-action" href="{{ route('admin.buildings.survey', $building) }}">Buka lembar survei untuk dicetak</a>
        </div>
        <ol class="mt-4 list-decimal space-y-4 pl-5 text-sm">
            <li>
                <h3 class="font-semibold">Identitas dan koordinat</h3>
                <p>{{ $readiness['profile_complete'] ? 'Nama dan kode tercatat.' : 'Nama atau kode belum lengkap.' }} Status koordinat: {{ $readiness['coordinate_label'] }}.</p>
                <a class="admin-link" href="{{ route('admin.buildings.edit', $building) }}">Periksa profil gedung</a> ·
                <a class="admin-link" href="#coordinate-management-title">Tinjau verifikasi koordinat</a>
            </li>
            <li>
                <h3 class="font-semibold">Lantai, denah, dan ruang</h3>
                @if ($floors->isEmpty())
                    <p>Belum ada lantai tercatat. Cocokkan nomor dan label lantai dengan papan penanda, lalu siapkan denah berizin dan inventaris ruang.</p>
                    <a class="admin-link" href="{{ route('admin.buildings.floors.create', $building) }}">Tambah lantai setelah survei</a>
                @else
                    <p>{{ $floors->count() }} lantai dan {{ $readiness['room_count'] }} ruang tercatat. Periksa izin, orientasi dan dimensi denah, serta kecocokan kode ruang dengan papan penanda.</p>
                    <a class="admin-link" href="#floors-title">Tinjau rincian per lantai</a> ·
                    <a class="admin-link" href="{{ route('admin.rooms.index', ['building_id' => $building->id]) }}">Tinjau daftar ruang</a>
                @endif
            </li>
            <li>
                <h3 class="font-semibold">Titik, jalur, dan checkpoint QR</h3>
                <p>Ukur jarak dari titik ke titik dan catat arah yang dapat dilalui. Jika ada beberapa lantai, periksa akses tangga atau lift. Jika QR diperlukan, cocokkan lokasi fisik dan titik tujuan.</p>
                <a class="admin-link" href="{{ route('admin.buildings.inter-floor-connections.index', $building) }}">Tinjau koneksi antarlantai</a> ·
                <a class="admin-link" href="{{ route('admin.qr-checkpoints.index', ['building_id' => $building->id]) }}">Tinjau checkpoint QR</a>
            </li>
            <li>
                <h3 class="font-semibold">Pemeriksaan teknis</h3>
                <p>{{ $readiness['publishable'] ? 'Persyaratan teknis terpenuhi saat ini.' : 'Persyaratan teknis belum terpenuhi.' }} Status terbit tetap mengikuti tindakan publikasi yang terpisah.</p>
                <a class="admin-link" href="#graph-prerequisite-title">Lihat penghalang dan cakupan rute</a>
            </li>
        </ol>
    </section>
    <section class="admin-panel admin-content-panel admin-section" aria-labelledby="inter-floor-workflow-title">
        <div class="flex flex-wrap items-start justify-between gap-3">
            <div class="max-w-3xl">
                <h2 id="inter-floor-workflow-title" class="text-lg font-bold">Koneksi antarlantai</h2>
                <p class="admin-filter-help mt-1">Hubungkan node tangga atau lift yang sudah aktif pada dua lantai berbeda. Jarak dan arah harus berasal dari pemeriksaan lapangan.</p>
            </div>
            <a class="admin-action" href="{{ route('admin.buildings.inter-floor-connections.index', $building) }}">Kelola koneksi antarlantai</a>
        </div>
    </section>
@endunless

<section aria-labelledby="floors-title" class="admin-section mt-6">
    <h2 id="floors-title" class="text-xl font-bold">Lantai tersimpan</h2>
    @unless ($isArchived)
        <a class="admin-action admin-action-primary mt-3" href="{{ route('admin.buildings.floors.create', $building) }}">Tambah Lantai</a>
    @endunless
    <div class="admin-card-grid mt-3">
        @forelse ($floors as $floor)
            <x-admin.panel :title="$floor['label'] ?: 'Lantai '.$floor['floor_number']" :heading-id="'gedung-lantai-'.$floor['id']" :subsection="true">
                @if ($floor['label'] && $floor['label'] !== 'Lantai '.$floor['floor_number'])
                    <x-slot:meta>Lantai {{ $floor['floor_number'] }}</x-slot:meta>
                @endif
                <x-slot:trailing>
                    @include('admin.partials.badge', ['label' => $floor['is_active'] ? 'Aktif' : 'Nonaktif', 'tone' => $floor['is_active'] ? 'positive' : null])
                </x-slot:trailing>
                <dl class="mt-4 grid grid-cols-2 gap-3 border-t border-slate-200 pt-4 text-sm md:grid-cols-4 xl:grid-cols-2 2xl:grid-cols-4">
                    <div><dt class="text-slate-600">Dimensi denah</dt><dd class="mt-1">{{ $floor['dimensions_invalid'] ? 'Tidak valid' : ($floor['dimensions_missing'] ? 'Belum tercatat' : $floor['width_m'].' × '.$floor['height_m'].' m') }}</dd></div>
                    <div><dt class="text-slate-600">Denah</dt><dd class="mt-1">{{ $floor['floorplan_private'] && $floor['floorplan_admin_preview'] ? 'Tersedia · disajikan setelah publikasi' : ($floor['floorplan_available'] ? ($floor['floorplan_admin_preview'] ? 'Tersedia dan terbaca' : 'Tersedia untuk Graph V2; editor perlu raster') : ($floor['floorplan_invalid'] ? 'Berkas perlu diperiksa' : 'Belum diunggah')) }}</dd></div>
                    <div><dt class="text-slate-600">Ruang</dt><dd class="mt-1 tabular-nums">{{ $floor['active_rooms_count'] }} aktif dari {{ $floor['rooms_count'] }}</dd></div>
                    <div><dt class="text-slate-600">Node graf</dt><dd class="mt-1 tabular-nums">{{ $floor['active_nodes_count'] }} aktif dari {{ $floor['nodes_count'] }}</dd></div>
                    @unless ($isArchived)
                        <div><dt class="text-slate-600">Koneksi selantai</dt><dd class="mt-1 tabular-nums">{{ $floor['local_edges_count'] }} tercatat</dd></div>
                        <div><dt class="text-slate-600">Checkpoint QR</dt><dd class="mt-1 tabular-nums">{{ $floor['checkpoints_count'] }} tercatat</dd></div>
                    @endunless
                </dl>
                <a href="{{ route('admin.buildings.floors.show', ['building' => $building, 'floor' => $floor['id']]) }}" class="admin-link mt-3 inline-flex min-h-11 items-center text-sm">
                    Lihat detail lantai<span class="sr-only"> {{ $floor['label'] ?: $floor['floor_number'] }}</span>
                </a>
            </x-admin.panel>
        @empty
            <p class="admin-panel admin-empty xl:col-span-2">Gedung ini belum memiliki data lantai.</p>
        @endforelse
    </div>
</section>
@include('admin.partials.shell-end')
@endsection
