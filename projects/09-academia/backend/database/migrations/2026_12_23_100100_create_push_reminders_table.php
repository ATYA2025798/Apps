<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /** One row per reminder already sent. The key lets only one run send it, even when two runs overlap. */
    public function up(): void
    {
        Schema::create('push_reminders', function (Blueprint $table) {
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('item', 60); // session-12-1766152800, installment-34-2026-12-19
            $table->timestamp('sent_at');
            $table->primary(['user_id', 'item']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('push_reminders');
    }
};
