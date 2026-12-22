<svg width="21" height="21" viewBox="0 0 24 24" aria-hidden="true" fill="none" stroke="currentColor" stroke-linecap="round" stroke-linejoin="round" stroke-width="1.7">
    <path d="{{ match(true) {
        $kind === 'lokasi' => 'M20 10c0 6-8 12-8 12S4 16 4 10a8 8 0 1 1 16 0M15 10a3 3 0 1 1-6 0 3 3 0 1 1 6 0',
        $kind === 'orang' => 'M13 7a4 4 0 1 1-8 0 4 4 0 1 1 8 0M2 21v-2a7 5 0 0 1 14 0v2M17 4q6 3 0 7m1 4q4 1 4 6',
        preg_match('/komputer|layar|papan|proyektor/', $kind) => 'M3 4h18v13H3zM12 17v4m-4 0h8',
        str_contains($kind, 'kursi') => 'M5 12V4h14v8M3 12h18v5H3zM6 17v4m12-4v4',
        str_contains($kind, 'meja') => 'M2 8h20v4H2zM5 12v9m14-9v9',
        preg_match('/wudu|wastafel/', $kind) => 'M12 2Q5 11 5 15a7 7 0 0 0 14 0Q19 11 12 2',
        $kind === 'jaringan lokal' => 'M2 8q10-8 20 0M5 12q7-6 14 0M8 16q4-4 8 0M12 20h.1',
        default => 'M3 8l9-5 9 5-9 5zM3 12l9 5 9-5M3 16l9 5 9-5',
    } }}"/>
</svg>
