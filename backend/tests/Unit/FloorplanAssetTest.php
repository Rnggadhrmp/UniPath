<?php

namespace Tests\Unit;

use DOMDocument;
use DOMElement;
use DOMXPath;
use PHPUnit\Framework\TestCase;

class FloorplanAssetTest extends TestCase
{
    public function test_legacy_floorplans_remain_available_for_the_published_v1_database(): void
    {
        foreach ([1, 2] as $floorNumber) {
            $path = dirname(__DIR__, 3).'/design/floor-plans/simulation/floor-'.$floorNumber.'.svg';
            $document = $this->loadSvg($path);
            $root = $document->documentElement;

            self::assertSame('1200', $root?->getAttribute('width'));
            self::assertSame('800', $root?->getAttribute('height'));
            self::assertSame('0 0 1200 800', $root?->getAttribute('viewBox'));
            self::assertSame('true', $root?->getAttribute('data-simulation'));
            self::assertSame((string) $floorNumber, $root?->getAttribute('data-floor-number'));

            $xpath = new DOMXPath($document);
            self::assertSame(6, $xpath->query('//*[@data-node-code and @data-room-code]')?->length);
            self::assertSame(0, $xpath->query('//*[local-name()="script"]')?->length);
        }
    }

    public function test_v2_floorplans_match_all_simulation_nodes_edges_and_door_accesses(): void
    {
        $allNodes = [];
        $allEdges = [];
        $floorDocuments = [];

        foreach ([1, 2] as $floorNumber) {
            $path = dirname(__DIR__, 3).'/design/floor-plans/simulation/v2/floor-'.$floorNumber.'.svg';
            $document = $this->loadSvg($path);
            $floorDocuments[$floorNumber] = $document;
            $root = $document->documentElement;

            self::assertSame('1200', $root?->getAttribute('width'));
            self::assertSame('800', $root?->getAttribute('height'));
            self::assertSame('0 0 1200 800', $root?->getAttribute('viewBox'));
            self::assertSame('true', $root?->getAttribute('data-simulation'));
            self::assertSame((string) $floorNumber, $root?->getAttribute('data-floor-number'));
            self::assertSame('2', $root?->getAttribute('data-fixture-version'));
            self::assertSame('70', $root?->getAttribute('data-width-m'));
            self::assertSame('46.667', $root?->getAttribute('data-height-m'));

            $xpath = new DOMXPath($document);
            self::assertSame(6, $xpath->query('//*[@data-node-code and @data-room-code]')?->length);
            self::assertSame(0, $xpath->query('//*[local-name()="script" or local-name()="image" or @href]')?->length);
            self::assertSame(0, $xpath->query('//*[@data-node-type="lift"]')?->length);
            self::assertSame(0, $xpath->query('//*[local-name()="edge" and @type="lift"]')?->length);
            self::assertGreaterThan(0, $xpath->query('//*[local-name()="text" and contains(text(), "SIMULASI")]')?->length ?? 0);

            if ($floorNumber === 1) {
                self::assertSame(4, $xpath->query('//*[@data-node-type="entrance"]')?->length);
                self::assertSame(1, $xpath->query('//*[local-name()="text" and contains(text(), "PINTU DEPAN")]')?->length);
                self::assertSame(1, $xpath->query('//*[local-name()="text" and contains(text(), "PINTU BELAKANG")]')?->length);
            } else {
                self::assertSame(0, $xpath->query('//*[@data-node-type="entrance"]')?->length);
                self::assertSame(0, $xpath->query('//*[local-name()="text" and contains(translate(text(), "KELUAR", "keluar"), "keluar")]')?->length);
            }

            $visibleRoomNodes = $xpath->query('//*[@data-node-code and @data-room-code]');
            $expectedRoomCodes = $floorNumber === 1
                ? ['FTK-001', 'FTK-002', 'FTK-003', 'FTK-004', 'FTK-005', 'FTK-006']
                : ['FTK-007', 'FTK-008', 'FTK-009', 'FTK-010', 'FTK-011', 'FTK-012'];
            self::assertNotFalse($visibleRoomNodes);
            $doorsByRoom = [];
            $doorPaths = $xpath->query('//*[@data-door-for]');
            self::assertNotFalse($doorPaths);
            self::assertSame(6, $doorPaths->length);
            foreach ($doorPaths as $doorPath) {
                self::assertInstanceOf(DOMElement::class, $doorPath);
                $doorsByRoom[$doorPath->getAttribute('data-door-for')] = $doorPath->getAttribute('data-door-center-x');
            }
            self::assertCount(6, $doorsByRoom);
            foreach ($visibleRoomNodes as $nodeElement) {
                self::assertInstanceOf(DOMElement::class, $nodeElement);
                $roomCode = $nodeElement->getAttribute('data-room-code');
                $number = (int) substr($nodeElement->getAttribute('data-node-code'), -2);
                $position = ($number - 1) % 6 + 1;
                $expectedRoomCode = sprintf('FTK-%03d', $number);
                self::assertContains($expectedRoomCode, $expectedRoomCodes);
                self::assertSame($expectedRoomCode, $roomCode);
                self::assertSame(1, $xpath->query('//*[local-name()="text" and normalize-space(text())="'.$expectedRoomCode.'"]')?->length);
                self::assertEqualsWithDelta($position / 7, (float) $nodeElement->getAttribute('data-x-normalized'), 0.000001);
                self::assertEqualsWithDelta($position / 7 * 1200, (float) $nodeElement->getAttribute('data-door-x'), 0.001);
                self::assertArrayHasKey($roomCode, $doorsByRoom);
                self::assertEqualsWithDelta((float) $nodeElement->getAttribute('data-door-x'), (float) $doorsByRoom[$roomCode], 0.001);
                self::assertSame('0.500000', $nodeElement->getAttribute('data-y-normalized'));
                self::assertSame($position % 2 === 1 ? 'north' : 'south', $nodeElement->getAttribute('data-door-side'));
            }
            self::assertSame(0, $xpath->query('//*[contains(@data-room-code, "SIM-R-")]')?->length);

            $nodeElements = $xpath->query('//*[local-name()="metadata"]/*[local-name()="graph"]/*[local-name()="node"]');
            self::assertNotFalse($nodeElements);
            foreach ($nodeElements as $nodeElement) {
                self::assertInstanceOf(DOMElement::class, $nodeElement);
                $allNodes[$nodeElement->getAttribute('code')] = [
                    'floor' => $floorNumber,
                    'type' => $nodeElement->getAttribute('type'),
                    'x' => (float) $nodeElement->getAttribute('x'),
                    'y' => (float) $nodeElement->getAttribute('y'),
                ];
            }

            $edgeElements = $xpath->query('//*[local-name()="metadata"]/*[local-name()="graph"]/*[local-name()="edge"]');
            self::assertNotFalse($edgeElements);
            foreach ($edgeElements as $edgeElement) {
                self::assertInstanceOf(DOMElement::class, $edgeElement);
                $key = implode('|', [
                    $edgeElement->getAttribute('source'),
                    $edgeElement->getAttribute('target'),
                    $edgeElement->getAttribute('type'),
                ]);
                $allEdges[$key] = [
                    'source' => $edgeElement->getAttribute('source'),
                    'target' => $edgeElement->getAttribute('target'),
                    'type' => $edgeElement->getAttribute('type'),
                    'distance' => (float) $edgeElement->getAttribute('distance'),
                    'bidirectional' => $edgeElement->getAttribute('bidirectional'),
                    'active' => $edgeElement->getAttribute('active'),
                    'cross_floor' => $edgeElement->getAttribute('cross-floor'),
                ];
            }
        }

        self::assertCount(26, $allNodes);
        self::assertCount(26, $allEdges);
        self::assertSame(12, count(array_filter($allNodes, fn (array $node): bool => $node['type'] === 'room')));
        self::assertSame(6, count(array_filter($allNodes, fn (array $node): bool => $node['type'] === 'corridor')));
        self::assertSame(4, count(array_filter($allNodes, fn (array $node): bool => $node['type'] === 'stairs')));
        self::assertSame(4, count(array_filter($allNodes, fn (array $node): bool => $node['type'] === 'entrance')));

        $byType = array_count_values(array_column($allEdges, 'type'));
        self::assertSame(20, $byType['corridor']);
        self::assertSame(2, $byType['stairs']);
        self::assertSame(4, $byType['entrance']);
        self::assertArrayNotHasKey('lift', $byType);

        foreach ($allEdges as $edge) {
            self::assertGreaterThan(0, $edge['distance']);
            self::assertSame('true', $edge['active']);
            self::assertSame('true', $edge['bidirectional']);
            self::assertArrayHasKey($edge['source'], $allNodes);
            self::assertArrayHasKey($edge['target'], $allNodes);
            $crossFloor = $allNodes[$edge['source']]['floor'] !== $allNodes[$edge['target']]['floor'];
            self::assertSame($crossFloor, $edge['cross_floor'] === 'true');
            $source = $allNodes[$edge['source']];
            $target = $allNodes[$edge['target']];
            if ($crossFloor) {
                self::assertSame('stairs', $edge['type']);
                self::assertEqualsWithDelta($source['x'], $target['x'], 0.000001);
                self::assertEqualsWithDelta($source['y'], $target['y'], 0.000001);
                self::assertEqualsWithDelta(8.0, $edge['distance'], 0.001);
            } elseif ($edge['type'] === 'corridor') {
                $horizontalHallway = abs($source['y'] - 0.5) < 0.000001
                    && abs($target['y'] - 0.5) < 0.000001;
                $verticalStairApproach = abs($source['x'] - $target['x']) < 0.000001
                    && in_array(round($source['x'], 2), [0.36, 0.64], true)
                    && abs(min($source['y'], $target['y']) - 0.42) < 0.000001
                    && abs(max($source['y'], $target['y']) - 0.5) < 0.000001;
                self::assertTrue($horizontalHallway || $verticalStairApproach, 'Corridor edges must follow the hallway or a stair approach.');
                $expectedDistance = $horizontalHallway
                    ? abs($source['x'] - $target['x']) * 70
                    : abs($source['y'] - $target['y']) * 46.667;
                self::assertEqualsWithDelta($expectedDistance, $edge['distance'], 0.001);
            } elseif ($edge['type'] === 'entrance') {
                $frontOrBackAccess = abs($source['x'] - 0.5) < 0.000001
                    && abs($target['x'] - 0.5) < 0.000001;
                $sideAccess = abs($source['y'] - 0.5) < 0.000001
                    && abs($target['y'] - 0.5) < 0.000001;
                self::assertTrue($frontOrBackAccess || $sideAccess, 'Entrance edges must lead into the simulated corridor.');
                $expectedDistance = abs($source['x'] - $target['x']) > 0.000001
                    ? abs($source['x'] - $target['x']) * 70
                    : abs($source['y'] - $target['y']) * 46.667;
                self::assertEqualsWithDelta($expectedDistance, $edge['distance'], 0.001);
            }
        }

        self::assertSame(2, count(array_filter($allEdges, fn (array $edge): bool => $edge['type'] === 'stairs')));
        self::assertSame(0, count(array_filter($allNodes, fn (array $node): bool => $node['type'] === 'lift')));

        $adjacency = array_fill_keys(array_keys($allNodes), []);
        foreach ($allEdges as $edge) {
            $adjacency[$edge['source']][] = $edge['target'];
            $adjacency[$edge['target']][] = $edge['source'];
        }
        foreach ([
            'SIM-E-L1-FRONT',
            'SIM-S-L1-A', 'SIM-S-L1-B',
            'SIM-S-L2-A', 'SIM-S-L2-B',
        ] as $startCode) {
            $visited = [$startCode => true];
            $queue = [$startCode];
            while ($queue !== []) {
                foreach ($adjacency[array_shift($queue)] as $next) {
                    if (! isset($visited[$next])) {
                        $visited[$next] = true;
                        $queue[] = $next;
                    }
                }
            }
            self::assertCount(26, $visited, "Every destination must be reachable from {$startCode}.");
        }
    }

    private function loadSvg(string $path): DOMDocument
    {
        $document = new DOMDocument;
        $previous = libxml_use_internal_errors(true);
        try {
            self::assertTrue($document->load($path, LIBXML_NONET | LIBXML_NOBLANKS), 'SVG must be valid XML.');
        } finally {
            libxml_clear_errors();
            libxml_use_internal_errors($previous);
        }

        return $document;
    }
}
