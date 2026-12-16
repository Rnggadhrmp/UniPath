<?php

namespace Tests\Feature\Api;

use App\Models\Event;
use App\Support\PublicEventPoster;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Tests\TestCase;

class PublicEventPosterSecurityTest extends TestCase
{
    private const VALID_PNG_BASE64 = 'iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mP8/x8AAwMCAO+a8b8AAAAASUVORK5CYII=';

    private const VALID_JPEG_BASE64 = '/9j/4AAQSkZJRgABAQEASABIAAD/2wBDAP//////////////////////////////////////////////////////////////////////////////////////wgALCAABAAEBAREA/8QAFBABAAAAAAAAAAAAAAAAAAAAAP/aAAgBAQABPxA=';

    private const VALID_WEBP_BASE64 = 'UklGRh4AAABXRUJQVlA4TBEAAAAvAAAAAAfQ//73v/+BiOh/AAA=';

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();
        $this->travelTo(now('UTC')->setDate(2026, 12, 10)->setTime(2, 0));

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
    }

    public function test_published_events_serve_valid_jpeg_png_and_webp_with_explicit_headers(): void
    {
        Storage::fake('local');

        $jpegBytes = base64_decode(self::VALID_JPEG_BASE64, true);
        $pngBytes = base64_decode(self::VALID_PNG_BASE64, true);
        $webpBytes = base64_decode(self::VALID_WEBP_BASE64, true);

        Storage::disk('local')->put('event-posters/poster-a.jpg', $jpegBytes);
        Storage::disk('local')->put('event-posters/poster-b.jpeg', $jpegBytes);
        Storage::disk('local')->put('event-posters/poster-c.png', $pngBytes);
        Storage::disk('local')->put('event-posters/poster-d.webp', $webpBytes);

        $cases = [
            ['event-posters/poster-a.jpg', 'image/jpeg', $jpegBytes],
            ['event-posters/poster-b.jpeg', 'image/jpeg', $jpegBytes],
            ['event-posters/poster-c.png', 'image/png', $pngBytes],
            ['event-posters/poster-d.webp', 'image/webp', $webpBytes],
        ];

        foreach ($cases as [$path, $expectedMime, $expectedBytes]) {
            $event = $this->createEvent('Poster Valid '.$expectedMime, ['poster_path' => $path]);

            $response = $this->get(route('api.v1.events.poster', $event->public_id));

            $response->assertOk()
                ->assertHeader('Content-Type', $expectedMime)
                ->assertHeader('X-Content-Type-Options', 'nosniff');

            $cacheControl = (string) $response->headers->get('Cache-Control');
            $this->assertStringContainsString('private', $cacheControl);
            $this->assertStringContainsString('no-store', $cacheControl);
            $this->assertSame($expectedBytes, $response->streamedContent());
        }
    }

    public function test_draft_unknown_invalid_uuid_missing_and_empty_poster_paths_return_404_without_disclosure(): void
    {
        Storage::fake('local');
        $pngBytes = base64_decode(self::VALID_PNG_BASE64, true);
        Storage::disk('local')->put('event-posters/draft-valid.png', $pngBytes);

        $draft = $this->createEvent('Judul Draft Rahasia Privat', [
            'status' => 'draft',
            'poster_path' => 'event-posters/draft-valid.png',
        ]);
        $missing = $this->createEvent('Berkas Hilang', ['poster_path' => 'event-posters/tidak-ada.png']);
        $empty = $this->createEvent('Path Kosong', ['poster_path' => '']);
        $nullPath = $this->createEvent('Path Null', ['poster_path' => null]);

        foreach ([
            route('api.v1.events.poster', $draft->public_id),
            route('api.v1.events.poster', Str::uuid()->toString()),
            '/api/v1/events/not-a-valid-uuid/poster',
            route('api.v1.events.poster', $missing->public_id),
            route('api.v1.events.poster', $empty->public_id),
            route('api.v1.events.poster', $nullPath->public_id),
        ] as $url) {
            $response = $this->get($url)->assertNotFound();
            $body = (string) $response->getContent();
            $this->assertStringNotContainsString('Judul Draft Rahasia Privat', $body);
            $this->assertStringNotContainsString('event-posters/', $body);
            $this->assertStringNotContainsString('SQLSTATE', $body);
        }
    }

    public function test_endpoint_rejects_traversal_absolute_separators_nested_dirs_and_directory_targets(): void
    {
        Storage::fake('local');
        $pngBytes = base64_decode(self::VALID_PNG_BASE64, true);
        Storage::disk('local')->put('outside-secret.png', $pngBytes);
        Storage::disk('local')->put('event-posters/valid.png', $pngBytes);
        Storage::disk('local')->put('event-posters/nested/deep.png', $pngBytes);
        Storage::disk('local')->put('event-posters/.dotfile.png', $pngBytes);
        Storage::disk('local')->makeDirectory('event-posters/folder-as-file.png');

        $invalidPaths = [
            'event-posters/../outside-secret.png',
            '../event-posters/valid.png',
            'outside-secret.png',
            '/etc/passwd',
            '/event-posters/valid.png',
            'C:/event-posters/valid.png',
            'C:\\event-posters\\valid.png',
            'event-posters\\valid.png',
            'event-posters/nested\\deep.png',
            'event-posters/nested/deep.png',
            'event-posters/.dotfile.png',
            'event-posters/folder-as-file.png',
            "event-posters/valid.png\0.jpg",
        ];

        foreach ($invalidPaths as $badPath) {
            $event = $this->createEvent('Path Tidak Sah', ['poster_path' => $badPath]);

            $response = $this->get(route('api.v1.events.poster', $event->public_id))->assertNotFound();
            $this->assertStringNotContainsString('event-posters', (string) $response->getContent());
            $this->assertStringNotContainsString('outside-secret', (string) $response->getContent());
        }
    }

    public function test_endpoint_rejects_inert_svg_html_corrupt_mismatched_and_zero_dimension_files(): void
    {
        Storage::fake('local');
        $pngBytes = base64_decode(self::VALID_PNG_BASE64, true);
        $jpegBytes = base64_decode(self::VALID_JPEG_BASE64, true);

        // PNG dengan header IHDR berdimensi 0x0 (tidak valid)
        $zeroDimPng = "\x89PNG\r\n\x1A\n"
            .pack('N', 13)
            .'IHDR'
            .pack('NNCCCCC', 0, 0, 8, 2, 0, 0, 0)
            .pack('N', 0);

        Storage::disk('local')->put('event-posters/inert.svg', '<svg xmlns="http://www.w3.org/2000/svg"><rect width="1" height="1"/></svg>');
        Storage::disk('local')->put('event-posters/inert.html', '<!doctype html><title>Inert Fixture</title><p>Inert</p>');
        Storage::disk('local')->put('event-posters/note.txt', 'inert text');
        Storage::disk('local')->put('event-posters/disguised.png', 'plain text disguised as png');
        Storage::disk('local')->put('event-posters/empty.png', '');
        Storage::disk('local')->put('event-posters/jpeg-as-png.png', $jpegBytes);
        Storage::disk('local')->put('event-posters/png-as-jpg.jpg', $pngBytes);
        Storage::disk('local')->put('event-posters/png-as-webp.webp', $pngBytes);
        Storage::disk('local')->put('event-posters/zero-dim.png', $zeroDimPng);

        foreach ([
            'event-posters/inert.svg',
            'event-posters/inert.html',
            'event-posters/note.txt',
            'event-posters/disguised.png',
            'event-posters/empty.png',
            'event-posters/jpeg-as-png.png',
            'event-posters/png-as-jpg.jpg',
            'event-posters/png-as-webp.webp',
            'event-posters/zero-dim.png',
        ] as $unsafePath) {
            $event = $this->createEvent('Konten Ditolak '.$unsafePath, ['poster_path' => $unsafePath]);

            $this->get(route('api.v1.events.poster', $event->public_id))->assertNotFound();

            // Pastikan Web listing & detail juga konsisten menolak berkas yang sama
            $detailHtml = $this->get(route('portal.events.show', $event->public_id))->assertOk()->getContent();
            $this->assertIsString($detailHtml);
            $this->assertStringNotContainsString('data-ag-poster-img', $detailHtml);
            $this->assertStringNotContainsString('Lihat poster acara', $detailHtml);
        }
    }

    public function test_canonical_directory_boundary_containment_rejects_sibling_prefix_and_outside_paths(): void
    {
        $base = DIRECTORY_SEPARATOR === '\\'
            ? 'D:\\laragon\\www\\UniPath\\storage\\app\\private\\event-posters'
            : '/var/www/unipath/storage/app/private/event-posters';

        $validChild = $base.DIRECTORY_SEPARATOR.'poster-1.png';
        $siblingPrefix = $base.'-other'.DIRECTORY_SEPARATOR.'poster-1.png';
        $outside = DIRECTORY_SEPARATOR === '\\'
            ? 'D:\\laragon\\www\\UniPath\\storage\\app\\private\\secret.png'
            : '/var/www/unipath/storage/app/private/secret.png';

        $this->assertTrue(PublicEventPoster::isWithinDirectory($base, $validChild));
        $this->assertFalse(PublicEventPoster::isWithinDirectory($base, $base));
        $this->assertFalse(PublicEventPoster::isWithinDirectory($base, $siblingPrefix));
        $this->assertFalse(PublicEventPoster::isWithinDirectory($base, $outside));
        $this->assertFalse(PublicEventPoster::isWithinDirectory('', $validChild));
        $this->assertFalse(PublicEventPoster::isWithinDirectory($base, ''));

        if (DIRECTORY_SEPARATOR === '\\') {
            $this->assertTrue(PublicEventPoster::isWithinDirectory(strtoupper($base), strtolower($validChild)));
        }
    }

    public function test_poster_directory_cannot_redirect_to_another_private_folder(): void
    {
        $disk = Storage::fake('local');
        $disk->put('private/image.png', base64_decode(self::VALID_PNG_BASE64, true));
        $directory = $disk->path('event-posters');
        $target = $disk->path('private');

        $linked = @symlink($target, $directory);
        if (! $linked && PHP_OS_FAMILY === 'Windows') {
            // Junction NTFS dapat dibuat tanpa hak khusus symlink.
            $junction = new \Symfony\Component\Process\Process([
                'powershell.exe', '-NoProfile', '-NonInteractive', '-Command',
                'New-Item -ItemType Junction -Path $env:POSTER_LINK -Target $env:POSTER_TARGET -ErrorAction Stop',
            ], null, ['POSTER_LINK' => $directory, 'POSTER_TARGET' => $target]);
            $linked = $junction->run() === 0;
        }

        if (! $linked) {
            $this->markTestSkipped('Pembuatan symlink tidak diizinkan sistem.');
        }

        try {
            $path = 'event-posters/image.png';
            $this->assertFileExists($disk->path($path));
            $event = $this->createEvent('Poster privat', ['poster_path' => $path]);
            $this->assertNull(app(PublicEventPoster::class)->resolve($path));
            $this->get(route('api.v1.events.poster', $event->public_id))->assertNotFound();
        } finally {
            if (DIRECTORY_SEPARATOR === '\\') {
                rmdir($directory);
            } else {
                unlink($directory);
            }
        }
    }

    private function createEvent(string $title, array $attributes = []): Event
    {
        return Event::create($attributes + [
            'title' => $title,
            'description' => 'Deskripsi uji keamanan poster.',
            'status' => 'published',
            'category' => 'Seminar',
            'organizer' => 'FT UNP',
            'location' => 'Auditorium FT UNP',
            'starts_at' => '2026-12-12 02:00:00',
            'ends_at' => '2026-12-12 05:00:00',
        ]);
    }
}
