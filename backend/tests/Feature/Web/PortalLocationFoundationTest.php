<?php

namespace Tests\Feature\Web;

use Illuminate\Support\Facades\View;
use Tests\TestCase;

class PortalLocationFoundationTest extends TestCase
{
    public function test_building_thumb_maps_verified_codes_and_falls_back_safely_for_unknown_or_malicious_inputs(): void
    {
        $expected = [
            'GDA' => 'dekanat',
            ' te ' => 'elektro',
            'TM' => 'mesin',
            'TS' => 'sipil',
            'GLT' => 'lab',
            'TI' => 'info',
            'OT' => 'oto',
            'EL' => 'elind',
        ];

        foreach ($expected as $code => $variant) {
            $html = View::make('portal.locations.partials.building-thumb', ['code' => $code])->render();
            $this->assertStringContainsString('data-loc-variant="'.$variant.'"', $html);
            $this->assertStringContainsString('data-loc-illustrative="true"', $html);
            $this->assertStringContainsString('aria-hidden="true"', $html);
        }

        foreach (['PUSAT-PAMERAN', 'GD-BARU', '', null] as $unknown) {
            $html = View::make('portal.locations.partials.building-thumb', ['code' => $unknown])->render();
            $this->assertStringContainsString('data-loc-variant="generic"', $html);
        }

        $malicious = View::make('portal.locations.partials.building-thumb', [
            'code' => '../secret/<script>alert(1)</script>',
        ])->render();
        $this->assertStringContainsString('data-loc-variant="generic"', $malicious);
        $this->assertStringNotContainsString('<script>', $malicious);
        $this->assertStringNotContainsString('src=', $malicious);
        $this->assertStringNotContainsString('.svg', $malicious);
    }

    public function test_production_svg_assets_are_theme_paired_valid_xml_and_exclude_fixed_floor_stack_reference(): void
    {
        $assetDir = resource_path('images/campus-explorer');
        $expectedFiles = [
            'campus-skyline-light.svg',
            'campus-skyline-dark.svg',
            'thumb-dekanat-light.svg',
            'thumb-dekanat-dark.svg',
            'thumb-elektro-light.svg',
            'thumb-elektro-dark.svg',
            'thumb-mesin-light.svg',
            'thumb-mesin-dark.svg',
            'thumb-sipil-light.svg',
            'thumb-sipil-dark.svg',
            'thumb-lab-light.svg',
            'thumb-lab-dark.svg',
            'thumb-info-light.svg',
            'thumb-info-dark.svg',
            'thumb-oto-light.svg',
            'thumb-oto-dark.svg',
            'thumb-elind-light.svg',
            'thumb-elind-dark.svg',
        ];

        $this->assertDirectoryExists($assetDir);
        $this->assertFileDoesNotExist($assetDir.'/floor-stack-reference-light.svg');
        $this->assertFileDoesNotExist($assetDir.'/floor-stack-reference-dark.svg');

        foreach ($expectedFiles as $filename) {
            $path = $assetDir.'/'.$filename;
            $this->assertFileExists($path);
            $content = file_get_contents($path);
            $this->assertIsString($content);
            $this->assertNotSame('', trim($content));
            $this->assertStringStartsWith('<svg ', ltrim($content));
            $this->assertMatchesRegularExpression('/viewBox="0 0 \d+(?:\.\d+)? \d+(?:\.\d+)?"/', $content);
            $this->assertStringNotContainsString('<script', strtolower($content));
            $this->assertStringNotContainsString('foreignobject', strtolower($content));
            $this->assertStringNotContainsString('data:', strtolower($content));
            $this->assertStringNotContainsString('#nan', strtolower($content));
            $this->assertNotFalse(simplexml_load_string($content));
        }

        $css = file_get_contents(resource_path('css/portal-locations.css'));
        $this->assertIsString($css);
        $this->assertStringContainsString('.location-edition {', $css);
        $this->assertStringContainsString(':root[data-theme="dark"] .location-edition', $css);
        $this->assertStringContainsString('@media (prefers-color-scheme: dark)', $css);
        $this->assertStringContainsString('campus-skyline-light.svg', $css);
        $this->assertStringContainsString('campus-skyline-dark.svg', $css);
        $this->assertStringNotContainsString('floor-stack-reference', $css);
        $this->assertDoesNotMatchRegularExpression('/^\s*:root\s*\{/m', $css);
    }

    public function test_campus_architecture_partial_renders_illustrative_disclaimer_without_fake_map_controls(): void
    {
        $html = View::make('portal.locations.partials.campus-architecture')->render();

        $this->assertStringContainsString('ILUSTRATIF · BUKAN PETA FAKTUAL', $html);
        $this->assertStringContainsString('data-loc-illustrative="true"', $html);
        $this->assertStringContainsString('aria-hidden="true"', $html);
        $this->assertStringNotContainsString('<button', $html);
        $this->assertStringNotContainsString('<select', $html);
        $this->assertStringNotContainsString('latitude', strtolower($html));
        $this->assertStringNotContainsString('longitude', strtolower($html));
    }

