<?php

namespace Tests\Feature\Web;

use App\Models\Event;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\Str;
use Tests\TestCase;

class PortalEventDetailV3Test extends TestCase
{
    private const VALID_PNG_BASE64 = 'iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mP8/x8AAwMCAO+ip1sAAAAASUVORK5CYII=';

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();
        $this->travelTo(now('UTC')->setDate(2026, 12, 3)->setTime(2, 30));

        Schema::create('events', function (Blueprint $table): void {
            $table->id();
            $table->uuid('public_id')->unique();
            $table->string('title');
            $table->text('description')->nullable();
            $table->string('category')->nullable();
            $table->string('organizer')->nullable();
            $table->string('location')->nullable();
            $table->string('poster_path')->nullable();
            $table->string('information_url')->nullable();
            $table->string('status');
            $table->dateTime('starts_at');
            $table->dateTime('ends_at');
            $table->timestamps();
        });
    }

    public function test_detail_renders_upcoming_ongoing_and_completed_states_with_exact_boundaries_and_contextual_back_links(): void
    {
        $upcoming = $this->createEvent('Workshop Mendatang V3', [
            'starts_at' => '2026-12-03 02:30:01',
            'ends_at' => '2026-12-03 05:00:00',
        ]);
        $startsBoundary = $this->createEvent('Seminar Tepat Mulai', [
            'starts_at' => '2026-12-03 02:30:00',
            'ends_at' => '2026-12-03 04:00:00',
        ]);
        $endsBoundary = $this->createEvent('Kuliah Tepat Batas Selesai', [
            'starts_at' => '2026-12-03 01:00:00',
            'ends_at' => '2026-12-03 02:30:00',
        ]);
        $past = $this->createEvent('Kuliah Tamu Arsip Lampau', [
            'starts_at' => '2026-12-02 02:00:00',
            'ends_at' => '2026-12-03 02:29:59',
        ]);

        // Upcoming
        $upHtml = $this->get(route('portal.events.show', $upcoming->public_id))->assertOk()->getContent();
        $this->assertIsString($upHtml);
        $this->assertStringContainsString('data-ag-detail-status="upcoming"', $upHtml);
        $this->assertStringContainsString('Akan datang</span>', $upHtml);
        $this->assertStringNotContainsString('event-status-live', $upHtml);
        $this->assertStringContainsString('href="'.route('portal.events.index').'"', $upHtml);
        $this->assertStringContainsString('Kembali ke agenda', $upHtml);
        $this->assertStringNotContainsString('Kembali ke arsip agenda', $upHtml);

        // Ongoing exact boundaries (starts_at === now & ends_at === now)
        foreach ([$startsBoundary, $endsBoundary] as $liveEvent) {
            $liveHtml = $this->get(route('portal.events.show', $liveEvent->public_id))->assertOk()->getContent();
            $this->assertIsString($liveHtml);
            $this->assertStringContainsString('data-ag-detail-status="live"', $liveHtml);
            $this->assertStringContainsString('event-status-live', $liveHtml);
            $this->assertStringContainsString('Sedang berlangsung</span>', $liveHtml);
            $this->assertStringContainsString('href="'.route('portal.events.index').'"', $liveHtml);
            $this->assertStringContainsString('Kembali ke agenda', $liveHtml);
        }

        // Completed / Past
        $pastHtml = $this->get(route('portal.events.show', $past->public_id))->assertOk()->getContent();
        $this->assertIsString($pastHtml);
        $this->assertStringContainsString('data-ag-detail-status="past"', $pastHtml);
        $this->assertStringContainsString('Telah selesai</span>', $pastHtml);
        $this->assertStringNotContainsString('event-status-live', $pastHtml);
        $this->assertStringContainsString('href="'.route('portal.events.index', ['periode' => 'lampau']).'"', $pastHtml);
        $this->assertStringContainsString('Kembali ke arsip agenda', $pastHtml);
        $this->assertStringContainsString('ARSIP TANPA POSTER', $pastHtml);
    }

    public function test_detail_renders_valid_poster_supports_subdirectory_and_rejects_unsafe_paths(): void
    {
        Storage::fake('local');
        Storage::disk('local')->put('event-posters/detail-valid.png', base64_decode(self::VALID_PNG_BASE64, true));
        Storage::disk('local')->put('event-posters/corrupt.png', 'bukan-payload-png-valid');
        Storage::disk('local')->put('event-posters/bad.svg', '<svg><script>alert(1)</script></svg>');
        Storage::disk('local')->put('event-posters/nested/deep.png', base64_decode(self::VALID_PNG_BASE64, true));
        Storage::disk('local')->put('rahasia.png', base64_decode(self::VALID_PNG_BASE64, true));

        $valid = $this->createEvent('Detail Poster Valid', [
            'poster_path' => 'event-posters/detail-valid.png',
            'information_url' => 'https://example.test/jangan-render',
        ]);
        $corrupt = $this->createEvent('Detail Poster Korup', ['poster_path' => 'event-posters/corrupt.png']);
        $svg = $this->createEvent('Detail Poster SVG', ['poster_path' => 'event-posters/bad.svg']);
        $backslash = $this->createEvent('Detail Poster Backslash', ['poster_path' => 'event-posters\\detail-valid.png']);
        $nested = $this->createEvent('Detail Poster Nested', ['poster_path' => 'event-posters/nested/deep.png']);
        $traversal = $this->createEvent('Detail Poster Traversal', ['poster_path' => 'event-posters/../rahasia.png']);
        $missingFile = $this->createEvent('Detail Poster Hilang', ['poster_path' => 'event-posters/hilang.png']);
        $noPoster = $this->createEvent('Detail Tanpa Poster', ['poster_path' => null]);

        $validHtml = $this->get(route('portal.events.show', $valid->public_id))->assertOk()->getContent();
        $this->assertIsString($validHtml);
        $this->assertStringContainsString('data-ag-poster-state="available"', $validHtml);
        $this->assertStringContainsString('src="'.route('api.v1.events.poster', $valid->public_id).'"', $validHtml);
        $this->assertStringContainsString('loading="eager"', $validHtml);
        $this->assertStringContainsString('data-ag-poster-img', $validHtml);
        $this->assertStringContainsString('data-ag-poster-fallback-slot', $validHtml);
        $this->assertStringContainsString('data-ag-poster-action', $validHtml);
        $this->assertStringContainsString('Lihat poster acara', $validHtml);
        $this->assertStringNotContainsString('event-posters/', $validHtml);
        $this->assertStringNotContainsString('jangan-render', $validHtml);
        $this->assertStringNotContainsString('onerror=', $validHtml);

        // Semua jalur tak aman / korup / hilang / ekstensi tak diizinkan tidak merender <img> poster maupun tautan poster
        foreach ([$corrupt, $svg, $backslash, $nested, $traversal, $missingFile, $noPoster] as $blocked) {
            $html = $this->get(route('portal.events.show', $blocked->public_id))->assertOk()->getContent();
            $this->assertIsString($html);
            $this->assertStringNotContainsString('data-ag-poster-img', $html);
            $this->assertStringNotContainsString('class="ag-poster-img"', $html);
            $this->assertStringNotContainsString(route('api.v1.events.poster', $blocked->public_id), $html);
            $this->assertStringNotContainsString('Lihat poster acara', $html);
            $this->assertStringNotContainsString('event-posters/', $html);
            $this->assertStringNotContainsString('rahasia.png', $html);
        }

        // Kompatibilitas deployment subdirektori (/backend/public)
        $originalAppUrl = config('app.url');
        try {
            config(['app.url' => 'http://unipath.test/backend/public']);
            URL::forceRootUrl('http://unipath.test/backend/public');

            $subdirHtml = $this->call(
                'GET',
                'http://unipath.test/backend/public/acara/'.$valid->public_id,
                [],
                [],
                [],
                [
                    'HTTP_HOST' => 'unipath.test',
                    'SCRIPT_FILENAME' => public_path('index.php'),
                    'SCRIPT_NAME' => '/backend/public/index.php',
                    'PHP_SELF' => '/backend/public/index.php',
                ]
            )->assertOk()->getContent();
            $this->assertIsString($subdirHtml);
            $expectedUrl = 'http://unipath.test/backend/public/api/v1/events/'.$valid->public_id.'/poster';
            $this->assertStringContainsString('src="'.$expectedUrl.'"', $subdirHtml);
            $this->assertStringContainsString('href="'.$expectedUrl.'"', $subdirHtml);
        } finally {
            config(['app.url' => $originalAppUrl]);
            URL::forceRootUrl(null);
        }
    }

    public function test_detail_handles_multiday_missing_optional_fields_empty_description_and_escapes_xss(): void
    {
        $minimal = $this->createEvent('Judul Panjang <script>alert(1)</script> '.str_repeat('Rekayasa ', 12), [
            'description' => null,
            'location' => null,
            'organizer' => null,
            'category' => '<b>Kompetisi</b>',
            'starts_at' => '2026-12-03 16:30:00', // 3 Des 2026, 23.30 WIB
            'ends_at' => '2026-12-04 01:00:00',   // 4 Des 2026, 08.00 WIB
        ]);

        $response = $this->get(route('portal.events.show', $minimal->public_id))->assertOk();
        $html = $response->getContent();
        $this->assertIsString($html);

        $response->assertSee('Deskripsi acara belum tersedia.');
        $response->assertSeeInOrder(['3 Des 2026, 23.30', '4 Des 2026, 08.00', 'WIB']);
        $this->assertStringContainsString('Kegiatan lintas hari · WIB', $html);
        $this->assertStringNotContainsString('<dt class="ag-facts-label">Lokasi</dt>', $html);
        $this->assertStringNotContainsString('<dt class="ag-facts-label">Penyelenggara</dt>', $html);
        $this->assertStringNotContainsString('<script>alert(1)</script>', $html);
        $this->assertStringNotContainsString('<b>Kompetisi</b>', $html);
        $this->assertStringContainsString('&lt;script&gt;alert(1)&lt;/script&gt;', $html);

        // Tidak ada kontrol tak didukung
        foreach (['RSVP', 'Tiket', 'Bagikan', 'Bookmark', '<input', '<select', '<form'] as $forbidden) {
            $this->assertStringNotContainsString($forbidden, $html);
        }

        // Multi-paragraf teks panjang & HTML berbahaya di deskripsi tetap ter-escape
        $longEvent = $this->createEvent('Detail Deskripsi Panjang', [
            'description' => "Paragraf pertama tentang <strong>rekayasa</strong>.\n\nParagraf kedua ".str_repeat('panjangtanpaspasi', 8),
        ]);
        $longHtml = $this->get(route('portal.events.show', $longEvent->public_id))->assertOk()->getContent();
        $this->assertIsString($longHtml);
        $this->assertStringContainsString('&lt;strong&gt;rekayasa&lt;/strong&gt;', $longHtml);
        $this->assertStringNotContainsString('<strong>rekayasa</strong>', $longHtml);
    }

    public function test_unavailable_states_preserve_indistinguishable_404_and_clean_503_recovery(): void
    {
        $draft = $this->createEvent('Judul Draft Privat Tidak Boleh Bocor', ['status' => 'draft']);

        $bodies = [];
        foreach ([$draft->public_id, Str::uuid()->toString(), 'bukan-uuid', (string) $draft->id] as $id) {
            $res = $this->get(route('portal.events.show', $id))->assertNotFound();
            $body = (string) $res->getContent();
            $this->assertStringContainsString('data-ag-error-state="404"', $body);
            $this->assertStringContainsString('Acara tidak ditemukan', $body);
            $this->assertStringContainsString('Kembali ke agenda', $body);
            $this->assertStringNotContainsString($draft->title, $body);
            $bodies[] = $body;
        }
        // Semua 404 (draft, UUID hilang, non-UUID, numeric ID) menghasilkan HTML 100% identik
        $this->assertCount(1, array_unique($bodies));

        // Uji 503 saat database tidak tersedia
        Schema::drop('events');
        $res503 = $this->get(route('portal.events.show', Str::uuid()->toString()))->assertServiceUnavailable();
        $body503 = (string) $res503->getContent();
        $this->assertStringContainsString('data-ag-error-state="503"', $body503);
        $this->assertStringContainsString('Acara belum bisa dimuat', $body503);
        $this->assertStringContainsString('Silakan coba lagi nanti.', $body503);
        $this->assertStringContainsString('Kembali ke agenda', $body503);
        $this->assertStringNotContainsString('SQLSTATE', $body503);
    }

    public function test_public_poster_endpoint_enforces_publication_and_traversal_guards(): void
    {
        Storage::fake('local');
        Storage::disk('local')->put('event-posters/publik.png', base64_decode(self::VALID_PNG_BASE64, true));
        Storage::disk('local')->put('private-outside.png', base64_decode(self::VALID_PNG_BASE64, true));

        $published = $this->createEvent('Publik Poster', ['poster_path' => 'event-posters/publik.png']);
        $draft = $this->createEvent('Draft Poster', ['status' => 'draft', 'poster_path' => 'event-posters/publik.png']);
        $traversal = $this->createEvent('Traversal Poster', ['poster_path' => 'event-posters/../private-outside.png']);
        $outside = $this->createEvent('Outside Poster', ['poster_path' => 'private-outside.png']);

        $this->get(route('api.v1.events.poster', $published->public_id))
            ->assertOk()
            ->assertHeader('X-Content-Type-Options', 'nosniff');

        $this->get(route('api.v1.events.poster', $draft->public_id))->assertNotFound();
        $this->get(route('api.v1.events.poster', $traversal->public_id))->assertNotFound();
        $this->get(route('api.v1.events.poster', $outside->public_id))->assertNotFound();
        $this->get('/api/v1/events/not-a-uuid/poster')->assertNotFound();
    }

    private function createEvent(string $title, array $attributes = []): Event
    {
        return Event::create($attributes + [
            'title' => $title,
            'description' => 'Deskripsi sintetis pengujian detail acara V3.',
            'status' => 'published',
            'category' => 'Workshop Teknis',
            'organizer' => 'Departemen Teknik Elektro FT UNP',
            'location' => 'Auditorium Prof. Kamaluddin, FT UNP',
            'starts_at' => '2026-12-03 04:00:00',
            'ends_at' => '2026-12-03 06:00:00',
        ]);
    }
}
