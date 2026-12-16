<?php

namespace Tests\Feature\Web;

use App\Models\Event;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Tests\TestCase;

class PortalEventsTest extends TestCase
{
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

    public function test_public_listing_distinguishes_ongoing_upcoming_and_past_events(): void
    {
        $ongoing = $this->createEvent('Penanda berlangsung');
        $upcoming = $this->createEvent('Penanda mendatang', ['starts_at' => '2026-12-03 02:45:00']);
        $this->createEvent('Penanda draf', ['status' => 'draft']);
        $this->createEvent('Penanda lampau', ['ends_at' => '2026-12-03 02:29:59']);

        $this->get(route('portal.home'))->assertOk()->assertSee(route('portal.events.index'));

        $this->get(route('portal.events.index'))
            ->assertOk()
            ->assertSeeInOrder(['Sedang berlangsung', $ongoing->title, 'Akan datang</span>', $upcoming->title], false)
            ->assertSee(route('portal.events.show', $upcoming->public_id))
            ->assertSee('09.45')
            ->assertSee('WIB')
            ->assertDontSee('Penanda draf')
            ->assertDontSee('Penanda lampau');

        $this->get(route('portal.events.index', ['periode' => 'lampau']))
            ->assertOk()
            ->assertSee('Penanda lampau')
            ->assertSee('Telah selesai')
            ->assertDontSee($ongoing->title)
            ->assertDontSee('Penanda draf');
    }

    public function test_detail_escapes_public_fields_and_renders_both_wib_dates_across_midnight(): void
    {
        $event = $this->createEvent('</title><script>judul</script>', [
            'description' => '<img src=x onerror=alert(1)>',
            'location' => '<b>lokasi</b>',
            'starts_at' => '2026-12-03 16:30:00',
            'ends_at' => '2026-12-03 17:30:00',
        ]);

        $this->get(route('portal.events.show', $event->public_id))
            ->assertOk()
            ->assertSeeInOrder(['<title>', e($event->title).' · UniPath', '</title>'], false)
            ->assertSee($event->title)
            ->assertSee($event->description)
            ->assertSee($event->location)
            ->assertDontSee($event->title, false)
            ->assertDontSee($event->description, false)
            ->assertDontSee($event->location, false)
            ->assertSeeInOrder(['3 Des 2026, 23.30', '4 Des 2026, 00.30', 'WIB'])
            ->assertDontSee('Lihat poster acara');
    }

    public function test_draft_missing_and_invalid_ids_return_the_same_public_404(): void
    {
        $draft = $this->createEvent('Judul rahasia', ['status' => 'draft']);

        foreach ([$draft->public_id, Str::uuid()->toString(), (string) $draft->id] as $id) {
            $this->get(route('portal.events.show', $id))
                ->assertNotFound()
                ->assertSee('Acara tidak ditemukan')
                ->assertDontSee($draft->title);
        }
    }

    public function test_pagination_keeps_the_period_and_discards_unrelated_query_parameters(): void
    {
        foreach (range(1, 9) as $number) {
            $this->createEvent('Kegiatan ke-'.$number, ['ends_at' => '2026-12-03 02:00:00']);
        }

        $this->get(route('portal.events.index', ['periode' => 'lampau', 'asing' => 'penanda-asing']))
            ->assertOk()
            ->assertSee(route('portal.events.index', ['periode' => 'lampau', 'page' => 2]))
            ->assertDontSee('penanda-asing')
            ->assertDontSee('Kegiatan ke-1');

        $this->get(route('portal.events.index', ['periode' => 'lampau', 'page' => 2]))
            ->assertOk()
            ->assertSee('Kegiatan ke-1')
            ->assertDontSee('Kegiatan ke-9')
            ->assertSee('Sebelumnya');
    }

    public function test_empty_listing_and_unavailable_database_have_distinct_responses(): void
    {
        $this->get(route('portal.events.index'))
            ->assertOk()
            ->assertSee('Belum ada acara mendatang atau berlangsung yang dipublikasikan.');

        Schema::drop('events');

        $this->get(route('portal.events.index'))->assertServiceUnavailable()->assertSee('Agenda belum bisa dimuat');
        $this->get(route('portal.events.show', Str::uuid()->toString()))
            ->assertServiceUnavailable()
            ->assertSee('Acara belum bisa dimuat');
    }

    public function test_detail_only_links_to_available_public_posters(): void
    {
        Storage::fake('local');
        Storage::disk('local')->put('event-posters/uji.png', base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mP8/x8AAwMCAO+a8b8AAAAASUVORK5CYII=', true));
        $event = $this->createEvent('Acara dengan poster', ['poster_path' => 'event-posters/uji.png']);
        $missing = $this->createEvent('Acara tanpa berkas poster', ['poster_path' => 'event-posters/tidak-ada.png']);

        $this->get(route('portal.events.show', $event->public_id))
            ->assertOk()
            ->assertSee(route('api.v1.events.poster', $event->public_id));
        $this->get(route('portal.events.show', $missing->public_id))->assertOk()->assertDontSee('Lihat poster acara');
    }

    private function createEvent(string $title, array $attributes = []): Event
    {
        return Event::create($attributes + [
            'title' => $title,
            'status' => 'published',
            'category' => 'Kategori uji',
            'starts_at' => '2026-12-03 02:00:00',
            'ends_at' => '2026-12-03 03:00:00',
        ]);
    }
}
