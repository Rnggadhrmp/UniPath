<?php

require __DIR__.'/../../app/Services/ReportWorkflow.php';

use App\Services\ReportWorkflow;

$allowed = [
    ['pending_verification', 'verified', true],
    ['pending_verification', 'rejected', true],
    ['verified', 'in_repair', true],
    ['in_repair', 'completed', true],
    ['completed', 'verified', false],
    ['rejected', 'in_repair', false],
    ['pending_verification', 'completed', false],
];

foreach ($allowed as [$from, $to, $expected]) {
    if (ReportWorkflow::canTransition($from, $to) !== $expected) {
        throw new RuntimeException("Transisi status tidak sesuai: $from → $to.");
    }
}

echo count($allowed)." pemeriksaan alur status lulus.\n";
