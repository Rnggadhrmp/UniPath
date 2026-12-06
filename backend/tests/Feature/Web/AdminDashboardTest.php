<?php

namespace Tests\Feature\Web;

use App\Models\Building;
use App\Models\Floor;
use App\Models\NavigationEdge;
use App\Models\NavigationNode;
use App\Models\QrCheckpoint;
use App\Models\Room;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class AdminDashboardTest extends TestCase
{
    use RefreshDatabase;

    public function test_overview_is_restricted_to_active_admins(): void
    {
        $this->get('/admin')->assertRedirect(route('admin.login'));

        foreach (['student', 'lecturer', 'admin'] as $role) {
            $user = User::factory()->create(['role' => $role, 'is_active' => $role !== 'admin']);
            $this->actingAs($user, 'admin')->get('/admin')->assertForbidden();
        }
    }

    public function test_empty_overview_renders_for_active_admin(): void
    {
        $this->signInAdmin();
        $this->get('/admin')->assertOk()->assertSee('Belum ada gedung kampus dalam inventaris utama.');
    }

    public function test_overview_counts_active_rows_and_does_not_expose_private_data(): void
    {
        $this->signInAdmin();
        $building = Building::create([
            'code' => 'SIM-BLD-A', 'name' => '<b>Gedung simulasi</b>', 'latitude' => 0,
            'longitude' => 0, 'status' => 'published', 'published_at' => now(), 'graph_version' => 3,
        ]);
        Building::create([
            'code' => 'TEST-DRAFT', 'name' => 'Gedung draf', 'latitude' => 0,
            'longitude' => 0, 'status' => 'draft', 'graph_version' => 1,
        ]);
        $floor = Floor::create([
            'building_id' => $building->id, 'floor_number' => 1, 'label' => 'Lantai uji',
            'floorplan_path' => 'private/test-floor.svg', 'is_active' => true,
        ]);
        Floor::create(['building_id' => $building->id, 'floor_number' => 2, 'label' => 'Nonaktif', 'is_active' => false]);
        $room = Room::create([
            'floor_id' => $floor->id, 'code' => 'TEST-ROOM', 'name' => 'Ruang uji',
            'room_type' => 'classroom', 'operational_status' => 'open', 'is_active' => true,
        ]);
        $nodes = [];
        foreach ([true, false] as $index => $active) {
            $nodes[] = NavigationNode::create([
                'floor_id' => $floor->id, 'room_id' => $room->id, 'code' => 'TEST-NODE-'.$index,
                'name' => 'Node uji', 'node_type' => 'room', 'x_normalized' => 0.5,
                'y_normalized' => 0.5, 'is_active' => $active,
            ]);
        }
        NavigationEdge::create([
            'source_node_id' => $nodes[0]->id, 'target_node_id' => $nodes[1]->id,
            'distance_meters' => 5, 'connection_type' => 'corridor', 'distance_source' => 'manual',
            'is_bidirectional' => true, 'is_active' => true,
        ]);
        $hash = hash('sha256', 'isolated-dashboard-test');
        QrCheckpoint::create(['node_id' => $nodes[0]->id, 'code_hash' => $hash, 'label' => 'QR uji', 'is_active' => true]);

        $this->get('/admin')->assertOk()
            ->assertViewHas('statuses', fn ($statuses) => $statuses->sum() === 1 && (int) $statuses['draft'] === 1)
            ->assertViewHas('counts', [
                'Lantai aktif' => 0, 'Ruang aktif' => 0, 'Node aktif' => 0,
                'Edge aktif' => 0, 'Checkpoint QR aktif' => 0,
            ])
            ->assertDontSee('SIM-BLD-A')->assertSee('0 terbit · 1 draf')
            ->assertSee('Gedung draf')
            ->assertDontSee('<b>Gedung simulasi</b>', false)
            ->assertDontSee($hash)->assertDontSee('private/test-floor.svg')->assertDontSee('code_hash');
    }

    public function test_query_failure_renders_safe_error(): void
    {
        $this->signInAdmin();
        DB::statement('ALTER TABLE buildings RENAME TO dashboard_test_unavailable');

        $this->get('/admin')->assertStatus(503)
            ->assertSee('Data ringkasan sementara tidak tersedia.')
            ->assertDontSee('SQLSTATE');
    }

    private function signInAdmin(): void
    {
        $this->withoutVite();
        $this->actingAs(User::factory()->create(['role' => 'admin', 'is_active' => true]), 'admin');
    }
}
