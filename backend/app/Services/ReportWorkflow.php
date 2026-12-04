<?php

namespace App\Services;

class ReportWorkflow
{
    public const INITIAL_STATUS = 'pending_verification';

    public const LABELS = [
        self::INITIAL_STATUS => 'Diajukan',
        'verified' => 'Ditinjau',
        'in_repair' => 'Diproses',
        'completed' => 'Selesai',
        'rejected' => 'Ditolak',
    ];

    private const TRANSITIONS = [
        self::INITIAL_STATUS => ['verified', 'rejected'],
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
