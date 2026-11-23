<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Database\Connection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use RuntimeException;
use Throwable;

class RenumberSimulationStudents extends Command
{
    private const STUDENT_COUNT = 30;

    private const FIRST_LOGIN_ID = 24343001;

    private const CONFIRMATION = 'SIMULATED-STUDENTS-30';

    protected $signature = 'unipath:renumber-simulation-students
        {--apply : Terapkan perubahan hanya pada cohort mahasiswa simulasi}
        {--confirm= : Harus sama dengan SIMULATED-STUDENTS-30 saat apply}';

    protected $description = 'Preview atau ubah login ID dan password awal cohort mahasiswa simulasi UniPath.';

    public function handle(): int
    {
        if (! $this->environmentAndDatabaseAreAllowed()) {
            $this->error('Target ditolak. Gunakan local MySQL UniPath atau SQLite testing terisolasi.');

            return self::FAILURE;
        }

        try {
            $state = $this->inspectCohort(DB::connection());
            $this->renderPreview($state);

            if ($state['status'] === 'applied') {
                $this->info('Perubahan sudah diterapkan; command tidak mengubah password atau data.');

                return self::SUCCESS;
            }

            if (! $this->option('apply')) {
                $this->info('PREVIEW ONLY: database tidak diubah.');

                return self::SUCCESS;
            }

            if ((string) $this->option('confirm') !== self::CONFIRMATION) {
                $this->error('Apply ditolak. Konfirmasi eksplisit yang diwajibkan tidak cocok.');

                return self::FAILURE;
            }

            DB::connection()->transaction(function (): void {
                $lockedState = $this->inspectCohort(DB::connection(), lock: true);

                if ($lockedState['status'] !== 'initial' || $lockedState['conflicts'] !== 0) {
                    throw new RuntimeException('Cohort berubah atau konflik terdeteksi.');
                }

                foreach ($lockedState['students'] as $ordinal => $student) {
                    $newLoginId = $this->targetLoginId($ordinal);
                    $updated = DB::table('users')
                        ->where('id', $student->id)
                        ->where('role', 'student')
                        ->where('login_id', $student->login_id)
                        ->where('is_active', true)
                        ->whereNull('deleted_at')
                        ->update([
                            'login_id' => $newLoginId,
                            'password' => Hash::make($newLoginId),
                            'updated_at' => now(),
                        ]);

                    if ($updated !== 1) {
                        throw new RuntimeException('Perubahan akun tidak lengkap.');
                    }
                }

                $verified = $this->inspectCohort(DB::connection(), lock: true);

                if ($verified['status'] !== 'applied' || $verified['conflicts'] !== 0) {
                    throw new RuntimeException('Verifikasi internal setelah perubahan gagal.');
                }
            });

            $this->info('PASS: 30 akun mahasiswa simulasi diperbarui secara atomik; ID pengguna dan relasi dipertahankan.');
            $this->info('Password awal disimpan dalam bentuk hash dan tidak ditampilkan.');

            return self::SUCCESS;
        } catch (Throwable) {
            $this->error('Operasi dihentikan: validasi cohort, konflik, atau transaksi gagal. Tidak ada detail kredensial yang ditampilkan.');

            return self::FAILURE;
        }
    }

    private function environmentAndDatabaseAreAllowed(): bool
    {
        $connection = DB::connection();

        if (app()->environment('testing') && $connection->getDriverName() === 'sqlite') {
            return true;
        }

        if (! app()->environment('local') || config('database.default') !== 'mysql' ||
            $connection->getName() !== 'mysql' || config('database.connections.mysql.host') !== '127.0.0.1' ||
            (string) config('database.connections.mysql.port') !== '3306' ||
            config('database.connections.mysql.database') !== 'unipath_db') {
            return false;
        }

        $identity = $connection->selectOne('SELECT DATABASE() AS database_name, @@port AS server_port');

        return $identity !== null && $identity->database_name === 'unipath_db' && (int) $identity->server_port === 3306;
    }

