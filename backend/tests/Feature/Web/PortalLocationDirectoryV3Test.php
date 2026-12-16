<?php

namespace Tests\Feature\Web;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class PortalLocationDirectoryV3Test extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
        PortalLocationsTest::createDirectorySchema();
    }

    public function test_directory_renders_canonical_v4_structure_command_bar_directory_and_disclaimers(): void
    {
        $this->insertBuilding('TE', 'Gedung Teknik Elektro');

        $response = $this->get('/lokasi')->assertOk();
        $html = $response->getContent();

        $this->assertIsString($html);
        $this->assertStringContainsString('location-edition location-edition-index loc-v4', $html);
        $this->assertStringContainsString('loc-command-bar', $html);
        $this->get('/lokasi?q=Elektro')->assertOk()
            ->assertSee(route('portal.locations.show', ['code' => 'TE', 'q' => 'Elektro']));
        $this->assertStringContainsString('name="q"', $html);
        $this->assertStringContainsString('maxlength="120"', $html);
        $this->assertStringContainsString('loc-workspace', $html);
        $this->assertStringContainsString('loc-directory-pane', $html);
        $this->assertStringContainsString('loc-support-pane', $html);
        $this->assertStringContainsString('ILUSTRATIF · BUKAN PETA FAKTUAL', $html);
        $this->assertStringContainsString('Thumbnail: ilustrasi arsitektural (bukan foto faktual FT UNP)', $html);
        $this->assertStringContainsString('gunakan aplikasi UniPath Android', $html);
        $this->assertStringContainsString('data-loc-variant="elektro"', $html);
        $this->assertStringNotContainsString('aria-label="Hapus pencarian"', $html);
    }

    public function test_directory_handles_single_odd_unknown_long_and_partial_final_pages_without_hardcoding_eight(): void
    {
        $longName = 'Gedung Laboratorium Terpadu Rekayasa Instrumentasi & Kendali Otomatis <script>alert(1)</script>';
        $this->insertBuilding('GD-UNKN', $longName);

        $single = $this->get('/lokasi')->assertOk()->getContent();
        $this->assertIsString($single);
        $this->assertSame(1, substr_count($single, 'class="loc-building-card"'));
        $this->assertStringContainsString('data-loc-variant="generic"', $single);
        $this->assertStringContainsString(e($longName), $single);
        $this->assertStringNotContainsString('<script>alert(1)</script>', $single);
        $this->assertStringNotContainsString('loc-pagination-bar', $single);

        $this->insertBuilding('GDA', 'Gedung Dekanat FT UNP');
        $this->insertBuilding('TE', 'Gedung Teknik Elektro');

        $odd = $this->get('/lokasi')->assertOk()->getContent();
        $this->assertIsString($odd);
        $this->assertSame(3, substr_count($odd, 'class="loc-building-card"'));
        $this->assertStringContainsString('data-loc-variant="dekanat"', $odd);
        $this->assertStringContainsString('data-loc-variant="elektro"', $odd);
        $this->assertStringContainsString('data-loc-variant="generic"', $odd);

        foreach (range(1, 8) as $i) {
            $this->insertBuilding('GD-EXTRA-'.$i, 'Gedung Tambahan '.sprintf('%02d', $i));
        }

        $page1 = $this->get('/lokasi')->assertOk()->getContent();
        $this->assertIsString($page1);
        $this->assertSame(8, substr_count($page1, 'class="loc-building-card"'));
        $this->assertStringContainsString('loc-pagination-bar', $page1);
        $this->assertStringContainsString('rel="next"', $page1);
        $this->assertStringNotContainsString('rel="prev"', $page1);

        $page2 = $this->get('/lokasi?page=2')->assertOk()->getContent();
        $this->assertIsString($page2);
        $this->assertSame(3, substr_count($page2, 'class="loc-building-card"'));
        $this->assertStringContainsString('rel="prev"', $page2);
        $this->assertStringNotContainsString('rel="next"', $page2);
        $this->assertStringContainsString('09 · KODE', $page2);
        $this->assertStringContainsString('11 · KODE', $page2);
        $this->assertStringContainsString('aria-label="Hapus pencarian"', $page2);
    }

    public function test_directory_preserves_search_validation_422_empty_out_of_range_and_503_states(): void
    {
        $this->insertBuilding('TE', 'Gedung Teknik Elektro');

        $this->get('/lokasi?q=Elektro')
            ->assertOk()
            ->assertSee('Hasil pencarian gedung')
            ->assertSee('value="Elektro"', false)
            ->assertSee('aria-label="Hapus pencarian"', false);

        $this->get('/lokasi?q=TIDAK-ADA')
            ->assertOk()
            ->assertSee('loc-state-empty')
            ->assertSee('Tidak ada gedung publik yang cocok')
            ->assertSee('aria-label="Hapus pencarian"', false);

        $this->get('/lokasi?page=4')
            ->assertOk()
            ->assertSee('loc-state-empty')
            ->assertSee('Tidak ada gedung di halaman ini.')
            ->assertSee('aria-label="Hapus pencarian"', false);

        $this->get('/lokasi?q='.str_repeat('a', 121))
            ->assertUnprocessable()
            ->assertSee('loc-state-warning')
            ->assertSee('aria-invalid="true"', false)
            ->assertSee('Masukkan satu kata kunci berupa teks, maksimal 120 karakter.')
            ->assertSee('aria-label="Hapus pencarian"', false);

        $this->get('/lokasi?page=0')
            ->assertUnprocessable()
            ->assertSee('loc-state-warning')
            ->assertSee('Nomor halaman harus berupa bilangan bulat minimal satu.');

        Schema::drop('buildings');
        $this->get('/lokasi')
            ->assertServiceUnavailable()
            ->assertSee('loc-state-error')
            ->assertSee('Direktori belum bisa dimuat')
            ->assertDontSee('Belum ada gedung')
            ->assertDontSee('SQLSTATE');
    }

    public function test_directory_excludes_unsupported_controls_fake_maps_and_private_fields(): void
    {
        $this->insertBuilding('GDA', 'Gedung Dekanat FT UNP', [
            'description' => 'Deskripsi privat uji tidak diproyeksikan di indeks',
            'latitude' => -0.8971234,
            'longitude' => 100.3501234,
        ]);

        $html = $this->get('/lokasi')->assertOk()->getContent();
        $this->assertIsString($html);
        $this->assertStringNotContainsString('<select', $html);
        $this->assertStringNotContainsString('-0.8971234', $html);
        $this->assertStringNotContainsString('100.3501234', $html);
        $this->assertStringNotContainsString('Deskripsi privat uji tidak diproyeksikan di indeks', $html);
        $this->assertStringNotContainsString('/api/v1/', $html);
        $this->assertStringNotContainsString('.apk', strtolower($html));
        $this->assertStringNotContainsString('unipath://', strtolower($html));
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
}
