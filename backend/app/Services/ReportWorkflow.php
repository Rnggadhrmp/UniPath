<?php

namespace App\Services;

class ReportWorkflow
{
    public const LABELS = [
        'pending_verification' => 'Diajukan',
        'verified' => 'Ditinjau',
        'in_repair' => 'Diproses',
        'completed' => 'Selesai',
        'rejected' => 'Ditolak',
    ];

    private const TRANSITIONS = [
        'pending_verification' => ['verified', 'rejected'],
        'verified' => ['in_repair'],
        'in_repair' => ['completed'],
        'completed' => [],
        'rejected' => [],
    ];

    public static function canTransition(string $from, string $to): bool
    {
        return in_array($to, self::TRANSITIONS[$from] ?? [], true);
    }
}
