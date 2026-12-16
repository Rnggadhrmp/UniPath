<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('student_recovery_codes', function (Blueprint $table) {
            $table->id();
            $table->foreignId('student_id')->constrained('users');
            $table->foreignId('issued_by')->constrained('users');
            $table->unsignedInteger('session_version');
            $table->char('digest', 64)->nullable();
            $table->dateTime('issued_at');
            $table->dateTime('expires_at');
            $table->dateTime('redeemed_at')->nullable();
            $table->dateTime('revoked_at')->nullable();
            $table->foreignId('revoked_by')->nullable()->constrained('users');
            $table->index(['student_id', 'id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('student_recovery_codes');
    }
};
