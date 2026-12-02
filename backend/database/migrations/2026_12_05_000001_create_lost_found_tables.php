<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('lost_found_items', function (Blueprint $table): void {
            $table->id();
            $table->uuid('public_id')->unique('uq_lost_found_items_public_id');
            $table->foreignId('reporter_user_id')->constrained('users', indexName: 'fk_lost_found_reporter')->restrictOnDelete();
            $table->string('item_type', 8);
            $table->string('category', 40);
            $table->string('title', 160);
            $table->text('description');
            $table->string('location_description', 255);
            $table->date('incident_date');
            $table->string('status', 20)->default('submitted');
            $table->string('photo_path', 255)->nullable();
            $table->string('photo_mime_type', 100)->nullable();
            $table->foreignId('reviewed_by_user_id')->nullable()->constrained('users', indexName: 'fk_lost_found_reviewer')->restrictOnDelete();
            $table->dateTime('reviewed_at')->nullable();
            $table->text('rejection_reason')->nullable();
            $table->text('resolution_note')->nullable();
            $table->dateTime('resolved_at')->nullable();
            $table->dateTime('created_at');
            $table->dateTime('updated_at');
            $table->index(['status', 'created_at'], 'ix_lost_found_status_created');
            $table->index(['item_type', 'status', 'created_at'], 'ix_lost_found_type_status');
            $table->index(['category', 'status'], 'ix_lost_found_category_status');
            $table->index(['reporter_user_id', 'created_at'], 'ix_lost_found_reporter_created');
        });

        Schema::create('lost_found_item_histories', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('lost_found_item_id')->constrained('lost_found_items', indexName: 'fk_lost_found_history_item')->restrictOnDelete();
            $table->foreignId('actor_user_id')->constrained('users', indexName: 'fk_lost_found_history_actor')->restrictOnDelete();
            $table->string('from_status', 20)->nullable();
            $table->string('to_status', 20);
            $table->text('note')->nullable();
            $table->dateTime('changed_at');
            $table->index(['lost_found_item_id', 'changed_at'], 'ix_lost_found_history_changed');
        });

        Schema::create('lost_found_claims', function (Blueprint $table): void {
            $table->id();
            $table->uuid('public_id')->unique('uq_lost_found_claims_public_id');
            $table->foreignId('lost_found_item_id')->constrained('lost_found_items', indexName: 'fk_lost_found_claim_item')->restrictOnDelete();
            $table->foreignId('claimant_user_id')->constrained('users', indexName: 'fk_lost_found_claimant')->restrictOnDelete();
            $table->text('evidence_description');
            $table->string('evidence_photo_path', 255)->nullable();
            $table->string('evidence_photo_mime_type', 100)->nullable();
            $table->string('status', 20)->default('pending');
            $table->foreignId('reviewed_by_user_id')->nullable()->constrained('users', indexName: 'fk_lost_found_claim_reviewer')->restrictOnDelete();
            $table->dateTime('reviewed_at')->nullable();
            $table->text('rejection_reason')->nullable();
            $table->dateTime('created_at');
            $table->dateTime('updated_at');
            $table->index(['lost_found_item_id', 'status'], 'ix_lost_found_claim_item_status');
            $table->index(['claimant_user_id', 'created_at'], 'ix_lost_found_claimant_created');
        });

        Schema::create('lost_found_claim_histories', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('lost_found_claim_id')->constrained('lost_found_claims', indexName: 'fk_lost_found_claim_history')->restrictOnDelete();
            $table->foreignId('actor_user_id')->constrained('users', indexName: 'fk_lost_found_claim_history_actor')->restrictOnDelete();
            $table->string('from_status', 20)->nullable();
            $table->string('to_status', 20);
            $table->text('note')->nullable();
            $table->dateTime('changed_at');
            $table->index(['lost_found_claim_id', 'changed_at'], 'ix_lost_found_claim_history_changed');
        });
    }

    public function down(): void
    {
        foreach (['lost_found_claim_histories', 'lost_found_claims', 'lost_found_item_histories', 'lost_found_items'] as $table) {
            if (Schema::hasTable($table) && DB::table($table)->exists()) {
                throw new RuntimeException('Data Pelaporan Barang Hilang dan Temuan masih tersimpan.');
            }
        }

        Schema::dropIfExists('lost_found_claim_histories');
        Schema::dropIfExists('lost_found_claims');
        Schema::dropIfExists('lost_found_item_histories');
        Schema::dropIfExists('lost_found_items');
    }
};
