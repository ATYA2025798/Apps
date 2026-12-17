<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Wassel data model (docs/specs/07-wassel.md §2). Money columns are integer agorot (ILS minor units).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('zones', function (Blueprint $t) {
            $t->id();
            $t->string('name', 80)->unique();
            $t->unsignedInteger('delivery_fee');               // agorot
            $t->json('polygon')->nullable();                   // optional [[lat,lng],…]
            $t->decimal('center_lat', 9, 6)->nullable();
            $t->decimal('center_lng', 9, 6)->nullable();
            $t->boolean('is_active')->default(true)->index();
            $t->timestamps();
            $t->softDeletes();
        });

        Schema::create('merchants', function (Blueprint $t) {
            $t->id();
            $t->string('name', 120);
            $t->string('phone', 20);
            $t->string('pickup_address', 255);
            $t->foreignId('zone_id')->nullable()->constrained()->nullOnDelete();
            $t->unsignedInteger('fee_override')->nullable();   // agreed flat fee (agorot) instead of the zone fee
            $t->string('default_fee_payer', 10)->default('customer');
            $t->boolean('is_active')->default(true)->index();
            $t->text('notes')->nullable();
            $t->timestamps();
            $t->softDeletes();
        });

        Schema::table('users', function (Blueprint $t) {
            $t->foreign('merchant_id')->references('id')->on('merchants')->nullOnDelete();
        });

        Schema::create('customers', function (Blueprint $t) {
            $t->id();
            $t->string('name', 120);
            $t->string('phone', 20)->unique();
            $t->timestamps();
            $t->softDeletes();
        });

        Schema::create('addresses', function (Blueprint $t) {
            $t->id();
            $t->foreignId('customer_id')->constrained()->cascadeOnDelete();
            $t->foreignId('zone_id')->constrained();
            $t->string('description', 500);                    // "قرب مسجد …، الطابق الثاني"
            $t->decimal('lat', 9, 6)->nullable();
            $t->decimal('lng', 9, 6)->nullable();
            $t->unsignedInteger('uses_count')->default(0);
            $t->timestamp('last_used_at')->nullable();
            $t->timestamps();
            $t->softDeletes();
            $t->index(['customer_id', 'uses_count']);
        });

        Schema::create('drivers', function (Blueprint $t) {
            $t->id();
            $t->foreignId('user_id')->nullable()->unique()->constrained()->nullOnDelete();
            $t->string('name', 120);
            $t->string('phone', 20)->unique();
            $t->string('vehicle_type', 20)->default('motorcycle');
            $t->string('vehicle_plate', 20)->nullable();
            $t->string('status', 12)->default('offline')->index();
            $t->unsignedTinyInteger('commission_percent')->default(40);
            $t->decimal('last_lat', 9, 6)->nullable();
            $t->decimal('last_lng', 9, 6)->nullable();
            $t->timestamp('last_location_at')->nullable();
            $t->boolean('is_active')->default(true)->index();
            $t->timestamps();
            $t->softDeletes();
        });

        Schema::create('driver_settlements', function (Blueprint $t) {
            $t->id();
            $t->foreignId('driver_id')->constrained();
            $t->date('date')->index();                          // business date (Asia/Gaza) the settlement was opened
            $t->string('status', 10)->default('open')->index();
            $t->unsignedInteger('orders_count')->default(0);
            $t->unsignedInteger('collected_total')->default(0);  // cash collected from customers
            $t->unsignedInteger('fees_total')->default(0);       // company charges (delivery + return fees)
            $t->unsignedInteger('driver_commission')->default(0);
            $t->unsignedInteger('expected_handover')->default(0); // collected − commission
            $t->unsignedInteger('received_amount')->nullable();   // entered by the dispatcher at close
            $t->integer('difference')->nullable();                // received − expected (negative = shortage)
            $t->foreignId('closed_by')->nullable()->constrained('users')->nullOnDelete();
            $t->timestamp('closed_at')->nullable();
            $t->text('notes')->nullable();
            $t->timestamps();
            $t->index(['driver_id', 'status']);
        });

        Schema::create('merchant_settlements', function (Blueprint $t) {
            $t->id();
            $t->foreignId('merchant_id')->constrained();
            $t->date('period_from');
            $t->date('period_to');
            $t->string('status', 10)->default('pending')->index();
            $t->unsignedInteger('orders_count')->default(0);
            $t->unsignedInteger('cod_collected')->default(0);
            $t->unsignedInteger('fees_deducted')->default(0);   // delivery fees paid by the merchant
            $t->unsignedInteger('return_fees')->default(0);
            $t->integer('payable')->default(0);                 // to the merchant (negative = merchant owes)
            $t->timestamp('paid_at')->nullable();
            $t->string('payment_reference', 120)->nullable();
            $t->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $t->timestamps();
            $t->index(['merchant_id', 'status']);
        });

        Schema::create('orders', function (Blueprint $t) {
            $t->id();
            $t->string('number', 20)->unique();
            $t->uuid('client_uuid')->nullable()->unique();      // idempotent create (merchant API)
            $t->foreignId('merchant_id')->constrained();
            $t->foreignId('customer_id')->constrained();
            $t->foreignId('address_id')->constrained();
            $t->foreignId('zone_id')->constrained();            // snapshot of the address zone at creation
            $t->foreignId('driver_id')->nullable()->constrained()->nullOnDelete();
            $t->char('currency', 3)->default('ILS');
            $t->unsignedInteger('goods_value')->default(0);
            $t->unsignedInteger('cod_amount')->default(0);      // to collect for the merchant
            $t->unsignedInteger('delivery_fee');
            $t->string('fee_payer', 10);                        // customer|merchant
            $t->unsignedInteger('collected_amount')->nullable(); // cash actually collected on delivery
            $t->unsignedInteger('return_fee')->default(0);
            $t->unsignedInteger('driver_commission')->default(0);
            $t->string('status', 12)->default('new')->index();
            $t->unsignedTinyInteger('attempts')->default(0);    // failed attempts
            $t->string('failure_reason', 30)->nullable();
            $t->text('notes')->nullable();
            $t->string('tracking_token', 40)->unique();
            $t->foreignId('driver_settlement_id')->nullable()->constrained()->nullOnDelete();
            $t->foreignId('merchant_settlement_id')->nullable()->constrained()->nullOnDelete();
            $t->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $t->timestamp('assigned_at')->nullable();
            $t->timestamp('picked_up_at')->nullable();
            $t->timestamp('on_the_way_at')->nullable();
            $t->timestamp('delivered_at')->nullable()->index();
            $t->timestamp('failed_at')->nullable();
            $t->timestamp('returned_at')->nullable();
            $t->timestamps();
            $t->softDeletes();
            $t->index(['driver_id', 'status']);
            $t->index(['merchant_id', 'status']);
            $t->index('created_at');
            $t->index('updated_at');
        });

        Schema::create('order_events', function (Blueprint $t) {
            $t->id();
            $t->foreignId('order_id')->constrained()->cascadeOnDelete();
            $t->uuid('client_uuid')->nullable()->unique();      // idempotent status updates from the app outbox
            $t->string('status', 12);
            $t->string('from_status', 12)->nullable();
            $t->foreignId('actor_id')->nullable()->constrained('users')->nullOnDelete();
            $t->foreignId('driver_id')->nullable()->constrained()->nullOnDelete();
            $t->decimal('lat', 9, 6)->nullable();
            $t->decimal('lng', 9, 6)->nullable();
            $t->string('reason', 30)->nullable();
            $t->text('note')->nullable();
            $t->string('photo_path')->nullable();
            $t->timestamp('happened_at');                       // device time (offline updates arrive later)
            $t->timestamps();
            $t->index(['order_id', 'happened_at']);
        });

        Schema::create('proofs', function (Blueprint $t) {
            $t->id();
            $t->foreignId('order_id')->unique()->constrained()->cascadeOnDelete();
            $t->string('photo_path')->nullable();
            $t->string('recipient_name', 120);
            $t->string('signature_path')->nullable();
            $t->timestamps();
        });

        Schema::create('driver_locations', function (Blueprint $t) {
            $t->id();
            $t->foreignId('driver_id')->constrained()->cascadeOnDelete();
            $t->foreignId('order_id')->nullable()->constrained()->nullOnDelete();
            $t->decimal('lat', 9, 6);
            $t->decimal('lng', 9, 6);
            $t->unsignedSmallInteger('accuracy')->nullable();   // metres
            $t->timestamp('recorded_at')->index();
            $t->timestamps();
            $t->index(['driver_id', 'recorded_at']);
        });
    }

    public function down(): void
    {
        Schema::table('users', fn (Blueprint $t) => $t->dropForeign(['merchant_id']));
        foreach (['driver_locations', 'proofs', 'order_events', 'orders', 'merchant_settlements', 'driver_settlements', 'drivers', 'addresses', 'customers', 'merchants', 'zones'] as $table) {
            Schema::dropIfExists($table);
        }
    }
};
