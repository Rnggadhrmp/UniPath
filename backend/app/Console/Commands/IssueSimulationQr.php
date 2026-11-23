<?php

namespace App\Console\Commands;

use App\Support\Qr\OfflineQrSvgEncoder;
use App\Support\Security\PrivateQrDirectoryFailure;
use App\Support\Security\WindowsDirectoryAclGuard;
use Illuminate\Console\Command;
use Illuminate\Database\Connection;
use Illuminate\Support\Facades\DB;
use RuntimeException;
use Throwable;

class IssueSimulationQr extends Command
{
    protected $signature = 'unipath:issue-simulation-qr
        {room_code : Explicit simulation room code, for example FTK-001}
        {--apply : Rotate the selected checkpoint token}
        {--confirm= : Must exactly match the selected room code when applying}';

    protected $description = 'Preview or issue a new QR payload for one published UniPath simulation checkpoint.';

    public function __construct(
        private readonly OfflineQrSvgEncoder $qrEncoder,
        private readonly WindowsDirectoryAclGuard $aclGuard,
    ) {
        parent::__construct();
    }

    public function handle(): int
    {
        $roomCode = strtoupper(trim((string) $this->argument('room_code')));

        if (! preg_match('/^FTK-(?:00[1-9]|012)$/', $roomCode)) {
            $this->error('Target ditolak. Gunakan satu kode ruang simulasi FTK-001 sampai FTK-012.');

            return self::FAILURE;
        }

        if (! $this->environmentAndDatabaseAreAllowed()) {
            $this->error('Target lingkungan/database ditolak. Perintah ini hanya untuk local MySQL UniPath atau SQLite testing.');

            return self::FAILURE;
        }

        $target = $this->findTarget(DB::connection(), $roomCode, false);

        if ($target === null) {
            $this->error('Checkpoint target tidak tunggal atau tidak memenuhi validasi SIM-BLD-A published/Graph V2.');

            return self::FAILURE;
        }

        $this->line('Target: SIM-BLD-A / '.$target->building_name.' / lantai '.$target->floor_number);
        $this->line('Ruang simulasi: '.$target->room_code.' — '.$target->room_name);
        $this->line('Checkpoint aktif ditemukan; ID, node_id, status, graf, dan relasi akan dipertahankan.');

        if (! $this->option('apply')) {
            $this->info('PREVIEW ONLY: tidak ada perubahan database atau file.');

            return self::SUCCESS;
        }

        if (! hash_equals($roomCode, (string) $this->option('confirm'))) {
            $this->error('Apply ditolak. Ulangi dengan --confirm='.$roomCode.' setelah persetujuan operator terpisah.');

            return self::FAILURE;
        }

        $artifactPaths = [];
        $tokenHash = null;
        $checkpointId = (int) $target->checkpoint_id;
        $databaseWriteAttempted = false;
        $failureStage = 'directory';

        try {
            $directory = $this->preparePrivateOutputDirectory();
            $token = bin2hex(random_bytes(32));
            $failureStage = 'encoder';
            $svg = $this->qrEncoder->encode($token, $roomCode);
            $failureStage = 'artifact-write';
            $this->writePrivateArtifacts($directory, $roomCode, $token, $svg, $artifactPaths);
            $tokenHash = hash('sha256', $token);
            unset($token);

            $databaseWriteAttempted = true;
            $failureStage = 'database-transaction';
            DB::transaction(function () use ($roomCode, $target, $tokenHash): void {
                $locked = $this->findTarget(DB::connection(), $roomCode, true);

                if ($locked === null || (int) $locked->checkpoint_id !== (int) $target->checkpoint_id ||
                    (int) $locked->node_id !== (int) $target->node_id) {
                    throw new RuntimeException('Target berubah sejak preview; transaksi dibatalkan.');
                }

                $updated = DB::table('qr_checkpoints')
                    ->where('id', $locked->checkpoint_id)
                    ->where('node_id', $locked->node_id)
                    ->where('is_active', true)
                    ->update(['code_hash' => $tokenHash, 'updated_at' => now()]);

                if ($updated !== 1) {
                    throw new RuntimeException('Checkpoint tidak berhasil diperbarui secara tunggal.');
                }
            });
        } catch (Throwable $exception) {
            if ($failureStage === 'directory') {
                $failureStage = 'directory-'.($exception instanceof PrivateQrDirectoryFailure
                    ? $exception->category
                    : 'internal');
            }
            $databaseHasIssuedHash = null;
            if ($tokenHash !== null) {
                try {
                    $databaseHasIssuedHash = DB::table('qr_checkpoints')
                        ->where('id', $checkpointId)
                        ->where('code_hash', $tokenHash)
                        ->exists();
                } catch (Throwable) {
                    // Keep the private artifact if commit outcome cannot be checked.
                }
            }

            if (! $databaseWriteAttempted || $databaseHasIssuedHash === false) {
                foreach ($artifactPaths as $path) {
                    if (is_file($path)) {
                        @unlink($path);
                    }
                }
            }

            $this->error('Penerbitan gagal pada tahap '.$failureStage.' atau hasil commit belum pasti. Payload tidak ditampilkan.');
            foreach ($artifactPaths as $path) {
                if (is_file($path)) {
                    $this->line('Artefak privat dipertahankan untuk rekonsiliasi operator: '.$path);
                }
            }

            return self::FAILURE;
        }

        $this->info('ISSUED: token checkpoint telah dirotasi. QR lama untuk titik ini sekarang tidak valid.');
        $this->line('Payload privat tersimpan di: '.$artifactPaths['payload']);
        $this->line('Gambar QR SVG privat tersimpan di: '.$artifactPaths['svg']);
        $this->line('Tampilkan file SVG lokal untuk demo; jangan pindahkan artefak privat ke repository atau log.');

        return self::SUCCESS;
    }

