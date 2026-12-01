@if ($linkedFloor?->building)
    <a href="{{ route('admin.buildings.floors.show', ['building' => $linkedFloor->building, 'floor' => $linkedFloor]) }}" class="admin-link">
        {{ $linkedFloor->label ?: 'Lantai '.$linkedFloor->floor_number }}
        <span class="sr-only"> di gedung {{ $linkedFloor->building->code }}</span>
    </a>
@else
    <span class="text-slate-600">Lantai tidak tersedia</span>
@endif
