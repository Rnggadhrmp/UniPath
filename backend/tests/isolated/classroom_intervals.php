<?php

require __DIR__.'/../../app/Services/ClassroomFinder.php';

use App\Services\ClassroomFinder;

$cases = [
    ['08:00', '09:00', '09:00:00', '10:00:00', false],
    ['08:00', '09:00', '07:00:00', '08:00:00', false],
    ['08:00', '09:00', '08:59:59', '10:00:00', true],
    ['08:00', '09:00', '08:00:00', '09:00:00', true],
    ['08:00', '09:00', '08:15:00', '08:30:00', true],
    ['08:00', '09:00', '10:00:00', '11:00:00', false],
];
foreach ($cases as [$start, $end, $otherStart, $otherEnd, $expected]) {
    if (ClassroomFinder::overlaps($start, $end, $otherStart, $otherEnd) !== $expected) {
        throw new RuntimeException("Perbandingan interval gagal pada $start–$end dan $otherStart–$otherEnd.");
    }
}
echo count($cases)." pemeriksaan interval lulus.\n";
