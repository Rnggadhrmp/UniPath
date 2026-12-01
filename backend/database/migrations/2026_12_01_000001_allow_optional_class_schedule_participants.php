<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('class_schedules', function (Blueprint $table) {
            $table->unsignedBigInteger('class_id')->nullable()->change();
            $table->unsignedBigInteger('lecturer_profile_id')->nullable()->change();
        });
    }

    public function down(): void
    {
        if (DB::table('class_schedules')->whereNull('class_id')->orWhereNull('lecturer_profile_id')->exists()) {
            throw new RuntimeException('Lengkapi kelas dan dosen sebelum mengembalikan kedua kolom menjadi wajib.');
        }
        Schema::table('class_schedules', function (Blueprint $table) {
            $table->unsignedBigInteger('class_id')->nullable(false)->change();
            $table->unsignedBigInteger('lecturer_profile_id')->nullable(false)->change();
        });
    }
};
