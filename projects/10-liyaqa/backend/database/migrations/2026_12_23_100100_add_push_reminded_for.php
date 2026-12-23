<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** What each phone reminder was sent for, so it goes out once and again only if the date moves. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('subscriptions', fn (Blueprint $table) => $table->date('push_reminded_for')->nullable()); // the end date
        Schema::table('bookings', fn (Blueprint $table) => $table->timestamp('push_reminded_for')->nullable()); // the class start
    }

    public function down(): void
    {
        Schema::table('subscriptions', fn (Blueprint $table) => $table->dropColumn('push_reminded_for'));
        Schema::table('bookings', fn (Blueprint $table) => $table->dropColumn('push_reminded_for'));
    }
};
