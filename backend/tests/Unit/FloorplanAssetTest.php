<?php

namespace Tests\Unit;

use DOMDocument;
use DOMXPath;
use PHPUnit\Framework\TestCase;

class FloorplanAssetTest extends TestCase
{
    public function test_simulation_floorplans_are_well_formed_and_match_graph_fixture_coordinates(): void
    {
        foreach ([1, 2] as $floorNumber) {
            $path = dirname(__DIR__, 3).'/design/floor-plans/simulation/floor-'.$floorNumber.'.svg';
            $document = new DOMDocument;
            $previous = libxml_use_internal_errors(true);
            $loaded = $document->load($path, LIBXML_NONET | LIBXML_NOBLANKS);
            libxml_clear_errors();
            libxml_use_internal_errors($previous);

            self::assertTrue($loaded, 'The floorplan must be valid XML.');
            self::assertSame('1200', $document->documentElement?->getAttribute('width'));
            self::assertSame('800', $document->documentElement?->getAttribute('height'));
            self::assertSame('0 0 1200 800', $document->documentElement?->getAttribute('viewBox'));
            self::assertSame('true', $document->documentElement?->getAttribute('data-simulation'));
            self::assertSame((string) $floorNumber, $document->documentElement?->getAttribute('data-floor-number'));
            self::assertSame('70', $document->documentElement?->getAttribute('data-width-m'));
            self::assertSame('46.667', $document->documentElement?->getAttribute('data-height-m'));

            $xpath = new DOMXPath($document);
            $nodeGroups = $xpath->query('//*[@data-node-code]');
            self::assertNotFalse($nodeGroups);
            self::assertSame(6, $nodeGroups->length);

            for ($index = 1; $index <= 6; $index++) {
                $node = $nodeGroups->item($index - 1);
                self::assertNotNull($node);
                $number = ($floorNumber - 1) * 6 + $index;
                $nodeCode = sprintf('SIM-N-%02d', $number);
                $roomCode = sprintf('SIM-R-%02d', $number);

                self::assertSame($nodeCode, $node->attributes?->getNamedItem('data-node-code')?->nodeValue);
                self::assertSame($roomCode, $node->attributes?->getNamedItem('data-room-code')?->nodeValue);
                self::assertEqualsWithDelta($index / 7, (float) $node->attributes?->getNamedItem('data-x-normalized')?->nodeValue, 0.000000001);
                self::assertSame('0.5', $node->attributes?->getNamedItem('data-y-normalized')?->nodeValue);

                $marker = $xpath->query('.//*[local-name()="circle" and contains(@class,"graph-node")]', $node)?->item(0);
                self::assertNotNull($marker);
                self::assertEqualsWithDelta(($index / 7) * 1200, (float) $marker->attributes?->getNamedItem('cx')?->nodeValue, 0.001);
                self::assertEqualsWithDelta(400, (float) $marker->attributes?->getNamedItem('cy')?->nodeValue, 0.001);
            }

            self::assertEqualsWithDelta(10, (1 / 7) * 70, 0.000001, 'Each normalized corridor step maps to the modeled 10 m edge.');

            $edges = $xpath->query('//*[@data-edge-source]');
            self::assertNotFalse($edges);
            self::assertSame(6, $edges->length);
            self::assertSame(5, $xpath->query('//*[@data-edge-type="corridor" and @data-distance-meters="10" and @data-bidirectional="true"]')?->length);
            self::assertSame(1, $xpath->query('//*[@data-edge-source="SIM-N-01" and @data-edge-target="SIM-N-07" and @data-edge-type="stairs" and @data-distance-meters="8" and @data-bidirectional="true"]')?->length);
            self::assertSame(6, $xpath->query('//*[local-name()="text" and normalize-space(text())="QR"]')?->length);
            self::assertSame(0, $xpath->query('//*[@href]')?->length);
            self::assertSame(0, $xpath->query('//*[local-name()="image"]')?->length);
        }
    }
}
