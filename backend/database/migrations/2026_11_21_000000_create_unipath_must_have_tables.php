<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        $createIfMissing = static function (string $tableName, \Closure $definition): void {
            if (! Schema::hasTable($tableName)) {
                Schema::create($tableName, $definition);
            }
        };

        $createIfMissing('study_programs', function (Blueprint $table) { $table->id(); $table->string('code', 30)->unique('uq_study_programs_code'); $table->string('name', 120); $table->timestamps(); $table->softDeletes(); });
        $createIfMissing('classes', function (Blueprint $table) { $table->id(); $table->foreignId('study_program_id')->constrained(indexName: 'fk_classes_program')->restrictOnDelete(); $table->string('code', 40); $table->string('name', 100); $table->timestamps(); $table->softDeletes(); $table->unique(['study_program_id', 'code'], 'uq_classes_program_code'); });
        $createIfMissing('student_profiles', function (Blueprint $table) { $table->id(); $table->foreignId('user_id')->unique('uq_student_profiles_user')->constrained(indexName: 'fk_student_profiles_user')->restrictOnDelete(); $table->foreignId('study_program_id')->constrained(indexName: 'fk_student_profiles_program')->restrictOnDelete(); $table->foreignId('class_id')->constrained(indexName: 'fk_student_profiles_class')->restrictOnDelete(); $table->timestamps(); $table->index('class_id', 'ix_student_profiles_class'); });
        $createIfMissing('lecturer_profiles', function (Blueprint $table) { $table->id(); $table->foreignId('user_id')->unique('uq_lecturer_profiles_user')->constrained(indexName: 'fk_lecturer_profiles_user')->restrictOnDelete(); $table->foreignId('study_program_id')->nullable()->constrained(indexName: 'fk_lecturer_profiles_program')->restrictOnDelete(); $table->timestamps(); });
        $createIfMissing('subjects', function (Blueprint $table) { $table->id(); $table->string('code', 30)->unique('uq_subjects_code'); $table->string('name', 160); $table->foreignId('study_program_id')->nullable()->constrained(indexName: 'fk_subjects_program')->restrictOnDelete(); $table->timestamps(); $table->softDeletes(); });
        $createIfMissing('academic_periods', function (Blueprint $table) { $table->id(); $table->string('code', 30)->unique('uq_academic_periods_code'); $table->string('name', 100); $table->date('start_date'); $table->date('end_date'); $table->boolean('is_active')->default(false); $table->timestamps(); });
        $createIfMissing('buildings', function (Blueprint $table) { $table->id(); $table->string('code', 30)->unique('uq_buildings_code'); $table->string('name', 160); $table->text('description')->nullable(); $table->decimal('latitude', 10, 7); $table->decimal('longitude', 10, 7); $table->string('status', 20)->default('draft'); $table->timestamp('published_at')->nullable(); $table->unsignedInteger('graph_version')->default(1); $table->json('operating_hours_json')->nullable(); $table->timestamps(); $table->softDeletes(); });
        $createIfMissing('floors', function (Blueprint $table) { $table->id(); $table->foreignId('building_id')->constrained(indexName: 'fk_floors_building')->restrictOnDelete(); $table->smallInteger('floor_number'); $table->string('label', 60); $table->string('floorplan_path', 255)->nullable(); $table->decimal('width_m', 9, 3)->nullable(); $table->decimal('height_m', 9, 3)->nullable(); $table->boolean('is_active')->default(true); $table->timestamps(); $table->softDeletes(); $table->unique(['building_id', 'floor_number'], 'uq_floors_building_number'); });
        $createIfMissing('rooms', function (Blueprint $table) { $table->id(); $table->foreignId('floor_id')->constrained(indexName: 'fk_rooms_floor')->restrictOnDelete(); $table->string('code', 40); $table->string('name', 120); $table->string('room_type', 24); $table->unsignedSmallInteger('capacity')->nullable(); $table->string('operational_status', 24)->default('open'); $table->string('photo_path', 255)->nullable(); $table->text('description')->nullable(); $table->boolean('is_active')->default(true); $table->timestamps(); $table->softDeletes(); $table->unique(['floor_id', 'code'], 'uq_rooms_floor_code'); $table->index(['floor_id', 'operational_status'], 'ix_rooms_floor_status'); $table->index('name', 'ix_rooms_name'); });
        $createIfMissing('navigation_nodes', function (Blueprint $table) { $table->id(); $table->foreignId('floor_id')->constrained(indexName: 'fk_nodes_floor')->restrictOnDelete(); $table->foreignId('room_id')->nullable()->constrained(indexName: 'fk_nodes_room')->nullOnDelete(); $table->string('code', 32); $table->string('name', 120)->nullable(); $table->string('node_type', 24); $table->decimal('x_normalized', 8, 6); $table->decimal('y_normalized', 8, 6); $table->boolean('is_active')->default(true); $table->timestamps(); $table->softDeletes(); $table->unique(['floor_id', 'code'], 'uq_nodes_floor_code'); $table->index(['floor_id', 'is_active'], 'ix_nodes_floor_active'); });
        $createIfMissing('navigation_edges', function (Blueprint $table) { $table->id(); $table->foreignId('source_node_id')->constrained('navigation_nodes', indexName: 'fk_nav_edges_source')->restrictOnDelete(); $table->foreignId('target_node_id')->constrained('navigation_nodes', indexName: 'fk_nav_edges_target')->restrictOnDelete(); $table->decimal('distance_meters', 10, 3); $table->string('connection_type', 20); $table->boolean('is_bidirectional')->default(true); $table->string('distance_source', 12)->default('manual'); $table->boolean('is_active')->default(true); $table->timestamps(); $table->unique(['source_node_id', 'target_node_id', 'connection_type'], 'uq_nav_edges_src_tgt_type'); $table->index(['source_node_id', 'is_active'], 'ix_nav_edges_source_active'); $table->index('target_node_id', 'ix_nav_edges_target'); });
        $createIfMissing('qr_checkpoints', function (Blueprint $table) { $table->id(); $table->foreignId('node_id')->constrained('navigation_nodes', indexName: 'fk_qr_checkpoints_node')->restrictOnDelete(); $table->char('code_hash', 64)->unique('uq_qr_checkpoints_hash'); $table->string('label', 100)->nullable(); $table->boolean('is_active')->default(true); $table->timestamps(); $table->index('node_id', 'ix_qr_checkpoints_node'); });
        $createIfMissing('room_policies', function (Blueprint $table) { $table->id(); $table->foreignId('room_id')->unique('uq_room_policies_room')->constrained(indexName: 'fk_room_policies_room')->restrictOnDelete(); $table->boolean('reservable')->default(false); $table->json('allowed_purposes'); $table->unsignedSmallInteger('max_active_per_user')->nullable(); $table->unsignedSmallInteger('max_duration_minutes')->nullable(); $table->unsignedSmallInteger('advance_days')->nullable(); $table->unsignedSmallInteger('buffer_minutes')->default(0); $table->timestamps(); });
        $createIfMissing('class_schedules', function (Blueprint $table) { $table->id(); $table->foreignId('academic_period_id')->constrained(indexName: 'fk_schedules_period')->restrictOnDelete(); $table->foreignId('subject_id')->constrained(indexName: 'fk_schedules_subject')->restrictOnDelete(); $table->foreignId('class_id')->constrained(indexName: 'fk_schedules_class')->restrictOnDelete(); $table->foreignId('lecturer_profile_id')->constrained(indexName: 'fk_schedules_lecturer')->restrictOnDelete(); $table->foreignId('room_id')->constrained(indexName: 'fk_schedules_room')->restrictOnDelete(); $table->unsignedTinyInteger('day_of_week'); $table->time('start_time'); $table->time('end_time'); $table->boolean('is_active')->default(true); $table->timestamps(); $table->index(['room_id', 'day_of_week', 'start_time'], 'ix_schedules_room_day_start'); $table->index(['lecturer_profile_id', 'day_of_week'], 'ix_schedules_lecturer_day'); $table->index(['class_id', 'day_of_week'], 'ix_schedules_class_day'); $table->index('academic_period_id', 'ix_schedules_period'); });
        $createIfMissing('schedule_exceptions', function (Blueprint $table) { $table->id(); $table->foreignId('class_schedule_id')->constrained(indexName: 'fk_schedule_exceptions_schedule')->restrictOnDelete(); $table->date('occurrence_date'); $table->string('action', 16); $table->date('replacement_date')->nullable(); $table->time('replacement_start_time')->nullable(); $table->time('replacement_end_time')->nullable(); $table->foreignId('replacement_room_id')->nullable()->constrained('rooms', indexName: 'fk_schedule_exceptions_room')->restrictOnDelete(); $table->string('reason', 255)->nullable(); $table->timestamps(); $table->unique(['class_schedule_id', 'occurrence_date'], 'uq_schedule_exceptions_occurrence'); $table->index(['replacement_room_id', 'replacement_date'], 'ix_schedule_exceptions_replacement'); });
        $createIfMissing('reservations', function (Blueprint $table) { $table->id(); $table->foreignId('user_id')->constrained(indexName: 'fk_reservations_user')->restrictOnDelete(); $table->foreignId('room_id')->constrained(indexName: 'fk_reservations_room')->restrictOnDelete(); $table->string('purpose', 24); $table->foreignId('subject_id')->nullable()->constrained(indexName: 'fk_reservations_subject')->restrictOnDelete(); $table->foreignId('class_id')->nullable()->constrained(indexName: 'fk_reservations_class')->restrictOnDelete(); $table->foreignId('lecturer_profile_id')->nullable()->constrained(indexName: 'fk_reservations_lecturer')->restrictOnDelete(); $table->unsignedSmallInteger('participant_count'); $table->dateTime('starts_at'); $table->dateTime('ends_at'); $table->string('status', 16)->default('confirmed'); $table->dateTime('cancelled_at')->nullable(); $table->foreignId('cancelled_by_user_id')->nullable()->constrained('users', indexName: 'fk_reservations_cancelled_by')->restrictOnDelete(); $table->string('cancellation_reason', 255)->nullable(); $table->timestamps(); $table->index(['room_id', 'status', 'starts_at', 'ends_at'], 'ix_reservations_room_interval'); $table->index(['lecturer_profile_id', 'status', 'starts_at'], 'ix_reservations_lecturer_start'); $table->index(['class_id', 'status', 'starts_at'], 'ix_reservations_class_start'); $table->index(['user_id', 'status', 'starts_at'], 'ix_reservations_user_start'); });
        $createIfMissing('report_categories', function (Blueprint $table) { $table->id(); $table->string('code', 40)->unique('uq_report_categories_code'); $table->string('name', 120); $table->boolean('is_active')->default(true); $table->timestamps(); });
        $createIfMissing('facilities', function (Blueprint $table) { $table->id(); $table->foreignId('room_id')->nullable()->constrained(indexName: 'fk_facilities_room')->restrictOnDelete(); $table->foreignId('node_id')->nullable()->constrained('navigation_nodes', indexName: 'fk_facilities_node')->restrictOnDelete(); $table->string('code', 50)->unique('uq_facilities_code'); $table->string('name', 120); $table->string('facility_type', 50); $table->string('tracking_mode', 12); $table->unsignedSmallInteger('quantity')->default(1); $table->string('condition_status', 20)->default('unknown'); $table->boolean('is_active')->default(true); $table->timestamps(); $table->softDeletes(); });
        $createIfMissing('facility_reports', function (Blueprint $table) { $table->id(); $table->foreignId('reporter_user_id')->constrained('users', indexName: 'fk_reports_reporter')->restrictOnDelete(); $table->foreignId('room_id')->nullable()->constrained(indexName: 'fk_reports_room')->restrictOnDelete(); $table->foreignId('node_id')->nullable()->constrained('navigation_nodes', indexName: 'fk_reports_node')->restrictOnDelete(); $table->foreignId('facility_id')->nullable()->constrained(indexName: 'fk_reports_facility')->restrictOnDelete(); $table->foreignId('report_category_id')->constrained(indexName: 'fk_reports_category')->restrictOnDelete(); $table->string('title', 160); $table->text('description'); $table->string('status', 28)->default('pending_verification'); $table->string('urgency', 16)->nullable(); $table->text('rejection_reason')->nullable(); $table->text('resolution_note')->nullable(); $table->foreignId('verified_by_user_id')->nullable()->constrained('users', indexName: 'fk_reports_verifier')->restrictOnDelete(); $table->dateTime('resolved_at')->nullable(); $table->timestamps(); $table->index(['reporter_user_id', 'created_at'], 'ix_reports_reporter_created'); $table->index(['status', 'created_at'], 'ix_reports_status_created'); $table->index(['room_id', 'status'], 'ix_reports_room_status'); $table->index(['node_id', 'status'], 'ix_reports_node_status'); $table->index(['report_category_id', 'created_at'], 'ix_reports_category_created'); });
        $createIfMissing('report_attachments', function (Blueprint $table) { $table->id(); $table->foreignId('facility_report_id')->constrained(indexName: 'fk_attachments_report')->restrictOnDelete(); $table->foreignId('uploaded_by_user_id')->constrained('users', indexName: 'fk_attachments_uploader')->restrictOnDelete(); $table->string('attachment_type', 20); $table->string('storage_path', 255); $table->string('original_name', 255)->nullable(); $table->string('mime_type', 100); $table->unsignedInteger('size_bytes'); $table->timestamp('created_at')->useCurrent(); $table->index(['facility_report_id', 'attachment_type'], 'ix_attachments_report_type'); });
        $createIfMissing('report_status_histories', function (Blueprint $table) { $table->id(); $table->foreignId('facility_report_id')->constrained(indexName: 'fk_report_history_report')->restrictOnDelete(); $table->foreignId('actor_user_id')->constrained('users', indexName: 'fk_report_history_actor')->restrictOnDelete(); $table->string('from_status', 28)->nullable(); $table->string('to_status', 28); $table->text('note')->nullable(); $table->dateTime('changed_at'); $table->index(['facility_report_id', 'changed_at'], 'ix_report_history_changed'); });
        $createIfMissing('room_closures', function (Blueprint $table) { $table->id(); $table->foreignId('room_id')->constrained(indexName: 'fk_room_closures_room')->restrictOnDelete(); $table->foreignId('facility_report_id')->nullable()->constrained(indexName: 'fk_room_closures_report')->restrictOnDelete(); $table->dateTime('starts_at'); $table->dateTime('ends_at'); $table->string('restriction', 16); $table->string('reason', 255); $table->foreignId('created_by_user_id')->constrained('users', indexName: 'fk_room_closures_creator')->restrictOnDelete(); $table->boolean('is_active')->default(true); $table->timestamps(); $table->index(['room_id', 'is_active', 'starts_at', 'ends_at'], 'ix_closures_room_interval'); });

        $this->ensureIndexes();
        $this->ensureForeignKeys();
        $this->ensureChecks();
    }

    private function ensureIndexes(): void
    {
        $indexes = [
            ['users', ['login_id'], 'unique', 'uq_users_login'], ['users', ['email'], 'unique', 'uq_users_email'], ['users', ['role', 'is_active'], 'index', 'ix_users_role_active'],
            ['study_programs', ['code'], 'unique', 'uq_study_programs_code'], ['classes', ['study_program_id', 'code'], 'unique', 'uq_classes_program_code'],
            ['student_profiles', ['user_id'], 'unique', 'uq_student_profiles_user'], ['student_profiles', ['class_id'], 'index', 'ix_student_profiles_class'],
            ['lecturer_profiles', ['user_id'], 'unique', 'uq_lecturer_profiles_user'], ['subjects', ['code'], 'unique', 'uq_subjects_code'],
            ['academic_periods', ['code'], 'unique', 'uq_academic_periods_code'], ['buildings', ['code'], 'unique', 'uq_buildings_code'],
            ['floors', ['building_id', 'floor_number'], 'unique', 'uq_floors_building_number'], ['rooms', ['floor_id', 'code'], 'unique', 'uq_rooms_floor_code'],
            ['rooms', ['floor_id', 'operational_status'], 'index', 'ix_rooms_floor_status'], ['rooms', ['name'], 'index', 'ix_rooms_name'],
            ['navigation_nodes', ['floor_id', 'code'], 'unique', 'uq_nodes_floor_code'], ['navigation_nodes', ['floor_id', 'is_active'], 'index', 'ix_nodes_floor_active'],
            ['navigation_edges', ['source_node_id', 'target_node_id', 'connection_type'], 'unique', 'uq_nav_edges_src_tgt_type'],
            ['navigation_edges', ['source_node_id', 'is_active'], 'index', 'ix_nav_edges_source_active'], ['navigation_edges', ['target_node_id'], 'index', 'ix_nav_edges_target'],
            ['qr_checkpoints', ['code_hash'], 'unique', 'uq_qr_checkpoints_hash'], ['qr_checkpoints', ['node_id'], 'index', 'ix_qr_checkpoints_node'],
            ['room_policies', ['room_id'], 'unique', 'uq_room_policies_room'],
            ['class_schedules', ['room_id', 'day_of_week', 'start_time'], 'index', 'ix_schedules_room_day_start'], ['class_schedules', ['lecturer_profile_id', 'day_of_week'], 'index', 'ix_schedules_lecturer_day'],
            ['class_schedules', ['class_id', 'day_of_week'], 'index', 'ix_schedules_class_day'], ['class_schedules', ['academic_period_id'], 'index', 'ix_schedules_period'],
            ['schedule_exceptions', ['class_schedule_id', 'occurrence_date'], 'unique', 'uq_schedule_exceptions_occurrence'], ['schedule_exceptions', ['replacement_room_id', 'replacement_date'], 'index', 'ix_schedule_exceptions_replacement'],
            ['reservations', ['room_id', 'status', 'starts_at', 'ends_at'], 'index', 'ix_reservations_room_interval'], ['reservations', ['lecturer_profile_id', 'status', 'starts_at'], 'index', 'ix_reservations_lecturer_start'],
            ['reservations', ['class_id', 'status', 'starts_at'], 'index', 'ix_reservations_class_start'], ['reservations', ['user_id', 'status', 'starts_at'], 'index', 'ix_reservations_user_start'],
            ['report_categories', ['code'], 'unique', 'uq_report_categories_code'], ['facilities', ['code'], 'unique', 'uq_facilities_code'],
            ['facility_reports', ['reporter_user_id', 'created_at'], 'index', 'ix_reports_reporter_created'], ['facility_reports', ['status', 'created_at'], 'index', 'ix_reports_status_created'],
            ['facility_reports', ['room_id', 'status'], 'index', 'ix_reports_room_status'], ['facility_reports', ['node_id', 'status'], 'index', 'ix_reports_node_status'], ['facility_reports', ['report_category_id', 'created_at'], 'index', 'ix_reports_category_created'],
            ['report_attachments', ['facility_report_id', 'attachment_type'], 'index', 'ix_attachments_report_type'], ['report_status_histories', ['facility_report_id', 'changed_at'], 'index', 'ix_report_history_changed'],
            ['room_closures', ['room_id', 'is_active', 'starts_at', 'ends_at'], 'index', 'ix_closures_room_interval'],
        ];

        foreach ($indexes as [$table, $columns, $type, $name]) {
            if (! Schema::hasIndex($table, $columns, $type === 'unique' ? 'unique' : null)) {
                Schema::table($table, static function (Blueprint $blueprint) use ($columns, $type, $name): void {
                    $type === 'unique' ? $blueprint->unique($columns, $name) : $blueprint->index($columns, $name);
                });
            }
        }
    }

    private function ensureForeignKeys(): void
    {
        $foreignKeys = [
            ['classes', 'study_program_id', 'study_programs', 'restrict', 'fk_classes_program'],
            ['student_profiles', 'user_id', 'users', 'restrict', 'fk_student_profiles_user'], ['student_profiles', 'study_program_id', 'study_programs', 'restrict', 'fk_student_profiles_program'], ['student_profiles', 'class_id', 'classes', 'restrict', 'fk_student_profiles_class'],
            ['lecturer_profiles', 'user_id', 'users', 'restrict', 'fk_lecturer_profiles_user'], ['lecturer_profiles', 'study_program_id', 'study_programs', 'restrict', 'fk_lecturer_profiles_program'], ['subjects', 'study_program_id', 'study_programs', 'restrict', 'fk_subjects_program'],
            ['floors', 'building_id', 'buildings', 'restrict', 'fk_floors_building'], ['rooms', 'floor_id', 'floors', 'restrict', 'fk_rooms_floor'], ['navigation_nodes', 'floor_id', 'floors', 'restrict', 'fk_nodes_floor'], ['navigation_nodes', 'room_id', 'rooms', 'set null', 'fk_nodes_room'],
            ['navigation_edges', 'source_node_id', 'navigation_nodes', 'restrict', 'fk_nav_edges_source'], ['navigation_edges', 'target_node_id', 'navigation_nodes', 'restrict', 'fk_nav_edges_target'], ['qr_checkpoints', 'node_id', 'navigation_nodes', 'restrict', 'fk_qr_checkpoints_node'], ['room_policies', 'room_id', 'rooms', 'restrict', 'fk_room_policies_room'],
            ['class_schedules', 'academic_period_id', 'academic_periods', 'restrict', 'fk_schedules_period'], ['class_schedules', 'subject_id', 'subjects', 'restrict', 'fk_schedules_subject'], ['class_schedules', 'class_id', 'classes', 'restrict', 'fk_schedules_class'], ['class_schedules', 'lecturer_profile_id', 'lecturer_profiles', 'restrict', 'fk_schedules_lecturer'], ['class_schedules', 'room_id', 'rooms', 'restrict', 'fk_schedules_room'],
            ['schedule_exceptions', 'class_schedule_id', 'class_schedules', 'restrict', 'fk_schedule_exceptions_schedule'], ['schedule_exceptions', 'replacement_room_id', 'rooms', 'restrict', 'fk_schedule_exceptions_room'],
            ['reservations', 'user_id', 'users', 'restrict', 'fk_reservations_user'], ['reservations', 'room_id', 'rooms', 'restrict', 'fk_reservations_room'], ['reservations', 'subject_id', 'subjects', 'restrict', 'fk_reservations_subject'], ['reservations', 'class_id', 'classes', 'restrict', 'fk_reservations_class'], ['reservations', 'lecturer_profile_id', 'lecturer_profiles', 'restrict', 'fk_reservations_lecturer'], ['reservations', 'cancelled_by_user_id', 'users', 'restrict', 'fk_reservations_cancelled_by'],
            ['facilities', 'room_id', 'rooms', 'restrict', 'fk_facilities_room'], ['facilities', 'node_id', 'navigation_nodes', 'restrict', 'fk_facilities_node'],
            ['facility_reports', 'reporter_user_id', 'users', 'restrict', 'fk_reports_reporter'], ['facility_reports', 'room_id', 'rooms', 'restrict', 'fk_reports_room'], ['facility_reports', 'node_id', 'navigation_nodes', 'restrict', 'fk_reports_node'], ['facility_reports', 'facility_id', 'facilities', 'restrict', 'fk_reports_facility'], ['facility_reports', 'report_category_id', 'report_categories', 'restrict', 'fk_reports_category'], ['facility_reports', 'verified_by_user_id', 'users', 'restrict', 'fk_reports_verifier'],
            ['report_attachments', 'facility_report_id', 'facility_reports', 'restrict', 'fk_attachments_report'], ['report_attachments', 'uploaded_by_user_id', 'users', 'restrict', 'fk_attachments_uploader'], ['report_status_histories', 'facility_report_id', 'facility_reports', 'restrict', 'fk_report_history_report'], ['report_status_histories', 'actor_user_id', 'users', 'restrict', 'fk_report_history_actor'],
            ['room_closures', 'room_id', 'rooms', 'restrict', 'fk_room_closures_room'], ['room_closures', 'facility_report_id', 'facility_reports', 'restrict', 'fk_room_closures_report'], ['room_closures', 'created_by_user_id', 'users', 'restrict', 'fk_room_closures_creator'],
        ];

        foreach ($foreignKeys as [$table, $column, $referencedTable, $deleteRule, $name]) {
            if (! Schema::hasForeignKey($table, [$column])) {
                Schema::table($table, static function (Blueprint $blueprint) use ($column, $referencedTable, $deleteRule, $name): void {
                    $blueprint->foreign($column, $name)->references('id')->on($referencedTable)->onDelete($deleteRule);
                });
            }
        }
    }

    private function ensureChecks(): void
    {
        if (DB::getDriverName() !== 'mysql') {
            return;
        }

        $checks = [
            'academic_periods' => ['chk_period_dates' => 'start_date <= end_date'],
            'navigation_nodes' => ['chk_node_x' => 'x_normalized BETWEEN 0 AND 1', 'chk_node_y' => 'y_normalized BETWEEN 0 AND 1'],
            'buildings' => ['chk_building_latitude' => 'latitude BETWEEN -90 AND 90', 'chk_building_longitude' => 'longitude BETWEEN -180 AND 180'],
            'navigation_edges' => ['chk_edge_distance' => 'distance_meters > 0', 'chk_edge_not_self' => 'source_node_id <> target_node_id'],
            'class_schedules' => ['chk_schedule_day' => 'day_of_week BETWEEN 1 AND 7', 'chk_schedule_time' => 'start_time < end_time'],
            'reservations' => ['chk_reservation_interval' => 'starts_at < ends_at', 'chk_reservation_participants' => 'participant_count > 0'],
            'room_closures' => ['chk_closure_interval' => 'starts_at < ends_at'],
            'facilities' => ['chk_facility_location' => '(room_id IS NOT NULL) <> (node_id IS NOT NULL)'],
            'facility_reports' => ['chk_report_location' => '(room_id IS NOT NULL) <> (node_id IS NOT NULL)'],
        ];

        foreach ($checks as $table => $constraints) {
            foreach ($constraints as $name => $expression) {
                $exists = DB::table('information_schema.TABLE_CONSTRAINTS')
                    ->where('CONSTRAINT_SCHEMA', DB::getDatabaseName())
                    ->where('TABLE_NAME', $table)
                    ->where('CONSTRAINT_NAME', $name)
                    ->where('CONSTRAINT_TYPE', 'CHECK')
                    ->exists();

                if (! $exists) {
                    DB::statement("ALTER TABLE `$table` ADD CONSTRAINT `$name` CHECK ($expression)");
                }
            }
        }
    }

    public function down(): void
    {
        foreach (['room_closures','report_status_histories','report_attachments','facility_reports','facilities','report_categories','reservations','schedule_exceptions','class_schedules','room_policies','qr_checkpoints','navigation_edges','navigation_nodes','rooms','floors','buildings','academic_periods','subjects','lecturer_profiles','student_profiles','classes','study_programs'] as $table) Schema::dropIfExists($table);
    }
};