    /** @return array{status: 'initial'|'applied', students: array<int, object>, conflicts: int} */
    private function inspectCohort(Connection $connection, bool $lock = false): array
    {
        $query = $connection->table('users as u')
            ->leftJoin('student_profiles as sp', 'sp.user_id', '=', 'u.id')
            ->leftJoin('classes as c', 'c.id', '=', 'sp.class_id')
            ->leftJoin('study_programs as p', 'p.id', '=', 'sp.study_program_id')
            ->where(function ($query): void {
                $query->where('u.login_id', 'like', 'SIM-S-%')
                    ->orWhere('u.name', 'like', 'Mahasiswa Simulasi %')
                    ->orWhere(function ($query): void {
                        $query->where('p.code', 'SIM-IF')->where('c.code', 'SIM-IF-26');
                    });
            })
            ->orderBy('u.id')
            ->select([
                'u.id', 'u.role', 'u.login_id', 'u.name', 'u.is_active', 'u.deleted_at',
                'sp.user_id as profile_user_id', 'sp.study_program_id as profile_program_id',
                'c.study_program_id as class_program_id', 'c.code as class_code', 'p.code as program_code',
            ]);

        if ($lock) {
            $query->lockForUpdate();
        }

        $candidates = $query->get();

        if ($candidates->count() !== self::STUDENT_COUNT) {
            throw new RuntimeException('Jumlah cohort tidak sesuai.');
        }

        $students = [];
        $states = [];

        foreach ($candidates as $student) {
            if ($student->role !== 'student' || ! (bool) $student->is_active || $student->deleted_at !== null ||
                $student->profile_user_id === null || $student->program_code !== 'SIM-IF' ||
                $student->class_code !== 'SIM-IF-26' ||
                (int) $student->profile_program_id !== (int) $student->class_program_id ||
                ! preg_match('/^Mahasiswa Simulasi (\d{2})$/D', (string) $student->name, $matches)) {
                throw new RuntimeException('Atribut cohort tidak sesuai.');
            }

            $ordinal = (int) $matches[1];

            if ($ordinal < 1 || $ordinal > self::STUDENT_COUNT || isset($students[$ordinal])) {
                throw new RuntimeException('Nomor urut cohort tidak valid.');
            }

            $students[$ordinal] = $student;
            $states[] = $student->login_id === sprintf('SIM-S-%03d', $ordinal)
                ? 'initial'
                : ($student->login_id === $this->targetLoginId($ordinal) ? 'applied' : 'drift');
        }

        ksort($students);

        if (array_keys($students) !== range(1, self::STUDENT_COUNT) || count(array_unique($states)) !== 1 || $states[0] === 'drift') {
            throw new RuntimeException('Cohort tidak berada pada state awal atau state selesai yang utuh.');
        }

        $status = $states[0];
        $targetIds = array_map(fn (int $ordinal): string => $this->targetLoginId($ordinal), range(1, self::STUDENT_COUNT));
        $targetRows = (int) $connection->table('users')->whereIn('login_id', $targetIds)->count();
        $conflicts = $status === 'initial' ? $targetRows : $targetRows - self::STUDENT_COUNT;

        if ($conflicts < 0 || ($status === 'applied' && $conflicts !== 0)) {
            throw new RuntimeException('Akun target tidak cocok dengan cohort simulasi.');
        }

        return ['status' => $status, 'students' => $students, 'conflicts' => $conflicts];
    }

    /** @param array{status: 'initial'|'applied', students: array<int, object>, conflicts: int} $state */
    private function renderPreview(array $state): void
    {
        $this->line('Cohort mahasiswa simulasi tervalidasi: '.count($state['students']));
        $this->line('Rentang target login ID: 24343001–24343030');
        $this->line('Slot terverifikasi: #01–#30; rincian akun per NIM disembunyikan.');
        $this->line('Konflik unique login ID: '.$state['conflicts']);
        $this->line('Status cohort: '.($state['status'] === 'initial' ? 'belum diterapkan' : 'sudah diterapkan'));
    }

    private function targetLoginId(int $ordinal): string
    {
        return (string) (self::FIRST_LOGIN_ID + $ordinal - 1);
    }
}
