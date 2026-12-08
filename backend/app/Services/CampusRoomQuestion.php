<?php

namespace App\Services;

use Carbon\CarbonImmutable;

final class CampusRoomQuestion
{
    private const NUMBERS = ['satu' => 1, 'dua' => 2, 'tiga' => 3, 'empat' => 4, 'lima' => 5, 'enam' => 6, 'tujuh' => 7, 'delapan' => 8, 'sembilan' => 9, 'sepuluh' => 10, 'sebelas' => 11, 'dua belas' => 12];

    /** Accept only room-search commands or field-only replies to an open clarification. */
    public function parse(string $question, CarbonImmutable $now, bool $followUp): ?array
    {
        $text = trim(mb_strtolower($question), " \t\n\r.!?");
        $text = preg_replace('/\s+/u', ' ', $text);
        $prefix = '/^(?:tolong )?(?:(?:cari(?:kan)?|temukan) (?:kandidat )?ruang(?: kelas| belajar| diskusi| kosong)?|saya (?:butuh|perlu) ruang(?: kelas| belajar| diskusi)?)(?: |$)/u';
        $rest = preg_replace($prefix, '', $text, 1, $startsSearch);
        if (! $startsSearch && ! $followUp) {
            return null;
        }

        $number = '\d{1,4}|dua belas|'.implode('|', array_keys(self::NUMBERS));
        $patterns = [
            'min_capacity' => "/(?:untuk )?($number) (?:orang|peserta)\b/u",
            'date' => '/(?:tanggal )?(20\d{2}-\d{2}-\d{2}|hari ini|besok|lusa)\b/u',
            'start_time' => "/(?:jam|pukul) ($number)(?:(?:[.:])(\d{2}))?(?: (pagi|siang|sore|malam|wib))?\b/u",
            'duration' => ($startsSearch ? "/selama ($number) (jam|menit)\b/u" : "/(?:selama |(?<![\w-]))($number) (jam|menit)\b/u"),
        ];
        $fields = [];
        foreach ($patterns as $field => $pattern) {
            if (preg_match_all($pattern, $rest, $matches, PREG_SET_ORDER) > 1) {
                return null;
            }
            if ($matches === []) {
                continue;
            }
            $match = $matches[0];
            $value = match ($field) {
                'date' => $this->date($match[1], $now),
                'start_time' => $this->time($match),
                'duration' => $this->number($match[1]) * ($match[2] === 'jam' ? 60 : 1),
                default => $this->number($match[1]),
            };
            if ($value !== null && ($field !== 'duration' || ($value > 0 && $value <= 1439))
                && ($field !== 'min_capacity' || $value > 0)) {
                $fields[$field] = $value;
            }
            $rest = preg_replace($pattern, ' ', $rest, 1);
        }

        if (trim(preg_replace('/\b(?:pada|dan)\b|[,;]/u', ' ', $rest)) !== '') {
            return null;
        }

        return $startsSearch || $fields !== [] ? ['fields' => $fields, 'startsSearch' => (bool) $startsSearch] : null;
    }

    private function date(string $date, CarbonImmutable $now): ?string
    {
        if (preg_match('/^(\d{4})-(\d{2})-(\d{2})$/', $date, $parts)) {
            return checkdate((int) $parts[2], (int) $parts[3], (int) $parts[1]) ? $date : null;
        }

        return $now->addDays(match ($date) {
            'besok' => 1,
            'lusa' => 2,
            default => 0,
        })->toDateString();
    }

    private function time(array $match): ?string
    {
        $hour = $this->number($match[1]);
        $minute = (int) ($match[2] ?? 0);
        $part = $match[3] ?? '';
        if ($hour > 23 || $minute > 59 || ($part === '' && ($match[2] ?? '') === '' && $hour >= 1 && $hour <= 12)) {
            return null;
        }
        if (in_array($part, ['pagi', 'siang', 'sore', 'malam'], true)) {
            if ($hour < 1 || $hour > 12) {
                return null;
            }
            $hour = $hour % 12 + ($part === 'pagi' || ($part === 'malam' && $hour === 12) ? 0 : 12);
        }

        return sprintf('%02d:%02d', $hour, $minute);
    }

    private function number(string $number): int
    {
        return self::NUMBERS[$number] ?? (int) $number;
    }
}
