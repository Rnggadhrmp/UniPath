<?php

namespace Tests\Feature\Console;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class RenumberSimulationStudentsTest extends TestCase
{
    use RefreshDatabase;

    private array $simulationIds = [];

    private int $otherClassId;

    protected function setUp(): void
    {
        parent::setUp();

        $now = now();
        DB::table('study_programs')->insert([
            'code' => 'SIM-IF', 'name' => 'Program Simulasi', 'created_at' => $now, 'updated_at' => $now,
        ]);
        $programId = (int) DB::table('study_programs')->where('code', 'SIM-IF')->value('id');
        DB::table('classes')->insert([
            'study_program_id' => $programId, 'code' => 'SIM-IF-26', 'name' => 'Kelas Simulasi',
            'created_at' => $now, 'updated_at' => $now,
        ]);
        $classId = (int) DB::table('classes')->where('code', 'SIM-IF-26')->value('id');
        DB::table('classes')->insert([
            'study_program_id' => $programId, 'code' => 'SIM-IF-OTHER', 'name' => 'Kelas lain',
            'created_at' => $now, 'updated_at' => $now,
        ]);
        $this->otherClassId = (int) DB::table('classes')->where('code', 'SIM-IF-OTHER')->value('id');

        for ($ordinal = 1; $ordinal <= 30; $ordinal++) {
            $id = DB::table('users')->insertGetId([
                'role' => 'student', 'login_id' => sprintf('SIM-S-%03d', $ordinal),
                'name' => sprintf('Mahasiswa Simulasi %02d', $ordinal),
                'password' => Hash::make(bin2hex(random_bytes(24))), 'email' => null,
                'is_active' => true, 'created_at' => $now, 'updated_at' => $now,
            ]);
            $this->simulationIds[$ordinal] = $id;
            DB::table('student_profiles')->insert([
                'user_id' => $id, 'study_program_id' => $programId, 'class_id' => $classId,
                'created_at' => $now, 'updated_at' => $now,
            ]);
        }

        config(['app.env' => 'testing', 'database.default' => 'sqlite']);
    }

    public function test_preview_is_read_only_and_hides_per_account_mapping(): void
    {
        $before = DB::table('users')->where('role', 'student')->orderBy('id')->pluck('login_id')->all();

        $exitCode = Artisan::call('unipath:renumber-simulation-students');
        $output = Artisan::output();

        $this->assertSame(0, $exitCode);
        $this->assertStringContainsString('Cohort mahasiswa simulasi tervalidasi: 30', $output);
        $this->assertStringContainsString('Rentang target login ID: 24343001–24343030', $output);
        $this->assertStringContainsString('Konflik unique login ID: 0', $output);
        $this->assertStringNotContainsString('SIM-S-001', $output);
        $this->assertSame($before, DB::table('users')->where('role', 'student')->orderBy('id')->pluck('login_id')->all());
    }

    public function test_apply_assigns_sequential_login_ids_hashes_passwords_and_preserves_ids_and_profiles(): void
    {
        $profileClassIds = DB::table('student_profiles')->orderBy('user_id')->pluck('class_id')->all();
        $exitCode = Artisan::call('unipath:renumber-simulation-students', [
            '--apply' => true, '--confirm' => 'SIMULATED-STUDENTS-30',
        ]);

        $this->assertSame(0, $exitCode);
        $this->assertSame(30, DB::table('users')->whereBetween('login_id', ['24343001', '24343030'])->count());

        for ($ordinal = 1; $ordinal <= 30; $ordinal++) {
            $loginId = (string) (24343000 + $ordinal);
            $student = DB::table('users')->where('login_id', $loginId)->first(['id', 'password', 'role', 'name']);

            $this->assertNotNull($student);
            $this->assertTrue((int) $student->id === (int) $this->simulationIds[$ordinal]);
            $this->assertTrue($student->role === 'student');
            $this->assertTrue($student->name === sprintf('Mahasiswa Simulasi %02d', $ordinal));
            $this->assertTrue(Hash::check($loginId, $student->password));
            $profile = DB::table('student_profiles')->where('user_id', $student->id)->first();
            $this->assertNotNull($profile);
            $this->assertTrue((int) $profile->class_id === (int) $profileClassIds[$ordinal - 1]);
            $this->assertTrue((int) $profile->user_id === (int) $this->simulationIds[$ordinal]);
        }
    }

