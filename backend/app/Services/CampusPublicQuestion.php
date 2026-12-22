<?php

namespace App\Services;

use Carbon\CarbonImmutable;

final class CampusPublicQuestion
{
    /** Interpret short, explicit public searches without guessing missing criteria. */
    public function guidance(string $question): ?string
    {
        $text = trim($question, " \t\n\r.!?");

        return match (true) {
            preg_match('/^(?:bagaimana|gimana|apa) (?:cara(?:nya)? )?(?:reservasi|memesan|meminjam) ruang(?:an)?(?: kelas)?$/iu', $text) === 1 =>
                'Masuk sebagai mahasiswa dan buka Cari Ruang. Pilih tanggal, jam mulai dan selesai (WIB), serta kapasitas. Cari ruang, pilih ruang yang tersedia, lalu ajukan reservasi dengan tujuan dan jumlah peserta. Pantau keputusan admin di riwayat reservasi.',
            preg_match('/^(?:di *mana|ke mana|bagaimana)(?: saya)?(?: bisa| cara)? (?:melaporkan|lapor|laporkan) (?:barang hilang|kehilangan barang)$/iu', $text) === 1 =>
                'Masuk sebagai mahasiswa dan buka Lost & Found. Pilih Laporkan barang, lalu Barang hilang. Isi ciri barang, lokasi dan tanggal kehilangan, lalu kirim laporan. Cek statusnya di Laporan Saya.',
            default => null,
        };
    }

    public function parse(string $question, CarbonImmutable $now): ?array
    {
        $text = trim($question, " \t\n\r.!?");
        $text = preg_replace('/^(?:apa(?: saja)? |ada )?agenda(?: kampus)? (hari ini|besok|lusa|minggu ini)$/iu', 'Cari agenda $1', $text);
        if (preg_match('/^ruang(?:an)? mana yang bisa digunakan untuk rapat$/iu', $text)) {
            return ['tool' => 'lokasi', 'fields' => ['q' => 'Ruang Rapat'], 'clarification' => null];
        }
        $text = preg_replace('/^bagaimana menuju /iu', 'Di mana ', $text);
        if (preg_match('/^di *mana (toilet|musala|mushola|lobi)$/iu', $text, $facility)) {
            return ['tool' => 'lokasi', 'fields' => ['q' => $facility[1]], 'clarification' => null];
        }
        $place = '(?:lab(?:oratorium)?\.?|kelas|ruang(?:an)?|gedung|area|aula|perpustakaan|kantor) +[\pL\d][\pL\d .-]{0,75}';
        if (preg_match("/^(?:tolong +)?(?:di *mana(?:kah)? +(?:letak +|lokasi +)?($place)|($place) +di *mana(?:kah)?)(?: +ya)?$/iu", $text, $parts)) {
            $name = trim($parts[1] ?: $parts[2]);
            if (! preg_match('/\b(?:itu|ini|utama|kampus|tersebut|kosong|tersedia|besok|untuk|saya)\b/iu', $name)) {
                return ['tool' => 'lokasi', 'fields' => ['q' => $name], 'clarification' => null];
            }
        }

        if (preg_match('/^(?:tolong )?cari(?:kan)? (lokasi|agenda)(?:\s+(.+))?$/iu', $text, $match) !== 1) {
            return null;
        }
        $tool = mb_strtolower($match[1]);
        $term = trim($match[2] ?? '');
        if (in_array(mb_strtolower($term), ['', 'kampus', 'ini', 'itu', 'tersebut'], true) || mb_strlen($term) < 2) {
            return ['tool' => $tool, 'fields' => [], 'clarification' => $this->clarification($tool)];
        }

        $fields = ['q' => $term];
        if ($tool === 'agenda') {
            $date = match (mb_strtolower($term)) {
                'hari ini' => $now->toDateString(),
                'besok' => $now->addDay()->toDateString(),
                'lusa' => $now->addDays(2)->toDateString(),
                default => preg_match('/^20\d{2}-\d{2}-\d{2}$/', $term) === 1 ? $term : null,
            };
            $fields = match (true) {
                $date !== null => ['date' => $date],
                mb_strtolower($term) === 'minggu ini' => ['date_from' => $now->startOfWeek()->toDateString(), 'date_to' => $now->endOfWeek()->toDateString()],
                default => $fields,
            };
        }

        return ['tool' => $tool, 'fields' => $fields, 'clarification' => null];
    }

    public function topic(string $question): ?string
    {
        return match (true) {
            preg_match('/\b(?:agenda|acara|kegiatan|seminar|lokakarya|workshop)\b/iu', $question) === 1 => 'agenda',
            preg_match('/\b(?:lokasi|gedung|laboratorium|lab|lantai|denah)\b/iu', $question) === 1 => 'lokasi',
            preg_match('/\b(?:ruang|ruangan|kelas)\b/iu', $question) === 1 => 'ruang',
            default => null,
        };
    }

    public function clarification(?string $tool): string
    {
        return match ($tool) {
            'lokasi' => 'Lokasi mana yang ingin kamu cari? Sebutkan nama atau kode gedung atau ruang.',
            'agenda' => 'Agenda mana yang ingin kamu lihat? Sebutkan judul atau tanggalnya dalam WIB.',
            'ruang' => 'Maksudmu mencari lokasi ruang atau mengecek ketersediaannya? Untuk lokasi, sebutkan nama atau kode ruang. Untuk ketersediaan, awali dengan “Cari ruang” lalu sebutkan kriterianya.',
            default => 'Aku belum bisa mengenali pencariannya. Coba tanyakan lokasi, agenda, atau ketersediaan ruang di kampus.',
        };
    }
}
