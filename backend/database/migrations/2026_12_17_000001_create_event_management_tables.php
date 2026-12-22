<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    private function rules(Blueprint $t): void
    {
        $t->enum('mode', ['internal', 'external', 'info']);
        $t->unsignedInteger('quota')->nullable();
        $t->dateTime('opens_at')->nullable();
        $t->dateTime('closes_at')->nullable();
        $t->boolean('allow_cancel')->default(false);
        $t->string('external_url', 2048)->nullable();
    }

    public function up(): void
    {
        Schema::create('event_submissions', function (Blueprint $t) {
            $t->id();
            $t->uuid('public_id')->unique();
            $t->foreignId('student_id')->constrained('users')->restrictOnDelete();
            $t->uuid('request_id');
            $t->unique(['student_id', 'request_id']);
            $t->char('payload_hash', 64);
            $t->char('fingerprint', 64)->nullable()->unique();
            $t->string('title', 180);
            $t->string('category', 80);
            $t->string('organizer', 150);
            $t->text('contact_name');
            $t->text('contact_value');
            $t->string('location');
            $t->text('description');
            $t->string('information_url', 2048)->nullable();
            $t->dateTime('starts_at');
            $t->dateTime('ends_at');
            $t->string('poster_path');
            $this->rules($t);
            $t->enum('status', ['pending', 'approved', 'rejected'])->default('pending');
            $t->foreignId('reviewed_by')->nullable()->constrained('users')->restrictOnDelete();
            $t->dateTime('reviewed_at')->nullable();
            $t->dateTime('organizer_verified_at')->nullable();
            $t->text('rejection_reason')->nullable();
            $t->foreignId('event_id')->nullable()->unique()->constrained()->restrictOnDelete();
            $t->timestamps();
            $t->index(['status', 'id']);
            $t->index(['student_id', 'id']);
        });
        Schema::create('event_registration_settings', function (Blueprint $t) {
            $t->foreignId('event_id')->primary()->constrained()->restrictOnDelete();
            $this->rules($t);
            $t->dateTime('cancelled_at')->nullable();
            $t->foreignId('cancelled_by')->nullable()->constrained('users')->restrictOnDelete();
            $t->text('cancellation_reason')->nullable();
            $t->timestamps();
        });
        Schema::create('event_registrations', function (Blueprint $t) {
            $t->id();
            $t->uuid('public_id')->unique();
            $t->foreignId('event_id')->constrained()->restrictOnDelete();
            $t->foreignId('student_id')->constrained('users')->restrictOnDelete();
            $t->unique(['event_id', 'student_id']);
            $t->enum('status', ['registered', 'cancelled_by_student', 'cancelled_by_event']);
            $t->dateTime('registered_at');
            $t->dateTime('cancelled_at')->nullable();
            $t->timestamps();
            $t->index(['event_id', 'status', 'id']);
            $t->index(['student_id', 'id']);
        });
        Schema::create('event_activity_log', function (Blueprint $t) {
            $t->id();
            $t->foreignId('actor_id')->constrained('users')->restrictOnDelete();
            $t->foreignId('event_id')->nullable()->constrained()->restrictOnDelete();
            $t->foreignId('submission_id')->nullable()->constrained('event_submissions')->restrictOnDelete();
            $t->foreignId('registration_id')->nullable()->constrained('event_registrations')->restrictOnDelete();
            $t->string('action', 40);
            $t->uuid('request_id')->nullable();
            $t->unique(['actor_id', 'request_id']);
            $t->json('context')->nullable();
            $t->dateTime('created_at');
        });
    }

    public function down(): void
    {
        foreach (['event_activity_log', 'event_registrations', 'event_registration_settings', 'event_submissions'] as $table) {
            Schema::dropIfExists($table);
        }
    }
};
