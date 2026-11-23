<?php

namespace Tests\Feature\Console;

use App\Support\Qr\OfflineQrSvgEncoder;
use App\Support\Security\WindowsDirectoryAclGuard;
use chillerlan\QRCode\QRCode;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class IssueSimulationQrTest extends TestCase
{
    use RefreshDatabase;

    private string $localAppData;

    private int $checkpointId;

    private int $nodeId;

    private int $buildingId;

    private string $oldLocalAppData;

    protected function setUp(): void
    {
        parent::setUp();

        $this->oldLocalAppData = (string) (getenv('LOCALAPPDATA') ?: '');
        $this->localAppData = sys_get_temp_dir().DIRECTORY_SEPARATOR.'unipath-qr-test-'.bin2hex(random_bytes(6));
        mkdir($this->localAppData, 0700, true);
        putenv('LOCALAPPDATA='.$this->localAppData);
        $_ENV['LOCALAPPDATA'] = $this->localAppData;
        $_SERVER['LOCALAPPDATA'] = $this->localAppData;
        $this->app->instance(WindowsDirectoryAclGuard::class, new WindowsDirectoryAclGuard(
            fn (string $path): array => $this->safeAclRules(),
        ));

        $now = now();
        $this->buildingId = DB::table('buildings')->insertGetId([
            'code' => 'SIM-BLD-A', 'name' => 'Gedung Simulasi A', 'description' => 'SIMULASI',
            'latitude' => 0, 'longitude' => 0, 'status' => 'published', 'published_at' => $now,
            'graph_version' => 3, 'created_at' => $now, 'updated_at' => $now,
        ]);
        $floorId = DB::table('floors')->insertGetId([
            'building_id' => $this->buildingId, 'floor_number' => 1, 'label' => 'Lantai 1',
            'floorplan_path' => 'simulation/v2/floor-1.svg', 'width_m' => 70, 'height_m' => 46.667,
            'is_active' => true, 'created_at' => $now, 'updated_at' => $now,
        ]);
        $roomId = DB::table('rooms')->insertGetId([
            'floor_id' => $floorId, 'code' => 'FTK-001', 'name' => 'Ruang Multimedia', 'room_type' => 'other',
            'operational_status' => 'open', 'is_active' => true, 'created_at' => $now, 'updated_at' => $now,
        ]);
        $this->nodeId = DB::table('navigation_nodes')->insertGetId([
            'floor_id' => $floorId, 'room_id' => $roomId, 'code' => 'SIM-N-01', 'name' => 'Ruang Multimedia',
            'node_type' => 'room', 'x_normalized' => 0.14, 'y_normalized' => 0.5,
            'is_active' => true, 'created_at' => $now, 'updated_at' => $now,
        ]);
        $this->checkpointId = DB::table('qr_checkpoints')->insertGetId([
            'node_id' => $this->nodeId, 'code_hash' => hash('sha256', 'isolated-existing-test-token'),
            'label' => 'QR simulasi', 'is_active' => true, 'created_at' => $now, 'updated_at' => $now,
        ]);
    }

    protected function tearDown(): void
    {
        putenv('LOCALAPPDATA='.$this->oldLocalAppData);
        $_ENV['LOCALAPPDATA'] = $this->oldLocalAppData;
        $_SERVER['LOCALAPPDATA'] = $this->oldLocalAppData;
        $this->removeTestDirectory($this->localAppData);

        parent::tearDown();
    }

    public function test_preview_is_read_only_and_does_not_create_payload_artifact(): void
    {
        $before = DB::table('qr_checkpoints')->where('id', $this->checkpointId)->value('code_hash');

        $this->artisan('unipath:issue-simulation-qr FTK-001')
            ->expectsOutputToContain('PREVIEW ONLY')
            ->assertExitCode(0);
        $this->assertSame($before, DB::table('qr_checkpoints')->where('id', $this->checkpointId)->value('code_hash'));
        $this->assertDirectoryDoesNotExist($this->localAppData.DIRECTORY_SEPARATOR.'UniPath');
    }

    public function test_apply_requires_explicit_matching_confirmation(): void
    {
        $exitCode = Artisan::call('unipath:issue-simulation-qr', [
            'room_code' => 'FTK-001', '--apply' => true, '--confirm' => 'FTK-002',
        ]);

        $this->assertSame(1, $exitCode);
        $this->assertStringContainsString('Apply ditolak', Artisan::output());
        $this->assertDirectoryDoesNotExist($this->localAppData.DIRECTORY_SEPARATOR.'UniPath');
    }

    public function test_offline_svg_encoder_creates_a_decodable_qr_with_external_simulation_labels(): void
    {
        $testOnlyPayload = str_repeat('a', 64);
        $svg = app(OfflineQrSvgEncoder::class)->encode($testOnlyPayload, 'FTK-001');
        $document = new \DOMDocument;
        $this->assertTrue($document->loadXML($svg, LIBXML_NONET | LIBXML_NOBLANKS));

        $image = $document->getElementsByTagName('image')->item(0);
        $this->assertNotNull($image);
        $href = $image->getAttribute('href');
        $this->assertStringStartsWith('data:image/png;base64,', $href);
        $png = base64_decode(substr($href, strlen('data:image/png;base64,')), true);
        $this->assertIsString($png);

        $decodedPayload = (new QRCode)->readFromBlob($png)->data;
        $this->assertSame($testOnlyPayload, $decodedPayload);
        $this->assertStringNotContainsString($testOnlyPayload, $svg);
        $this->assertStringContainsString('FTK-001', $svg);
        $this->assertStringContainsString('SIMULASI', $svg);
    }

    public function test_missing_or_non_simulation_room_target_is_rejected_without_writes(): void
    {
        $before = DB::table('qr_checkpoints')->where('id', $this->checkpointId)->value('code_hash');

        $exitCode = Artisan::call('unipath:issue-simulation-qr', ['room_code' => 'FTK-002']);

        $this->assertSame(1, $exitCode);
        $this->assertSame($before, DB::table('qr_checkpoints')->where('id', $this->checkpointId)->value('code_hash'));
        $this->assertDirectoryDoesNotExist($this->localAppData.DIRECTORY_SEPARATOR.'UniPath');
    }

    public function test_apply_rotates_only_the_selected_hash_and_preserves_ids_and_graph(): void
    {
        $oldHash = DB::table('qr_checkpoints')->where('id', $this->checkpointId)->value('code_hash');
        $roomId = DB::table('navigation_nodes')->where('id', $this->nodeId)->value('room_id');

        $exitCode = Artisan::call('unipath:issue-simulation-qr', [
            'room_code' => 'FTK-001', '--apply' => true, '--confirm' => 'FTK-001',
        ]);
        $output = Artisan::output();

        $this->assertSame(0, $exitCode, $output);
        $this->assertStringContainsString('ISSUED', $output);
        $this->assertStringNotContainsString('code_hash', $output);
        $this->assertStringNotContainsString('isolated-existing-test-token', $output);

        $checkpoint = DB::table('qr_checkpoints')->where('id', $this->checkpointId)->first();
        $this->assertSame($this->nodeId, (int) $checkpoint->node_id);
        $this->assertSame(1, (int) $checkpoint->is_active);
        $this->assertNotSame($oldHash, $checkpoint->code_hash);
        $this->assertMatchesRegularExpression('/^[a-f0-9]{64}$/', $checkpoint->code_hash);
        $this->assertSame($roomId, DB::table('navigation_nodes')->where('id', $this->nodeId)->value('room_id'));
        $this->assertSame(3, (int) DB::table('buildings')->where('id', $this->buildingId)->value('graph_version'));
        $this->assertSame('published', DB::table('buildings')->where('id', $this->buildingId)->value('status'));

        preg_match('/Payload privat tersimpan di: (.+)/', $output, $matches);
        $this->assertNotEmpty($matches[1] ?? null);
        $payloadPath = trim($matches[1]);
        $this->assertFileExists($payloadPath);
        $payload = file_get_contents($payloadPath);
        $this->assertIsString($payload);
        $this->assertSame($checkpoint->code_hash, hash('sha256', $payload));

        preg_match('/Gambar QR SVG privat tersimpan di: (.+)/', $output, $svgMatches);
        $this->assertNotEmpty($svgMatches[1] ?? null);
        $svgPath = trim($svgMatches[1]);
        $this->assertFileExists($svgPath);
        $svg = file_get_contents($svgPath);
        $this->assertIsString($svg);
        $document = new \DOMDocument;
        $this->assertTrue($document->loadXML($svg, LIBXML_NONET | LIBXML_NOBLANKS));
        $href = $document->getElementsByTagName('image')->item(0)?->getAttribute('href');
        $this->assertIsString($href);
        $png = base64_decode(substr($href, strlen('data:image/png;base64,')), true);
        $this->assertIsString($png);
        $decodedPayload = (new QRCode)->readFromBlob($png)->data;
        $this->assertSame($payload, $decodedPayload);
        $this->assertSame($checkpoint->code_hash, hash('sha256', $decodedPayload));
        $this->assertStringNotContainsString($payload, $output);
        $this->assertStringNotContainsString($payload, $svg);
        $this->assertStringNotContainsString($payload, basename($payloadPath));
        $this->assertStringNotContainsString($payload, basename($svgPath));
    }

    public function test_encoder_failure_does_not_rotate_database_or_leave_artifacts(): void
    {
        $before = DB::table('qr_checkpoints')->where('id', $this->checkpointId)->value('code_hash');
        $this->app->instance(OfflineQrSvgEncoder::class, new class extends OfflineQrSvgEncoder
        {
            public function encode(string $token, string $roomCode): string
            {
                throw new \RuntimeException('isolated encoder failure');
            }
        });

        $exitCode = Artisan::call('unipath:issue-simulation-qr', [
            'room_code' => 'FTK-001', '--apply' => true, '--confirm' => 'FTK-001',
        ]);

        $this->assertSame(1, $exitCode);
        $this->assertStringNotContainsString('isolated encoder failure', Artisan::output());
        $this->assertSame($before, DB::table('qr_checkpoints')->where('id', $this->checkpointId)->value('code_hash'));
        $this->assertSame([], $this->listFiles($this->localAppData.DIRECTORY_SEPARATOR.'UniPath'.DIRECTORY_SEPARATOR.'qr-issuance'));
    }

    public function test_acl_probe_failure_fails_closed_before_token_or_database_write(): void
    {
        $before = DB::table('qr_checkpoints')->where('id', $this->checkpointId)->value('code_hash');
        $this->app->instance(WindowsDirectoryAclGuard::class, new WindowsDirectoryAclGuard(
            static function (): array {
                throw new \RuntimeException('isolated ACL probe failure');
            },
        ));

        $this->artisan('unipath:issue-simulation-qr FTK-001 --apply --confirm=FTK-001')
            ->expectsOutputToContain('directory-acl-check-failed')
            ->assertExitCode(1);
        $this->assertSame($before, DB::table('qr_checkpoints')->where('id', $this->checkpointId)->value('code_hash'));
        $this->assertSame([], $this->listFiles($this->localAppData.DIRECTORY_SEPARATOR.'UniPath'.DIRECTORY_SEPARATOR.'qr-issuance'));
    }

    public function test_directory_creation_conflict_is_reported_safely_and_preserved(): void
    {
        $conflict = $this->localAppData.DIRECTORY_SEPARATOR.'UniPath';
        file_put_contents($conflict, 'isolated non-secret test fixture');

        $this->artisan('unipath:issue-simulation-qr FTK-001 --apply --confirm=FTK-001')
            ->expectsOutputToContain('directory-target-conflict')
            ->assertExitCode(1);
        $this->assertFileExists($conflict);
    }

    public function test_output_directory_inside_repository_is_rejected_before_token_creation(): void
    {
        $before = DB::table('qr_checkpoints')->where('id', $this->checkpointId)->value('code_hash');
        putenv('LOCALAPPDATA='.base_path());
        $_ENV['LOCALAPPDATA'] = base_path();
        $_SERVER['LOCALAPPDATA'] = base_path();

        $exitCode = Artisan::call('unipath:issue-simulation-qr', [
            'room_code' => 'FTK-001', '--apply' => true, '--confirm' => 'FTK-001',
        ]);

        $this->assertSame(1, $exitCode);
        $this->assertSame($before, DB::table('qr_checkpoints')->where('id', $this->checkpointId)->value('code_hash'));
        $this->assertStringNotContainsString('token', Artisan::output());
    }

    public function test_update_failure_rolls_back_and_removes_only_the_new_payload(): void
    {
        $before = DB::table('qr_checkpoints')->where('id', $this->checkpointId)->value('code_hash');
        DB::statement("CREATE TRIGGER reject_qr_rotation BEFORE UPDATE ON qr_checkpoints BEGIN SELECT RAISE(ABORT, 'isolated test failure'); END");

        $exitCode = Artisan::call('unipath:issue-simulation-qr', [
            'room_code' => 'FTK-001', '--apply' => true, '--confirm' => 'FTK-001',
        ]);

        $this->assertSame(1, $exitCode);
        $this->assertStringNotContainsString('isolated test failure', Artisan::output());
        $this->assertSame($before, DB::table('qr_checkpoints')->where('id', $this->checkpointId)->value('code_hash'));
        $payloadDirectory = $this->localAppData.DIRECTORY_SEPARATOR.'UniPath'.DIRECTORY_SEPARATOR.'qr-issuance';
        $payloads = is_dir($payloadDirectory) ? array_diff(scandir($payloadDirectory), ['.', '..']) : [];
        $this->assertSame([], array_values($payloads));
        DB::statement('DROP TRIGGER reject_qr_rotation');
    }

    public function test_non_testing_sqlite_target_is_rejected_before_lookup(): void
    {
        $this->app['env'] = 'local';

        $exitCode = Artisan::call('unipath:issue-simulation-qr', ['room_code' => 'FTK-001']);

        $this->assertSame(1, $exitCode);
        $this->assertStringContainsString('Target lingkungan/database ditolak', Artisan::output());
    }

    private function removeTestDirectory(string $path): void
    {
        if (! is_dir($path)) {
            return;
        }

        foreach (new \FilesystemIterator($path) as $entry) {
            if ($entry->isDir() && ! $entry->isLink()) {
                $this->removeTestDirectory($entry->getPathname());
            } else {
                @unlink($entry->getPathname());
            }
        }

        @rmdir($path);
    }

    /** @return list<array{sid: string, access: string, rights: int, inherited: bool}> */
    private function safeAclRules(): array
    {
        return [[
            'sid' => 'S-1-5-21-100-200-300-1000',
            'access' => 'Allow',
            'rights' => 2032127,
            'inherited' => false,
        ]];
    }

    /** @return list<string> */
    private function listFiles(string $path): array
    {
        if (! is_dir($path)) {
            return [];
        }

        return array_values(array_diff(scandir($path), ['.', '..']));
    }
}