    public function test_non_simulation_student_admin_and_lecturer_are_not_changed(): void
    {
        $otherPassword = bin2hex(random_bytes(24));
        $otherAccounts = [];

        foreach ([['student', 'REAL-STUDENT'], ['admin', 'REAL-ADMIN'], ['lecturer', 'REAL-LECTURER']] as [$role, $loginId]) {
            $otherAccounts[] = DB::table('users')->insertGetId([
                'role' => $role, 'login_id' => $loginId, 'name' => 'Non simulation account',
                'password' => Hash::make($otherPassword), 'is_active' => true,
                'created_at' => now(), 'updated_at' => now(),
            ]);
        }

        $exitCode = Artisan::call('unipath:renumber-simulation-students', [
            '--apply' => true, '--confirm' => 'SIMULATED-STUDENTS-30',
        ]);

        $this->assertSame(0, $exitCode);
        foreach ($otherAccounts as $index => $id) {
            $account = DB::table('users')->where('id', $id)->first(['role', 'login_id', 'password']);
            $expected = ['student', 'admin', 'lecturer'][$index];
            $expectedLogin = ['REAL-STUDENT', 'REAL-ADMIN', 'REAL-LECTURER'][$index];
            $this->assertTrue($account->role === $expected);
            $this->assertTrue($account->login_id === $expectedLogin);
            $this->assertTrue(Hash::check($otherPassword, $account->password));
        }
    }

    public function test_updated_student_can_login_through_mobile_api(): void
    {
        Artisan::call('unipath:renumber-simulation-students', [
            '--apply' => true, '--confirm' => 'SIMULATED-STUDENTS-30',
        ]);
        $loginId = (string) DB::table('users')->where('id', $this->simulationIds[1])->value('login_id');

        $response = $this->postJson('/api/v1/auth/login', ['login_id' => $loginId, 'password' => $loginId]);

        $this->assertTrue($response->status() === 200, 'Mahasiswa simulasi harus tetap dapat login melalui API.');
        $this->assertTrue($response->json('data.user.login_id') === $loginId);
    }

    public function test_collision_rejects_apply_without_partial_changes(): void
    {
        DB::table('users')->insert([
            'role' => 'student', 'login_id' => (string) (24343000 + 12), 'name' => 'Akun lain',
            'password' => Hash::make(bin2hex(random_bytes(24))), 'is_active' => true,
            'created_at' => now(), 'updated_at' => now(),
        ]);

        $exitCode = Artisan::call('unipath:renumber-simulation-students', [
            '--apply' => true, '--confirm' => 'SIMULATED-STUDENTS-30',
        ]);

        $this->assertSame(1, $exitCode);
        $this->assertSame(30, DB::table('users')->where('login_id', 'like', 'SIM-S-%')->count());
        $this->assertSame(1, DB::table('users')->where('login_id', (string) (24343000 + 12))->count());
    }

    public function test_mismatched_simulation_profile_is_rejected_without_updates(): void
    {
        DB::table('student_profiles')->where('user_id', $this->simulationIds[7])->update([
            'class_id' => $this->otherClassId,
        ]);
        $original = DB::table('users')->where('role', 'student')->orderBy('id')->pluck('login_id')->all();

        $exitCode = Artisan::call('unipath:renumber-simulation-students', [
            '--apply' => true, '--confirm' => 'SIMULATED-STUDENTS-30',
        ]);

        $this->assertSame(1, $exitCode);
        $this->assertSame($original, DB::table('users')->where('role', 'student')->orderBy('id')->pluck('login_id')->all());
    }

    public function test_database_error_rolls_back_all_student_updates(): void
    {
        DB::unprepared("CREATE TRIGGER fail_sim_student_update BEFORE UPDATE ON users WHEN OLD.login_id = 'SIM-S-002' BEGIN SELECT RAISE(ABORT, 'simulated failure'); END");

        $exitCode = Artisan::call('unipath:renumber-simulation-students', [
            '--apply' => true, '--confirm' => 'SIMULATED-STUDENTS-30',
        ]);

        $this->assertSame(1, $exitCode);
        $this->assertSame(30, DB::table('users')->where('login_id', 'like', 'SIM-S-%')->count());
        $this->assertSame(0, DB::table('users')->whereBetween('login_id', ['24343001', '24343030'])->count());
    }

    public function test_apply_requires_exact_confirmation(): void
    {
        $exitCode = Artisan::call('unipath:renumber-simulation-students', [
            '--apply' => true, '--confirm' => 'incorrect',
        ]);

        $this->assertSame(1, $exitCode);
        $this->assertSame(30, DB::table('users')->where('login_id', 'like', 'SIM-S-%')->count());
    }

    public function test_second_apply_is_a_no_op_and_does_not_reset_passwords(): void
    {
        Artisan::call('unipath:renumber-simulation-students', [
            '--apply' => true, '--confirm' => 'SIMULATED-STUDENTS-30',
        ]);
        $passwordHashBefore = DB::table('users')->where('id', $this->simulationIds[1])->value('password');

        $exitCode = Artisan::call('unipath:renumber-simulation-students', [
            '--apply' => true, '--confirm' => 'SIMULATED-STUDENTS-30',
        ]);

        $passwordHashAfter = DB::table('users')->where('id', $this->simulationIds[1])->value('password');
        $this->assertSame(0, $exitCode);
        $this->assertTrue(hash_equals($passwordHashBefore, $passwordHashAfter));
    }
}
