<?php

namespace Tests\Feature\Web;

use App\Models\Building;
use App\Models\Floor;
use App\Models\NavigationEdge;
use App\Models\NavigationNode;
use App\Models\User;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class AdminInterFloorConnectionTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
        $this->createSchema();
    }

    public function test_routes_require_an_active_admin(): void
    {
        $building = $this->building();

        $this->get(route('admin.buildings.inter-floor-connections.index', $building))
            ->assertRedirect(route('admin.login'));

        $this->actingAs($this->user('student'), 'admin')
            ->get(route('admin.buildings.inter-floor-connections.index', $building))
            ->assertForbidden();
        $this->post(route('admin.buildings.inter-floor-connections.store', $building))
            ->assertForbidden();

        $this->actingAs($this->user('admin'), 'admin')
            ->get(route('admin.buildings.inter-floor-connections.index', $building))
            ->assertOk()
            ->assertSee('Koneksi antarlantai')
            ->assertSee('Belum tersedia dua node tangga atau lift aktif');
    }

    public function test_admin_can_create_a_verified_scope_inter_floor_connection(): void
    {
        $this->actingAs($this->user('admin'), 'admin');
        $building = $this->building(['graph_version' => 4]);
        [$source, $target] = $this->nodesOnDifferentFloors($building, 'stairs');

        $this->post(route('admin.buildings.inter-floor-connections.store', $building), [
            'graph_version' => 4,
            'source_node_id' => $source->id,
            'target_node_id' => $target->id,
            'connection_type' => 'stairs',
            'distance_meters' => '4.250',
            'is_bidirectional' => '1',
        ])->assertRedirect(route('admin.buildings.inter-floor-connections.index', $building));

        $this->assertDatabaseHas('navigation_edges', [
            'source_node_id' => $source->id,
            'target_node_id' => $target->id,
            'connection_type' => 'stairs',
            'distance_meters' => 4.250,
            'distance_source' => 'manual',
            'is_bidirectional' => true,
            'is_active' => true,
        ]);
        $this->assertSame(5, $building->fresh()->graph_version);
        $this->get(route('admin.buildings.inter-floor-connections.index', $building))
            ->assertOk()
            ->assertSee('STAIRS-1')
            ->assertSee('STAIRS-2')
            ->assertSee('4.250 m');
    }

    public function test_invalid_floor_type_and_building_scope_are_rejected_without_graph_changes(): void
    {
        $this->actingAs($this->user('admin'), 'admin');
        $building = $this->building(['graph_version' => 7]);
        [$source, $target] = $this->nodesOnDifferentFloors($building, 'stairs');
        $sameFloor = $this->node($source->floor, 'STAIR-SAME', 'stairs');

        $this->post(route('admin.buildings.inter-floor-connections.store', $building), $this->payload(7, $source, $sameFloor, 'stairs'))
            ->assertSessionHasErrors('target_node_id');

        $target->update(['node_type' => 'lift']);
        $this->post(route('admin.buildings.inter-floor-connections.store', $building), $this->payload(7, $source, $target, 'stairs'))
            ->assertSessionHasErrors('connection_type');

        $otherBuilding = $this->building(['code' => 'OTHER', 'graph_version' => 2]);
        [$otherSource] = $this->nodesOnDifferentFloors($otherBuilding, 'stairs');
        $this->post(route('admin.buildings.inter-floor-connections.store', $building), $this->payload(7, $source, $otherSource, 'stairs'))
            ->assertSessionHasErrors('source_node_id');

        $this->assertDatabaseCount('navigation_edges', 0);
        $this->assertSame(7, $building->fresh()->graph_version);
    }

    public function test_duplicate_checks_cover_inactive_ordered_rows_and_active_reverse_edges(): void
    {
        $this->actingAs($this->user('admin'), 'admin');
        $building = $this->building();
        [$source, $target] = $this->nodesOnDifferentFloors($building, 'stairs');
        $url = route('admin.buildings.inter-floor-connections.store', $building);
        $existing = NavigationEdge::create($this->payload(1, $source, $target, 'stairs') + [
            'distance_source' => 'manual',
            'is_active' => false,
        ]);

        $this->post($url, $this->payload(1, $source, $target, 'stairs'))
            ->assertSessionHasErrors('target_node_id');
        $this->assertDatabaseCount('navigation_edges', 1);
        $this->assertSame(1, $building->fresh()->graph_version);

        $existing->update(['is_active' => true]);
        $reverse = $this->payload(1, $target, $source, 'stairs');
        $reverse['is_bidirectional'] = '0';
        $this->post($url, $reverse)->assertSessionHasErrors('target_node_id');
        $this->assertSame(1, $building->fresh()->graph_version);

        $existing->update(['is_bidirectional' => false]);
        $this->post($url, $reverse)->assertRedirect(route('admin.buildings.inter-floor-connections.index', $building));
        $this->assertDatabaseCount('navigation_edges', 2);
        $this->assertSame(2, $building->fresh()->graph_version);
    }

    public function test_published_building_and_stale_graph_version_cannot_be_changed(): void
    {
        $this->actingAs($this->user('admin'), 'admin');
        $building = $this->building(['graph_version' => 3]);
        [$source, $target] = $this->nodesOnDifferentFloors($building, 'lift');
        $edge = NavigationEdge::create([
            'source_node_id' => $source->id,
            'target_node_id' => $target->id,
            'connection_type' => 'lift',
            'distance_meters' => 3,
            'distance_source' => 'manual',
            'is_bidirectional' => true,
            'is_active' => true,
        ]);

        $this->patch(route('admin.buildings.inter-floor-connections.update', [$building, $edge]), $this->payload(2, $source, $target, 'lift'))
            ->assertSessionHasErrors('connection');
        $this->assertSame('3.000', $edge->fresh()->distance_meters);

        $building->update(['status' => 'published', 'published_at' => now()]);
        $this->delete(route('admin.buildings.inter-floor-connections.destroy', [$building, $edge]), [
            'graph_version' => 3,
            'confirmation' => '1',
        ])->assertSessionHasErrors('connection');

        $this->assertDatabaseHas('navigation_edges', ['id' => $edge->id]);
        $this->assertSame(3, $building->fresh()->graph_version);
    }

    public function test_admin_can_correct_and_remove_a_draft_connection_with_confirmation(): void
    {
        $this->actingAs($this->user('admin'), 'admin');
        $building = $this->building(['graph_version' => 8]);
        [$source, $target] = $this->nodesOnDifferentFloors($building, 'stairs');
        $edge = NavigationEdge::create([
            'source_node_id' => $source->id,
            'target_node_id' => $target->id,
            'connection_type' => 'stairs',
            'distance_meters' => 4,
            'distance_source' => 'manual',
            'is_bidirectional' => true,
            'is_active' => true,
        ]);

        $payload = $this->payload(8, $source, $target, 'stairs');
        $index = route('admin.buildings.inter-floor-connections.index', $building);
        $update = route('admin.buildings.inter-floor-connections.update', [$building, $edge]);
        $this->from($index)->patch($update, array_replace($payload, ['distance_meters' => '-5.125']))
            ->assertRedirect($index)
            ->assertSessionHasErrors('distance_meters');
        $this->get($index)->assertOk()
            ->assertSee('name="distance_meters" type="number" min="0.001" max="9999999.999" step="0.001" value="-5.125"', false)
            ->assertSee('id="new-distance" class="admin-field" name="distance_meters" type="number" min="0.001" max="9999999.999" step="0.001" value=""', false);

        $payload['distance_meters'] = '5.500';
        $payload['is_bidirectional'] = '0';
        $this->patch(route('admin.buildings.inter-floor-connections.update', [$building, $edge]), $payload)
            ->assertRedirect(route('admin.buildings.inter-floor-connections.index', $building));
        $this->assertSame('5.500', $edge->fresh()->distance_meters);
        $this->assertFalse($edge->fresh()->is_bidirectional);
        $this->assertSame(9, $building->fresh()->graph_version);

        $this->delete(route('admin.buildings.inter-floor-connections.destroy', [$building, $edge]), [
            'graph_version' => 9,
        ])->assertSessionHasErrors('confirmation');
        $this->assertDatabaseHas('navigation_edges', ['id' => $edge->id]);
        $this->assertSame(9, $building->fresh()->graph_version);

        $this->delete(route('admin.buildings.inter-floor-connections.destroy', [$building, $edge]), [
            'graph_version' => 9,
            'confirmation' => '1',
        ])->assertRedirect(route('admin.buildings.inter-floor-connections.index', $building));

        $this->assertDatabaseMissing('navigation_edges', ['id' => $edge->id]);
        $this->assertSame(10, $building->fresh()->graph_version);
    }

    private function payload(int $version, NavigationNode $source, NavigationNode $target, string $type): array
    {
        return [
            'graph_version' => $version,
            'source_node_id' => $source->id,
            'target_node_id' => $target->id,
            'connection_type' => $type,
            'distance_meters' => '3.000',
            'is_bidirectional' => '1',
        ];
    }

    private function nodesOnDifferentFloors(Building $building, string $type): array
    {
        $first = Floor::create(['building_id' => $building->id, 'floor_number' => 1, 'label' => 'Lantai 1', 'is_active' => true]);
        $second = Floor::create(['building_id' => $building->id, 'floor_number' => 2, 'label' => 'Lantai 2', 'is_active' => true]);

        return [
            $this->node($first, strtoupper($type).'-1', $type),
            $this->node($second, strtoupper($type).'-2', $type),
        ];
    }

    private function node(Floor $floor, string $code, string $type): NavigationNode
    {
        return NavigationNode::create([
            'floor_id' => $floor->id,
            'code' => $code,
            'name' => $code,
            'node_type' => $type,
            'x_normalized' => 0.5,
            'y_normalized' => 0.5,
            'is_active' => true,
        ]);
    }

    private function building(array $attributes = []): Building
    {
        return Building::create(array_merge([
            'code' => 'REAL-FT',
            'name' => 'Gedung terverifikasi melalui survei',
            'status' => 'draft',
            'graph_version' => 1,
        ], $attributes));
    }

    private function user(string $role): User
    {
        return User::create([
            'role' => $role,
            'login_id' => $role.'-'.uniqid(),
            'name' => 'Pengguna pengujian',
            'password' => 'test-password',
            'is_active' => true,
        ]);
    }

    private function createSchema(): void
    {
        Schema::create('users', function (Blueprint $table): void {
            $table->id();
            $table->string('role');
            $table->string('login_id')->unique();
            $table->string('name');
            $table->string('password');
            $table->boolean('is_active');
            $table->timestamps();
            $table->softDeletes();
        });
        Schema::create('buildings', function (Blueprint $table): void {
            $table->id();
            $table->string('code')->unique();
            $table->string('name');
            $table->string('status');
            $table->timestamp('published_at')->nullable();
            $table->unsignedInteger('graph_version');
            $table->timestamps();
            $table->softDeletes();
        });
        Schema::create('floors', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('building_id');
            $table->smallInteger('floor_number');
            $table->string('label');
            $table->boolean('is_active');
            $table->timestamps();
            $table->softDeletes();
        });
        Schema::create('navigation_nodes', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('floor_id');
            $table->unsignedBigInteger('room_id')->nullable();
            $table->string('code');
            $table->string('name')->nullable();
            $table->string('node_type');
            $table->decimal('x_normalized', 8, 6);
            $table->decimal('y_normalized', 8, 6);
            $table->boolean('is_active');
            $table->timestamps();
            $table->softDeletes();
        });
        Schema::create('navigation_edges', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('source_node_id');
            $table->unsignedBigInteger('target_node_id');
            $table->decimal('distance_meters', 10, 3);
            $table->string('connection_type');
            $table->boolean('is_bidirectional');
            $table->string('distance_source');
            $table->boolean('is_active');
            $table->timestamps();
            $table->unique(['source_node_id', 'target_node_id', 'connection_type']);
        });
    }
}
