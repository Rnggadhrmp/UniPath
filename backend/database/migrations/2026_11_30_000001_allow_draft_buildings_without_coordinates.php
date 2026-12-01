<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('buildings') ||
            ! Schema::hasColumn('buildings', 'latitude') ||
            ! Schema::hasColumn('buildings', 'longitude')) {
            throw new RuntimeException('Skema buildings tidak sesuai; migrasi koordinat dibatalkan.');
        }

        if (Schema::hasColumn('buildings', 'coordinates_verified_at')) {
            throw new RuntimeException('Kolom verifikasi koordinat sudah ada; migrasi tidak dilanjutkan.');
        }

        Schema::table('buildings', function (Blueprint $table): void {
            $table->decimal('latitude', 10, 7)->nullable()->change();
            $table->decimal('longitude', 10, 7)->nullable()->change();
        });

        Schema::table('buildings', function (Blueprint $table): void {
            $table->timestamp('coordinates_verified_at')->nullable();
        });
    }

    public function down(): void
    {
        if (! Schema::hasColumn('buildings', 'coordinates_verified_at')) {
            throw new RuntimeException('Kolom verifikasi koordinat tidak ditemukan; rollback dibatalkan.');
        }

        $hasCoordinateDependentData = DB::table('buildings')
            ->whereNull('latitude')
            ->orWhereNull('longitude')
            ->orWhereNotNull('coordinates_verified_at')
            ->exists();

        if ($hasCoordinateDependentData) {
            throw new RuntimeException('Rollback berisiko menghilangkan draf tanpa koordinat atau metadata verifikasi; migrasi dipertahankan.');
        }

        Schema::table('buildings', function (Blueprint $table): void {
            $table->dropColumn('coordinates_verified_at');
        });

        Schema::table('buildings', function (Blueprint $table): void {
            $table->decimal('latitude', 10, 7)->nullable(false)->change();
            $table->decimal('longitude', 10, 7)->nullable(false)->change();
        });
    }
};
