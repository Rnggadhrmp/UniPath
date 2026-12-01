@extends('layouts.admin-auth')
@php
    $editing = $room->exists;
    $title = $editing ? 'Edit ruangan' : 'Tambah ruangan';
    $value = static function ($key, $default = '') {
        $input = old($key, $default);
        return is_scalar($input) ? (string) $input : '';
    };
@endphp
@section('title', $title)
@section('content')
@include('admin.partials.shell-start')
@include('admin.partials.breadcrumb', ['crumbs' => [['Ruangan', route('admin.rooms.index')]], 'current' => $title])
<x-admin.page-heading :title="$title" />
<form method="POST" action="{{ $editing ? route('admin.rooms.update', $room) : route('admin.rooms.store') }}" class="admin-panel admin-content-panel mt-5 grid gap-4">
    @csrf
    @if ($editing)
        @method('PUT')
    @else
        <p class="admin-notice">Entri baru disimpan sebagai inventaris nonaktif.</p>
    @endif
    @if ($editing)
        <p>{{ $room->floor->building->name }} · {{ $room->floor->label }} · Kode {{ $room->code }}</p>
    @else
        <p class="admin-filter-help">Pilih gedung dan lantai yang sesuai. Jika lantai belum tersedia, tambahkan dari <a class="admin-link" href="{{ route('admin.buildings.index') }}">daftar gedung</a>.</p>
        <div class="grid gap-4 md:grid-cols-2">
        <div class="min-w-0">
    <label class="text-sm font-semibold" for="building_id">Gedung</label>
    <select class="admin-field" id="building_id" name="building_id" @error('building_id') aria-invalid="true" aria-describedby="building_id-error" @enderror required>
            <option value="">Pilih gedung</option>
            @foreach ($buildings as $building)
                <option value="{{ $building->id }}" @selected($value('building_id', $selectedBuilding) === (string) $building->id)>{{ $building->name }}</option>
            @endforeach
        </select>
    @include('admin.buildings.field-error', ['name' => 'building_id'])
</div>
        <div class="min-w-0">
    <label class="text-sm font-semibold" for="floor_id">Lantai</label>
    <select class="admin-field" id="floor_id" name="floor_id" @error('floor_id') aria-invalid="true" aria-describedby="floor_id-error" @enderror required>
            <option value="">Pilih lantai</option>
            @foreach ($buildings as $building)
                @if ($building->floors->isNotEmpty())
                    <optgroup label="{{ $building->name }}">
                        @foreach ($building->floors as $floor)
                            <option value="{{ $floor->id }}" @selected($value('floor_id', $selectedFloor) === (string) $floor->id)>{{ $floor->floor_number }} · {{ $floor->label }}</option>
                        @endforeach
                    </optgroup>
                @endif
            @endforeach
        </select>
    @include('admin.buildings.field-error', ['name' => 'floor_id'])
</div>
        </div>
        <div class="min-w-0">
    <label class="text-sm font-semibold" for="code">Kode ruangan</label>
    <input class="admin-field" id="code" name="code" @error('code') aria-invalid="true" aria-describedby="code-error" @enderror maxlength="40" required value="{{ $value('code', '') }}">
    @include('admin.buildings.field-error', ['name' => 'code'])
</div>
    @endif
    <div class="min-w-0">
    <label class="text-sm font-semibold" for="name">Nama ruangan</label>
    <input class="admin-field" id="name" name="name" @error('name') aria-invalid="true" aria-describedby="name-error" @enderror maxlength="120" required value="{{ $value('name', $room->name) }}">
    @include('admin.buildings.field-error', ['name' => 'name'])
</div>
    <div class="grid gap-4 md:grid-cols-2">
    <div class="min-w-0">
    <label class="text-sm font-semibold" for="room_type">Jenis ruangan</label>
    <select class="admin-field" id="room_type" name="room_type" @error('room_type') aria-invalid="true" aria-describedby="room_type-error" @enderror required>
        <option value="">Pilih jenis</option>
        @foreach (\App\Http\Requests\Admin\SaveInfrastructureRequest::ROOM_TYPES as $key => $label)
            <option value="{{ $key }}" @selected($value('room_type', $room->room_type) === $key)>{{ $label }}</option>
        @endforeach
    </select>
    @include('admin.buildings.field-error', ['name' => 'room_type'])
</div>
    <div class="min-w-0">
    <label class="text-sm font-semibold" for="capacity">Kapasitas (opsional)</label>
    <input class="admin-field" id="capacity" name="capacity" @error('capacity') aria-invalid="true" aria-describedby="capacity-error" @enderror type="number" min="0" max="65535" value="{{ $value('capacity', $room->capacity) }}">
    @include('admin.buildings.field-error', ['name' => 'capacity'])
</div>
    </div>
    <div class="min-w-0">
    <label class="text-sm font-semibold" for="description">Deskripsi (opsional)</label>
    <textarea class="admin-field" id="description" name="description" @error('description') aria-invalid="true" aria-describedby="description-error" @enderror rows="4" maxlength="10000">{{ $value('description', $room->description) }}</textarea>
    @include('admin.buildings.field-error', ['name' => 'description'])
</div>
    <div class="flex flex-wrap gap-2">
        <button class="admin-action admin-action-primary" type="submit">Simpan</button>
        <a class="admin-action" href="{{ route('admin.rooms.index') }}">Batal</a>
    </div>
</form>
@include('admin.partials.shell-end')
@endsection
