<?php

namespace Tests\Feature\Web;

use App\Models\Event;
use Carbon\CarbonImmutable;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\View;
use Illuminate\Support\Str;
use Tests\TestCase;

class PortalAgendaFoundationTest extends TestCase
{
    public function test_scoped_agenda_css_is_imported_and_defines_verified_tokens_without_global_leakage(): void
    {
        $portalCss = file_get_contents(resource_path('css/portal.css'));
        $agendaCss = file_get_contents(resource_path('css/portal-agenda.css'));

        $this->assertIsString($portalCss);
        $this->assertIsString($agendaCss);

        $this->assertStringContainsString("@import './portal-locations.css';", $portalCss);
        $this->assertStringContainsString("@import './portal-agenda.css';", $portalCss);
        $this->assertStringContainsString("font-family: 'Plus Jakarta Sans'", $portalCss);

        foreach ([
            '.agenda-edition {',
            '--ag-canvas: light-dark(#f8f7f4, #15121f);',
            '--ag-ink: light-dark(#241b40, #f3f0fa);',
            '--ag-brand-fill: light-dark(#4338ca, #5f55e0);',
            '--ag-amber-text: light-dark(#9a5b06, #f5c26b);',
            '--ag-live-text: light-dark(#047857, #5ee0b0);',
            '--ag-rose-text: light-dark(#be123c, #fb7185);',
            '--ag-focus-ring: light-dark(#4338ca, #a8b2ff);',
            '--ag-touch-min: 2.75rem;',
            'object-fit: contain;',
            '@media (prefers-reduced-motion: reduce)',
        ] as $expectedSnippet) {
            $this->assertStringContainsString($expectedSnippet, $agendaCss);
        }

        $cssWithoutComments = preg_replace('/\/\*.*?\*\//s', '', $agendaCss) ?? '';

        // Pastikan tidak ada kebocoran selektor global atau override modul lokasi
        $this->assertDoesNotMatchRegularExpression('/^\s*:root\s*[\[{]/m', $cssWithoutComments);
        $this->assertDoesNotMatchRegularExpression('/^\s*(html|body|main|header|footer)\b/m', $cssWithoutComments);
        $this->assertDoesNotMatchRegularExpression('/^\s*\.(event-status|event-detail-grid|events-page)\b/m', $cssWithoutComments);
        $this->assertStringNotContainsString('.location-edition', $cssWithoutComments);
        $this->assertStringNotContainsString('font-family:', $cssWithoutComments);

        // Setiap selektor rule harus berakar pada .agenda-edition
        preg_match_all('/^\s*([^\s@{};][^{};]*)\{/m', $cssWithoutComments, $selectorMatches);
        $this->assertNotEmpty($selectorMatches[1]);
        foreach ($selectorMatches[1] as $selectorGroup) {
            // Hapus bagian dalam fungsi :is(...) dan :not(...) agar koma di dalamnya tidak memecah selektor
            $normalized = preg_replace('/:(is|not)\([^)]*\)/', ':$1()', $selectorGroup) ?? $selectorGroup;
            foreach (explode(',', $normalized) as $singleSelector) {
                $trimmed = trim($singleSelector);
                if ($trimmed === '') {
                    continue;
                }
                $this->assertStringStartsWith('.agenda-edition', $trimmed);
            }
        }

        // Pastikan tidak ada aset poster fiktif produksi yang dikirim ke repo
        foreach ([
            public_path('images/agenda'),
            public_path('images/events'),
            resource_path('images/agenda'),
            resource_path('images/events'),
        ] as $forbiddenAssetDir) {
            $this->assertDirectoryDoesNotExist($forbiddenAssetDir);
        }
    }

