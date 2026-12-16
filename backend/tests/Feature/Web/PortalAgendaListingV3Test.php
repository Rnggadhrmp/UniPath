<?php

namespace Tests\Feature\Web;

use App\Models\Event;
use Carbon\CarbonImmutable;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\Facades\View;
use Illuminate\Support\Str;
use Tests\TestCase;

class PortalAgendaListingV3Test extends TestCase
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

    public function test_upcoming_listing_renders_lead_once_groups_remaining_in_wib_and_validates_anchors(): void
    {
        Storage::fake('local');
        Storage::disk('local')->put('event-posters/lead.png', base64_decode(self::VALID_PNG_BASE64, true));
        Storage::disk('local')->put('event-posters/row.png', base64_decode(self::VALID_PNG_BASE64, true));

        $lead = $this->createEvent('Simposium Energi Terbarukan Utama', [
            'starts_at' => '2026-12-03 02:00:00', // 3 Des 09.00 WIB (Sedang berlangsung)
            'ends_at' => '2026-12-03 05:00:00',
            'poster_path' => 'event-posters/lead.png',
            'information_url' => 'https://example.test/jangan-tampil',
        ]);
        $sameDay = $this->createEvent('Workshop PLC Sore Hari', [
            'starts_at' => '2026-12-03 06:30:00', // 3 Des 13.30 WIB
            'ends_at' => '2026-12-03 09:30:00',
            'poster_path' => 'event-posters/row.png',
        ]);
        $crossMidnight = $this->createEvent('Hackathon Lintas Tengah Malam', [
            'starts_at' => '2026-12-03 16:30:00', // 3 Des 23.30 WIB -> 4 Des 00.30 WIB
            'ends_at' => '2026-12-03 17:30:00',
            'location' => null,
            'organizer' => null,
        ]);
        $nextDay = $this->createEvent('Kuliah Umum Struktur Tahan Gempa', [
            'starts_at' => '2026-12-04 02:30:00', // 4 Des 09.30 WIB
            'ends_at' => '2026-12-04 04:30:00',
        ]);
        $this->createEvent('Acara Draft Rahasia', ['status' => 'draft']);

        $response = $this->get(route('portal.events.index'))->assertOk();
        $html = $response->getContent();
        $this->assertIsString($html);

        // Lead event hanya tampil tepat sekali sebagai tautan judul dan tidak pernah muncul di aliran kronologis bawah
        $this->assertSame(1, substr_count($html, '>'.$lead->title.'</a>'));
        $this->assertStringContainsString('data-ag-lead-event', $html);
        $streamPos = strpos($html, 'class="ag-stream-column"');
        $this->assertNotFalse($streamPos);
        $this->assertStringNotContainsString($lead->title, substr($html, $streamPos));

        // Urutan kronologis starts_at ASC terjaga penuh
        $response->assertSeeInOrder([
            'Sedang berlangsung',
            $lead->title,
            'Akan datang</span>',
            $sameDay->title,
            $crossMidnight->title,
            $nextDay->title,
        ], false);

        // Lead poster eager-loaded; row poster lazy-loaded; tanpa path mentah & tanpa information_url
        $this->assertStringContainsString('src="'.route('api.v1.events.poster', $lead->public_id).'"', $html);
        $this->assertStringContainsString('loading="eager"', $html);
        $this->assertStringContainsString('src="'.route('api.v1.events.poster', $sameDay->public_id).'"', $html);
        $this->assertStringContainsString('loading="lazy"', $html);
        $this->assertStringNotContainsString('event-posters/', $html);
        $this->assertStringNotContainsString('jangan-tampil', $html);
        $this->assertStringNotContainsString('Acara Draft Rahasia', $html);
        $this->assertStringNotContainsString('onerror=', $html);

        // Semua jangkar tanggal menunjuk ke section ID aktual di halaman saat ini
        preg_match_all('/class="ag-anchor-link" href="#([^"]+)"/', $html, $anchorMatches);
        $this->assertSame(['tgl-2026-12-03', 'tgl-2026-12-04'], $anchorMatches[1]);
        foreach ($anchorMatches[1] as $groupId) {
            $this->assertStringContainsString('id="'.$groupId.'"', $html);
        }

        // Tidak ada label promosi palsu atau kontrol tak didukung
        foreach (['Featured', 'Trending', 'Rekomendasi', 'Terpopuler', 'RSVP', 'Tiket', '<input', '<select'] as $forbidden) {
            $this->assertStringNotContainsString($forbidden, $html);
        }
    }

    public function test_past_archive_preserves_ends_at_desc_and_groups_by_wib_end_date(): void
    {
        // Acara lintas hari mulai 29 Nov tetapi selesai 2 Des (lebih baru selesai)
        $newestEnded = $this->createEvent('Kemah Kode Selesai Terbaru', [
            'starts_at' => '2026-11-29 12:00:00',
            'ends_at' => '2026-12-02 10:00:00', // 2 Des 17.00 WIB
        ]);
        $secondEnded = $this->createEvent('Kuliah Tamu Selesai Kedua', [
            'starts_at' => '2026-12-02 02:00:00',
            'ends_at' => '2026-12-02 04:30:00', // 2 Des 11.30 WIB
        ]);
        $olderEnded = $this->createEvent('Lokakarya Selesai Lama', [
            'starts_at' => '2026-11-30 06:00:00',
            'ends_at' => '2026-11-30 08:30:00', // 30 Nov 15.30 WIB
        ]);

        $response = $this->get(route('portal.events.index', ['periode' => 'lampau']))->assertOk();
        $html = $response->getContent();
        $this->assertIsString($html);

        $this->assertStringContainsString('data-ag-period="past"', $html);
        $this->assertStringContainsString('Arsip agenda kampus', $html);
        $this->assertSame(1, substr_count($html, $newestEnded->title));

        $response->assertSeeInOrder([
            $newestEnded->title,
            'Selesai ',
            $secondEnded->title,
            $olderEnded->title,
        ]);

        preg_match_all('/class="ag-anchor-link" href="#([^"]+)"/', $html, $anchorMatches);
        $this->assertSame(['selesai-2026-12-02', 'selesai-2026-11-30'], $anchorMatches[1]);
    }

    public function test_zero_one_partial_full_and_out_of_range_collections_behave_accurately(): void
    {
        // 0 acara: omit lead & timeline
        $emptyHtml = $this->get(route('portal.events.index'))->assertOk()->getContent();
        $this->assertIsString($emptyHtml);
        $this->assertStringNotContainsString('data-ag-lead-event', $emptyHtml);
        $this->assertStringNotContainsString('ag-timeline-workspace', $emptyHtml);
        $this->assertStringContainsString('Belum ada acara mendatang atau berlangsung yang dipublikasikan.', $emptyHtml);

        // 1 acara: tampilkan lead, omit timeline & date index
        $only = $this->createEvent('Satu-satunya Acara Hari Ini', [
            'starts_at' => '2026-12-03 04:00:00',
            'ends_at' => '2026-12-03 06:00:00',
        ]);
        $singleHtml = $this->get(route('portal.events.index'))->assertOk()->getContent();
        $this->assertIsString($singleHtml);
        $this->assertStringContainsString('data-ag-lead-event', $singleHtml);
        $this->assertSame(1, substr_count($singleHtml, $only->title));
        $this->assertStringNotContainsString('ag-timeline-workspace', $singleHtml);
        $this->assertStringNotContainsString('ag-date-index', $singleHtml);

        // Tambah 8 acara lagi (total 9) -> halaman 1 berisi 8 (1 lead + 7 stream), halaman 2 berisi 1 (partial)
        foreach (range(2, 9) as $n) {
            $this->createEvent('Agenda Terjadwal Ke-'.$n, [
                'starts_at' => sprintf('2026-12-%02d 03:00:00', 3 + $n),
                'ends_at' => sprintf('2026-12-%02d 05:00:00', 3 + $n),
            ]);
        }

        $page1 = $this->get(route('portal.events.index', ['asing' => 'buang']))->assertOk();
        $page1Html = $page1->getContent();
        $this->assertIsString($page1Html);
        $this->assertSame(1, substr_count($page1Html, 'data-ag-lead-event'));
        $this->assertSame(7, substr_count($page1Html, 'class="event-row ag-event-row"'));
        $this->assertStringNotContainsString('buang', $page1Html);
        $this->assertStringContainsString('Berikutnya', $page1Html);

        $page2 = $this->get(route('portal.events.index', ['page' => 2]))->assertOk();
        $page2Html = $page2->getContent();
        $this->assertIsString($page2Html);
        $this->assertStringContainsString('Agenda Terjadwal Ke-9', $page2Html);
        $this->assertStringNotContainsString('ag-timeline-workspace', $page2Html);
        $this->assertStringContainsString('Sebelumnya', $page2Html);

        // Out-of-range page (page=99) tetap HTTP 200 dengan pesan & tautan pemulihan
        $outOfRange = $this->get(route('portal.events.index', ['page' => 99]))->assertOk();
        $outOfRange->assertSee('Tidak ada acara di halaman ini.');
        $outOfRange->assertSee('Kembali ke halaman pertama');
    }

    public function test_secure_poster_availability_rejects_corrupt_traversal_unsafe_extensions_and_protects_endpoint(): void
    {
        Storage::fake('local');
        Storage::disk('local')->put('event-posters/valid.png', base64_decode(self::VALID_PNG_BASE64, true));
        Storage::disk('local')->put('event-posters/corrupt.png', 'bukan-berkas-gambar-asli');
        Storage::disk('local')->put('event-posters/script.svg', '<svg><script>alert(1)</script></svg>');
        Storage::disk('local')->put('event-posters/nested/deep.png', base64_decode(self::VALID_PNG_BASE64, true));
        Storage::disk('local')->put('rahasia.png', base64_decode(self::VALID_PNG_BASE64, true));

        $valid = $this->createEvent('Acara Poster Valid', [
            'starts_at' => '2026-12-03 03:00:00',
            'ends_at' => '2026-12-03 05:00:00',
            'poster_path' => 'event-posters/valid.png',
        ]);
        $corrupt = $this->createEvent('Acara Poster Korup', [
            'starts_at' => '2026-12-03 04:00:00',
            'ends_at' => '2026-12-03 06:00:00',
            'poster_path' => 'event-posters/corrupt.png',
        ]);
        $svg = $this->createEvent('Acara Poster SVG Ditolak', [
            'starts_at' => '2026-12-03 05:00:00',
            'ends_at' => '2026-12-03 07:00:00',
            'poster_path' => 'event-posters/script.svg',
        ]);
        $traversal = $this->createEvent('Acara Path Traversal', [
            'starts_at' => '2026-12-03 06:00:00',
            'ends_at' => '2026-12-03 08:00:00',
            'poster_path' => 'event-posters/../rahasia.png',
        ]);
        $nested = $this->createEvent('Acara Nested Subdir', [
            'starts_at' => '2026-12-03 07:00:00',
            'ends_at' => '2026-12-03 09:00:00',
            'poster_path' => 'event-posters/nested/deep.png',
        ]);
        $missing = $this->createEvent('Acara Berkas Hilang', [
            'starts_at' => '2026-12-03 08:00:00',
            'ends_at' => '2026-12-03 10:00:00',
            'poster_path' => 'event-posters/tidak-ada.png',
        ]);
        $draft = $this->createEvent('Acara Draft Privat', [
            'status' => 'draft',
            'poster_path' => 'event-posters/valid.png',
        ]);

        $html = $this->get(route('portal.events.index'))->assertOk()->getContent();
        $this->assertIsString($html);

        // Hanya poster PNG valid pada acara terbit yang dirender sebagai <img>
        $this->assertStringContainsString('src="'.route('api.v1.events.poster', $valid->public_id).'"', $html);
        foreach ([$corrupt, $svg, $traversal, $nested, $missing, $draft] as $blocked) {
            $this->assertStringNotContainsString(route('api.v1.events.poster', $blocked->public_id), $html);
        }
        $this->assertStringNotContainsString('event-posters/', $html);
        $this->assertStringNotContainsString('rahasia.png', $html);

        // Verifikasi endpoint publik api.v1.events.poster melayani publik & menolak draft (404)
        $this->get(route('api.v1.events.poster', $valid->public_id))
            ->assertOk()
            ->assertHeader('X-Content-Type-Options', 'nosniff');
        $this->get(route('api.v1.events.poster', $draft->public_id))->assertNotFound();
    }

    public function test_poster_stage_supports_subdirectory_deployment_while_rejecting_unapproved_prefixes(): void
    {
        $uuid = Str::uuid()->toString();
        $date = CarbonImmutable::parse('2026-12-03 02:00:00', 'UTC');
        $originalAppUrl = config('app.url');

        try {
            config(['app.url' => 'http://unipath.test/backend/public']);
            URL::forceRootUrl('http://unipath.test/backend/public');

            $subdirUrl = route('api.v1.events.poster', $uuid);
            $this->assertSame('http://unipath.test/backend/public/api/v1/events/'.$uuid.'/poster', $subdirUrl);

            $validSubdirHtml = View::make('portal.events.partials.poster-stage', [
                'posterUrl' => $subdirUrl,
                'date' => $date,
                'variant' => 'lead',
                'eager' => true,
            ])->render();

            $this->assertStringContainsString('data-ag-poster-state="available"', $validSubdirHtml);
            $this->assertStringContainsString('src="'.$subdirUrl.'"', $validSubdirHtml);
            $this->assertStringContainsString('loading="eager"', $validSubdirHtml);

            // Prefix asing, query string, host eksternal, dan raw path tetap ditolak ketat
            foreach ([
                'http://unipath.test/asing/api/v1/events/'.$uuid.'/poster',
                $subdirUrl.'?download=1',
                'http://evil.test/backend/public/api/v1/events/'.$uuid.'/poster',
                'event-posters/uji.png',
                '../api/v1/events/'.$uuid.'/poster',
            ] as $badUrl) {
                $badHtml = View::make('portal.events.partials.poster-stage', [
                    'posterUrl' => $badUrl,
                    'date' => $date,
                    'variant' => 'lead',
                ])->render();

                $this->assertStringContainsString('data-ag-poster-state="unavailable"', $badHtml);
                $this->assertStringNotContainsString('<img', $badHtml);
            }
        } finally {
            config(['app.url' => $originalAppUrl]);
            URL::forceRootUrl(null);
        }
    }

    public function test_listing_escapes_xss_omits_missing_optional_fields_and_preserves_503(): void
    {
        $this->createEvent('<script>alert("lead")</script>', [
            'starts_at' => '2026-12-03 03:00:00',
            'ends_at' => '2026-12-03 04:00:00',
            'category' => '<b>CatLead</b>',
            'location' => null,
            'organizer' => null,
        ]);
        $this->createEvent('<img src=x onerror=alert(2)>', [
            'starts_at' => '2026-12-03 05:00:00',
            'ends_at' => '2026-12-03 06:00:00',
            'location' => '<i>Ruang Uji</i>',
            'organizer' => '<u>Panitia Uji</u>',
        ]);

        $html = $this->get(route('portal.events.index'))->assertOk()->getContent();
        $this->assertIsString($html);
        $this->assertStringNotContainsString('<script>alert("lead")</script>', $html);
        $this->assertStringNotContainsString('<img src=x onerror=alert(2)>', $html);
        $this->assertStringNotContainsString('<b>CatLead</b>', $html);
        $this->assertStringNotContainsString('<i>Ruang Uji</i>', $html);
        $this->assertStringNotContainsString('<u>Panitia Uji</u>', $html);
        $this->assertStringContainsString('&lt;script&gt;alert(&quot;lead&quot;)&lt;/script&gt;', $html);

        Schema::drop('events');
        $this->get(route('portal.events.index'))
            ->assertServiceUnavailable()
            ->assertSee('Agenda belum bisa dimuat. Silakan coba lagi nanti.')
            ->assertDontSee('SQLSTATE');
    }

    private function createEvent(string $title, array $attributes = []): Event
    {
        return Event::create($attributes + [
            'title' => $title,
            'status' => 'published',
            'category' => 'Kategori uji',
            'organizer' => 'Departemen FT UNP',
            'location' => 'Gedung FT UNP',
            'starts_at' => '2026-12-03 02:00:00',
            'ends_at' => '2026-12-03 03:00:00',
        ]);
    }
}
