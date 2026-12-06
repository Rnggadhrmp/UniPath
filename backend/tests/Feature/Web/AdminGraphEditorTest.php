<?php

namespace Tests\Feature\Web;

use App\Models\Building;
use App\Models\Floor;
use App\Models\NavigationNode;
use App\Models\User;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class AdminGraphEditorTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
        Storage::fake('local');

        Schema::create('buildings', function (Blueprint $table): void {
            $table->id();
            $table->string('code');
            $table->string('name');
            $table->string('status');
            $table->timestamp('published_at')->nullable();
            $table->unsignedInteger('graph_version')->default(1);
            $table->timestamps();
            $table->softDeletes();
        });
        Schema::create('floors', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('building_id');
            $table->string('label');
            $table->string('floorplan_path')->nullable();
            $table->boolean('is_active')->default(false);
            $table->timestamps();
            $table->softDeletes();
        });
        Schema::create('rooms', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('floor_id');
            $table->string('name');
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
            $table->boolean('is_active')->default(false);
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
        Schema::create('qr_checkpoints', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('node_id');
        });
    }

    public function test_empty_plan_and_editor_access_guards(): void
    {
        [$building, $floor] = $this->location();
        $page = route('admin.buildings.floors.editor', [$building, $floor]);
        $save = route('admin.buildings.floors.editor.save', [$building, $floor]);
        $this->get($page)->assertRedirect(route('admin.login'));
        $this->signIn('student');
        $this->postJson($save)->assertForbidden();
        $this->signIn();
        $this->get($page)->assertOk()
            ->assertSee('Denah raster belum tersedia')
            ->assertSee(route('admin.buildings.floors.show', [$building, $floor]), false)
            ->assertDontSee('id="graph-editor"', false);
        $this->postJson($save)->assertConflict();

        $building->update(['status' => 'published', 'published_at' => now()]);
        $this->get($page)->assertForbidden();
        $this->postJson($save)->assertForbidden();
        $building->update(['code' => 'SIM-ARSIP', 'status' => 'draft', 'published_at' => null]);
        $this->postJson($save)->assertForbidden();
        $this->assertSame(1, $building->fresh()->graph_version);
    }

    public function test_bounds_and_revision_protect_draft_edits(): void
    {
        $this->signIn();
        [$building, $floor] = $this->location(true);
        $save = route('admin.buildings.floors.editor.save', [$building, $floor]);
        $payload = [
            'revision' => $this->revision($building, $floor),
            'kind' => 'node', 'code' => 'A', 'node_type' => 'corridor',
            'x_normalized' => '0.000000', 'y_normalized' => '1.000000',
        ];

        $this->postJson($save, array_replace($payload, ['x_normalized' => '-0.000001']))
            ->assertUnprocessable()->assertJsonValidationErrors('x_normalized');
        $this->assertSame(1, $building->fresh()->graph_version);
        $this->postJson($save, $payload)->assertOk();
        $node = NavigationNode::query()->sole();
        $this->assertSame('0.000000', $node->x_normalized);
        $this->assertSame('1.000000', $node->y_normalized);
        $this->assertFalse($node->is_active);
        $this->assertSame(2, $building->fresh()->graph_version);
        $this->postJson($save, $payload)->assertConflict();
        $this->postJson($save, array_replace($payload, [
            'id' => $node->id, 'revision' => $this->revision($building, $floor),
        ]))->assertOk();
        $this->assertSame(2, $building->fresh()->graph_version);
        $this->assertSame('draft', $building->fresh()->status);
    }

    public function test_edges_reject_foreign_nodes_self_connections_and_reverse_duplicates(): void
    {
        $this->signIn();
        [$building, $floor] = $this->location(true);
        [$other, $otherFloor] = $this->location();
        $source = $this->node($floor, 'A');
        $target = $this->node($floor, 'B');
        $foreign = $this->node($otherFloor, 'C');
        $save = route('admin.buildings.floors.editor.save', [$building, $floor]);
        $payload = [
            'revision' => $this->revision($building, $floor),
            'kind' => 'edge', 'source_node_id' => $source->id, 'target_node_id' => $target->id,
            'connection_type' => 'corridor', 'distance_meters' => '1.125', 'is_bidirectional' => '1',
        ];

        $this->postJson($save, array_replace($payload, ['target_node_id' => $foreign->id]))
            ->assertUnprocessable()->assertJsonValidationErrors('target_node_id');
        $this->postJson($save, array_replace($payload, ['target_node_id' => $source->id]))
            ->assertUnprocessable()->assertJsonValidationErrors('target_node_id');
        $this->postJson($save, array_replace($payload, ['distance_meters' => '1.2345']))
            ->assertUnprocessable()->assertJsonValidationErrors('distance_meters');
        $this->postJson(route('admin.buildings.floors.editor.save', [$other, $floor]), $payload)
            ->assertNotFound();
        $this->postJson($save, $payload)->assertOk();
        $this->postJson($save, array_replace($payload, [
            'revision' => $this->revision($building, $floor),
            'source_node_id' => $target->id, 'target_node_id' => $source->id,
        ]))->assertUnprocessable()->assertJsonValidationErrors('target_node_id');
        $this->assertDatabaseCount('navigation_edges', 1);
        $this->assertSame(2, $building->fresh()->graph_version);
    }

    private function revision(Building $building, Floor $floor): string
    {
        return $this->get(route('admin.buildings.floors.editor', [$building, $floor]))
            ->assertOk()->assertSee('Pilih tujuan pada denah')->viewData('revision');
    }

    private function location(bool $withPlan = false): array
    {
        $building = Building::create(['code' => 'TEST', 'name' => 'Uji', 'status' => 'draft', 'graph_version' => 1]);
        $path = $withPlan ? 'editor-test.png' : null;
        if ($path !== null) {
            Storage::disk('local')->put($path, base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mP8/x8AAwMCAO+a5ioAAAAASUVORK5CYII='));
        }

        return [$building, $building->floors()->create(['label' => 'Lantai', 'floorplan_path' => $path, 'is_active' => false])];
    }

    private function node(Floor $floor, string $code): NavigationNode
    {
        return $floor->navigationNodes()->create(['code' => $code, 'node_type' => 'corridor', 'x_normalized' => 0, 'y_normalized' => 0]);
    }

    private function signIn(string $role = 'admin'): void
    {
        $this->actingAs(new User(['name' => 'Akun uji', 'role' => $role, 'is_active' => true]), 'admin');
    }
}
