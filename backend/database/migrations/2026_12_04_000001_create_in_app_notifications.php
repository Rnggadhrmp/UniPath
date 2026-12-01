<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('in_app_notifications', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('user_id')->constrained()->restrictOnDelete();
            $table->string('resource_type', 16);
            $table->string('resource_id', 36);
            $table->unsignedBigInteger('transition_id');
            $table->string('status', 24);
            $table->string('title', 100);
            $table->string('message', 255);
            $table->timestamp('created_at');
            $table->timestamp('read_at')->nullable();
            $table->unique(['resource_type', 'transition_id']);
            $table->index(['user_id', 'id']);
            $table->index(['user_id', 'read_at']);
        });
    }

    public function down(): void
    {
        if (\Illuminate\Support\Facades\DB::table('in_app_notifications')->exists()) {
            throw new RuntimeException('Notifikasi masih tersimpan.');
        }
        Schema::drop('in_app_notifications');
    }
};
