<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Dukkani domain. Money = integer agorot (ILS minor units) unless a column says otherwise.
 * Quantities = integer thousandths ("milli") so weighed goods (kg) stay exact.
 * Every business table carries shop_id (simple multi-tenancy).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('shops', function (Blueprint $t) {
            $t->id();
            $t->string('name');
            $t->string('phone', 20)->nullable();
            $t->string('address')->nullable();
            $t->string('base_currency', 3)->default('ILS');
            $t->string('logo_path')->nullable();
            $t->string('owner_pin_hash')->nullable();
            $t->timestamps();
        });

        Schema::table('users', function (Blueprint $t) {
            $t->foreignId('shop_id')->nullable()->after('id')->constrained()->nullOnDelete();
        });

        Schema::create('categories', function (Blueprint $t) {
            $t->id();
            $t->foreignId('shop_id')->constrained()->cascadeOnDelete();
            $t->string('name');
            $t->unsignedSmallInteger('sort')->default(0);
            $t->timestamps();
            $t->softDeletes();
            $t->index(['shop_id', 'updated_at']);
        });

        Schema::create('products', function (Blueprint $t) {
            $t->id();
            $t->foreignId('shop_id')->constrained()->cascadeOnDelete();
            $t->foreignId('category_id')->nullable()->constrained()->nullOnDelete();
            $t->string('name');
            $t->string('barcode', 32)->nullable();
            $t->string('unit', 8)->default('piece');
            $t->boolean('sold_by_weight')->default(false);
            $t->unsignedInteger('cost_minor')->default(0);      // weighted average purchase cost per unit
            $t->unsignedInteger('price_minor');                 // selling price per unit
            $t->bigInteger('stock_milli')->default(0);          // may go negative (offline sales)
            $t->unsignedInteger('low_stock_milli')->default(0);
            $t->string('image_path')->nullable();
            $t->boolean('is_active')->default(true);
            $t->timestamps();
            $t->softDeletes();
            $t->unique(['shop_id', 'barcode']);
            $t->index(['shop_id', 'updated_at']);
        });

        Schema::create('suppliers', function (Blueprint $t) {
            $t->id();
            $t->foreignId('shop_id')->constrained()->cascadeOnDelete();
            $t->string('name');
            $t->string('phone', 20)->nullable();
            $t->text('notes')->nullable();
            $t->timestamps();
            $t->softDeletes();
        });

        Schema::create('purchases', function (Blueprint $t) {
            $t->id();
            $t->foreignId('shop_id')->constrained()->cascadeOnDelete();
            $t->foreignId('supplier_id')->nullable()->constrained()->nullOnDelete();
            $t->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $t->string('reference')->nullable();
            $t->date('purchased_on');
            $t->unsignedBigInteger('total_minor')->default(0);
            $t->text('note')->nullable();
            $t->timestamps();
            $t->index(['shop_id', 'purchased_on']);
        });

        Schema::create('purchase_items', function (Blueprint $t) {
            $t->id();
            $t->foreignId('purchase_id')->constrained()->cascadeOnDelete();
            $t->foreignId('product_id')->constrained();
            $t->unsignedBigInteger('qty_milli');
            $t->unsignedInteger('unit_cost_minor');
            $t->unsignedBigInteger('line_total_minor');
        });

        Schema::create('customers', function (Blueprint $t) {
            $t->id();
            $t->foreignId('shop_id')->constrained()->cascadeOnDelete();
            $t->string('name');
            $t->string('phone', 20)->nullable();
            $t->unsignedInteger('credit_limit_minor')->nullable(); // null = no limit
            $t->string('statement_token', 64)->unique();
            $t->text('notes')->nullable();
            $t->uuid('client_uuid')->nullable()->unique();
            $t->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $t->timestamps();
            $t->softDeletes();
            $t->index(['shop_id', 'updated_at']);
        });

        Schema::create('cash_sessions', function (Blueprint $t) {
            $t->id();
            $t->foreignId('shop_id')->constrained()->cascadeOnDelete();
            $t->foreignId('user_id')->constrained();
            $t->timestamp('opened_at');
            $t->timestamp('closed_at')->nullable();
            $t->unsignedBigInteger('opening_minor');
            $t->bigInteger('expected_minor')->nullable();
            $t->unsignedBigInteger('counted_minor')->nullable();
            $t->bigInteger('difference_minor')->nullable();
            $t->text('note')->nullable();
            $t->uuid('client_uuid')->nullable()->unique();
            $t->timestamps();
            $t->index(['shop_id', 'user_id', 'closed_at']);
        });

        Schema::create('sales', function (Blueprint $t) {
            $t->id();
            $t->foreignId('shop_id')->constrained()->cascadeOnDelete();
            $t->string('number', 20)->nullable();
            $t->foreignId('cashier_id')->constrained('users');
            $t->foreignId('customer_id')->nullable()->constrained()->nullOnDelete();
            $t->foreignId('cash_session_id')->nullable()->constrained()->nullOnDelete();
            $t->unsignedBigInteger('subtotal_minor');
            $t->unsignedBigInteger('discount_minor')->default(0);
            $t->unsignedBigInteger('total_minor');
            $t->unsignedBigInteger('cost_minor')->default(0);   // Σ purchase cost at sale time
            $t->string('payment_method', 8);
            $t->unsignedBigInteger('paid_cash_minor')->default(0); // ILS value of cash received
            $t->unsignedBigInteger('paid_app_minor')->default(0);  // bank/wallet app transfer
            $t->unsignedBigInteger('debt_minor')->default(0);      // put on the customer's account
            $t->string('currency', 3)->default('ILS');             // currency the cash was handed in
            $t->decimal('exchange_rate', 12, 6)->default(1);       // ILS per 1 unit of currency (snapshot)
            $t->unsignedBigInteger('cash_foreign_minor')->nullable(); // cash handed in `currency` minor units
            $t->string('limit_override', 12)->default('none');
            $t->timestamp('reviewed_at')->nullable();
            $t->foreignId('reviewed_by')->nullable()->constrained('users')->nullOnDelete();
            $t->uuid('client_uuid')->unique();
            $t->boolean('created_offline')->default(false);
            $t->timestamp('sold_at');
            $t->timestamps();
            $t->index(['shop_id', 'sold_at']);
            $t->index(['shop_id', 'limit_override', 'reviewed_at']);
        });

        Schema::create('sale_items', function (Blueprint $t) {
            $t->id();
            $t->foreignId('sale_id')->constrained()->cascadeOnDelete();
            $t->foreignId('product_id')->constrained();
            $t->string('name');
            $t->unsignedBigInteger('qty_milli');
            $t->unsignedInteger('unit_price_minor');
            $t->unsignedInteger('unit_cost_minor');
            $t->unsignedBigInteger('line_total_minor');
            $t->unsignedBigInteger('line_cost_minor');
            $t->index('product_id');
        });

        Schema::create('ledger_entries', function (Blueprint $t) {
            $t->id();
            $t->foreignId('shop_id')->constrained()->cascadeOnDelete();
            $t->foreignId('customer_id')->constrained();
            $t->string('type', 12);
            $t->bigInteger('amount_minor'); // signed ILS: + increases what the customer owes
            $t->foreignId('sale_id')->nullable()->constrained()->nullOnDelete();
            $t->foreignId('reverses_id')->nullable()->unique()->constrained('ledger_entries');
            $t->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $t->foreignId('cash_session_id')->nullable()->constrained()->nullOnDelete();
            $t->string('currency', 3)->default('ILS');
            $t->decimal('exchange_rate', 12, 6)->default(1);
            $t->unsignedBigInteger('foreign_amount_minor')->nullable();
            $t->string('note')->nullable();
            $t->uuid('client_uuid')->nullable()->unique();
            $t->timestamp('occurred_at');
            $t->timestamps();
            $t->index(['customer_id', 'occurred_at']);
            $t->index(['shop_id', 'type', 'occurred_at']);
        });

        Schema::create('stock_movements', function (Blueprint $t) {
            $t->id();
            $t->foreignId('shop_id')->constrained()->cascadeOnDelete();
            $t->foreignId('product_id')->constrained();
            $t->bigInteger('qty_milli'); // signed
            $t->string('reason', 10);
            $t->foreignId('sale_id')->nullable()->constrained()->nullOnDelete();
            $t->foreignId('purchase_id')->nullable()->constrained()->nullOnDelete();
            $t->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $t->string('note')->nullable();
            $t->timestamps();
            $t->index(['product_id', 'created_at']);
            $t->index(['shop_id', 'reason', 'created_at']);
        });

        Schema::create('exchange_rates', function (Blueprint $t) {
            $t->id();
            $t->foreignId('shop_id')->constrained()->cascadeOnDelete();
            $t->date('date');
            $t->string('currency', 3)->default('USD');
            $t->decimal('rate', 12, 6); // ILS per 1 unit
            $t->timestamps();
            $t->unique(['shop_id', 'date', 'currency']);
        });
    }

    public function down(): void
    {
        foreach (['exchange_rates', 'stock_movements', 'ledger_entries', 'sale_items', 'sales', 'cash_sessions',
            'customers', 'purchase_items', 'purchases', 'suppliers', 'products', 'categories'] as $table) {
            Schema::dropIfExists($table);
        }
        Schema::table('users', fn (Blueprint $t) => $t->dropConstrainedForeignId('shop_id'));
        Schema::dropIfExists('shops');
    }
};
