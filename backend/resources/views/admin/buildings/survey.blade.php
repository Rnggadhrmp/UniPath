<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Lembar survei navigasi · {{ $building->code }} · UniPath</title>
    <style>
        body { margin: 0; color: #251a43; background: #fff; font: 1rem/1.5 Manrope, system-ui, sans-serif; }
        main { max-width: 52rem; margin: auto; padding: 1.25rem; overflow-wrap: anywhere; }
        h1, h2, h3 { line-height: 1.25; }
        h2 { margin-top: 1.5rem; font-size: 1.25rem; }
        a { color: #3730a3; }
        .fields { display: grid; grid-template-columns: repeat(auto-fit, minmax(min(14rem, 100%), 1fr)); gap: .75rem 1.25rem; }
        .field { margin: 0; min-height: 2em; border-bottom: 1px solid #70778a; }
        .writing-lines .field { min-height: 8mm; }
        .inventory { padding-left: 1.25rem; }
        .checklist { list-style: none; padding: 0; }
        .checklist li { display: grid; grid-template-columns: 1em minmax(0, 1fr); gap: .4em; }
        .checklist li::before { content: ""; width: .75em; height: .75em; margin-top: .3em; border: 1px solid; }
        li { margin-bottom: .35em; }
        @media print {
            @page {
                size: A4;
                margin: 14mm 14mm 20mm;
                @bottom-left {
                    content: "UniPath · Lembar survei navigasi · {{ preg_replace('/[^A-Za-z0-9-]/', '', $building->code) }}";
                    color: #000;
                    font: 9pt system-ui, sans-serif;
                }
                @bottom-right {
                    content: counter(page) " / " counter(pages);
                    color: #000;
                    font: 9pt system-ui, sans-serif;
                }
            }
            body { color: #000; font-size: 10pt; }
            main { max-width: none; padding: 0; }
            h2, h3 { break-after: avoid; }
            li, .field, .observations { break-inside: avoid; }
            .screen-only { display: none; }
        }
    </style>
</head>
<body>
<main>
    <p class="screen-only"><a href="{{ route('admin.buildings.show', $building) }}#building-data-sequence-title">Kembali ke persiapan survei</a> · Cetak melalui menu browser.</p>
    <header>
        <h1>Lembar survei navigasi</h1>
        <p>UniPath · Fakultas Teknik UNP</p>
        <p><strong>{{ $building->name }}</strong> ({{ $building->code }}) · {{ $building->status === 'published' ? 'Terbit' : 'Draf' }}</p>
        <p>Catat temuan pada salinan cetak. Catatan pada lembar ini tidak tersimpan dan tidak mengubah status verifikasi atau publikasi.</p>
    </header>

    <section aria-labelledby="survey-recorded">
        <h2 id="survey-recorded">Data yang sudah tercatat</h2>
        <p>Koordinat: {{ $readiness['coordinate_label'] }}@if ($building->hasValidCoordinates()) ({{ $building->latitude }}, {{ $building->longitude }})@endif.</p>
        @if ($floors->isEmpty())
            <p>Belum ada lantai tercatat. Gunakan bagian pengamatan untuk mencatat referensi lantai berdasarkan survei.</p>
        @else
            <ul class="inventory">
                @foreach ($floors as $floor)
                    <li>
                        <strong>Lantai {{ $floor['floor_number'] }} — {{ $floor['label'] ?: 'Label belum tercatat' }}</strong>
                        ({{ $floor['is_active'] ? 'Aktif' : 'Nonaktif' }}).
                        Denah: {{ $floor['floorplan_available'] ? 'terbaca' : ($floor['floorplan_invalid'] ? 'berkas perlu diperiksa' : 'belum tercatat') }}.
                        Dimensi: {{ $floor['dimensions_invalid'] ? 'tidak valid' : ($floor['dimensions_missing'] ? 'belum tercatat' : $floor['width_m'].' × '.$floor['height_m'].' m') }}.
                        Tercatat {{ $floor['rooms_count'] }} ruang, {{ $floor['nodes_count'] }} node, {{ $floor['local_edges_count'] }} koneksi selantai, dan {{ $floor['checkpoints_count'] }} checkpoint QR.
                    </li>
                @endforeach
            </ul>
        @endif
        <p>Koneksi tangga/lift antarlantai aktif yang lolos pemeriksaan referensi: {{ $readiness['inter_floor_edge_count'] }}. Keberadaan catatan tidak memastikan akses fisik.</p>
        @if ($readiness['publishable'])
            <p>Persyaratan teknis publikasi terpenuhi saat lembar dibuka. Cocokkan data dengan kondisi lapangan dan konfirmasi izin denah.</p>
        @else
            <p>Persyaratan teknis publikasi belum terpenuhi:</p>
            <ul class="inventory">
                @foreach ($readiness['graph_blockers'] as $blocker)
                    <li>{{ $blocker }}</li>
                @endforeach
            </ul>
        @endif
    </section>

    <section class="observations" aria-labelledby="survey-observations">
        <h2 id="survey-observations">Pengamatan lapangan</h2>
        <p>Gedung: {{ $building->name }} ({{ $building->code }})</p>
        <div class="fields">
            <p class="field">Tanggal survei:</p>
            <p class="field">Nama petugas:</p>
            <p class="field">Referensi gedung dan lantai:</p>
            <p class="field">Sumber atau referensi bukti:</p>
        </div>
        <p>Gunakan satu salinan bagian ini untuk setiap lantai yang diperiksa. Tandai tugas yang sudah dilakukan atau catat bila tidak berlaku.</p>
        <ul class="checklist" role="list">
            <li>Cocokkan nama resmi, kode gedung, titik referensi geografis, dan sumber koordinat.</li>
            <li>Cocokkan nomor serta label lantai dengan papan penanda. Catat asal denah, izin, orientasi, lebar, dan panjang terukur.</li>
            <li>Catat kode ruang pada papan penanda, pintu masuk, dan posisi titik tujuan pada denah.</li>
            <li>Telusuri keterhubungan koridor. Ukur jarak yang benar-benar dilalui dan catat arah serta pembatas akses.</li>
            <li>Jika ada sambungan antarlantai, periksa tempat naik/turun, lantai tujuan, serta akses tangga atau lift.</li>
            <li>Jika QR diperlukan, tentukan lokasi pemasangan dan periksa kesesuaian titik tujuan. Jangan catat kode QR pada lembar ini.</li>
            <li>Telusuri rute dari pintu masuk ke ruang tujuan dan catat titik buntu atau jalur yang tidak dapat dilalui.</li>
        </ul>
        <div class="fields">
            <p class="field">Ruangan dan papan penanda:</p>
            <p class="field">Denah, izin, orientasi, dan ukuran:</p>
            <p class="field">Titik asal, tujuan, jarak, dan arah:</p>
            <p class="field">Akses tangga atau lift:</p>
            <p class="field">Posisi checkpoint QR:</p>
        </div>
        <h3>Catatan bukti, pengukuran, dan tindak lanjut</h3>
        <div class="writing-lines" aria-hidden="true">
            @for ($line = 0; $line < 4; $line++)
                <p class="field"></p>
            @endfor
        </div>
    </section>
</main>
</body>
</html>
