<?php

namespace App\Services;

use App\Models\Building;
use App\Models\Room;

final class ExhibitionDirectory
{
    public const NAME = 'Gedung Dekanat Fakultas Teknik UNP';
    public const DESCRIPTION = 'Administrasi fakultas dan layanan akademik. Direktori simulasi UniPath. Kode, lokasi ruang, denah, fasilitas, kapasitas dan jadwal bukan inventaris resmi FT UNP.';

    // The synthetic floor plan has 36 existing graph endpoints. Keep every code.
    private const HIGHLIGHTS = [
        'A01' => ['Ruang Presentasi Teknik A01', 'Perkuliahan', 'Presentasikan rancangan teknik dan hasil praktikum di depan kelas. Layar presentasi membantu peserta mengikuti gambar dan diagram proyek.', 'Layar presentasi, kursi peserta'],
        'A04' => ['Ruang Diskusi Teknik A04', 'Pertemuan', 'Gunakan ruang ini untuk membandingkan alternatif rancangan, membahas tugas kelompok, dan menyusun langkah kerja berikutnya.', 'Meja diskusi, papan tulis'],
        'A05' => ['Ruang Kuliah Teknik A05', 'Perkuliahan', 'Ruang kuliah untuk membahas konsep teknik, mengerjakan contoh soal, dan meninjau hasil perhitungan bersama dosen.', 'Papan tulis, kursi kuliah'],
        'A17' => ['Laboratorium Multimedia dan Augmented Reality (FTK61)', 'Laboratorium', 'Laboratorium untuk mempelajari cara menggabungkan gambar, suara, dan objek virtual dalam proyek multimedia dan augmented reality.', 'Komputer multimedia, layar presentasi'],
        'A18' => ['Lobi Dekanat', 'Fasilitas umum', 'Lobi menjadi titik temu pengunjung sebelum menuju ruang layanan atau bertemu dengan staf fakultas.', 'Area tunggu, papan informasi'],
        'B01' => ['Ruang Sidang Dekanat', 'Pertemuan', 'Ruang untuk sidang, pertemuan pimpinan, dan penerimaan kunjungan akademik. Meja sidang mendukung diskusi bersama.', 'Meja sidang, layar presentasi'],
        'B02' => ['Laboratorium Komputer', 'Laboratorium', 'Mahasiswa dapat berlatih menulis program, mengolah data, dan menguji tugas praktikum menggunakan komputer yang terhubung ke jaringan lokal.', 'Komputer praktik, jaringan lokal'],
        'B03' => ['Ruang Seminar', 'Pertemuan', 'Ruang untuk seminar mahasiswa, pemaparan hasil penelitian, dan tanya jawab dengan peserta.', 'Proyektor, kursi peserta'],
        'B04' => ['Ruang Rapat', 'Pertemuan', 'Ruang untuk koordinasi tim, pembahasan rencana kegiatan, dan rapat organisasi mahasiswa.', 'Meja rapat, papan tulis'],
        'B07' => ['Ruang Dekan dan Ruang Wakil Dekan', 'Administrasi', 'Pusat koordinasi pimpinan fakultas. Untuk menyampaikan keperluan atau mengatur kunjungan, hubungi bagian tata usaha terlebih dahulu.', 'Area penerimaan tamu'],
        'B08' => ['Ruang Staf dan Ruang Tata Usaha', 'Administrasi', 'Staf tata usaha membantu pengunjung memperoleh informasi tentang surat menyurat, administrasi fakultas, dan tujuan layanan.', 'Meja layanan, area tunggu'],
        'B09' => ['Ruang Pelayanan Akademik dan Kemahasiswaan', 'Administrasi', 'Tempat mahasiswa menanyakan prosedur administrasi perkuliahan dan layanan kegiatan kemahasiswaan.', 'Loket informasi'],
        'B16' => ['Toilet Pria', 'Fasilitas umum', 'Toilet pria untuk pengunjung dan warga fakultas. Ikuti penunjuk di lantai ini menuju area sanitasi.', 'Wastafel, bilik toilet'],
        'B17' => ['Toilet Wanita', 'Fasilitas umum', 'Toilet wanita untuk pengunjung dan warga fakultas. Ikuti penunjuk di lantai ini menuju area sanitasi.', 'Wastafel, bilik toilet'],
        'B18' => ['Musala', 'Fasilitas umum', 'Musala menyediakan tempat untuk menunaikan salat di sela kegiatan kampus. Gunakan tempat wudu sebelum memasuki area salat.', 'Area salat, tempat wudu'],
    ];

