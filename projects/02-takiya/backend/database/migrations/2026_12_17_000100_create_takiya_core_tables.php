<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('settings', function (Blueprint $table) {
            $table->string('key')->primary();
            $table->text('value')->nullable();
            $table->timestamps();
        });

        Schema::create('distribution_points', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('area');
            $table->decimal('lat', 10, 7)->nullable();
            $table->decimal('lng', 10, 7)->nullable();
            $table->foreignId('manager_id')->nullable()->constrained('users')->nullOnDelete();
            $table->boolean('is_active')->default(true)->index();
            $table->timestamps();
            $table->softDeletes();
        });

        // Distributors assigned to points (a distributor may serve more than one point).
        Schema::create('distribution_point_user', function (Blueprint $table) {
            $table->foreignId('distribution_point_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->primary(['distribution_point_id', 'user_id']);
        });

        Schema::create('households', function (Blueprint $table) {
            $table->id();
            $table->string('card_number', 20)->unique();
            $table->string('head_name');
            $table->string('phone', 20)->nullable();
            $table->unsignedSmallInteger('members_count');
            $table->foreignId('default_point_id')->constrained('distribution_points')->restrictOnDelete();
            $table->string('qr_token', 40)->unique();
            $table->string('status', 20)->default('active')->index();
            $table->text('special_needs')->nullable();
            $table->timestamps();
            $table->softDeletes();
            $table->index('updated_at');
        });

        Schema::create('cooking_batches', function (Blueprint $table) {
            $table->id();
            $table->date('date')->index();
            $table->string('dish');
            $table->unsignedInteger('portions_cooked');
            $table->unsignedBigInteger('total_cost_minor')->default(0);
            $table->string('currency', 3)->default('ILS');
            $table->json('photos')->nullable();
            $table->string('status', 20)->default('planned')->index();
            $table->text('notes')->nullable();
            // Closing snapshot (filled by CloseBatch)
            $table->unsignedInteger('portions_distributed')->nullable();
            $table->unsignedInteger('portions_remaining')->nullable();
            $table->unsignedBigInteger('cost_per_portion_minor')->nullable();
            $table->timestamp('distribution_started_at')->nullable();
            $table->timestamp('closed_at')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('batch_allocations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('batch_id')->constrained('cooking_batches')->cascadeOnDelete();
            $table->foreignId('point_id')->constrained('distribution_points')->restrictOnDelete();
            $table->unsignedInteger('portions');
            $table->timestamps();
            $table->unique(['batch_id', 'point_id']);
        });

        Schema::create('meal_claims', function (Blueprint $table) {
            $table->id();
            $table->uuid('client_uuid')->unique();
            $table->foreignId('household_id')->constrained()->restrictOnDelete();
            $table->foreignId('batch_id')->constrained('cooking_batches')->restrictOnDelete();
            $table->foreignId('point_id')->constrained('distribution_points')->restrictOnDelete();
            $table->foreignId('distributor_id')->constrained('users')->restrictOnDelete();
            $table->unsignedSmallInteger('portions');
            $table->timestamp('claimed_at')->index();
            $table->string('device_id', 100)->nullable();
            $table->timestamp('synced_at')->nullable();
            // "batch:household" for the first (valid) claim, NULL for conflicting ones →
            // a unique index guarantees one non-conflicting claim per household per batch.
            $table->string('dedupe_key', 40)->nullable()->unique();
            $table->boolean('conflict_flag')->default(false)->index();
            $table->foreignId('conflict_of_id')->nullable()->constrained('meal_claims')->nullOnDelete();
            $table->string('conflict_status', 20)->nullable()->index();
            $table->foreignId('reviewed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('reviewed_at')->nullable();
            $table->text('review_note')->nullable();
            $table->boolean('is_late')->default(false);
            $table->timestamps();
            $table->index(['batch_id', 'household_id']);
            $table->index(['batch_id', 'point_id']);
            $table->index('updated_at');
        });

        Schema::create('inventory_items', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('unit', 20);
            $table->decimal('quantity', 12, 3)->default(0);
            $table->decimal('alert_threshold', 12, 3)->default(0);
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('donors', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('country', 2)->nullable();
            $table->string('phone', 20)->nullable();
            $table->string('email')->nullable();
            $table->foreignId('user_id')->nullable()->unique()->constrained()->nullOnDelete();
            $table->text('notes')->nullable();
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('donations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('donor_id')->constrained()->restrictOnDelete();
            $table->string('type', 20)->index();
            $table->unsignedBigInteger('amount_minor')->nullable();
            $table->string('currency', 3)->nullable();
            $table->decimal('rate_to_ils', 12, 6)->nullable();
            $table->unsignedBigInteger('amount_ils_minor')->nullable();
            $table->foreignId('item_id')->nullable()->constrained('inventory_items')->nullOnDelete();
            $table->decimal('quantity', 12, 3)->nullable();
            $table->foreignId('batch_id')->nullable()->constrained('cooking_batches')->nullOnDelete();
            $table->date('received_at')->index();
            $table->text('note')->nullable();
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('inventory_movements', function (Blueprint $table) {
            $table->id();
            $table->foreignId('item_id')->constrained('inventory_items')->cascadeOnDelete();
            $table->string('type', 10);
            $table->string('source', 20)->index();
            $table->decimal('quantity', 12, 3);
            $table->unsignedBigInteger('unit_cost_minor')->nullable();
            $table->foreignId('batch_id')->nullable()->constrained('cooking_batches')->nullOnDelete();
            $table->foreignId('donation_id')->nullable()->constrained('donations')->nullOnDelete();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->text('note')->nullable();
            $table->timestamp('occurred_at')->index();
            $table->timestamps();
        });

        Schema::create('public_reports', function (Blueprint $table) {
            $table->id();
            $table->string('token', 40)->unique();
            $table->string('title');
            $table->date('period_from');
            $table->date('period_to');
            $table->foreignId('donor_id')->nullable()->constrained()->nullOnDelete();
            $table->boolean('is_published')->default(false)->index();
            $table->unsignedInteger('views_count')->default(0);
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        foreach (['public_reports', 'inventory_movements', 'donations', 'donors', 'inventory_items', 'meal_claims',
            'batch_allocations', 'cooking_batches', 'households', 'distribution_point_user', 'distribution_points', 'settings'] as $t) {
            Schema::dropIfExists($t);
        }
    }
};
