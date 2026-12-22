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
    <div class="room-v4">
        <header class="rv-hero">
            <div>
                <p class="eyebrow">Layanan mahasiswa / Ruang</p>
                <h1>Cari Ruang Tersedia</h1>
                <p class="classroom-intro">Ketersediaan dihitung dari jadwal dan pembatasan yang tercatat. Semua waktu dalam WIB.</p>
            </div>
            <div class="rv-art" aria-hidden="true"></div>
        </header>

        <div class="classroom-finder">
            <form class="rv-panel classroom-filters" method="get" action="{{ route('portal.classrooms.index') }}" aria-labelledby="filter-ruang">
                <h2 class="sr-only" id="filter-ruang">Filter ruang</h2>
                @if ($validationErrors)
                    @include('portal.form-errors', [
                        'issues' => $validationErrors,
                        'error' => null,
                        'heading' => 'Periksa kembali filter pencarian.',
                        'prefix' => 'ruang-',
                        'generalErrors' => $validationErrors->get('timezone'),
                    ])
                @endif
                <p id="ruang-rentang" class="portal-report-help">Tanggal dan kedua waktu wajib diisi untuk hari yang sama.</p>
                <div class="classroom-filter-grid">
                    <fieldset class="classroom-filter-time" aria-describedby="ruang-rentang">
                        <legend class="sr-only">Jadwal pencarian</legend>
                        @foreach (['date', 'start_time', 'end_time'] as $field)
                            @include('portal.classrooms.field', ['settings' => $fields[$field]])
                        @endforeach
                    </fieldset>
                    <fieldset class="classroom-filter-options">
                        <legend class="sr-only">Persempit hasil</legend>
                        @foreach (['min_capacity', 'building_id'] as $field)
                            @include('portal.classrooms.field', ['settings' => $fields[$field]])
                        @endforeach
                    </fieldset>
                    <div class="portal-filter-actions">
                        <button class="rv-button" type="submit">Cari ruang</button>
                        @if ($result !== null || $validationErrors)
                            <x-portal.filter-reset :href="route('portal.classrooms.index')" label="Hapus filter ruang" />
                        @endif
                    </div>
                </div>
            </form>

            <section class="classroom-output" aria-labelledby="hasil-ruang">
                <h2 id="hasil-ruang">Hasil pencarian</h2>
                @if ($status === 503)
                    <p class="up-feedback" data-tone="error" role="alert">Data ruang belum bisa dimuat. Silakan coba lagi nanti.</p>
                @elseif ($validationErrors)
                    <p class="up-feedback" data-tone="error">Hasil akan tampil setelah isian filter valid.</p>
                @elseif ($result === null)
                    <p class="rv-prompt">Pilih tanggal dan rentang waktu untuk mencari ruang.</p>
                @else
                    <div class="classroom-summary">
                        <div class="classroom-coverage">
                            <h3 class="sr-only">Cakupan jadwal</h3>
                            <p>{{ $result['coverage']['with_schedule'] }} dari {{ $result['coverage']['eligible'] }} ruang yang memenuhi filter memiliki jadwal tercatat pada periode ini. Kelengkapan jadwal belum terverifikasi.</p>
                        </div>
                        <div class="classroom-summary-count">
                            <h3 class="sr-only">Ringkasan hasil</h3>
                            <p><strong>{{ $result['data']->count() }}</strong> kandidat ruang</p>
                            <p><time datetime="{{ $values['date'] }}">{{ $values['date'] }}</time> · {{ $values['start_time'] }}–{{ $values['end_time'] }} WIB</p>
                        </div>
                    </div>
                    @if ($result['data']->isEmpty())
                        <p class="up-feedback" data-tone="error">{{ $result['message'] }}</p>
                    @else
                        <ul class="rv-panel classroom-results">
                            @foreach ($result['data'] as $room)
                                <li>
                                    <div class="classroom-room">
                                        <h3>{{ $room['name'] }}</h3>
                                        <p>{{ $room['code'] }} · {{ $room['building'] }} · {{ $room['floor'] }}</p>
                                        <p class="rv-available">{{ $room['status'] }}</p>
                                    </div>
                                    @if($room['building'] === \App\Services\ExhibitionDirectory::NAME)
                                        <a class="rv-link" href="{{ route('portal.locations.room', [\App\Models\Building::EXHIBITION_NAVIGATION_CODE, $room['id']]) }}">Lihat detail ruangan</a>
                                    @endif
                                    @if ($reservationOptions->has($room['id']))
                                        <div>
                                            <a class="rv-link" aria-label="Ajukan reservasi {{ $room['name'] }}"
                                                href="{{ route('portal.reservations.create', ['room' => $room['id'], 'date' => $values['date'], 'start_time' => $values['start_time'], 'end_time' => $values['end_time']]) }}">Ajukan reservasi</a>
                                        </div>
                                    @endif
                                </li>
                            @endforeach
                        </ul>
                    @endif
                @endif
                <p class="classroom-caveat">Hasil berdasarkan data tercatat. Periksa kondisi ruang sebelum digunakan. Hasil pencarian tidak menjamin ruang kosong atau bisa dipesan.</p>
                <p class="classroom-approval">Permintaan reservasi memerlukan persetujuan Admin. Ruang belum terjamin selama permintaan masih ditinjau, dan ketersediaan dapat berubah sebelum disetujui.</p>
            </section>
        </div>
    </div>
@endsection
