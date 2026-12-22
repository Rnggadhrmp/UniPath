<?php

namespace Tests\Feature\Web;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class PortalBuildingExplorerV3Test extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
        PortalLocationsTest::createDirectorySchema();
        Storage::fake('local');
        Storage::disk('local')->put('uji/denah-privat.png', base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mP8/x8AAwMCAO+/pZsAAAAASUVORK5CYII='));
    }

    public function test_detail_renders_v4_masthead_dynamic_counts_anchors_floor_stack_and_android_handoff(): void
    {
        $buildingId = $this->insertBuilding('TE', 'Gedung Teknik Elektro', [
            'description' => 'Ruang kuliah dan laboratorium praktikum elektronika FT UNP.',
        ]);

        $f1 = $this->insertFloor($buildingId, 1, 'Lantai 1', true);
        $f2 = $this->insertFloor($buildingId, 2, 'Lantai 2', true);
        $f3 = $this->insertFloor($buildingId, 3, 'Lantai 3', true);
        $fHidden = $this->insertFloor($buildingId, 4, 'Lantai Rahasia Nonaktif', false);

        $r101 = $this->insertRoom($f1, 'Lab Elektronika Dasar', 'TE-101');
        $r102 = $this->insertRoom($f1, 'Ruang Kuliah TE-102', 'TE-102');
        $r201 = $this->insertRoom($f2, 'Lab Kendali Otomatis', 'TE-201');
        $r202 = $this->insertRoom($f2, 'Studio Mikrokontroler', 'TE-202');
        $r203 = $this->insertRoom($f2, 'Ruang Dosen Elektro', 'TE-203');
        $rUnreachable = $this->insertRoom($f2, 'Ruang Tak Terjangkau Privat', 'TE-299');
        $this->insertRoom($f2, 'Ruang Nonaktif Privat', 'TE-298', false);
        $this->insertRoom($fHidden, 'Ruang Lantai Rahasia', 'TE-401');

        $entry = $this->insertNode($f1, null, 'entrance', 'NODE-ENTRANCE-SECRET');
        $stairs1 = $this->insertNode($f1, null, 'stairs', 'NODE-STAIRS-1');
        $stairs2 = $this->insertNode($f2, null, 'stairs', 'NODE-STAIRS-2');
        $this->connect($entry, $this->insertNode($f1, $r101, 'room', 'NODE-R101'));
        $this->connect($entry, $this->insertNode($f1, $r102, 'room', 'NODE-R102'));
        $this->connect($entry, $stairs1);
        $this->connect($stairs1, $stairs2, 'stairs');
        $this->connect($stairs2, $this->insertNode($f2, $r201, 'room', 'NODE-R201'));
        $this->connect($stairs2, $this->insertNode($f2, $r202, 'room', 'NODE-R202'));
        $this->connect($stairs2, $this->insertNode($f2, $r203, 'room', 'NODE-R203'));
        $this->insertNode($f2, $rUnreachable, 'room', 'NODE-ISOLATED');

        $html = $this->get('/lokasi/TE')->assertOk()->getContent();
        $this->assertIsString($html);

        $this->assertStringContainsString('location-edition location-edition-show loc-v4', $html);
        $this->assertStringContainsString('loc-detail-masthead', $html);
        $this->assertSame(1, substr_count($html, 'class="portal-back"'));
        $this->get('/lokasi/TE?q=Teknik&page=2&extra=discard')
            ->assertOk()
            ->assertSee('class="portal-back" href="'.e(route('portal.locations.index', ['q' => 'Teknik', 'page' => 2])).'"', false)
            ->assertDontSee('extra=discard');
        $this->assertStringContainsString('Kembali ke daftar gedung', $html);
        $this->assertStringContainsString('Kode gedung TE', $html);
        $this->assertStringContainsString('Ruang kuliah dan laboratorium praktikum elektronika FT UNP.', $html);
        $this->assertStringContainsString('<dd>3 Lantai</dd>', $html);
        $this->assertStringContainsString('<dd>5 Ruang</dd>', $html);
        $this->assertStringContainsString('<dd>/lokasi/TE</dd>', $html);
        $this->assertStringContainsString('data-loc-floor-count="3"', $html);
        $this->assertSame(3, substr_count($html, 'class="loc-floor-slab-row"'));
        $this->assertStringContainsString('ILUSTRATIF · BUKAN DENAH', $html);

        foreach ([1, 2, 3] as $n) {
            $this->assertSame(1, substr_count($html, 'href="#lantai-'.$n.'"'));
            $this->assertSame(1, substr_count($html, 'id="lantai-'.$n.'"'));
        }

        $this->assertStringContainsString('data-loc-empty="true"', $html);
        $this->assertStringContainsString('Belum ada informasi ruang yang tersedia untuk publik di lantai ini.', $html);
        $this->assertStringContainsString('Tersedia di Web UniPath', $html);
        $this->assertStringContainsString('Eksklusif di UniPath Android', $html);
        $this->assertStringContainsString('melalui aplikasi UniPath Android', $html);

        $this->assertStringNotContainsString('Lantai Rahasia Nonaktif', $html);
        $this->assertStringNotContainsString('Ruang Tak Terjangkau Privat', $html);
        $this->assertStringNotContainsString('Ruang Nonaktif Privat', $html);
        $this->assertStringNotContainsString('Ruang Lantai Rahasia', $html);
        $this->assertStringNotContainsString('denah-privat.png', $html);
        $this->assertStringNotContainsString('foto-privat.png', $html);
        $this->assertStringNotContainsString('NODE-ENTRANCE-SECRET', $html);
        $this->assertStringNotContainsString('+8.4m', $html);
        $this->assertStringNotContainsString('+4.2m', $html);
        $this->assertStringNotContainsString('<select', $html);
        $this->assertStringNotContainsString('<input', $html);
        $this->assertStringNotContainsString('.apk', strtolower($html));
        $this->assertStringNotContainsString('unipath://', strtolower($html));
    }

    public function test_detail_handles_building_without_published_floors_and_omits_anchors(): void
    {
        $this->insertBuilding('KOSONG', 'Gedung Tanpa Lantai Aktif');

        $html = $this->get('/lokasi/KOSONG')->assertOk()->getContent();
        $this->assertIsString($html);

        $this->assertStringContainsString('<dd>0 Lantai</dd>', $html);
        $this->assertStringContainsString('<dd>0 Ruang</dd>', $html);
        $this->assertStringContainsString('data-loc-floor-count="0"', $html);
        $this->assertStringContainsString('Belum ada informasi lantai yang tersedia untuk publik.', $html);
        $this->assertStringNotContainsString('loc-detail-anchors', $html);
        $this->assertStringNotContainsString('href="#lantai-1"', $html);
        $this->assertStringNotContainsString('class="loc-floor-slab-row"', $html);
    }

    public function test_detail_handles_missing_description_dense_seven_floors_and_escapes_long_labels(): void
    {
        $longBuilding = 'Gedung Laboratorium Terpadu Rekayasa Sistem & Otomasi Industri <b>FT UNP</b>';
        $buildingId = $this->insertBuilding('GLT', $longBuilding, ['description' => null]);

        $prevStairs = null;
        foreach (range(1, 7) as $n) {
            $floorId = $this->insertFloor($buildingId, $n, '<em>Lantai '.$n.' Sayap Utara Panjang</em>', true);
            $roomId = $this->insertRoom($floorId, 'Laboratorium Pengujian Material <script>x()</script> '.$n, 'GLT-L'.$n.'-LAB-01');
            $roomNode = $this->insertNode($floorId, $roomId, 'room', 'NODE-R-'.$n);

            if ($n === 1) {
                $entry = $this->insertNode($floorId, null, 'entrance', 'NODE-ENTRY');
                $stairs = $this->insertNode($floorId, null, 'stairs', 'NODE-S-1');
                $this->connect($entry, $roomNode);
                $this->connect($entry, $stairs);
                $prevStairs = $stairs;
            } else {
                $stairs = $this->insertNode($floorId, null, 'stairs', 'NODE-S-'.$n);
                $this->connect($prevStairs, $stairs, 'stairs');
                $this->connect($stairs, $roomNode);
                $prevStairs = $stairs;
            }
        }

        $html = $this->get('/lokasi/GLT')->assertOk()->getContent();
        $this->assertIsString($html);

        $this->assertStringNotContainsString('class="loc-detail-desc"', $html);
        $this->assertStringContainsString(e($longBuilding), $html);
        $this->assertStringNotContainsString('<b>FT UNP</b>', $html);
        $this->assertStringNotContainsString('<script>x()</script>', $html);
        $this->assertStringContainsString('<dd>7 Lantai</dd>', $html);
        $this->assertStringContainsString('<dd>7 Ruang</dd>', $html);
        $this->assertStringContainsString('loc-floor-stack-dense', $html);
        $this->assertSame(7, substr_count($html, 'class="loc-floor-slab-row"'));

        foreach (range(1, 7) as $n) {
            $this->assertSame(1, substr_count($html, 'href="#lantai-'.$n.'"'));
            $this->assertSame(1, substr_count($html, 'id="lantai-'.$n.'"'));
        }
    }

    public function test_detail_renders_v4_404_and_503_unavailable_states_cleanly(): void
    {
        $this->get('/lokasi/TIDAK-ADA')
            ->assertNotFound()
            ->assertSee('location-edition-unavailable')
            ->assertSee('loc-unavailable-card-404')
            ->assertSee('Gedung tidak ditemukan')
            ->assertSee('Kembali ke daftar gedung');

        $this->get('/lokasi/kode_tidak_valid')
            ->assertNotFound()
            ->assertSee('loc-unavailable-card-404')
            ->assertSee('Gedung tidak ditemukan');

        Schema::drop('buildings');
        $this->get('/lokasi/TE')
            ->assertServiceUnavailable()
            ->assertSee('loc-unavailable-card-503')
            ->assertSee('Informasi lokasi belum bisa dimuat')
            ->assertSee('Silakan coba lagi nanti.')
            ->assertDontSee('SQLSTATE');
    }

    private function insertBuilding(string $code, string $name, array $attributes = []): int
    {
        return DB::table('buildings')->insertGetId($attributes + [
            'code' => $code,
            'name' => $name,
            'status' => 'published',
            'published_at' => now(),
            'coordinates_verified_at' => now(),
            'latitude' => 0,
            'longitude' => 0,
        ]);
    }

    private function insertFloor(int $buildingId, int $number, string $label, bool $active): int
    {
        return DB::table('floors')->insertGetId([
            'building_id' => $buildingId,
            'floor_number' => $number,
            'label' => $label,
            'is_active' => $active,
            'floorplan_path' => 'uji/denah-privat.png',
        ]);
    }

    private function insertRoom(int $floorId, string $name, string $code, bool $active = true): int
    {
        return DB::table('rooms')->insertGetId([
            'floor_id' => $floorId,
            'name' => $name,
            'code' => $code,
            'is_active' => $active,
            'photo_path' => 'uji/foto-privat.png',
        ]);
    }

    private function insertNode(int $floorId, ?int $roomId, string $type, string $code): int
    {
        return DB::table('navigation_nodes')->insertGetId([
            'floor_id' => $floorId,
            'room_id' => $roomId,
            'node_type' => $type,
            'code' => $code,
        ]);
    }

    private function connect(int $sourceId, int $targetId, string $type = 'corridor'): void
    {
        DB::table('navigation_edges')->insert([
            'source_node_id' => $sourceId,
            'target_node_id' => $targetId,
            'connection_type' => $type,
        ]);
    }
}