    private function environmentAndDatabaseAreAllowed(): bool
    {
        $environment = app()->environment();
        $connection = DB::connection();
        $driver = $connection->getDriverName();

        if ($driver === 'sqlite') {
            return $environment === 'testing' && $connection->getDatabaseName() === ':memory:';
        }

        if ($driver !== 'mysql' || $environment !== 'local') {
            return false;
        }

        $config = $connection->getConfig();

        if (($config['host'] ?? null) !== '127.0.0.1'
            || (string) ($config['port'] ?? '') !== '3306'
            || ($config['database'] ?? null) !== 'unipath_db') {
            return false;
        }

        try {
            $identity = $connection->selectOne('select database() as current_database, @@port as server_port');
        } catch (Throwable) {
            return false;
        }

        return ($identity->current_database ?? null) === 'unipath_db'
            && (int) ($identity->server_port ?? 0) === 3306;
    }

    /** Select metadata only; code_hash is deliberately never read. */
    private function findTarget(Connection $connection, string $roomCode, bool $lock): ?object
    {
        $query = $connection->table('buildings as b')
            ->join('floors as f', 'f.building_id', '=', 'b.id')
            ->join('rooms as r', 'r.floor_id', '=', 'f.id')
            ->join('navigation_nodes as n', 'n.room_id', '=', 'r.id')
            ->join('qr_checkpoints as q', 'q.node_id', '=', 'n.id')
            ->where('b.code', 'SIM-BLD-A')
            ->where('b.status', 'published')
            ->where('b.graph_version', 3)
            ->whereNull('b.deleted_at')
            ->where('f.is_active', true)
            ->whereNull('f.deleted_at')
            ->where('r.code', $roomCode)
            ->where('r.is_active', true)
            ->whereNull('r.deleted_at')
            ->where('n.is_active', true)
            ->whereNull('n.deleted_at')
            ->where('q.is_active', true)
            ->select([
                'b.id as building_id', 'b.code as building_code', 'b.name as building_name', 'b.graph_version',
                'f.id as floor_id', 'f.floor_number', 'r.id as room_id', 'r.code as room_code', 'r.name as room_name',
                'n.id as node_id', 'q.id as checkpoint_id', 'q.is_active as checkpoint_active',
            ]);

        if ($lock) {
            $query->lockForUpdate();
        }

        $rows = $query->get();

        return $rows->count() === 1 ? $rows->first() : null;
    }

