<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('facility_reports', function (Blueprint $table): void {
            $table->uuid('public_id')->nullable()->unique('uq_facility_reports_public_id');
            $table->foreignId('building_id')->nullable()->after('reporter_user_id')->constrained()->restrictOnDelete();
            $table->foreignId('floor_id')->nullable()->after('building_id')->constrained()->restrictOnDelete();
            $table->string('location_detail', 255)->nullable()->after('report_category_id');
            $table->foreignId('room_id')->nullable()->change();
            $table->foreignId('node_id')->nullable()->change();
        });

        DB::table('facility_reports')->whereNull('public_id')->orderBy('id')->chunkById(200, function ($reports): void {
            foreach ($reports as $report) {
                DB::table('facility_reports')->where('id', $report->id)->whereNull('public_id')
                    ->update(['public_id' => (string) Str::uuid()]);
            }
        });
        Schema::table('facility_reports', function (Blueprint $table): void {
            $table->uuid('public_id')->nullable(false)->change();
        });

        DB::statement('ALTER TABLE facility_reports DROP CHECK chk_report_location');
        DB::statement('ALTER TABLE facility_reports ADD CONSTRAINT chk_report_location CHECK ((room_id IS NOT NULL) OR (node_id IS NOT NULL) OR (location_detail IS NOT NULL AND location_detail <> ""))');
    }

    public function down(): void
    {
        if (DB::table('facility_reports')->whereNotNull('public_id')->orWhereNotNull('building_id')->orWhereNotNull('floor_id')
            ->orWhereNotNull('location_detail')->orWhereNull('room_id')->orWhereNull('node_id')->exists()) {
            throw new RuntimeException('Lengkapi lokasi laporan sebelum mengembalikan skema lama.');
        }

        DB::statement('ALTER TABLE facility_reports DROP CHECK chk_report_location');
        DB::statement('ALTER TABLE facility_reports ADD CONSTRAINT chk_report_location CHECK ((room_id IS NOT NULL) <> (node_id IS NOT NULL))');
        Schema::table('facility_reports', function (Blueprint $table): void {
            $table->foreignId('room_id')->nullable(false)->change();
            $table->foreignId('node_id')->nullable(false)->change();
            $table->dropConstrainedForeignId('building_id');
            $table->dropConstrainedForeignId('floor_id');
            $table->dropUnique('uq_facility_reports_public_id');
            $table->dropColumn(['public_id', 'location_detail']);
        });
    }
};
