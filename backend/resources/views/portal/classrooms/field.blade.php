<div @class(['student-field-wide' => $field === 'date' || $field === 'building_id'])>
    <label for="ruang-{{ $field }}">{{ $settings['label'] }}</label>
    @if ($settings['type'] === 'select')
        <select id="ruang-{{ $field }}" name="{{ $field }}"
            @if ($validationErrors?->has($field)) aria-invalid="true" aria-describedby="ruang-error-{{ $field }}" @endif>
            <option value="">Semua gedung publik</option>
            @foreach ($buildings as $building)
                <option value="{{ $building->id }}" @selected((string) ($values[$field] ?? '') === (string) $building->id)>{{ $building->name }}</option>
            @endforeach
        </select>
    @else
        <input id="ruang-{{ $field }}" name="{{ $field }}" type="{{ $settings['type'] }}" value="{{ $values[$field] ?? '' }}"
            @if ($settings['type'] === 'number') min="1" max="65535" @else required @endif
            @if ($validationErrors?->has($field)) aria-invalid="true" aria-describedby="ruang-error-{{ $field }}" @endif>
    @endif
    @if ($validationErrors?->has($field))
        <p class="portal-auth-error" id="ruang-error-{{ $field }}">{{ $validationErrors->first($field) }}</p>
    @endif
</div>
