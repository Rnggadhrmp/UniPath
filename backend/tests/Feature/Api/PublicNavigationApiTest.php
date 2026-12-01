<?php

namespace Tests\Feature\Api;

use App\Models\Building;
use App\Models\Floor;
use App\Models\NavigationEdge;
use App\Models\NavigationNode;
use App\Models\QrCheckpoint;
use App\Models\Room;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class PublicNavigationApiTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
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
        $this->getJson('/api/v1/buildings/1')->assertNotFound();
        $this->getJson('/api/v1/buildings/1/graph')
            ->assertNotFound()
            ->assertJsonPath('code', 'GRAPH_NOT_PUBLISHED');
        $this->getJson('/api/v1/qr/'.$draftToken)
            ->assertNotFound()
            ->assertJsonPath('code', 'QR_NOT_FOUND');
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
            ->assertJsonMissingPath('data.nodes.0.code')
            ->assertJsonMissingPath('data.edges.0.distance_source');

        $this->assertCount(5, $response->json('data.nodes'));
        $this->assertCount(3, $response->json('data.edges'));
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
        $published = $this->building(status: 'published', code: 'TEST-BLD-PUB', name: 'Gedung terverifikasi');
        [$floor] = $this->floors($published);
        $room = $this->room($floor, 'SIM-R-01', 'Published Laboratory');
        $node = $this->node($floor, $room, 'SIM-N-01', 0.25, 0.25);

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
        $building = $this->building(status: 'published');
        [$floor] = $this->floors($building);
        $floor->update(['floorplan_path' => 'navigation/floor-1.png']);
        Storage::disk('local')->put('navigation/floor-1.png', base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mP8/x8AAwMCAO+/pZsAAAAASUVORK5CYII='));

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
        $building = $this->building(status: 'published');
        [$floor] = $this->floors($building);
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

    private function publishedGraphFixture(): array
    {
        $building = $this->building(status: 'published');
        $floors = $this->floors($building, 2);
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
            if ($index === 0) {
                $nodes[] = $this->node($floor, null, 'SIM-N-03', 0.9, 0.5);
            }
        }

        $edges = [
            $this->edge($nodes[0], $nodes[1], 'corridor', true),
            $this->edge($nodes[1], $nodes[2], 'corridor', false),
            $this->edge($nodes[2], $nodes[3], 'stairs', true),
            $this->edge($nodes[3], $nodes[4], 'corridor', true),
            $this->edge($nodes[4], $nodes[3], 'corridor', false),
        ];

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
