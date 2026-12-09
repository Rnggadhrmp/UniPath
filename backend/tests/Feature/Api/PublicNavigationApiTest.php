<?php

namespace Tests\Feature\Api;

use App\Models\Building;
use App\Models\Floor;
use App\Models\NavigationEdge;
use App\Models\NavigationNode;
use App\Models\QrCheckpoint;
use App\Models\Room;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class PublicNavigationApiTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        // These are the schema dependencies of public navigation; the test database guard still applies.
        $this->artisan('migrate', ['--path' => [
            'database/migrations/0001_01_01_000000_create_users_table.php',
            'database/migrations/2026_11_21_000000_create_unipath_must_have_tables.php',
            'database/migrations/2026_11_30_000001_allow_draft_buildings_without_coordinates.php',
        ]])->assertSuccessful();
        Storage::fake('local');
    }

    public function test_guest_only_discovers_published_buildings(): void
    {
        $draft = $this->building(status: 'draft');
        $draftFloor = $this->floors($draft)[0];
        $draftNode = $this->node($draftFloor, null, 'SIM-N-DRAFT', 0.3, 0.3);
        $draftToken = 'draft-checkpoint-never-public';
        QrCheckpoint::query()->create([
            'node_id' => $draftNode->getKey(),
            'code_hash' => hash('sha256', $draftToken),
            'label' => 'Draft checkpoint',
            'is_active' => true,
        ]);
        $published = $this->building(status: 'published');

        $this->getJson('/api/v1/buildings')
            ->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('meta.total', 1)
            ->assertJsonPath('data.0.id', (string) $published->getKey())
            ->assertJsonMissing(['code' => 'SIM-BLD-DRAFT']);

        $this->getJson('/api/v1/buildings/'.$published->getKey())->assertOk();
        $this->getJson('/api/v1/buildings/'.$draft->getKey())->assertNotFound();
        $this->getJson('/api/v1/buildings/'.$draft->getKey().'/graph')
            ->assertNotFound()
            ->assertJsonPath('code', 'GRAPH_NOT_PUBLISHED');
        $this->getJson('/api/v1/qr/'.$draftToken)
            ->assertNotFound()
            ->assertJsonPath('code', 'QR_NOT_FOUND');
    }

    public function test_published_single_floor_graph_serializes_connected_nodes_and_edge(): void
    {
        [$building, $floors, $nodes, $edges] = $this->publishedGraphFixture(1);

        $this->getJson('/api/v1/buildings/'.$building->getKey().'/graph')
            ->assertOk()
            ->assertJsonCount(1, 'data.floors')
            ->assertJsonCount(2, 'data.nodes')
            ->assertJsonCount(1, 'data.edges')
            ->assertJsonPath('data.nodes.0.floor_id', (string) $floors[0]->getKey())
            ->assertJsonPath('data.nodes.0.type', 'entrance')
            ->assertJsonPath('data.edges.0.id', (string) $edges[0]->getKey())
            ->assertJsonPath('data.edges.0.source', (string) $nodes[0]->getKey())
            ->assertJsonPath('data.edges.0.target', (string) $nodes[1]->getKey())
            ->assertJsonPath('data.edges.0.connection_type', 'corridor')
            ->assertJsonPath('data.destinations.0.node_id', (string) $nodes[1]->getKey());

        NavigationNode::query()->where('floor_id', $floors[0]->getKey())->update(['is_active' => false]);
        NavigationEdge::query()->whereKey($edges[0]->getKey())->update(['is_active' => false]);

        $this->getJson('/api/v1/buildings/'.$building->getKey().'/graph')
            ->assertServiceUnavailable()
            ->assertJsonPath('code', 'GRAPH_UNAVAILABLE')
            ->assertJsonMissingPath('data');
    }

    public function test_published_exhibition_discloses_simulation_in_list_detail_graph_and_qr(): void
    {
        [$building, , $nodes] = $this->publishedGraphFixture();
        $building->update(['code' => Building::EXHIBITION_NAVIGATION_CODE]);
        $checkpoint = 'isolated-exhibition-checkpoint';
        QrCheckpoint::query()->create([
            'node_id' => $nodes[0]->getKey(),
            'code_hash' => hash('sha256', $checkpoint),
            'is_active' => true,
        ]);

        $this->getJson('/api/v1/buildings')->assertOk()
            ->assertJsonPath('data.0.code', Building::EXHIBITION_NAVIGATION_CODE)
            ->assertJsonPath('data.0.is_simulation', true);
        $this->getJson('/api/v1/buildings/'.$building->getKey())->assertOk()
            ->assertJsonPath('data.is_simulation', true);
        $this->getJson('/api/v1/buildings/'.$building->getKey().'/graph')->assertOk()
            ->assertJsonPath('data.is_simulation', true)
            ->assertJsonPath('data.edges.0.distance_meters', 5);
        $this->getJson('/api/v1/qr/'.$checkpoint)->assertOk()
            ->assertJsonPath('data.is_simulation', true)
            ->assertJsonMissingPath('data.code_hash');
    }

    public function test_graph_returns_public_dto_with_active_edges_and_safe_floorplan_urls(): void
    {
        [$building, $floors, $nodes, $edges] = $this->publishedGraphFixture();
        $building->update(['graph_version' => 7]);
        $edges[0]->update(['is_bidirectional' => false]);

        $response = $this->getJson('/api/v1/buildings/'.$building->getKey().'/graph')
            ->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.building_id', (string) $building->getKey())
            ->assertJsonPath('data.graph_version', 7)
            ->assertJsonPath('data.is_simulation', false)
            ->assertJsonPath('data.floors.0.floorplan_url', '/api/v1/buildings/'.$building->getKey().'/floors/'.$floors[0]->getKey().'/floorplan')
            ->assertJsonPath('data.nodes.0.id', (string) $nodes[0]->getKey())
            ->assertJsonPath('data.nodes.0.x', 0.1)
            ->assertJsonPath('data.edges.0.id', (string) $edges[0]->getKey())
            ->assertJsonPath('data.edges.0.distance_meters', 5)
            ->assertJsonPath('data.edges.0.bidirectional', false)
            ->assertJsonPath('data.edges.0.active', true)
            ->assertJsonPath('data.edges.2.source', (string) $nodes[2]->getKey())
            ->assertJsonPath('data.edges.2.target', (string) $nodes[3]->getKey())
            ->assertJsonPath('data.edges.2.connection_type', 'stairs')
            ->assertJsonMissingPath('data.nodes.0.code')
            ->assertJsonMissingPath('data.edges.0.distance_source');

        $this->assertCount(5, $response->json('data.nodes'));
        $this->assertCount(4, $response->json('data.edges'));
        $this->assertCount(2, $response->json('data.destinations'));
        $this->assertSame('SIM-R-01', $response->json('data.destinations.0.code'));
        $this->assertSame('Ruang Simulasi 1', $response->json('data.destinations.0.label'));
    }

    public function test_public_graph_fails_closed_for_out_of_range_node_coordinates(): void
    {
        [$building, , $nodes] = $this->publishedGraphFixture();
        $nodes[0]->update(['x_normalized' => 1.2]);

        $this->getJson('/api/v1/buildings/'.$building->getKey().'/graph')
            ->assertStatus(503)
            ->assertJsonPath('code', 'GRAPH_UNAVAILABLE')
            ->assertJsonMissingPath('data.nodes');
    }

    public function test_public_graph_fails_closed_for_non_positive_edge_weight(): void
    {
        [$building, , , $edges] = $this->publishedGraphFixture();
        $edges[0]->update(['distance_meters' => 0]);

        $this->getJson('/api/v1/buildings/'.$building->getKey().'/graph')
            ->assertStatus(503)
            ->assertJsonPath('code', 'GRAPH_UNAVAILABLE')
            ->assertJsonMissingPath('data.edges');
    }

    public function test_location_search_validates_query_and_only_returns_published_destinations(): void
    {
        $draft = $this->building(status: 'draft', code: 'SIM-BLD-DRAFT', name: 'Draft Hall');
        [, , $nodes, , $rooms] = $this->publishedGraphFixture(1);
        $room = $rooms[0];
        $room->update(['name' => 'Published Laboratory']);
        $node = $nodes[1];

        $this->room($this->floors($draft)[0], 'SIM-R-DRAFT', 'Draft Laboratory');

        $this->getJson('/api/v1/locations/search?q=l')
            ->assertUnprocessable()
            ->assertJsonPath('code', 'VALIDATION_FAILED');

        $this->getJson('/api/v1/locations/search?q=Laboratory')
            ->assertOk()
            ->assertJsonPath('data.0.type', 'room')
            ->assertJsonPath('data.0.id', (string) $room->getKey())
            ->assertJsonPath('data.0.code', 'SIM-R-01')
            ->assertJsonPath('data.0.name', 'Published Laboratory')
            ->assertJsonPath('data.0.destination_node_id', (string) $node->getKey())
            ->assertJsonMissing(['name' => 'Draft Laboratory']);
    }

    public function test_legacy_simulation_buildings_are_not_published_to_public_navigation(): void
    {
        $legacy = $this->building(status: 'published', code: 'SIM-BLD-A');

        $this->getJson('/api/v1/buildings')
            ->assertOk()
            ->assertJsonPath('meta.total', 0)
            ->assertJsonMissing(['code' => $legacy->code]);

        $this->getJson('/api/v1/buildings/'.$legacy->getKey())->assertNotFound();
        $this->getJson('/api/v1/buildings/'.$legacy->getKey().'/graph')
            ->assertNotFound()
            ->assertJsonPath('code', 'GRAPH_NOT_PUBLISHED');
    }

    public function test_qr_resolves_only_active_published_checkpoint_without_disclosing_hash_or_token(): void
    {
        [$building, $floors, $nodes] = $this->publishedGraphFixture();
        $token = 'random-demo-checkpoint-token';
        $hash = hash('sha256', $token);
        $checkpoint = QrCheckpoint::query()->create([
            'node_id' => $nodes[0]->getKey(),
            'code_hash' => $hash,
            'label' => 'Pintu Simulasi',
            'is_active' => true,
        ]);

        $response = $this->getJson('/api/v1/qr/'.$token)
            ->assertOk()
            ->assertJsonPath('data.checkpoint_id', (string) $checkpoint->getKey())
            ->assertJsonPath('data.node_id', (string) $nodes[0]->getKey())
            ->assertJsonPath('data.floor_id', (string) $floors[0]->getKey())
            ->assertJsonPath('data.building_id', (string) $building->getKey())
            ->assertJsonMissing(['code_hash' => $hash]);

        $this->assertStringNotContainsString($token, $response->getContent());
        $this->assertStringNotContainsString($hash, $response->getContent());

        $checkpoint->update(['is_active' => false]);
        $this->getJson('/api/v1/qr/'.$token)
            ->assertNotFound()
            ->assertJsonPath('code', 'QR_NOT_FOUND');
    }

    public function test_guest_qr_resolution_returns_safe_not_found_for_unknown_code(): void
    {
        $this->getJson('/api/v1/qr/unknown-demo-code')
            ->assertNotFound()
            ->assertJsonPath('success', false)
            ->assertJsonPath('code', 'QR_NOT_FOUND');
    }

    public function test_guest_qr_resolution_is_rate_limited_before_lookup(): void
    {
        config(['unipath.qr_lookup_attempts_per_minute' => 1]);

        $this->withServerVariables(['REMOTE_ADDR' => '192.0.2.77'])
            ->getJson('/api/v1/qr/first-invalid-code')
            ->assertNotFound()
            ->assertJsonPath('code', 'QR_NOT_FOUND');

        $this->withServerVariables(['REMOTE_ADDR' => '192.0.2.77'])
            ->getJson('/api/v1/qr/second-invalid-code')
            ->assertStatus(429)
            ->assertJsonPath('success', false)
            ->assertJsonPath('code', 'RATE_LIMITED');
    }

    public function test_public_graph_fails_closed_for_invalid_cross_floor_edge(): void
    {
        [$building, , $nodes] = $this->publishedGraphFixture();
        NavigationEdge::query()->create([
            'source_node_id' => $nodes[0]->getKey(),
            'target_node_id' => $nodes[4]->getKey(),
            'distance_meters' => 1,
            'connection_type' => 'corridor',
            'is_bidirectional' => true,
            'distance_source' => 'manual',
            'is_active' => true,
        ]);

        $this->getJson('/api/v1/buildings/'.$building->getKey().'/graph')
            ->assertStatus(503)
            ->assertJsonPath('code', 'GRAPH_UNAVAILABLE')
            ->assertJsonMissingPath('data.nodes');
    }

    public function test_floorplan_is_available_only_for_published_active_floor_and_safe_image(): void
    {
        [$building, [$floor]] = $this->publishedGraphFixture(1);

        $this->get('/api/v1/buildings/'.$building->getKey().'/floors/'.$floor->getKey().'/floorplan')
            ->assertOk()
            ->assertHeader('Content-Type', 'image/png')
            ->assertHeader('Cache-Control', 'no-store, private')
            ->assertHeader('X-Content-Type-Options', 'nosniff');

        $building->update(['status' => 'draft']);
        $this->get('/api/v1/buildings/'.$building->getKey().'/floors/'.$floor->getKey().'/floorplan')
            ->assertNotFound();
    }

    public function test_simulation_svg_asset_is_supported_by_published_floorplan_endpoint(): void
    {
        [$building, [$floor]] = $this->publishedGraphFixture(1);
        $path = 'simulation/floorplans/floor-1.svg';
        $source = file_get_contents(base_path('../design/floor-plans/simulation/floor-1.svg'));
        $this->assertIsString($source);
        $floor->update(['floorplan_path' => $path]);
        Storage::disk('local')->put($path, $source);

        $response = $this->get('/api/v1/buildings/'.$building->getKey().'/floors/'.$floor->getKey().'/floorplan')
            ->assertOk()
            ->assertHeader('Content-Type', 'image/svg+xml')
            ->assertHeader('X-Content-Type-Options', 'nosniff');

        $this->assertStringContainsString('LANTAI 1', $response->getContent());
        $this->assertStringNotContainsString('code_hash', $response->getContent());
    }

    private function publishedGraphFixture(int $floorCount = 2): array
    {
        $building = $this->building(status: 'published');
        $floors = $this->floors($building, $floorCount);
        $nodes = [];
        $rooms = [];

        foreach ($floors as $index => $floor) {
            $floor->update(['floorplan_path' => 'navigation/floor-'.($index + 1).'.png']);
            Storage::disk('local')->put(
                $floor->floorplan_path,
                base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mP8/x8AAwMCAO+/pZsAAAAASUVORK5CYII='),
            );
            $room = $this->room($floor, 'SIM-R-0'.($index + 1), 'Ruang Simulasi '.($index + 1));
            $rooms[] = $room;
            $nodes[] = $this->node($floor, null, 'SIM-N-0'.(count($nodes) + 1), 0.1, 0.5);
            $nodes[] = $this->node($floor, $room, 'SIM-N-0'.(count($nodes) + 1), 0.5, 0.5);
            if ($index === 0 && $floorCount === 2) {
                $nodes[] = $this->node($floor, null, 'SIM-N-03', 0.9, 0.5);
            }
        }

        $nodes[0]->update(['node_type' => 'entrance']);
        $edges = [$this->edge($nodes[0], $nodes[1], 'corridor', true)];
        if ($floorCount === 2) {
            $edges[] = $this->edge($nodes[1], $nodes[2], 'corridor', true);
            $edges[] = $this->edge($nodes[2], $nodes[3], 'stairs', true);
            $edges[] = $this->edge($nodes[3], $nodes[4], 'corridor', true);
            $edges[] = $this->edge($nodes[4], $nodes[3], 'corridor', false);
        }

        return [$building, $floors, $nodes, $edges, $rooms];
    }

    private function building(string $status, string $code = 'TEST-BLD', string $name = 'Gedung uji'): Building
    {
        static $sequence = 0;
        $sequence++;

        $building = Building::query()->create([
            'code' => $code.'-'.$sequence,
            'name' => $name.' '.$sequence,
            'description' => 'Data fixture simulasi untuk pengujian.',
            'latitude' => 0,
            'longitude' => 0,
            'status' => $status,
            'published_at' => $status === 'published' ? now() : null,
            'graph_version' => 1,
        ]);

        if ($status === 'published' && ! str_starts_with($building->code, Building::LEGACY_NAVIGATION_PREFIX)) {
            $building->forceFill(['coordinates_verified_at' => now()])->save();
        }

        return $building;
    }

    private function floors(Building $building, int $count = 1): array
    {
        $floors = [];
        for ($number = 1; $number <= $count; $number++) {
            $floors[] = Floor::query()->create([
                'building_id' => $building->getKey(),
                'floor_number' => $number,
                'label' => 'Lantai Simulasi '.$number,
                'floorplan_path' => null,
                'width_m' => 36,
                'height_m' => 20,
                'is_active' => true,
            ]);
        }

        return $floors;
    }

    private function room(Floor $floor, string $code, string $name): Room
    {
        return Room::query()->create([
            'floor_id' => $floor->getKey(),
            'code' => $code,
            'name' => $name,
            'room_type' => 'classroom',
            'capacity' => null,
            'operational_status' => 'open',
            'is_active' => true,
        ]);
    }

    private function node(Floor $floor, ?Room $room, string $code, float $x, float $y): NavigationNode
    {
        return NavigationNode::query()->create([
            'floor_id' => $floor->getKey(),
            'room_id' => $room?->getKey(),
            'code' => $code,
            'name' => $code,
            'node_type' => $room ? 'room' : 'corridor',
            'x_normalized' => $x,
            'y_normalized' => $y,
            'is_active' => true,
        ]);
    }

    private function edge(NavigationNode $source, NavigationNode $target, string $type, bool $active): NavigationEdge
    {
        return NavigationEdge::query()->create([
            'source_node_id' => $source->getKey(),
            'target_node_id' => $target->getKey(),
            'distance_meters' => 5,
            'connection_type' => $type,
            'is_bidirectional' => true,
            'distance_source' => 'manual',
            'is_active' => $active,
        ]);
    }
}
