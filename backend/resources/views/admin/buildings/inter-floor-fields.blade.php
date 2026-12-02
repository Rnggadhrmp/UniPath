@php
    $restore = old('connection_form') === $prefix
        && in_array(old('graph_version'), [$building->graph_version, (string) $building->graph_version], true);
    $fieldValue = static function (string $field, mixed $default = null) use ($restore): mixed {
        $value = $restore ? old($field, $default) : $default;

        return is_scalar($value) ? $value : null;
    };
    $selectedType = $fieldValue('connection_type', $edge?->connection_type ?? 'stairs');
    $direction = $fieldValue('is_bidirectional', $edge === null ? null : (int) $edge->is_bidirectional);
@endphp
@php($fields = ['source_node_id', 'target_node_id', 'connection_type', 'distance_meters', 'is_bidirectional'])
@if (old('connection_form') === $prefix && $errors->hasAny($fields))
    <ul class="admin-notice list-disc pl-5 md:col-span-2" role="alert">
        @foreach ($fields as $field)
            @foreach ($errors->get($field) as $message)
                <li>{{ $message }}</li>
            @endforeach
        @endforeach
    </ul>
@endif
<label for="{{ $prefix }}-source">
    Node asal
    <select id="{{ $prefix }}-source" class="admin-field" name="source_node_id" required>
        <option value="">Pilih node</option>
        @foreach ($nodes as $node)
            <option value="{{ $node->id }}" @selected((string) $fieldValue('source_node_id', $edge?->source_node_id) === (string) $node->id)>
                {{ $node->floor->label ?: 'Lantai '.$node->floor->floor_number }} · {{ $node->code }} · {{ $types[$node->node_type] }}
            </option>
        @endforeach
    </select>
</label>
<label for="{{ $prefix }}-target">
    Node tujuan
    <select id="{{ $prefix }}-target" class="admin-field" name="target_node_id" required>
        <option value="">Pilih node</option>
        @foreach ($nodes as $node)
            <option value="{{ $node->id }}" @selected((string) $fieldValue('target_node_id', $edge?->target_node_id) === (string) $node->id)>
                {{ $node->floor->label ?: 'Lantai '.$node->floor->floor_number }} · {{ $node->code }} · {{ $types[$node->node_type] }}
            </option>
        @endforeach
    </select>
</label>
<label for="{{ $prefix }}-type">
    Jenis koneksi
    <select id="{{ $prefix }}-type" class="admin-field" name="connection_type" required>
        @foreach ($types as $value => $label)
            <option value="{{ $value }}" @selected($selectedType === $value)>{{ $label }}</option>
        @endforeach
    </select>
</label>
<label for="{{ $prefix }}-distance">
    Jarak terukur (meter)
    <input id="{{ $prefix }}-distance" class="admin-field" name="distance_meters" type="number" min="0.001" max="9999999.999" step="0.001" value="{{ $fieldValue('distance_meters', $edge?->distance_meters) }}" required>
</label>
<label for="{{ $prefix }}-direction">
    Arah
    <select id="{{ $prefix }}-direction" class="admin-field" name="is_bidirectional" required>
        <option value="">Pilih arah</option>
        <option value="1" @selected((string) $direction === '1')>Dua arah</option>
        <option value="0" @selected((string) $direction === '0')>Asal ke tujuan</option>
    </select>
</label>
<p class="admin-filter-help self-end">Pastikan jenis kedua node sesuai dengan jenis koneksi dan ukur jarak pada jalur yang benar-benar dapat dilalui.</p>
