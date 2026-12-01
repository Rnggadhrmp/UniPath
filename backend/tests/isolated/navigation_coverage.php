<?php

require __DIR__.'/../../vendor/autoload.php';

use App\Services\NavigationCoverage;

$coverage = new NavigationCoverage;
$node = static fn (int $id, string $type = 'corridor', int $floorId = 1, ?int $roomId = null, bool $active = true) => (object) [
    'id' => $id,
    'code' => "N{$id}",
    'node_type' => $type,
    'floor_id' => $floorId,
    'room_id' => $roomId,
    'is_active' => $active,
    'room' => $roomId === null ? null : (object) ['floor_id' => $floorId, 'is_active' => true],
];
$edge = static fn (int $source, int $target, bool $both = false, string $type = 'corridor', float $meters = 1, bool $active = true) => (object) [
    'source_node_id' => $source,
    'target_node_id' => $target,
    'is_bidirectional' => $both,
    'connection_type' => $type,
    'distance_meters' => $meters,
    'is_active' => $active,
];
$check = static function (bool $condition, string $case): void {
    if (! $condition) {
        fwrite(STDERR, "Gagal: {$case}\n");
        exit(1);
    }
    echo "Lulus: {$case}\n";
};

$entry = $node(1, 'entrance');
$room = $node(2, 'room', roomId: 20);
$otherEntry = $node(3, 'entrance');
$single = $coverage->analyze([$node(1, 'entrance', roomId: 10)], []);
$check($single['groups'] === 1 && $single['isolated_codes'] === ['N1'] && $single['reachable_room_ids'] === [], 'Satu node tanpa koneksi dan tujuan pada node awal');

$disconnected = $coverage->analyze([$entry, $room, $node(4), $node(5)], [$edge(1, 2), $edge(4, 5)]);
$check($disconnected['groups'] === 2 && $disconnected['isolated_codes'] === [], 'Dua kelompok terpisah');

$reverse = $coverage->analyze([$entry, $room], [$edge(2, 1)]);
$check($reverse['groups'] === 1 && $reverse['unreachable_room_ids'] === [20], 'Koneksi satu arah tidak bisa dilalui terbalik');
$check($coverage->analyze([$entry, $room], [$edge(1, 2)])['reachable_room_ids'] === [20], 'Koneksi satu arah dapat dilalui ke depan');
$check($coverage->analyze([$entry, $room], [$edge(2, 1, true)])['reachable_room_ids'] === [20], 'Koneksi dua arah dapat dilalui terbalik');

$isolated = $coverage->analyze([$entry, $room, $node(4, 'room', roomId: 40)], [$edge(1, 2)]);
$check($isolated['isolated_codes'] === ['N4'] && $isolated['unreachable_room_ids'] === [40], 'Tujuan terisolasi tidak membatalkan tujuan lain');

$upper = $node(6, 'room', 2, 60);
foreach (['stairs', 'lift'] as $type) {
    $result = $coverage->analyze([$entry, $upper], [$edge(1, 6, false, $type)]);
    $check($result['entries'][0]['other_floor_ids'] === [2] && $result['reachable_room_ids'] === [60], "Koneksi antarlantai valid: {$type}");
}
$check($coverage->analyze([$entry, $upper], [$edge(1, 6)])['reachable_room_ids'] === [], 'Koridor antarlantai tidak dihitung');
$check($coverage->analyze([$node(1), $room], [$edge(1, 2)])['entries'] === [], 'Tidak menebak pintu masuk');

$multiple = $coverage->analyze([$entry, $room, $otherEntry], [$edge(1, 2), $edge(2, 3)]);
$check($multiple['entries'][0]['room_ids'] === [20] && $multiple['entries'][1]['room_ids'] === [], 'Satu tujuan terjangkau dari satu pintu masuk saja');

$invalid = $coverage->analyze([$entry, $room, $node(7, 'entrance', active: false)], [
    $edge(1, 2, meters: 0), $edge(1, 2, active: false), $edge(7, 2),
]);
$check(count($invalid['entries']) === 1 && $invalid['reachable_room_ids'] === [], 'Node, koneksi nonaktif dan bobot nol diabaikan');
