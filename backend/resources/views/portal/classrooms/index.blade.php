@extends('layouts.portal')

@section('title', 'Cari Ruang Tersedia · UniPath')

@section('content')
    @php
        $fields = [
            'date' => ['label' => 'Tanggal', 'type' => 'date'],
            'start_time' => ['label' => 'Waktu mulai (WIB)', 'type' => 'time'],
            'end_time' => ['label' => 'Waktu selesai (WIB)', 'type' => 'time'],
            'min_capacity' => ['label' => 'Kapasitas minimal (opsional)', 'type' => 'number'],
            'building_id' => ['label' => 'Gedung (opsional)', 'type' => 'select'],
        ];
    @endphp
    <div class="shell events-page student-service">
        <header class="events-heading">
            <p class="eyebrow">Layanan mahasiswa</p>
            <h1>Cari Ruang Tersedia</h1>
            <p class="intro">Temukan kandidat ruang kelas berdasarkan jadwal dan pembatasan yang tercatat. Semua waktu dalam WIB.</p>
        </header>

        <div class="classroom-finder student-classroom">
            <form class="portal-auth-form classroom-filters" method="get" action="{{ route('portal.classrooms.index') }}" aria-labelledby="filter-ruang">
                <h2 id="filter-ruang">Filter ruang</h2>
                @if ($validationErrors)
                    @include('portal.form-errors', [
                        'issues' => $validationErrors,
                        'error' => null,
                        'heading' => 'Periksa kembali filter pencarian.',
                        'prefix' => 'ruang-',
                        'generalErrors' => $validationErrors->get('timezone'),
                    ])
                @endif
                <fieldset aria-describedby="ruang-rentang">
                    <legend>Jadwal pencarian</legend>
                    <p id="ruang-rentang" class="portal-report-help">Isi tanggal serta jam mulai dan selesai pada hari yang sama.</p>
                    <div class="student-fields">
                        @foreach (['date', 'start_time', 'end_time'] as $field)
                            @include('portal.classrooms.field', ['settings' => $fields[$field]])
                        @endforeach
                    </div>
                </fieldset>
                <fieldset>
                    <legend>Persempit hasil</legend>
                    <div class="student-fields">
                        @foreach (['min_capacity', 'building_id'] as $field)
                            @include('portal.classrooms.field', ['settings' => $fields[$field]])
                        @endforeach
                    </div>
                </fieldset>
                <button class="button" type="submit">Cari ruang</button>
            </form>

            <section aria-labelledby="hasil-ruang">
                <h2 id="hasil-ruang">Hasil pencarian</h2>
                @if ($status === 503)
                    <p class="agenda-message student-message" role="alert">Data ruang belum bisa dimuat. Silakan coba lagi nanti.</p>
                @elseif ($validationErrors)
                    <p class="agenda-message student-message">Hasil akan tampil setelah isian filter valid.</p>
                @elseif ($result === null)
                    <p class="agenda-message student-message">Pilih tanggal dan rentang waktu untuk mencari ruang.</p>
                @else
                    <div class="classroom-coverage">
                        <h3>Cakupan jadwal</h3>
                        <p>{{ $result['coverage']['with_schedule'] }} dari {{ $result['coverage']['eligible'] }} ruang yang memenuhi filter memiliki jadwal tercatat pada periode ini. Kelengkapan jadwal belum terverifikasi.</p>
                    </div>
                    @if ($result['data']->isEmpty())
                        <p class="agenda-message student-message">{{ $result['message'] }}</p>
                    @else
                        <ul class="classroom-results">
                            @foreach ($result['data'] as $room)
                                <li>
                                    <h3>{{ $room['name'] }}</h3>
                                    <p>{{ $room['code'] }} · {{ $room['building'] }} · {{ $room['floor'] }}</p>
                                    <p class="event-status">{{ $room['status'] }}</p>
                                    @if ($reservationOptions->has($room['id']))
                                        <div>
                                            <a class="event-action" aria-label="Ajukan reservasi {{ $room['name'] }}"
                                                href="{{ route('portal.reservations.create', ['room' => $room['id'], 'date' => $values['date'], 'start_time' => $values['start_time'], 'end_time' => $values['end_time']]) }}">Ajukan reservasi</a>
                                        </div>
                                    @endif
                                </li>
                            @endforeach
                        </ul>
                    @endif
                @endif
                <p class="classroom-caveat">Hasil berdasarkan data tercatat. Periksa kondisi ruang sebelum digunakan. Hasil pencarian tidak menjamin ruang kosong atau bisa dipesan.</p>
            </section>
        </div>
    </div>
@endsection
