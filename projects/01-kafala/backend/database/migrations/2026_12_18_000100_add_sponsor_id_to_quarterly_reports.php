<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * E2E fix: quarterly reports are generated per sponsor (sponsor_id) plus one staff copy (sponsor_id NULL),
 * so a co-sponsor of a shared sponsorship never sees the other sponsors' names, amounts or receipt numbers.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('quarterly_reports', function (Blueprint $table) {
            $table->foreignId('sponsor_id')->nullable()->after('orphan_id')->constrained()->cascadeOnDelete();
        });
        Schema::table('quarterly_reports', function (Blueprint $table) {
            $table->dropUnique(['orphan_id', 'period']);
            $table->unique(['orphan_id', 'sponsor_id', 'period']);
        });
    }

    public function down(): void
    {
        Schema::table('quarterly_reports', function (Blueprint $table) {
            $table->dropUnique(['orphan_id', 'sponsor_id', 'period']);
            $table->dropConstrainedForeignId('sponsor_id');
            $table->unique(['orphan_id', 'period']);
        });
    }
};
