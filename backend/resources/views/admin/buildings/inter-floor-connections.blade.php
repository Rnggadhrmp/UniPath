@extends('layouts.admin-auth')

@section('title', 'Koneksi antarlantai')

@section('content')
@include('admin.partials.shell-start')
@include('admin.partials.breadcrumb', [
    'crumbs' => [
        ['Ringkasan', route('admin.dashboard')],
        ['Gedung', route('admin.buildings.index')],
        [$building->code, route('admin.buildings.show', $building)],
    ],
    'current' => 'Koneksi antarlantai',
])

<x-admin.page-heading title="Koneksi antarlantai" :description="$building->name.' · '.$building->code" />

<p class="admin-notice mt-5">Catat hanya sambungan fisik yang telah diperiksa. Kedua node harus aktif, berjenis sama, dan berada pada lantai aktif yang berbeda. Perubahan graf tidak menerbitkan gedung secara otomatis.</p>

@if ($errors->hasAny(['connection', 'graph_version']))
    <ul class="admin-notice mt-3" role="alert">
        @foreach (['connection', 'graph_version'] as $field)
            @foreach ($errors->get($field) as $message)
                <li>{{ $message }}</li>
            @endforeach
        @endforeach
    </ul>
@endif

@if (! $editable)
    <p class="admin-panel mt-5">Koneksi ditampilkan sebagai referensi. Tarik gedung ke draf sebelum melakukan koreksi.</p>
@elseif ($nodes->count() < 2)
    <p class="admin-panel admin-empty mt-5">Belum tersedia dua node tangga atau lift aktif pada lantai aktif. Siapkan node melalui editor lantai, lalu aktifkan lantainya.</p>
@else
    <section class="admin-panel admin-content-panel admin-section" aria-labelledby="new-inter-floor-title">
        <h2 id="new-inter-floor-title" class="text-lg font-bold">Catat koneksi</h2>
        <form class="mt-4 grid gap-4 md:grid-cols-2" action="{{ route('admin.buildings.inter-floor-connections.store', $building) }}" method="POST">
            @csrf
            <input type="hidden" name="graph_version" value="{{ $building->graph_version }}">
            @include('admin.buildings.inter-floor-fields', ['prefix' => 'new', 'edge' => null])
            <div class="md:col-span-2">
                <button class="admin-action admin-action-primary" type="submit">Simpan koneksi draf</button>
            </div>
        </form>
    </section>
@endif

<section class="admin-section" aria-labelledby="saved-inter-floor-title">
    <div class="admin-section-heading">
        <div>
            <h2 id="saved-inter-floor-title">Koneksi tersimpan</h2>
            <p class="admin-filter-help">Setiap baris menunjukkan pasangan node, lantai, jenis, jarak, dan arah yang dipakai graf.</p>
        </div>
        @include('admin.partials.badge', ['label' => $edges->count().' koneksi', 'tone' => $edges->isNotEmpty() ? 'positive' : null])
    </div>

    @forelse ($edges as $edge)
        <article class="admin-panel admin-content-panel mt-3" aria-labelledby="connection-{{ $edge->id }}-title">
            <h3 id="connection-{{ $edge->id }}-title" class="font-bold wrap-anywhere">{{ $edge->sourceNode->code }} → {{ $edge->targetNode->code }}</h3>
            <p class="admin-filter-help mt-1">
                {{ $edge->sourceNode->floor->label ?: 'Lantai '.$edge->sourceNode->floor->floor_number }} →
                {{ $edge->targetNode->floor->label ?: 'Lantai '.$edge->targetNode->floor->floor_number }} ·
                {{ $types[$edge->connection_type] ?? 'Jenis tidak dikenal' }} ·
                {{ $edge->distance_meters }} m ·
                {{ $edge->is_bidirectional ? 'Dua arah' : 'Satu arah' }}
            </p>

            @if ($editable)
                <details class="mt-4" @if (in_array(old('connection_form'), ['edge-'.$edge->id, 'delete-'.$edge->id], true)) open @endif>
                    <summary class="admin-action">Koreksi koneksi</summary>
                    <form class="mt-4 grid gap-4 md:grid-cols-2" action="{{ route('admin.buildings.inter-floor-connections.update', [$building, $edge]) }}" method="POST">
                        @csrf
                        @method('PATCH')
                        <input type="hidden" name="graph_version" value="{{ $building->graph_version }}">
                        @include('admin.buildings.inter-floor-fields', ['prefix' => 'edge-'.$edge->id, 'edge' => $edge])
                        <div class="md:col-span-2">
                            <button class="admin-action admin-action-primary" type="submit">Simpan koreksi</button>
                        </div>
                    </form>
                    <form class="mt-4 border-t border-[var(--admin-border)] pt-4" action="{{ route('admin.buildings.inter-floor-connections.destroy', [$building, $edge]) }}" method="POST">
                        @csrf
                        @method('DELETE')
                        <input type="hidden" name="graph_version" value="{{ $building->graph_version }}">
                        <label class="flex items-start gap-3 text-sm">
                            <input class="mt-1" type="checkbox" name="confirmation" value="1" required>
                            <span>Saya memahami bahwa koneksi ini akan dihapus dan cakupan rute harus diperiksa kembali.</span>
                        </label>
                        @if (old('connection_form') === 'delete-'.$edge->id)
                            @error('confirmation')
                                <p class="admin-notice mt-3" role="alert">{{ $message }}</p>
                            @enderror
                        @endif
                        <button class="admin-action mt-3" type="submit">Hapus koneksi ini</button>
                    </form>
                </details>
            @endif
        </article>
    @empty
        <p class="admin-panel admin-empty">Belum ada koneksi tangga atau lift antarlantai yang tercatat.</p>
    @endforelse
</section>

@include('admin.partials.shell-end')
@endsection
