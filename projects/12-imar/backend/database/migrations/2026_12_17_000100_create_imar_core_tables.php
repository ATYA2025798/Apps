<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** I'mar domain — spec §2 (docs/specs/12-imar.md). */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('partners', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('type', 20)->index(); // donor | implementer
            $table->string('contact_name')->nullable();
            $table->string('contact_phone', 20)->nullable();
            $table->string('email')->nullable();
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::table('users', function (Blueprint $table) {
            $table->foreign('partner_id')->references('id')->on('partners')->nullOnDelete();
        });

        Schema::create('areas', function (Blueprint $table) {
            $table->id();
            $table->string('governorate');
            $table->string('name'); // neighbourhood
            $table->string('code', 20)->unique();
            $table->decimal('center_lat', 10, 7)->nullable();
            $table->decimal('center_lng', 10, 7)->nullable();
            $table->json('polygon')->nullable(); // [[lat,lng], …]
            $table->timestamps();
            $table->softDeletes();
            $table->index('governorate');
        });

        Schema::create('area_user', function (Blueprint $table) {
            $table->id();
            $table->foreignId('area_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->timestamps();
            $table->unique(['area_id', 'user_id']);
        });

        Schema::create('buildings', function (Blueprint $table) {
            $table->id();
            $table->uuid('client_uuid')->nullable()->unique();
            $table->string('code', 30)->unique();
            $table->foreignId('area_id')->constrained()->restrictOnDelete();
            $table->decimal('lat', 10, 7);
            $table->decimal('lng', 10, 7);
            $table->string('landmark')->nullable();
            $table->unsignedSmallInteger('floors_count')->default(1);
            $table->string('type', 20)->default('residential'); // residential | mixed
            $table->string('structural_damage', 20)->nullable(); // DamageLevel
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->softDeletes();
            $table->index(['lat', 'lng']);
            $table->index('updated_at');
        });

        Schema::create('housing_units', function (Blueprint $table) {
            $table->id();
            $table->uuid('client_uuid')->nullable()->unique();
            $table->foreignId('building_id')->constrained()->restrictOnDelete();
            $table->smallInteger('floor')->default(0);
            $table->string('unit_number', 20);
            $table->decimal('area_m2', 8, 2)->default(0);
            $table->unsignedSmallInteger('rooms')->default(0);
            $table->string('owner_name');
            $table->text('owner_national_id')->nullable(); // encrypted cast
            $table->string('owner_id_hash', 64)->nullable()->index(); // HMAC for duplicate matching
            $table->string('owner_phone', 20)->nullable();
            $table->unsignedSmallInteger('household_size')->default(1);
            $table->json('vulnerabilities')->nullable();
            $table->foreignId('merged_into_id')->nullable()->constrained('housing_units')->nullOnDelete();
            $table->timestamps();
            $table->softDeletes();
            $table->unique(['building_id', 'floor', 'unit_number']);
            $table->index('updated_at');
        });

        Schema::create('boq_items', function (Blueprint $table) {
            $table->id();
            $table->string('code', 20)->unique();
            $table->string('category', 30)->index();
            $table->string('description_ar');
            $table->string('description_en');
            $table->string('unit', 10); // m2 | m3 | count | lm
            $table->unsignedBigInteger('unit_price'); // minor units
            $table->string('currency', 3)->default('USD');
            $table->boolean('is_active')->default(true);
            $table->timestamps();
            $table->softDeletes();
            $table->index('updated_at');
        });

        Schema::create('assessments', function (Blueprint $table) {
            $table->id();
            $table->uuid('client_uuid')->unique();
            $table->foreignId('housing_unit_id')->constrained()->restrictOnDelete();
            $table->foreignId('engineer_id')->constrained('users')->restrictOnDelete();
            $table->string('damage_level', 20)->index();
            $table->boolean('habitable')->default(false);
            $table->boolean('occupied')->default(false);
            $table->json('damage_items')->nullable(); // element => severity checklist
            $table->text('notes')->nullable();
            $table->decimal('gps_lat', 10, 7)->nullable();
            $table->decimal('gps_lng', 10, 7)->nullable();
            $table->decimal('gps_accuracy', 8, 2)->nullable();
            $table->timestamp('captured_at')->nullable();
            $table->string('status', 20)->default('draft')->index();
            $table->text('review_note')->nullable();
            $table->foreignId('reviewed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('reviewed_at')->nullable();
            $table->timestamp('submitted_at')->nullable();
            $table->unsignedInteger('version')->default(1);
            $table->unsignedBigInteger('estimated_cost')->default(0);
            $table->string('currency', 3)->default('USD');
            $table->timestamps();
            $table->softDeletes();
            $table->index('updated_at');
        });

        // Every returned version is kept (spec §3).
        Schema::create('assessment_versions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('assessment_id')->constrained()->cascadeOnDelete();
            $table->unsignedInteger('version');
            $table->json('snapshot');
            $table->text('review_note')->nullable();
            $table->foreignId('returned_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('created_at')->nullable();
            $table->unique(['assessment_id', 'version']);
        });

        Schema::create('assessment_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('assessment_id')->constrained()->cascadeOnDelete();
            $table->foreignId('boq_item_id')->constrained()->restrictOnDelete();
            $table->decimal('quantity', 10, 2);
            $table->unsignedBigInteger('unit_price'); // snapshot of the catalogue price
            $table->unsignedBigInteger('total');
            $table->timestamps();
        });

        Schema::create('assessment_photos', function (Blueprint $table) {
            $table->id();
            $table->uuid('client_uuid')->unique();
            $table->foreignId('assessment_id')->constrained()->cascadeOnDelete();
            $table->string('path')->nullable(); // set when complete
            $table->string('mime', 50)->default('image/jpeg');
            $table->unsignedInteger('size_bytes');
            $table->unsignedInteger('received_bytes')->default(0);
            $table->string('hash', 64); // sha256 announced by the client
            $table->decimal('lat', 10, 7)->nullable();
            $table->decimal('lng', 10, 7)->nullable();
            $table->timestamp('captured_at')->nullable();
            $table->timestamp('completed_at')->nullable();
            $table->timestamps();
            $table->index(['assessment_id', 'hash']);
        });

        Schema::create('cases', function (Blueprint $table) {
            $table->id();
            $table->foreignId('housing_unit_id')->unique()->constrained()->restrictOnDelete();
            $table->string('file_number', 20)->unique();
            $table->string('stage', 20)->default('surveyed')->index();
            $table->unsignedBigInteger('estimated_cost')->default(0);
            $table->unsignedBigInteger('funded_amount')->default(0);
            $table->string('currency', 3)->default('USD');
            $table->foreignId('partner_id')->nullable()->constrained()->nullOnDelete();
            $table->string('owner_access_code')->nullable(); // hashed
            $table->timestamp('stage_changed_at')->nullable();
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('case_events', function (Blueprint $table) {
            $table->id();
            $table->foreignId('case_id')->constrained('cases')->cascadeOnDelete();
            $table->string('from_stage', 20)->nullable();
            $table->string('to_stage', 20);
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->text('note')->nullable();
            $table->timestamp('at');
            $table->index(['case_id', 'at']);
        });

        Schema::create('allocations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('partner_id')->constrained()->restrictOnDelete();
            $table->foreignId('case_id')->constrained('cases')->restrictOnDelete();
            $table->unsignedBigInteger('amount');
            $table->string('currency', 3)->default('USD');
            $table->date('allocated_on');
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('duplicate_flags', function (Blueprint $table) {
            $table->id();
            $table->foreignId('unit_a_id')->constrained('housing_units')->cascadeOnDelete();
            $table->foreignId('unit_b_id')->constrained('housing_units')->cascadeOnDelete();
            $table->string('reason', 20); // distance | owner_id | both
            $table->decimal('distance_m', 8, 2)->nullable();
            $table->string('status', 20)->default('open')->index();
            $table->foreignId('resolved_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('resolved_at')->nullable();
            $table->text('resolution_note')->nullable();
            $table->timestamps();
            $table->unique(['unit_a_id', 'unit_b_id']);
        });

        Schema::create('appeals', function (Blueprint $table) {
            $table->id();
            $table->uuid('client_uuid')->nullable()->unique();
            $table->foreignId('case_id')->constrained('cases')->cascadeOnDelete();
            $table->text('text');
            $table->json('photos')->nullable();
            $table->string('status', 20)->default('open')->index();
            $table->text('response')->nullable();
            $table->foreignId('responded_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('responded_at')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        foreach (['appeals', 'duplicate_flags', 'allocations', 'case_events', 'cases', 'assessment_photos', 'assessment_items',
            'assessment_versions', 'assessments', 'boq_items', 'housing_units', 'buildings', 'area_user', 'areas'] as $t) {
            Schema::dropIfExists($t);
        }
        Schema::table('users', fn (Blueprint $table) => $table->dropForeign(['partner_id']));
        Schema::dropIfExists('partners');
    }
};