    // Pre-refresh exhibition inventory. Only existing transactions may show the former label.
    private const PREVIOUS = [
        'A01' => 'Presentasi Arunika',
        'A02' => 'Presentasi Nusa',
        'A03' => 'Diskusi Rinjani',
        'A04' => 'Diskusi Merapi',
        'A05' => 'Kelas Cendana',
        'A06' => 'Kelas Kenanga',
        'A07' => 'Kelas Flamboyan',
        'A08' => 'Kelas Cemara',
        'A09' => 'Kelas Angsana',
        'A10' => 'Kelas Jati',
        'A11' => 'Kelas Pandan',
        'A12' => 'Kelas Sungkai',
        'A13' => 'Kelas Akasia',
        'A14' => 'Kelas Ketapang',
        'A15' => 'Kelas Mahoni',
        'A16' => 'Kelas Pinus',
        'B01' => 'Forum Arunika',
    ];

    public static function historicalName(\App\Models\Reservation|\App\Models\FacilityReport $record): ?string
    {
        $room = $record->room;
        if (! $room || $record->id > ($record instanceof \App\Models\Reservation ? 27 : 18)
            || $room->floor?->building?->name !== self::NAME
            || ! isset(self::PREVIOUS[$room->code])
            || $room->name !== self::entry($room->code)['name']) {
            return $room?->name;
        }

        return $room->name.' (sebelumnya '.self::PREVIOUS[$room->code].' · Pusat Layanan Pameran)';
    }

    public static function entry(string $code): array
    {
        $use = match ($code) {
            'A02' => 'Ruang Presentasi Teknik',
            'A03' => 'Ruang Diskusi Teknik',
            default => 'Ruang Kuliah Teknik',
        };
        [$name, $category, $description, $facilities] = self::HIGHLIGHTS[$code] ?? [
            "$use $code", 'Perkuliahan', match ($code) {
                'A02' => 'Ruang untuk memaparkan tugas kuliah, menjelaskan gambar teknik, dan menerima masukan dari peserta kelas.',
                'A03' => 'Ruang untuk diskusi kelompok kecil, pembagian tugas, dan peninjauan pekerjaan tim.',
                default => 'Ruang belajar untuk perkuliahan teori, pembahasan contoh soal, dan diskusi materi teknik bersama dosen.',
            }, 'Kursi kuliah, papan tulis',
        ];

        return compact('name', 'category', 'description', 'facilities') + [
            'featured' => isset(self::HIGHLIGHTS[$code]),
            'photo_route' => $code === 'A17',
            'teaching' => ! in_array($code, ['A17', 'A18', 'B07', 'B08', 'B09', 'B16', 'B17', 'B18'], true),
        ];
    }

    public static function photo(string $code, string $name): ?array
    {
        static $photos;
        $photos ??= json_decode(file_get_contents(public_path('images/rooms/sources.json')), true, flags: JSON_THROW_ON_ERROR);
        $photo = $photos[$code] ?? null;

        return $photo && $photo['name'] === $name ? $photo : null;
    }

    public static function details(Building $building, Room $room): array
    {
        if ($building->code !== Building::EXHIBITION_NAVIGATION_CODE || $building->name !== self::NAME
            || ! preg_match('/^[AB](0[1-9]|1[0-8])$/D', $room->code)) {
            return [];
        }
        $entry = self::entry($room->code);
        if ($entry['name'] !== $room->name) {
            return [];
        }
        $searchable = $entry['teaching'] && $room->room_type === 'classroom' && $room->operational_status === 'open';

        return ['directory' => [
            'category' => $entry['category'], 'description' => $entry['description'],
            'facilities' => $entry['facilities'], 'featured' => $entry['featured'],
            'photo_route' => $entry['photo_route'], 'capacity' => $room->capacity,
            'searchable' => $searchable, 'reservable' => $searchable && (bool) $room->policy?->reservable,
        ]];
    }
}
