<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Muwalledi domain (spec §2). Money is integer minor units in the base currency (settings.base_currency).
 * Meter values are whole kWh. Records created by the mobile app carry a unique client_uuid (idempotent sync).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('settings', function (Blueprint $table) {
            $table->id();
            $table->string('key', 64)->unique();
            $table->json('value')->nullable();
            $table->timestamps();
        });

        Schema::create('power_sources', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('type', 16)->index();
            $table->unsignedInteger('capacity_kva')->default(0);
            $table->string('location')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('lines', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->foreignId('power_source_id')->constrained()->restrictOnDelete();
            $table->string('area')->nullable();
            $table->foreignId('collector_id')->nullable()->constrained('users')->nullOnDelete();
            $table->unsignedInteger('route_order')->default(0);
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('subscribers', function (Blueprint $table) {
            $table->id();
            $table->string('account_no', 20)->unique();
            $table->string('name');
            $table->string('phone', 20)->nullable()->index();
            $table->string('address')->nullable();
            $table->decimal('lat', 10, 7)->nullable();
            $table->decimal('lng', 10, 7)->nullable();
            $table->foreignId('line_id')->constrained()->restrictOnDelete();
            $table->string('category', 16)->index();
            $table->string('billing_type', 16)->index();
            $table->unsignedSmallInteger('contracted_amperes')->nullable();
            $table->string('status', 16)->default('active')->index();
            $table->unsignedInteger('route_order')->default(0);
            $table->foreignId('user_id')->nullable()->unique()->constrained()->nullOnDelete();
            $table->timestamps();
            $table->softDeletes();
            $table->index(['line_id', 'route_order']);
        });

        Schema::create('meters', function (Blueprint $table) {
            $table->id();
            $table->foreignId('subscriber_id')->constrained()->cascadeOnDelete();
            $table->string('serial', 40)->unique();
            $table->unsignedBigInteger('start_reading')->default(0);
            $table->unsignedTinyInteger('digits')->default(6);
            $table->date('installed_at');
            $table->date('removed_at')->nullable();
            $table->timestamps();
            $table->index(['subscriber_id', 'removed_at']);
        });

        Schema::create('tariffs', function (Blueprint $table) {
            $table->id();
            $table->string('billing_type', 16);
            $table->string('category', 16);
            // Ampere and flat prices are per billing period of this type; null for metered (price per kWh).
            $table->string('period_type', 16)->nullable();
            $table->unsignedInteger('price_minor');
            $table->string('currency', 3)->default('ILS');
            $table->date('effective_from');
            $table->string('notes')->nullable();
            $table->timestamps();
            $table->index(['billing_type', 'category', 'effective_from']);
        });

        Schema::create('meter_readings', function (Blueprint $table) {
            $table->id();
            $table->foreignId('meter_id')->constrained()->cascadeOnDelete();
            $table->foreignId('subscriber_id')->constrained()->cascadeOnDelete();
            $table->unsignedBigInteger('value');
            $table->unsignedInteger('consumption')->nullable();
            $table->string('photo_path')->nullable();
            $table->dateTime('read_at')->index();
            $table->foreignId('collector_id')->nullable()->constrained('users')->nullOnDelete();
            $table->decimal('lat', 10, 7)->nullable();
            $table->decimal('lng', 10, 7)->nullable();
            $table->string('flag', 16)->default('none')->index();
            $table->string('source', 16)->default('app');
            $table->uuid('client_uuid')->nullable()->unique();
            $table->dateTime('reviewed_at')->nullable();
            $table->foreignId('reviewed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->string('notes')->nullable();
            $table->timestamps();
            $table->index(['meter_id', 'read_at']);
            $table->index(['subscriber_id', 'read_at']);
        });

        Schema::create('billing_periods', function (Blueprint $table) {
            $table->id();
            $table->date('starts_on');
            $table->date('ends_on');
            $table->string('type', 16);
            $table->string('status', 16)->default('open')->index();
            $table->dateTime('issued_at')->nullable();
            $table->foreignId('issued_by')->nullable()->constrained('users')->nullOnDelete();
            $table->json('issue_report')->nullable();
            $table->dateTime('closed_at')->nullable();
            $table->timestamps();
            $table->unique(['type', 'starts_on']);
        });

        Schema::create('bills', function (Blueprint $table) {
            $table->id();
            $table->string('number', 30)->unique();
            $table->foreignId('subscriber_id')->constrained()->restrictOnDelete();
            $table->foreignId('billing_period_id')->constrained()->restrictOnDelete();
            $table->string('billing_type', 16);
            $table->unsignedBigInteger('previous_reading')->nullable();
            $table->unsignedBigInteger('current_reading')->nullable();
            $table->unsignedInteger('consumption_kwh')->nullable();
            $table->unsignedSmallInteger('amperes')->nullable();
            $table->foreignId('tariff_id')->nullable()->constrained()->nullOnDelete();
            $table->unsignedInteger('unit_price_minor');
            $table->unsignedInteger('amount_minor');
            $table->bigInteger('previous_balance_minor')->default(0);
            $table->bigInteger('total_minor');
            $table->unsignedInteger('paid_minor')->default(0);
            $table->string('currency', 3)->default('ILS');
            $table->date('due_date')->index();
            $table->string('status', 16)->default('unpaid')->index();
            $table->boolean('above_cap')->default(false);
            $table->timestamps();
            $table->unique(['subscriber_id', 'billing_period_id']);
        });

        Schema::create('payments', function (Blueprint $table) {
            $table->id();
            $table->string('receipt_no', 30)->unique();
            $table->foreignId('subscriber_id')->constrained()->restrictOnDelete();
            $table->unsignedInteger('amount_minor');
            $table->string('currency', 3)->default('ILS');
            $table->string('received_currency', 3)->default('ILS');
            $table->unsignedInteger('received_amount_minor');
            $table->string('exchange_rate', 20)->nullable();
            $table->string('method', 16)->index();
            $table->string('reference')->nullable();
            $table->foreignId('collector_id')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('recorded_by')->nullable()->constrained('users')->nullOnDelete();
            $table->dateTime('paid_at')->index();
            $table->uuid('client_uuid')->nullable()->unique();
            $table->string('notes')->nullable();
            $table->timestamps();
            $table->index(['collector_id', 'paid_at']);
        });

        Schema::create('payment_allocations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('payment_id')->constrained()->cascadeOnDelete();
            $table->foreignId('bill_id')->constrained()->cascadeOnDelete();
            $table->unsignedInteger('amount_minor');
            $table->timestamps();
        });

        Schema::create('ledger_entries', function (Blueprint $table) {
            $table->id();
            $table->foreignId('subscriber_id')->constrained()->restrictOnDelete();
            $table->string('type', 16)->index();
            // + increases what the subscriber owes (bill, fee), − decreases it (payment).
            $table->bigInteger('amount_minor');
            $table->nullableMorphs('reference');
            $table->string('description')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->dateTime('occurred_at')->index();
            $table->timestamps();
        });

        Schema::create('service_orders', function (Blueprint $table) {
            $table->id();
            $table->foreignId('subscriber_id')->constrained()->restrictOnDelete();
            $table->string('type', 16);
            $table->string('reason')->nullable();
            $table->string('status', 16)->default('pending')->index();
            $table->foreignId('assigned_to')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('approved_by')->nullable()->constrained('users')->nullOnDelete();
            $table->unsignedInteger('fee_minor')->default(0);
            $table->dateTime('done_at')->nullable();
            $table->foreignId('done_by')->nullable()->constrained('users')->nullOnDelete();
            $table->uuid('client_uuid')->nullable()->unique();
            $table->string('notes')->nullable();
            $table->timestamps();
            $table->index(['subscriber_id', 'type', 'status']);
        });

        Schema::create('collection_sessions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('collector_id')->constrained('users')->restrictOnDelete();
            $table->date('day');
            $table->unsignedInteger('payments_count')->default(0);
            $table->unsignedBigInteger('collected_cash_minor')->default(0);
            $table->unsignedBigInteger('handed_over_minor')->default(0);
            // handed_over − collected_cash: negative = shortage.
            $table->bigInteger('difference_minor')->default(0);
            $table->dateTime('closed_at')->nullable();
            $table->foreignId('confirmed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->dateTime('confirmed_at')->nullable();
            $table->uuid('client_uuid')->nullable()->unique();
            $table->string('notes')->nullable();
            $table->timestamps();
            $table->unique(['collector_id', 'day']);
        });

        Schema::create('fuel_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('power_source_id')->constrained()->restrictOnDelete();
            $table->unsignedInteger('liters');
            $table->unsignedInteger('price_per_liter_minor');
            $table->unsignedBigInteger('total_minor');
            $table->date('logged_on')->index();
            $table->decimal('run_hours', 7, 1)->nullable();
            $table->unsignedInteger('kwh_produced')->nullable();
            $table->string('notes')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });

        Schema::create('expenses', function (Blueprint $table) {
            $table->id();
            $table->foreignId('power_source_id')->nullable()->constrained()->nullOnDelete();
            $table->string('category', 16)->index();
            $table->unsignedBigInteger('amount_minor');
            $table->date('spent_on')->index();
            $table->string('description')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });

        Schema::create('schedules', function (Blueprint $table) {
            $table->id();
            $table->foreignId('power_source_id')->constrained()->cascadeOnDelete();
            $table->json('days');
            $table->time('starts_at');
            $table->time('ends_at');
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::create('announcements', function (Blueprint $table) {
            $table->id();
            $table->string('title');
            $table->text('body');
            $table->string('type', 20)->default('info');
            $table->dateTime('starts_at')->index();
            $table->dateTime('ends_at')->nullable()->index();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });

        // Empty target list = all lines.
        Schema::create('announcement_line', function (Blueprint $table) {
            $table->foreignId('announcement_id')->constrained()->cascadeOnDelete();
            $table->foreignId('line_id')->constrained()->cascadeOnDelete();
            $table->primary(['announcement_id', 'line_id']);
        });
    }

    public function down(): void
    {
        foreach (['announcement_line', 'announcements', 'schedules', 'expenses', 'fuel_logs', 'collection_sessions',
            'service_orders', 'ledger_entries', 'payment_allocations', 'payments', 'bills', 'billing_periods',
            'meter_readings', 'tariffs', 'meters', 'subscribers', 'lines', 'power_sources', 'settings'] as $t) {
            Schema::dropIfExists($t);
        }
    }
};
