<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('events', function (Blueprint $table): void {
            $table->id();
            $table->uuid('public_id')->unique();
            $table->string('title', 180);
            $table->text('description');
            $table->string('category', 80);
            $table->string('organizer', 150);
            $table->dateTime('starts_at');
            $table->dateTime('ends_at');
            $table->string('location', 255);
            $table->foreignId('building_id')->nullable()->constrained()->nullOnDelete();
            $table->string('poster_path')->nullable();
            $table->string('information_url', 2048)->nullable();
            $table->enum('status', ['draft', 'published'])->default('draft');
            $table->timestamps();

            $table->index('category');
            $table->index('starts_at');
            $table->index(['status', 'starts_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('events');
    }
};
