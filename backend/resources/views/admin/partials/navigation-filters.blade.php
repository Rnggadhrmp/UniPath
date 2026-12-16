@php
    $buildingsById = $buildings->keyBy('id');
    $selectedFloor = isset($filters['floor_id']) ? $floors->firstWhere('id', $filters['floor_id']) : null;
    $hasActiveNavFilters = filled($filters['q'] ?? null)
        || isset($filters['building_id'])
        || isset($filters['floor_id'])
        || isset($filters['status']);
@endphp

@if ($selectedFloor)
    <a href="{{ route('admin.buildings.floors.show', ['building' => $selectedFloor->building_id, 'floor' => $selectedFloor->id]) }}" class="ev-back-link">← Kembali ke detail lantai</a>
@endif

<form method="GET" action="{{ route($filterRoute) }}" aria-label="Filter {{ $resourceLabel }}" class="ev-filter-bar">
    <div class="cm-filter-row--4">
        <div class="ev-filter-field">
            <label for="filter-q">{{ $searchLabel }}</label>
            <input id="filter-q" name="q" value="{{ $filters['q'] ?? '' }}" maxlength="80" class="admin-field" placeholder="Kode atau nama..." @error('q') aria-invalid="true" aria-describedby="galat-filter-q" @enderror>
            @error('q') <span id="galat-filter-q" class="ev-field-error">{{ $message }}</span> @enderror
        </div>
        <div class="ev-filter-field">
            <label for="filter-building_id">Gedung</label>
            <select id="filter-building_id" name="building_id" class="admin-field" @error('building_id') aria-invalid="true" aria-describedby="galat-filter-building_id" @enderror>
                <option value="">Semua gedung</option>
                @foreach ($buildings as $building)
                    <option value="{{ $building->id }}" @selected(($filters['building_id'] ?? null) == $building->id)>{{ $building->code }} · {{ $building->name }}@if (str_starts_with($building->code, \App\Models\Building::LEGACY_NAVIGATION_PREFIX)) · arsip, lokasi fisik belum diverifikasi @endif</option>
                @endforeach
            </select>
            @error('building_id') <span id="galat-filter-building_id" class="ev-field-error">{{ $message }}</span> @enderror
        </div>
        <div class="ev-filter-field">
            <label for="filter-floor_id">Lantai</label>
            <select id="filter-floor_id" name="floor_id" class="admin-field" aria-describedby="petunjuk-filter-lantai{{ $errors->has('floor_id') ? ' galat-filter-floor_id' : '' }}" @error('floor_id') aria-invalid="true" @enderror>
                <option value="">Semua lantai</option>
                @foreach ($floors as $floor)
                    <option value="{{ $floor->id }}" @selected(($filters['floor_id'] ?? null) == $floor->id)>{{ $buildingsById->get($floor->building_id)?->code }} · {{ $floor->label ?: 'Lantai '.$floor->floor_number }}</option>
                @endforeach
            </select>
            @error('floor_id') <span id="galat-filter-floor_id" class="ev-field-error">{{ $message }}</span> @enderror
        </div>
        <div class="ev-filter-field">
            <label for="filter-status">Status</label>
            <select id="filter-status" name="status" class="admin-field" @error('status') aria-invalid="true" aria-describedby="galat-filter-status" @enderror>
                <option value="">Semua status</option>
                <option value="active" @selected(($filters['status'] ?? '') === 'active')>Aktif</option>
                <option value="inactive" @selected(($filters['status'] ?? '') === 'inactive')>Nonaktif</option>
            </select>
            @error('status') <span id="galat-filter-status" class="ev-field-error">{{ $message }}</span> @enderror
        </div>
        <div class="ev-filter-actions">
            <button type="submit" class="admin-action admin-action-primary">Terapkan filter</button>
            @if ($hasActiveNavFilters)
                <a href="{{ route($filterRoute) }}" class="admin-action">Hapus filter</a>
            @endif
        </div>
    </div>
    <p id="petunjuk-filter-lantai" class="cm-filter-note">Jika memilih gedung dan lantai, gunakan pasangan yang sama.</p>
</form>