    private function preparePrivateOutputDirectory(): string
    {
        $localAppData = getenv('LOCALAPPDATA');

        if (! is_string($localAppData) || trim($localAppData) === '' || ! is_dir($localAppData)) {
            throw new PrivateQrDirectoryFailure('profile-unavailable');
        }

        $base = realpath(base_path());
        $profile = realpath($localAppData);
        if ($base === false || $profile === false || $this->isWithin($profile, $base)) {
            throw new PrivateQrDirectoryFailure('path-policy');
        }

        $container = $profile.DIRECTORY_SEPARATOR.'UniPath';
        $directory = $container.DIRECTORY_SEPARATOR.'qr-issuance';
        $containerCreated = false;
        $directoryCreated = false;

        try {
            if (! is_dir($container)) {
                $containerCreated = $this->createPrivateDirectory($container);
            }

            if (! is_dir($directory)) {
                $directoryCreated = $this->createPrivateDirectory($directory);
            }

            $resolvedDirectory = realpath($directory);
            if ($resolvedDirectory === false || $this->isWithin($resolvedDirectory, $base) || ! $this->isWithin($resolvedDirectory, $profile)) {
                throw new PrivateQrDirectoryFailure('path-policy');
            }

            // The directory inherits its local profile ACL. Inspect the actual
            // child ACL after creation and before any token or file is created.
            $this->aclGuard->assertRestricted($resolvedDirectory);

            return $resolvedDirectory;
        } catch (Throwable $exception) {
            if ($directoryCreated) {
                @rmdir($directory);
            }
            if ($containerCreated) {
                @rmdir($container);
            }

            throw $exception;
        }
    }

    private function createPrivateDirectory(string $path): bool
    {
        $warning = null;
        set_error_handler(static function (int $severity, string $message) use (&$warning): bool {
            $warning = $message;

            return true;
        });

        try {
            $created = mkdir($path, 0700);
        } catch (Throwable) {
            throw new PrivateQrDirectoryFailure('creation-failed');
        } finally {
            restore_error_handler();
        }

        if ($created) {
            return true;
        }

        // Another process may have created the directory after our first check.
        if (is_dir($path)) {
            return false;
        }

        if (file_exists($path)) {
            throw new PrivateQrDirectoryFailure('target-conflict');
        }

        $message = strtolower((string) $warning);
        if (str_contains($message, 'permission denied') || str_contains($message, 'access is denied') || str_contains($message, 'operation not permitted')) {
            throw new PrivateQrDirectoryFailure('permission-denied');
        }

        if (str_contains($message, 'no such file') || str_contains($message, 'cannot find the path') || str_contains($message, 'invalid path')) {
            throw new PrivateQrDirectoryFailure('invalid-path');
        }

        throw new PrivateQrDirectoryFailure('creation-failed');
    }

    /** @param array{payload?: string, svg?: string} $createdPaths */
    private function writePrivateArtifacts(string $directory, string $roomCode, string $token, string $svg, array &$createdPaths): void
    {
        $artifactId = now()->format('Ymd-His').'-'.bin2hex(random_bytes(8));
        $payloadPath = $directory.DIRECTORY_SEPARATOR.$roomCode.'-'.$artifactId.'.qrpayload';
        $svgPath = $directory.DIRECTORY_SEPARATOR.$roomCode.'-'.$artifactId.'.svg';
        $createdPaths = [];

        try {
            $this->writeExclusiveFile($payloadPath, $token);
            $createdPaths['payload'] = $payloadPath;
            $this->writeExclusiveFile($svgPath, $svg);
            $createdPaths['svg'] = $svgPath;
        } catch (Throwable $exception) {
            foreach ($createdPaths as $path) {
                if (is_file($path)) {
                    @unlink($path);
                }
            }

            throw $exception;
        }
    }

    private function writeExclusiveFile(string $path, string $contents): void
    {
        $handle = @fopen($path, 'xb');

        if ($handle === false) {
            throw new RuntimeException('Unable to create a new private QR artifact.');
        }

        try {
            $offset = 0;
            $length = strlen($contents);
            while ($offset < $length) {
                $written = fwrite($handle, substr($contents, $offset));
                if ($written === false || $written === 0) {
                    throw new RuntimeException('Unable to write the complete private QR artifact.');
                }
                $offset += $written;
            }

            if (! fflush($handle)) {
                throw new RuntimeException('Unable to flush the private QR artifact.');
            }

            if (function_exists('fsync')) {
                fsync($handle);
            }
        } catch (Throwable $exception) {
            fclose($handle);
            @unlink($path);
            throw $exception;
        }

        fclose($handle);

        if (DIRECTORY_SEPARATOR !== '\\') {
            @chmod($path, 0600);
        }
    }

    private function isWithin(string $path, string $parent): bool
    {
        $path = rtrim(str_replace('\\', '/', $path), '/');
        $parent = rtrim(str_replace('\\', '/', $parent), '/');

        if (DIRECTORY_SEPARATOR === '\\') {
            $path = strtolower($path);
            $parent = strtolower($parent);
        }

        return $path === $parent || str_starts_with($path, $parent.'/');
    }
}
