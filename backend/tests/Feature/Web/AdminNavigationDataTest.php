<?php

namespace Tests\Feature\Web;

use App\Models\Building;
use App\Models\Floor;
use App\Models\NavigationNode;
use App\Models\QrCheckpoint;
use App\Models\Room;
use App\Models\User;
use Illuminate\Database\Events\QueryExecuted;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Foundation\Http\Middleware\PreventRequestForgery;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class AdminNavigationDataTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
    }

    public function test_all_data_pages_require_an_active_admin(): void
    {
        [$building] = $this->makeLocation('TEST-AUTH', 'Gedung uji');
        $detailUri = '/admin/buildings/'.$building->id;
        $uris = ['/admin/buildings', $detailUri, '/admin/rooms', '/admin/qr-checkpoints'];

        foreach ($uris as $uri) {
            $this->get($uri)->assertRedirect(route('admin.login'));
        }

        foreach (['student', 'lecturer'] as $role) {
            $this->actingAs(User::factory()->create(['role' => $role, 'is_active' => true]), 'admin');
            foreach ($uris as $uri) {
                $this->get($uri)->assertForbidden();
            }
        }

        $this->actingAs(User::factory()->create(['role' => 'admin', 'is_active' => false]), 'admin');
        $this->get('/admin/buildings')->assertForbidden();
    }

    public function test_building_list_and_detail_show_safe_floor_metadata(): void
    {
        $this->signInAdmin();
        [$building, $floor, $room, $node] = $this->makeLocation('SIM-BLD-A', 'Gedung simulasi <script>');
        $node->update(['is_active' => true]);
        $building->update(['status' => 'published', 'graph_version' => 3]);
        $this->get('/admin/buildings')->assertOk()->assertSee('SIM-BLD-A')
            ->assertSee('Arsip navigasi (SIM-*)')->assertDontSee('private/simulation/floor1.svg');
        $this->get('/admin/buildings/'.$building->id)->assertOk()
            ->assertSee('Gedung simulasi &lt;script&gt;', false)
            ->assertSee('Lantai tersimpan')
            ->assertSee('Berkas denah perlu diperiksa')
            ->assertSee('Arsip · Baca saja')
            ->assertSee('ruang aktif')
            ->assertSee('node aktif')
            ->assertDontSee('Tambah Lantai')
            ->assertDontSee('private/simulation/floor1.svg');
        $this->get('/admin/buildings/99999')->assertNotFound();
    }

    public function test_rooms_support_search_filters_and_reject_mismatched_floor(): void
    {
        $this->signInAdmin();
        [$building, $floor, $room] = $this->makeLocation('SIM-BLD-A', 'Gedung simulasi');
        [$otherBuilding, $otherFloor] = $this->makeLocation('SIM-BLD-B', 'Gedung simulasi dua');
        for ($index = 2; $index <= 17; $index++) {
            Room::create([
                'floor_id' => $floor->id,
                'code' => 'ROOM-'.str_pad((string) $index, 2, '0', STR_PAD_LEFT),
                'name' => 'Ruang tambahan '.$index,
                'room_type' => 'classroom',
                'operational_status' => 'open',
                'is_active' => true,
            ]);
        }

        $this->get('/admin/rooms?q=FTK-001&building_id='.$building->id.'&floor_id='.$floor->id.'&status=active')
            ->assertOk()->assertSee('FTK-001')->assertSee('Ruang contoh')->assertDontSee('Ruang bukan hasil');
        $this->get('/admin/rooms?building_id='.$building->id.'&floor_id='.$otherFloor->id)
            ->assertSessionHasErrors('floor_id');
        $this->get('/admin/rooms?q=tidak-ada')->assertOk()->assertSee('Tidak ada ruangan yang cocok dengan filter.');
        $this->get('/admin/rooms?status=unknown')->assertSessionHasErrors('status');
        $pageTwo = $this->get('/admin/rooms?building_id='.$building->id.'&page=2')->assertOk()->viewData('rooms');
        $this->assertSame(15, $pageTwo->perPage());
        $this->assertSame(2, $pageTwo->count());
        $this->assertSame(2, $pageTwo->currentPage());
    }

    public function test_qr_monitoring_never_selects_or_renders_hash_or_private_path(): void
    {
        $this->signInAdmin();
        [$building, $floor, $room, $node] = $this->makeLocation('SIM-BLD-A', 'Gedung simulasi');
        $secretMarker = hash('sha256', 'admin-qr-html-test-only');
        QrCheckpoint::create(['node_id' => $node->id, 'code_hash' => $secretMarker, 'label' => 'Checkpoint pintu utama', 'is_active' => true]);

        $checkpointSelects = [];
        DB::listen(function (QueryExecuted $query) use (&$checkpointSelects): void {
            $sql = strtolower($query->sql);
            if (str_contains($sql, 'qr_checkpoints') && str_starts_with(ltrim($sql), 'select')) {
                $checkpointSelects[] = $sql;
            }
        });

        $this->get('/admin/qr-checkpoints')->assertOk()
            ->assertDontSee('Checkpoint pintu utama');
        $this->get('/admin/qr-checkpoints?building_id='.$building->id)->assertOk()
            ->assertSee('Checkpoint pintu utama')
            ->assertSee('Arsip · lokasi fisik belum diverifikasi')
            ->assertDontSee('SIMULASI')
            ->assertDontSee($secretMarker)
            ->assertDontSee('code_hash')
            ->assertDontSee('private/simulation/floor1.svg');
        $this->assertNotEmpty($checkpointSelects);
        foreach ($checkpointSelects as $sql) {
            $this->assertStringNotContainsString('code_hash', $sql);
        }
    }

    public function test_admin_data_routes_separate_reads_from_authorized_mutations(): void
    {
        $router = app('router');
        foreach (['buildings.index', 'buildings.show', 'buildings.floors.show', 'rooms.index', 'qr-checkpoints.index'] as $name) {
            $this->assertSame(['GET', 'HEAD'], $router->getRoutes()->getByName('admin.'.$name)->methods());
        }
        $mutations = collect($router->getRoutes())
            ->filter(fn ($route) => str_starts_with($route->uri(), 'admin/')
                && ! in_array($route->getName(), ['admin.login.store', 'admin.logout'], true)
                && array_intersect($route->methods(), ['POST', 'PUT', 'PATCH', 'DELETE']));
        $this->assertNotEmpty($mutations);
        foreach ($mutations as $route) {
            $this->assertContains(PreventRequestForgery::class, $router->gatherRouteMiddleware($route), $route->uri());
            foreach (['auth:admin', 'admin.web', 'can:use-admin-web-session'] as $middleware) {
                $this->assertContains($middleware, $route->middleware(), $route->uri());
            }
        }
    }

    private function makeLocation(string $code, string $name): array
    {
        $building = Building::create(['code' => $code, 'name' => $name, 'latitude' => 0, 'longitude' => 0, 'status' => 'draft', 'graph_version' => 1]);
        $floor = Floor::create(['building_id' => $building->id, 'floor_number' => 1, 'label' => 'Lantai satu', 'floorplan_path' => 'private/simulation/floor1.svg', 'width_m' => 70, 'height_m' => 46.667, 'is_active' => true]);
        $room = Room::create(['floor_id' => $floor->id, 'code' => 'FTK-001', 'name' => 'Ruang contoh', 'room_type' => 'classroom', 'operational_status' => 'open', 'is_active' => true]);
        $node = NavigationNode::create(['floor_id' => $floor->id, 'room_id' => $room->id, 'code' => 'NODE-1', 'name' => 'Titik akses ruang', 'node_type' => 'room', 'x_normalized' => 0.5, 'y_normalized' => 0.5, 'is_active' => true]);

        return [$building, $floor, $room, $node];
    }

    private function signInAdmin(): void
    {
        $this->actingAs(User::factory()->create(['role' => 'admin', 'is_active' => true]), 'admin');
    }
}