    public function test_temporal_status_partial_preserves_exact_equality_boundaries_and_labels(): void
    {
        $now = CarbonImmutable::parse('2026-12-03 02:30:00', 'UTC');

        $pastEvent = (object) [
            'starts_at' => CarbonImmutable::parse('2026-12-03 01:00:00', 'UTC'),
            'ends_at' => CarbonImmutable::parse('2026-12-03 02:29:59', 'UTC'),
        ];
        $pastHtml = View::make('portal.events.partials.temporal-status', ['event' => $pastEvent, 'now' => $now])->render();
        $this->assertStringContainsString('data-ag-status="past"', $pastHtml);
        $this->assertStringContainsString('Telah selesai</span>', $pastHtml);
        $this->assertStringNotContainsString('event-status-live', $pastHtml);
        $this->assertStringNotContainsString('ag-status-dot', $pastHtml);

        // Batas kesamaan ends_at === now tetap Sedang berlangsung (selaras where('ends_at', '>=', $now))
        $endsAtBoundary = (object) [
            'starts_at' => CarbonImmutable::parse('2026-12-03 01:00:00', 'UTC'),
            'ends_at' => $now,
        ];
        $endsBoundaryHtml = View::make('portal.events.partials.temporal-status', ['event' => $endsAtBoundary, 'now' => $now])->render();
        $this->assertStringContainsString('data-ag-status="live"', $endsBoundaryHtml);
        $this->assertStringContainsString('event-status-live', $endsBoundaryHtml);
        $this->assertStringContainsString('Sedang berlangsung</span>', $endsBoundaryHtml);
        $this->assertStringContainsString('ag-status-dot', $endsBoundaryHtml);

        // Batas kesamaan starts_at === now juga Sedang berlangsung (selaras starts_at->lte($now))
        $startsAtBoundary = (object) [
            'starts_at' => $now,
            'ends_at' => CarbonImmutable::parse('2026-12-03 04:00:00', 'UTC'),
        ];
        $startsBoundaryHtml = View::make('portal.events.partials.temporal-status', ['event' => $startsAtBoundary, 'now' => $now])->render();
        $this->assertStringContainsString('data-ag-status="live"', $startsBoundaryHtml);
        $this->assertStringContainsString('event-status-live', $startsBoundaryHtml);

        // Akan datang wajib mempertahankan penanda 'Akan datang</span>' yang diuji PortalEventsTest
        $upcomingEvent = (object) [
            'starts_at' => CarbonImmutable::parse('2026-12-03 02:30:01', 'UTC'),
            'ends_at' => CarbonImmutable::parse('2026-12-03 04:00:00', 'UTC'),
        ];
        $upcomingHtml = View::make('portal.events.partials.temporal-status', ['event' => $upcomingEvent, 'now' => $now])->render();
        $this->assertStringContainsString('data-ag-status="upcoming"', $upcomingHtml);
        $this->assertStringContainsString('Akan datang</span>', $upcomingHtml);
        $this->assertStringNotContainsString('event-status-live', $upcomingHtml);

        // Input status asing tidak boleh memfabrikasi label baru
        $fallbackHtml = View::make('portal.events.partials.temporal-status', ['status' => 'featured'])->render();
        $this->assertStringContainsString('data-ag-status="upcoming"', $fallbackHtml);
        $this->assertStringNotContainsString('featured', strtolower($fallbackHtml));
    }

    public function test_date_anchor_partial_formats_wib_dates_handles_multiday_and_escapes_inputs(): void
    {
        $start = CarbonImmutable::parse('2026-12-03 16:30:00', 'UTC'); // 3 Des 2026, 23.30 WIB
        $end = CarbonImmutable::parse('2026-12-03 17:30:00', 'UTC');   // 4 Des 2026, 00.30 WIB

        $html = View::make('portal.events.partials.date-anchor', [
            'startsAt' => $start,
            'endsAt' => $end,
            'tone' => 'live',
            'variant' => 'masthead',
        ])->render();

        $this->assertStringContainsString('data-ag-date-anchor="live"', $html);
        $this->assertStringContainsString('datetime="2026-12-03"', $html);
        $this->assertStringContainsString('>03</time>', $html);
        $this->assertStringContainsString('23.30', $html);
        $this->assertStringContainsString('00.30', $html);
        $this->assertStringContainsString('Kegiatan lintas hari · WIB', $html);

        $escaped = View::make('portal.events.partials.date-anchor', [
            'startsAt' => null,
            'note' => '<script>alert(1)</script>',
            'timeSummary' => '<b>10.00 WIB</b>',
            'tone' => 'invalid-tone',
        ])->render();

        $this->assertStringContainsString('data-ag-date-anchor="upcoming"', $escaped);
        $this->assertStringNotContainsString('<script>', $escaped);
        $this->assertStringNotContainsString('<b>10.00 WIB</b>', $escaped);
        $this->assertStringContainsString('&lt;script&gt;alert(1)&lt;/script&gt;', $escaped);
    }

