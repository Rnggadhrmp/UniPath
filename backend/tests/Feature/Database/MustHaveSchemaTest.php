<?php

namespace Tests\Feature\Database;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Tests\TestCase;

class MustHaveSchemaTest extends TestCase
{
    use RefreshDatabase;

    public function test_all_documented_must_have_tables_are_migrated(): void
    {
        foreach ([
            'users', 'study_programs', 'classes', 'student_profiles', 'lecturer_profiles', 'subjects',
            'academic_periods', 'buildings', 'floors', 'rooms', 'navigation_nodes', 'navigation_edges',
            'qr_checkpoints', 'room_policies', 'class_schedules', 'schedule_exceptions', 'room_closures',
            'reservations', 'report_categories', 'facilities', 'facility_reports', 'report_attachments',
            'report_status_histories',
        ] as $table) {
            $this->assertTrue(DB::getSchemaBuilder()->hasTable($table), "Missing table: $table");
        }
    }

    public function test_navigation_room_reference_is_nullable_and_uses_set_null_foreign_key(): void
    {
        $foreignKeys = DB::select("PRAGMA foreign_key_list('navigation_nodes')");
        $roomForeignKey = collect($foreignKeys)->firstWhere('from', 'room_id');

        $this->assertNotNull($roomForeignKey);
        $this->assertSame('SET NULL', strtoupper($roomForeignKey->on_delete));
    }

    public function test_user_login_identifier_is_unique(): void
    {
        $user = ['role' => 'student', 'login_id' => 'SIM-TEST-1', 'name' => 'Fixture Test', 'password' => Hash::make(Str::random(32)), 'is_active' => true];
        DB::table('users')->insert($user);

        $this->expectException(QueryException::class);
        DB::table('users')->insert($user);
    }

    public function test_user_factory_matches_the_unipath_users_schema(): void
    {
        $user = User::factory()->create();

        $this->assertSame('student', $user->role);
        $this->assertNotEmpty($user->login_id);
        $this->assertTrue($user->is_active);
    }

    public function test_must_have_indexes_are_present(): void
    {
        $userIndexes = collect(DB::select("PRAGMA index_list('users')"))->pluck('name');
        $studentIndexes = collect(DB::select("PRAGMA index_list('student_profiles')"))->pluck('name');

        $this->assertTrue($userIndexes->contains(fn ($name) => str_contains($name, 'role')));
        $this->assertTrue($studentIndexes->contains(fn ($name) => str_contains($name, 'student_profiles_class')));
    }
}
