<?php

namespace App\Services;

use Carbon\CarbonImmutable;

final class CampusPublicQuestion
{
    /** Interpret short, explicit public searches without guessing missing criteria. */
    public function parse(string $question, CarbonImmutable $now): ?array
    {
        $text = trim($question, " \t\n\r.!?");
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
