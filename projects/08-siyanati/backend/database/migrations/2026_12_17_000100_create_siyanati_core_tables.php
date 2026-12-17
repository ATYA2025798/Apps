<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Siyanati data model (spec §2). Money: integer agorot (ILS minor units) + currency column.
 * Single shop per installation (decision recorded in docs/ANALYSIS.md).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('customers', function (Blueprint $table) {
            $table->id();
            $table->string('name', 120);
            $table->string('phone', 20)->unique();
            $table->string('notes', 500)->nullable();
            $table->timestamps();
            $table->softDeletes();
            $table->index('name');
            $table->index('updated_at');
        });

        Schema::create('devices', function (Blueprint $table) {
            $table->id();
            $table->foreignId('customer_id')->constrained()->cascadeOnDelete();
            $table->string('type', 16)->default('phone');
            $table->string('brand', 60);
            $table->string('model', 80);
            $table->string('imei', 20)->nullable()->index();
            $table->string('serial', 60)->nullable()->index();
            $table->string('color', 40)->nullable();
            $table->timestamps();
            $table->softDeletes();
            $table->index(['brand', 'model']);
        });

        Schema::create('counters', function (Blueprint $table) {
            $table->string('key', 40)->primary();
            $table->unsignedInteger('value')->default(0);
        });

        Schema::create('parts', function (Blueprint $table) {
            $table->id();
            $table->string('name', 120);
            $table->string('sku', 40)->nullable()->unique();
            $table->json('compatible_models')->nullable();
            $table->unsignedInteger('cost_price')->default(0);
            $table->unsignedInteger('sell_price')->default(0);
            $table->string('currency', 3)->default('ILS');
            $table->integer('quantity')->default(0);
            $table->unsignedInteger('min_quantity')->default(1);
            $table->timestamps();
            $table->softDeletes();
            $table->index('name');
            $table->index('updated_at');
        });

        Schema::create('tickets', function (Blueprint $table) {
            $table->id();
            $table->string('number', 20)->unique();                     // S-2026-00123
            $table->foreignId('customer_id')->constrained()->restrictOnDelete();
            $table->foreignId('device_id')->constrained()->restrictOnDelete();
            $table->text('problem');                                      // as described by the customer
            $table->json('intake_check');                                // item => ok|damaged|not_checked
            $table->json('accessories')->nullable();                      // list of received accessories
            $table->string('intake_notes', 1000)->nullable();
            $table->string('lock_type', 16)->default('none');
            $table->text('lock_code')->nullable();                        // encrypted cast; wiped on delivery
            $table->string('signature_path')->nullable();
            $table->unsignedInteger('estimate')->nullable();              // initial estimate (agorot)
            $table->unsignedInteger('deposit')->default(0);               // paid at intake (agorot)
            $table->string('currency', 3)->default('ILS');
            $table->foreignId('technician_id')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('received_by')->nullable()->constrained('users')->nullOnDelete();
            $table->string('priority', 10)->default('normal');
            $table->timestamp('due_at')->nullable();
            $table->string('tracking_token', 40)->unique();
            $table->string('status', 24)->default('received');
            $table->foreignId('warranty_claim_of')->nullable();           // FK added after warranties exists
            $table->timestamp('ready_at')->nullable();
            $table->timestamp('delivered_at')->nullable();
            $table->timestamps();
            $table->softDeletes();
            $table->index(['status', 'priority']);
            $table->index(['technician_id', 'status']);
            $table->index('due_at');
            $table->index('ready_at');
            $table->index('updated_at');
        });

        Schema::create('ticket_events', function (Blueprint $table) {
            $table->id();
            $table->foreignId('ticket_id')->constrained()->cascadeOnDelete();
            $table->string('from_status', 24)->nullable();
            $table->string('status', 24);
            $table->string('note', 1000)->nullable();
            $table->boolean('is_public')->default(true);               // visible on the tracking page
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->string('actor', 20)->default('staff');               // staff | customer | system
            $table->timestamp('created_at')->useCurrent();
            $table->index(['ticket_id', 'created_at']);
        });

        Schema::create('ticket_photos', function (Blueprint $table) {
            $table->id();
            $table->foreignId('ticket_id')->constrained()->cascadeOnDelete();
            $table->string('stage', 10);                                  // intake | before | after
            $table->string('path');
            $table->string('caption', 120)->nullable();
            $table->foreignId('uploaded_by')->nullable()->constrained('users')->nullOnDelete();
            $table->uuid('client_uuid')->nullable()->unique();
            $table->timestamps();
            $table->index(['ticket_id', 'stage']);
        });

        Schema::create('quotes', function (Blueprint $table) {
            $table->id();
            $table->foreignId('ticket_id')->constrained()->cascadeOnDelete();
            $table->json('items');                                        // [{description, qty, unit_price}]
            $table->unsignedInteger('total');
            $table->string('currency', 3)->default('ILS');
            $table->string('note', 500)->nullable();
            $table->string('status', 10)->default('sent');
            $table->timestamp('sent_at')->nullable();
            $table->timestamp('decided_at')->nullable();
            $table->string('decided_via', 20)->nullable();                // tracking_page | staff
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->index(['ticket_id', 'status']);
        });

        Schema::create('ticket_parts', function (Blueprint $table) {
            $table->id();
            $table->foreignId('ticket_id')->constrained()->cascadeOnDelete();
            $table->foreignId('part_id')->constrained()->restrictOnDelete();
            $table->unsignedInteger('quantity')->default(1);
            $table->unsignedInteger('unit_price');                        // sell price snapshot
            $table->unsignedInteger('unit_cost');                         // cost snapshot (profit report)
            $table->foreignId('added_by')->nullable()->constrained('users')->nullOnDelete();
            $table->uuid('client_uuid')->nullable()->unique();
            $table->timestamps();
            $table->index('ticket_id');
        });

        Schema::create('invoices', function (Blueprint $table) {
            $table->id();
            $table->foreignId('ticket_id')->unique()->constrained()->cascadeOnDelete();
            $table->unsignedInteger('labor')->default(0);
            $table->unsignedInteger('parts_total')->default(0);
            $table->unsignedInteger('discount')->default(0);
            $table->unsignedInteger('total')->default(0);                 // labor + parts − discount
            $table->unsignedInteger('deposit')->default(0);               // from the ticket
            $table->unsignedInteger('amount_paid')->default(0);           // collected at hand-over
            $table->unsignedInteger('remaining')->default(0);             // total − deposit − amount_paid
            $table->string('currency', 3)->default('ILS');
            $table->string('payment_method', 16)->nullable();
            $table->timestamp('paid_at')->nullable();
            $table->foreignId('issued_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->softDeletes();
            $table->index('paid_at');
        });

        Schema::create('warranties', function (Blueprint $table) {
            $table->id();
            $table->foreignId('ticket_id')->unique()->constrained()->cascadeOnDelete();
            $table->foreignId('device_id')->constrained()->cascadeOnDelete();
            $table->unsignedSmallInteger('days');
            $table->string('covers', 500);
            $table->timestamp('starts_at');
            $table->timestamp('ends_at');
            $table->timestamps();
            $table->index(['device_id', 'ends_at']);
        });

        Schema::table('tickets', function (Blueprint $table) {
            $table->foreign('warranty_claim_of')->references('id')->on('warranties')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('tickets', fn (Blueprint $t) => $t->dropForeign(['warranty_claim_of']));
        foreach (['warranties', 'invoices', 'ticket_parts', 'quotes', 'ticket_photos', 'ticket_events', 'tickets', 'parts', 'counters', 'devices', 'customers'] as $t) {
            Schema::dropIfExists($t);
        }
    }
};
