@extends('layouts.admin-auth')

@section('title', 'Detail lantai')

@section('content')
@include('admin.partials.shell-start')

@include('admin.partials.breadcrumb', [
    'crumbs' => [
        ['Ringkasan', route('admin.dashboard')],
        ['Gedung', route('admin.buildings.index')],
        [$building->code, route('admin.buildings.show', $building)],
    ],
    'current' => 'Lantai '.$floor->floor_number,
])

<x-admin.page-heading :title="$floor->label ?: 'Lantai '.$floor->floor_number">
    <div class="mt-2 flex flex-wrap items-center gap-2 text-sm">
        <span class="min-w-0 wrap-anywhere">{{ $building->name }}</span>
        @include('admin.partials.badge', ['label' => $floor->is_active ? 'Lantai aktif' : 'Lantai nonaktif', 'tone' => $floor->is_active ? 'positive' : null])
    </div>
</x-admin.page-heading>
@include('admin.partials.legacy-mapping-notice', ['building' => $building])
@if ($floor->rooms_count === 0)
    <p class="admin-panel admin-empty mt-5">Belum ada ruangan yang tercatat di lantai ini.</p>
@endif

<dl class="admin-panel admin-metrics mt-5">
    <div>
        <dt class="text-sm text-slate-600">Metadata denah</dt>
        <dd class="mt-1 font-semibold">{{ $floor->floorplan_available ? 'Tercatat' : 'Belum tercatat' }}</dd>
        @if ($floor->width_m !== null && $floor->height_m !== null)
            <dd class="admin-metric-note">{{ $floor->width_m }} × {{ $floor->height_m }} m</dd>
        @endif
    </div>
    <div>
        <dt class="text-sm text-slate-600">Ruangan aktif</dt>
        <dd class="admin-metric-value">{{ $floor->active_rooms_count }}</dd>
    </div>
    <div>
        <dt class="text-sm text-slate-600">Node navigasi aktif</dt>
        <dd class="admin-metric-value">{{ $floor->active_nodes_count }}</dd>
    </div>
    <div>
        <dt class="text-sm text-slate-600">Checkpoint QR tercatat</dt>
        <dd class="admin-metric-value">{{ $checkpointCount }}</dd>
    </div>
</dl>

<div class="mt-4 flex flex-wrap gap-3">
    @unless ($building->isLegacyNavigationArchive())
        <a class="admin-action" href="{{ route('admin.buildings.floors.edit', [$building, $floor]) }}">Edit Lantai</a>
        <a class="admin-action admin-action-primary" href="{{ route('admin.rooms.create', ['building_id' => $building->id, 'floor_id' => $floor->id]) }}">Tambah Ruangan</a>
    @endunless
    <a href="{{ route('admin.rooms.index', ['building_id' => $building->id, 'floor_id' => $floor->id]) }}" class="admin-action">
        Ruangan di lantai ini
    </a>
    <a href="{{ route('admin.qr-checkpoints.index', ['building_id' => $building->id, 'floor_id' => $floor->id]) }}" class="admin-action">
        Checkpoint QR di lantai ini
    </a>
</div>

@include('admin.buildings.floorplan')
@unless ($building->isLegacyNavigationArchive())
    <section class="admin-panel admin-content-panel admin-section" aria-labelledby="floor-activation-title">
        <h2 id="floor-activation-title" class="text-lg font-bold">Status navigasi lantai</h2>
        @if ($errors->has('activation'))
            <ul class="admin-notice mt-3" role="alert">
                @foreach ($errors->get('activation') as $message)
                    <li>{{ $message }}</li>
                @endforeach
            </ul>
        @endif
        @if ($building->status !== 'draft' || $building->published_at !== null)
            <p class="admin-filter-help mt-2">Tarik gedung ke draf sebelum mengubah status lantai.</p>
        @elseif ($deactivationBlocker)
            <p class="admin-filter-help mt-2">{{ $deactivationBlocker }}</p>
        @elseif ($activationBlockers)
            <p class="admin-filter-help mt-2">Lengkapi persyaratan berikut untuk mengaktifkan lantai:</p>
            <ul class="mt-2 list-disc pl-5 text-sm">
                @foreach ($activationBlockers as $blocker)
                    <li>{{ $blocker }}</li>
                @endforeach
            </ul>
        @else
            <form class="mt-3 grid gap-3" action="{{ route('admin.buildings.floors.activation', [$building, $floor]) }}" method="POST">
                @csrf
                @method('PATCH')
                <input type="hidden" name="action" value="{{ $floor->is_active ? 'deactivate' : 'activate' }}">
                <label class="flex items-start gap-3 text-sm">
                    <input class="mt-1" type="checkbox" name="confirmation" value="1" required>
                    <span>{{ $floor->is_active
                        ? 'Saya menyetujui penonaktifan lantai, node, dan koneksi lokalnya. Ruang tertaut tetap tercatat aktif.'
                        : 'Saya telah meninjau denah dan graf. Aktifkan lantai, node, koneksi lokal, dan ruang tertaut. Gedung tetap draf.' }}</span>
                </label>
                @include('admin.buildings.field-error', ['name' => 'confirmation'])
                <button class="admin-action justify-self-start" type="submit">{{ $floor->is_active ? 'Nonaktifkan lantai' : 'Aktifkan lantai' }}</button>
            </form>
        @endif
        @if ($floor->is_active)
            <p class="admin-filter-help mt-2">Editor graf terkunci selama lantai aktif.</p>
        @endif
    </section>
@endunless
@if (! $building->isLegacyNavigationArchive() && $building->status === 'draft' && ! $building->published_at && ! $floor->is_active)
    <a class="admin-action mt-4" href="{{ route('admin.buildings.floors.editor', [$building,$floor]) }}">Editor Navigasi</a>
@endif

<x-admin.panel class="admin-section" title="Node navigasi" heading-id="floor-nodes-title">
    @if ($nodes->isEmpty())
        <p class="admin-empty mt-3">
            {{ $nodes->total() ? 'Tidak ada node pada halaman ini.' : 'Belum ada node yang tercatat pada lantai ini.' }}
        </p>
    @else
        <ul class="mt-3 divide-y divide-slate-200">
            @foreach ($nodes as $node)
                <li class="flex flex-wrap items-start justify-between gap-3 p-4">
                    <div class="min-w-0 wrap-anywhere">
                        <p class="font-semibold">{{ $node->name ?: $node->code }}</p>
                        <p class="mt-1 text-sm text-slate-600">{{ $node->code }} · {{ match ($node->node_type) { 'corridor' => 'Koridor', 'room' => 'Ruangan', 'entrance' => 'Pintu masuk', 'stairs' => 'Tangga', 'lift' => 'Lift', 'junction' => 'Persimpangan', 'area' => 'Area', default => 'Jenis tidak diketahui' } }}</p>
                        <p class="mt-1 text-sm text-slate-700">
                            @if ($node->room)
                                Ruangan {{ $node->room->code }} · {{ $node->room->name }}
                            @elseif ($node->room_id !== null)
                                Ruangan terkait tidak tersedia di lantai ini
                            @else
                                Tanpa ruangan terkait
                            @endif
                        </p>
                    </div>
                    @include('admin.partials.badge', ['label' => $node->is_active ? 'Aktif' : 'Nonaktif', 'tone' => $node->is_active ? 'positive' : null])
                </li>
            @endforeach
        </ul>
    @endif
    {{ $nodes->onEachSide(1)->links('admin.partials.pagination', ['resourceLabel' => 'node navigasi']) }}
</x-admin.panel>

@include('admin.partials.shell-end')
@endsection