    public function test_poster_stage_allows_only_approved_public_urls_and_falls_back_safely(): void
    {
        $uuid = Str::uuid()->toString();
        $approvedUrl = route('api.v1.events.poster', $uuid);
        $date = CarbonImmutable::parse('2026-12-03 02:00:00', 'UTC');

        // 1. URL poster publik yang disetujui + aksi detail diaktifkan
        $validHtml = View::make('portal.events.partials.poster-stage', [
            'posterUrl' => $approvedUrl,
            'alt' => 'Poster <script>uji</script>',
            'date' => $date,
            'variant' => 'detail',
            'showActionLink' => true,
        ])->render();

        $this->assertStringContainsString('data-ag-poster-state="available"', $validHtml);
        $this->assertStringContainsString('src="'.$approvedUrl.'"', $validHtml);
        $this->assertStringContainsString('loading="lazy"', $validHtml);
        $this->assertStringContainsString('decoding="async"', $validHtml);
        $this->assertStringContainsString('data-ag-poster-img', $validHtml);
        $this->assertStringContainsString('Lihat poster acara', $validHtml);
        $this->assertStringNotContainsString('<script>', $validHtml);
        $this->assertStringNotContainsString('onerror=', $validHtml);

        // 2. Tolak mentah-mentah raw poster_path, traversal, javascript:, data:, dan host eksternal
        $unsafeUrls = [
            'event-posters/uji.png',
            '../event-posters/uji.png',
            'javascript:alert(1)',
            'data:image/png;base64,iVBORw0KGgo=',
            'https://evil.example/api/v1/events/'.$uuid.'/poster',
            '//evil.example/api/v1/events/'.$uuid.'/poster',
        ];

        foreach ($unsafeUrls as $unsafeUrl) {
            $rejectedHtml = View::make('portal.events.partials.poster-stage', [
                'posterUrl' => $unsafeUrl,
                'date' => $date,
                'variant' => 'detail',
                'showActionLink' => true,
            ])->render();

            $this->assertStringContainsString('data-ag-poster-state="unavailable"', $rejectedHtml);
            $this->assertStringContainsString('data-ag-poster-fallback="unavailable"', $rejectedHtml);
            $this->assertStringContainsString('POSTER TIDAK TERSEDIA', $rejectedHtml);
            $this->assertStringNotContainsString('<img', $rejectedHtml);
            $this->assertStringNotContainsString('Lihat poster acara', $rejectedHtml);
            $this->assertStringNotContainsString('event-posters/', $rejectedHtml);
            $this->assertStringNotContainsString('evil.example', $rejectedHtml);
        }

        // 3. Tanpa poster untuk acara lampau memakai fallback arsip tanggal murni HTML/CSS
        $pastMissingHtml = View::make('portal.events.partials.poster-stage', [
            'posterUrl' => null,
            'date' => $date,
            'variant' => 'detail',
            'tone' => 'past',
            'showActionLink' => true,
        ])->render();

        $this->assertStringContainsString('data-ag-poster-state="past"', $pastMissingHtml);
        $this->assertStringContainsString('ARSIP TANPA POSTER', $pastMissingHtml);
        $this->assertStringContainsString('03', $pastMissingHtml);
        $this->assertStringNotContainsString('<img', $pastMissingHtml);
        $this->assertStringNotContainsString('<svg', $pastMissingHtml);
        $this->assertStringNotContainsString('Lihat poster acara', $pastMissingHtml);

        // 4. Varian thumb tanpa poster menampilkan penanda tanggal ringkas
        $thumbHtml = View::make('portal.events.partials.poster-stage', [
            'posterUrl' => null,
            'date' => $date,
            'variant' => 'thumb',
        ])->render();

        $this->assertStringContainsString('ag-poster-stage--thumb', $thumbHtml);
        $this->assertStringContainsString('ag-poster-fallback--thumb', $thumbHtml);
        $this->assertStringContainsString('03', $thumbHtml);
    }

