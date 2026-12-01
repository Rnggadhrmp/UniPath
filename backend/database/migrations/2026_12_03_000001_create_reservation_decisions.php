<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('reservation_decisions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('reservation_id')->constrained()->restrictOnDelete();
            $table->foreignId('actor_id')->constrained('users')->restrictOnDelete();
            $table->string('status', 16);
            $table->string('reason', 255)->nullable();
            $table->boolean('coverage_acknowledged')->default(false);
            $table->timestamp('created_at');
        });
    }

    public function down(): void
    {
        if (\Illuminate\Support\Facades\DB::table('reservation_decisions')->exists()) {
            throw new RuntimeException('Riwayat keputusan masih tersimpan.');
        }
        Schema::dropIfExists('reservation_decisions');
    }
};