    public function test_floor_stack_supports_zero_one_two_three_and_more_floors_with_preserved_order(): void
    {
        $emptyHtml = View::make('portal.locations.partials.floor-stack', ['floors' => collect()])->render();
        $this->assertStringContainsString('data-loc-floor-count="0"', $emptyHtml);
        $this->assertStringContainsString('ILUSTRATIF · BUKAN DENAH', $emptyHtml);
        $this->assertStringContainsString('Belum ada informasi lantai yang tersedia untuk publik.', $emptyHtml);
        $this->assertStringNotContainsString('loc-floor-slab-row', $emptyHtml);
        $this->assertStringNotContainsString('loc-floor-anchors', $emptyHtml);

        $nullHtml = View::make('portal.locations.partials.floor-stack', ['floors' => null])->render();
        $this->assertStringContainsString('data-loc-floor-count="0"', $nullHtml);

        foreach ([1, 2, 3, 7] as $count) {
            $floors = collect(range(1, $count))->map(fn (int $n): array => [
                'label' => 'Lantai '.$n,
                'rooms' => collect(range(1, $n === 2 ? 0 : 2))->map(fn (int $r): array => [
                    'name' => 'Ruang '.$n.'0'.$r,
                    'code' => 'GD-'.$n.'0'.$r,
                ]),
            ]);

            $html = View::make('portal.locations.partials.floor-stack', ['floors' => $floors])->render();
            $this->assertStringContainsString('data-loc-floor-count="'.$count.'"', $html);
            $this->assertSame($count, substr_count($html, 'class="loc-floor-slab-row"'));
            $this->assertStringContainsString('ILUSTRATIF · BUKAN DENAH', $html);
            $this->assertStringContainsString($count.' lantai tersedia', $html);
            $this->assertStringNotContainsString('+8.4m', $html);
            $this->assertStringNotContainsString('+4.2m', $html);
            $this->assertStringNotContainsString('+0.0m', $html);
            $this->assertStringNotContainsString('<select', $html);
            $this->assertStringNotContainsString('<input', $html);

            if ($count > 6) {
                $this->assertStringContainsString('loc-floor-stack-dense', $html);
            } else {
                $this->assertStringNotContainsString('loc-floor-stack-dense', $html);
            }

            $prevPos = -1;
            foreach (range(1, $count) as $n) {
                $pos = strpos($html, 'href="#lantai-'.$n.'"');
                $this->assertNotFalse($pos);
                $this->assertGreaterThan($prevPos, $pos);
                $prevPos = $pos;
            }
        }
    }

    public function test_floor_stack_escapes_labels_and_never_exposes_private_navigation_data(): void
    {
        $floors = collect([
            [
                'label' => '<em>Lantai Utama <script>xss()</script> Laboratorium Terpadu Sangat Panjang</em>',
                'floorplan_path' => 'private/floorplans/rahasia-lantai-1.png',
                'qr_checkpoint' => 'QR-RAHASIA-01',
                'rooms' => collect([
                    [
                        'name' => '<b>Ruang Sensitif</b>',
                        'code' => '<script>RM-101</script>',
                        'photo_path' => 'private/rooms/foto-rahasia.jpg',
                        'node_code' => 'NODE-INTERNAL-99',
                    ],
                ]),
            ],
        ]);

        $html = View::make('portal.locations.partials.floor-stack', ['floors' => $floors])->render();

        $this->assertStringContainsString('&lt;em&gt;Lantai Utama &lt;script&gt;xss()&lt;/script&gt;', $html);
        $this->assertStringContainsString('&lt;script&gt;RM-101&lt;/script&gt;', $html);
        $this->assertStringNotContainsString('<script>xss()', $html);
        $this->assertStringNotContainsString('rahasia-lantai-1.png', $html);
        $this->assertStringNotContainsString('foto-rahasia.jpg', $html);
        $this->assertStringNotContainsString('QR-RAHASIA-01', $html);
        $this->assertStringNotContainsString('NODE-INTERNAL-99', $html);
    }

    public function test_android_handoff_preserves_meaning_without_fake_links_or_unsupported_claims(): void
    {
        foreach (['index', 'detail'] as $context) {
            $html = View::make('portal.locations.android', ['context' => $context])->render();

            $this->assertStringContainsString('Jelajahi kampus dengan navigasi interaktif', $html);
            $this->assertStringContainsString('melalui aplikasi UniPath Android', $html);
            $this->assertStringContainsString('Multimedia FTK61', $html);
            $this->assertStringContainsString('stairs-light.webp', $html);
            $this->assertStringContainsString('stairs-dark.webp', $html);
            $this->assertStringContainsString('Coba UniPath Android', $html);
            $this->assertStringNotContainsString('<a ', $html);
            $this->assertStringNotContainsString('.apk', strtolower($html));
            $this->assertStringNotContainsString('unipath://', strtolower($html));
            $this->assertStringNotContainsString('intent://', strtolower($html));
            $this->assertStringNotContainsString('gps', strtolower($html));
        }
    }
}
