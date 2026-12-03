@extends('layouts.portal')

@section('title', 'Cari Ruang Tersedia · UniPath')

@section('content')
    <div class="shell events-page">
        <header class="events-heading">
            <p class="eyebrow">Portal mahasiswa FT UNP</p>
            <h1>Cari Ruang Tersedia</h1>
            <p class="intro">Temukan kandidat ruang kelas berdasarkan jadwal dan pembatasan yang tercatat. Semua waktu dalam WIB.</p>
        </header>

        <div class="location-layout classroom-finder">
            <section aria-labelledby="hasil-ruang">
                <h2 id="hasil-ruang">Hasil pencarian</h2>
                @if ($status === 503)
                    <p class="agenda-message" role="alert">Data ruang belum bisa dimuat. Silakan coba lagi nanti.</p>
                @elseif ($validationErrors)
                    <p class="agenda-message" role="alert">Periksa kembali filter pencarian.</p>
                @elseif ($result === null)
                    <p class="agenda-message">Pilih tanggal dan rentang waktu untuk mencari ruang.</p>
                @else
                    <p class="classroom-coverage">
                        <strong>Cakupan jadwal:</strong>
                        {{ $result['coverage']['with_schedule'] }} dari {{ $result['coverage']['eligible'] }} ruang yang memenuhi filter memiliki jadwal tercatat pada periode ini.
                        Kelengkapan jadwal belum terverifikasi.
                    </p>
                    @if ($result['data']->isEmpty())
                        <p class="agenda-message">{{ $result['message'] }}</p>
                    @else
                        <ul class="classroom-results">
                            @foreach ($result['data'] as $room)
                                <li>
                                    <h3>{{ $room['name'] }}</h3>
                                    <p>{{ $room['code'] }} · {{ $room['building'] }} · {{ $room['floor'] }}</p>
                                    <p>{{ $room['status'] }}</p>
                                </li>
                            @endforeach
                        </ul>
                    @endif
                @endif
                <p class="classroom-caveat">Hasil berdasarkan data tercatat. Periksa kondisi ruang sebelum digunakan. Hasil pencarian tidak menjamin ruang kosong atau bisa dipesan.</p>
            </section>

            <form class="portal-auth-form classroom-filters" method="get" action="{{ route('portal.classrooms.index') }}" aria-labelledby="filter-ruang">
                <h2 id="filter-ruang">Filter ruang</h2>
                @foreach ([
                    'date' => ['Tanggal', 'date'],
                    'start_time' => ['Waktu mulai (WIB)', 'time'],
                    'end_time' => ['Waktu selesai (WIB)', 'time'],
                    'min_capacity' => ['Kapasitas minimal (opsional)', 'number'],
                ] as $field => [$label, $type])
                    <div>
                        <label for="ruang-{{ $field }}">{{ $label }}</label>
                        <input id="ruang-{{ $field }}" name="{{ $field }}" type="{{ $type }}" value="{{ $values[$field] ?? '' }}"
                            @if ($type === 'number') min="1" max="65535" @else required @endif
                            @if ($validationErrors?->has($field)) aria-invalid="true" aria-describedby="ruang-error-{{ $field }}" @endif>
                        @if ($validationErrors?->has($field))
                            <p class="portal-auth-error" id="ruang-error-{{ $field }}">{{ $validationErrors->first($field) }}</p>
                        @endif
                    </div>
                @endforeach
                <div>
                    <label for="ruang-building_id">Gedung (opsional)</label>
                    <select id="ruang-building_id" name="building_id"
                        @if ($validationErrors?->has('building_id')) aria-invalid="true" aria-describedby="ruang-error-building_id" @endif>
                        <option value="">Semua gedung publik</option>
                        @foreach ($buildings as $building)
                            <option value="{{ $building->id }}" @selected((string) ($values['building_id'] ?? '') === (string) $building->id)>{{ $building->name }}</option>
                        @endforeach
                    </select>
                    @if ($validationErrors?->has('building_id'))
                        <p class="portal-auth-error" id="ruang-error-building_id">{{ $validationErrors->first('building_id') }}</p>
                    @endif
                </div>
                @if ($validationErrors?->has('timezone'))
                    <p class="portal-auth-error">{{ $validationErrors->first('timezone') }}</p>
                @endif
                <button class="button" type="submit">Cari ruang</button>
            </form>
        </div>
    </div>
@endsection
