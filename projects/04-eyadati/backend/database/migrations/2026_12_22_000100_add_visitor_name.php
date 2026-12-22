<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** One phone serves a whole family: who the visit is for, when it is not the person the phone is registered to. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('appointments', fn (Blueprint $table) => $table->string('visitor_name')->nullable());
        Schema::table('queue_tickets', fn (Blueprint $table) => $table->string('visitor_name')->nullable());
    }

    public function down(): void
    {
        Schema::table('appointments', fn (Blueprint $table) => $table->dropColumn('visitor_name'));
        Schema::table('queue_tickets', fn (Blueprint $table) => $table->dropColumn('visitor_name'));
    }
};
