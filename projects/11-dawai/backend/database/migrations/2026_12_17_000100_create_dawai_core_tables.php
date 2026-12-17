<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Dawai domain. Money = integer agorot (ILS minor units). Quantities = whole packs (integers).
 * A network of pharmacies; pharmacy staff rows carry pharmacy_id, patients and the network admin do not.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('pharmacies', function (Blueprint $t) {
            $t->id();
            $t->string('name');
            $t->string('address')->nullable();
            $t->string('district', 80)->index();
            $t->decimal('lat', 10, 7);
            $t->decimal('lng', 10, 7);
            $t->string('phone', 20)->nullable();
            $t->string('working_hours', 120)->nullable();
            $t->boolean('night_shift')->default(false);
            $t->boolean('public_listing')->default(true);
            $t->boolean('is_active')->default(true);
            $t->timestamps();
            $t->softDeletes();
        });

        Schema::table('users', function (Blueprint $t) {
            $t->foreignId('pharmacy_id')->nullable()->after('id')->constrained()->nullOnDelete();
        });

        Schema::create('active_ingredients', function (Blueprint $t) {
            $t->id();
            $t->string('name')->unique();
            $t->string('name_ar')->nullable();
            $t->timestamps();
            $t->softDeletes();
        });

        Schema::create('medicines', function (Blueprint $t) {
            $t->id();
            $t->string('name_ar');
            $t->string('name_en');
            $t->foreignId('active_ingredient_id')->constrained()->restrictOnDelete();
            $t->string('strength', 40);              // e.g. "500 mg", "250 mg/5 ml"
            $t->string('form', 20);                  // MedicineForm
            $t->string('pack_size', 40)->nullable(); // e.g. "20 قرص"
            $t->string('barcode', 32)->nullable()->unique();
            $t->boolean('prescription_only')->default(false);
            $t->boolean('is_chronic')->default(false);
            $t->timestamps();
            $t->softDeletes();
            $t->index(['active_ingredient_id', 'strength', 'form']);
            $t->index('updated_at');
        });

        Schema::create('batches', function (Blueprint $t) {
            $t->id();
            $t->foreignId('pharmacy_id')->constrained()->cascadeOnDelete();
            $t->foreignId('medicine_id')->constrained()->restrictOnDelete();
            $t->string('batch_no', 40);
            $t->date('expiry_date')->index();
            $t->integer('quantity')->default(0);          // on hand, never negative (enforced by actions)
            $t->integer('reserved_qty')->default(0);      // held for an accepted exchange transfer
            $t->unsignedInteger('purchase_price_minor')->default(0);
            $t->unsignedInteger('sale_price_minor')->default(0);
            $t->string('supplier')->nullable();
            $t->string('client_uuid', 36)->nullable()->unique();
            $t->timestamps();
            $t->softDeletes();
            $t->index(['pharmacy_id', 'medicine_id', 'expiry_date']);
            $t->index(['pharmacy_id', 'updated_at']);
        });

        Schema::create('dispenses', function (Blueprint $t) {
            $t->id();
            $t->foreignId('pharmacy_id')->constrained()->cascadeOnDelete();
            $t->foreignId('pharmacist_id')->nullable()->constrained('users')->nullOnDelete();
            $t->string('number', 30);
            $t->unsignedBigInteger('total_minor')->default(0);
            $t->string('currency', 3)->default('ILS');
            $t->string('payment_method', 12)->default('cash');
            $t->boolean('with_prescription')->default(false);
            $t->string('prescription_path')->nullable();
            $t->string('client_uuid', 36)->unique();
            $t->boolean('created_offline')->default(false);
            $t->boolean('has_conflict')->default(false)->index();
            $t->timestamp('dispensed_at')->index();
            $t->timestamps();
            $t->softDeletes();
            $t->unique(['pharmacy_id', 'number']);
        });

        Schema::create('dispense_items', function (Blueprint $t) {
            $t->id();
            $t->foreignId('dispense_id')->constrained()->cascadeOnDelete();
            $t->foreignId('medicine_id')->constrained()->restrictOnDelete();
            $t->foreignId('batch_id')->nullable()->constrained()->nullOnDelete();
            $t->unsignedInteger('quantity');
            $t->unsignedInteger('unit_price_minor');
            $t->unsignedBigInteger('line_total_minor');
            $t->timestamps();
        });

        Schema::create('stock_movements', function (Blueprint $t) {
            $t->id();
            $t->foreignId('pharmacy_id')->constrained()->cascadeOnDelete();
            $t->foreignId('batch_id')->constrained()->cascadeOnDelete();
            $t->string('type', 16)->index();      // MovementType
            $t->integer('quantity');              // signed: + in, - out
            $t->string('reason')->nullable();
            $t->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $t->nullableMorphs('source');         // dispense / transfer_request
            $t->string('client_uuid', 36)->nullable()->unique();
            $t->timestamps();
            $t->index(['pharmacy_id', 'created_at']);
        });

        Schema::create('stock_conflicts', function (Blueprint $t) {
            $t->id();
            $t->foreignId('pharmacy_id')->constrained()->cascadeOnDelete();
            $t->foreignId('dispense_id')->nullable()->constrained()->cascadeOnDelete();
            $t->foreignId('medicine_id')->constrained()->restrictOnDelete();
            $t->foreignId('batch_id')->nullable()->constrained()->nullOnDelete();
            $t->string('kind', 20);                 // ConflictKind
            $t->unsignedInteger('requested_qty');
            $t->unsignedInteger('fulfilled_qty');
            $t->text('note')->nullable();
            $t->timestamp('resolved_at')->nullable()->index();
            $t->foreignId('resolved_by')->nullable()->constrained('users')->nullOnDelete();
            $t->timestamps();
        });

        Schema::create('exchange_offers', function (Blueprint $t) {
            $t->id();
            $t->foreignId('pharmacy_id')->constrained()->cascadeOnDelete();
            $t->foreignId('batch_id')->constrained()->cascadeOnDelete();
            $t->unsignedInteger('quantity');          // remaining offered packs
            $t->unsignedInteger('price_minor');       // discounted price per pack
            $t->string('reason', 16);                 // OfferReason
            $t->date('expires_on');                   // offer end date
            $t->string('status', 12)->default('open')->index();
            $t->text('note')->nullable();
            $t->timestamps();
            $t->softDeletes();
        });

        Schema::create('transfer_requests', function (Blueprint $t) {
            $t->id();
            $t->foreignId('offer_id')->constrained('exchange_offers')->cascadeOnDelete();
            $t->foreignId('from_pharmacy_id')->constrained('pharmacies')->cascadeOnDelete();
            $t->foreignId('to_pharmacy_id')->constrained('pharmacies')->cascadeOnDelete();
            $t->foreignId('received_batch_id')->nullable()->constrained('batches')->nullOnDelete();
            $t->unsignedInteger('quantity');
            $t->string('status', 12)->default('requested')->index();
            $t->foreignId('requested_by')->nullable()->constrained('users')->nullOnDelete();
            $t->text('note')->nullable();
            $t->timestamp('accepted_at')->nullable();
            $t->timestamp('shipped_at')->nullable();
            $t->timestamp('received_at')->nullable();
            $t->timestamps();
        });

        Schema::create('availability_alerts', function (Blueprint $t) {
            $t->id();
            $t->foreignId('user_id')->constrained()->cascadeOnDelete();
            $t->foreignId('medicine_id')->nullable()->constrained()->cascadeOnDelete();
            $t->foreignId('active_ingredient_id')->nullable()->constrained()->cascadeOnDelete();
            $t->string('district', 80)->nullable();
            $t->decimal('lat', 10, 7)->nullable();
            $t->decimal('lng', 10, 7)->nullable();
            $t->unsignedSmallInteger('radius_km')->nullable();
            $t->foreignId('notified_pharmacy_id')->nullable()->constrained('pharmacies')->nullOnDelete();
            $t->timestamp('notified_at')->nullable()->index();
            $t->timestamps();
        });

        Schema::create('search_logs', function (Blueprint $t) {
            $t->id();
            $t->foreignId('medicine_id')->nullable()->constrained()->nullOnDelete();
            $t->string('query', 120)->nullable();
            $t->string('district', 80)->nullable();
            $t->boolean('found')->default(false);
            $t->timestamp('created_at')->index();
        });

        Schema::create('notifications', function (Blueprint $t) {
            $t->uuid('id')->primary();
            $t->string('type');
            $t->morphs('notifiable');
            $t->text('data');
            $t->timestamp('read_at')->nullable();
            $t->timestamps();
        });

        Schema::create('settings', function (Blueprint $t) {
            $t->string('key')->primary();
            $t->text('value')->nullable();
            $t->timestamps();
        });
    }

    public function down(): void
    {
        foreach (['settings', 'notifications', 'search_logs', 'availability_alerts', 'transfer_requests', 'exchange_offers',
            'stock_conflicts', 'stock_movements', 'dispense_items', 'dispenses', 'batches', 'medicines', 'active_ingredients'] as $table) {
            Schema::dropIfExists($table);
        }
        Schema::table('users', fn (Blueprint $t) => $t->dropConstrainedForeignId('pharmacy_id'));
        Schema::dropIfExists('pharmacies');
    }
};