    public function test_event_facts_partial_omits_missing_optional_fields_escapes_content_and_excludes_unsupported_data(): void
    {
        $now = CarbonImmutable::parse('2026-12-03 02:30:00', 'UTC');
        $minimalEvent = (object) [
            'starts_at' => CarbonImmutable::parse('2026-12-03 06:30:00', 'UTC'),
            'ends_at' => CarbonImmutable::parse('2026-12-03 09:30:00', 'UTC'),
            'location' => null,
            'organizer' => '',
            'category' => '<b>Workshop</b>',
            'information_url' => 'https://example.test/eksternal',
            'poster_path' => 'event-posters/rahasia.png',
        ];

        $minimalHtml = View::make('portal.events.partials.event-facts', [
            'event' => $minimalEvent,
            'now' => $now,
        ])->render();

        $this->assertStringContainsString('<dl class="ag-facts-list">', $minimalHtml);
        $this->assertStringContainsString('Waktu', $minimalHtml);
        $this->assertStringContainsString('13.30', $minimalHtml);
        $this->assertStringContainsString('WIB', $minimalHtml);
        $this->assertStringContainsString('&lt;b&gt;Workshop&lt;/b&gt;', $minimalHtml);
        $this->assertStringContainsString('Akan datang</span>', $minimalHtml);

        // Field opsional kosong tidak dirender; atribut tak didukung/privat tidak bocor
        $this->assertStringNotContainsString('<dt class="ag-facts-label">Lokasi</dt>', $minimalHtml);
        $this->assertStringNotContainsString('<dt class="ag-facts-label">Penyelenggara</dt>', $minimalHtml);
        $this->assertStringNotContainsString('<b>Workshop</b>', $minimalHtml);
        $this->assertStringNotContainsString('example.test', $minimalHtml);
        $this->assertStringNotContainsString('event-posters/', $minimalHtml);
        $this->assertStringNotContainsString('<button', $minimalHtml);
        $this->assertStringNotContainsString('<form', $minimalHtml);
        $this->assertStringNotContainsString('RSVP', $minimalHtml);

        $fullEvent = (object) [
            'starts_at' => CarbonImmutable::parse('2026-12-03 02:00:00', 'UTC'),
            'ends_at' => CarbonImmutable::parse('2026-12-03 05:00:00', 'UTC'),
            'location' => 'Auditorium <script>x</script> FT UNP',
            'organizer' => 'Departemen Teknik Elektro',
            'category' => 'Seminar Nasional',
        ];

        $fullHtml = View::make('portal.events.partials.event-facts', [
            'event' => $fullEvent,
            'now' => $now,
        ])->render();

        $this->assertStringContainsString('<dt class="ag-facts-label">Lokasi</dt>', $fullHtml);
        $this->assertStringContainsString('<dt class="ag-facts-label">Penyelenggara</dt>', $fullHtml);
        $this->assertStringContainsString('Departemen Teknik Elektro', $fullHtml);
        $this->assertStringContainsString('Sedang berlangsung</span>', $fullHtml);
        $this->assertStringNotContainsString('<script>', $fullHtml);
    }

    public function test_icon_partial_renders_decorative_currentcolor_svg_and_ignores_unknown_icons(): void
    {
        foreach (['arrow-left', 'arrow-right', 'arrow-up-right', 'calendar', 'clock', 'map-pin'] as $icon) {
            $html = View::make('portal.events.partials.icon', ['name' => $icon, 'size' => 18])->render();
            $this->assertStringContainsString('stroke="currentColor"', $html);
            $this->assertStringContainsString('aria-hidden="true"', $html);
            $this->assertStringContainsString('focusable="false"', $html);
            $this->assertStringContainsString('width="18"', $html);
        }

        $unknown = View::make('portal.events.partials.icon', ['name' => '../hack'])->render();
        $this->assertSame('', trim($unknown));
    }

    public function test_existing_agenda_routes_remain_operational_without_premature_layout_replacement(): void
    {
        $this->withoutVite();
        $this->travelTo(now('UTC')->setDate(2026, 12, 3)->setTime(2, 30));

        Schema::create('events', function (Blueprint $table): void {
            $table->id();
            $table->uuid('public_id')->unique();
            $table->string('title');
            $table->text('description')->nullable();
            $table->string('category');
            $table->string('organizer')->nullable();
            $table->string('location')->nullable();
            $table->string('poster_path')->nullable();
            $table->string('status');
            $table->dateTime('starts_at');
            $table->dateTime('ends_at');
            $table->timestamps();
        });

        $event = Event::create([
            'title' => 'Seminar Fondasi Agenda',
            'status' => 'published',
            'category' => 'Seminar',
            'starts_at' => '2026-12-03 03:00:00',
            'ends_at' => '2026-12-03 05:00:00',
        ]);

        $this->get(route('portal.events.index'))
            ->assertOk()
            ->assertSee('agenda-edition')
            ->assertSee($event->title);

        $this->get(route('portal.events.show', $event->public_id))
            ->assertOk()
            ->assertSee('agenda-edition')
            ->assertSee($event->title)
            ->assertDontSee('Lihat poster acara');
    }
}
