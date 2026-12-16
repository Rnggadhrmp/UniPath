<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('reservations', function (Blueprint $table): void {
            $table->char('mobile_request_key', 32)->nullable();
            $table->unique(['user_id', 'mobile_request_key'], 'uq_reservations_mobile_request');
        });
    }

    public function down(): void
    {
        Schema::table('reservations', function (Blueprint $table): void {
            $table->dropUnique('uq_reservations_mobile_request');
            $table->dropColumn('mobile_request_key');
        });
    }
};
