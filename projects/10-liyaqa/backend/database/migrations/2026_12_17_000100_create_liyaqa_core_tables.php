<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Liyaqa domain (docs/specs/10-liyaqa.md §2). Money in integer minor units + currency.
 * Membership dates (start/end/freeze) are calendar dates in Asia/Gaza; instants are UTC.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('settings', function (Blueprint $table) {
            $table->string('key')->primary();
            $table->text('value')->nullable();
            $table->timestamps();
        });

        Schema::create('sections', function (Blueprint $table) {
            $table->id();
            $table->string('name', 80);
            $table->string('kind', 10)->index(); // men|women|mixed
            // {"sat":[["06:00","23:00"]], "sun":[...], ...} local Asia/Gaza times; missing/empty day = closed
            $table->json('opening_hours');
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::create('members', function (Blueprint $table) {
            $table->id();
            $table->string('membership_no', 20)->unique();
            $table->string('name', 120);
            $table->string('phone', 20)->index();
            $table->string('gender', 10);
            $table->date('birth_date')->nullable();
            $table->foreignId('section_id')->constrained()->restrictOnDelete();
            $table->string('qr_token', 64)->unique();
            $table->string('photo_path')->nullable();
            $table->string('health_notes', 500)->nullable();
            $table->foreignId('user_id')->nullable()->unique()->constrained()->nullOnDelete();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
            $table->softDeletes();
            $table->index('updated_at');
        });

        Schema::create('plans', function (Blueprint $table) {
            $table->id();
            $table->string('name', 80);
            $table->unsignedSmallInteger('duration_days');
            $table->unsignedBigInteger('price_minor');
            $table->string('currency', 3)->default('ILS');
            $table->unsignedSmallInteger('class_limit')->nullable(); // null = unlimited group classes
            $table->unsignedSmallInteger('max_freeze_days')->default(0);
            $table->boolean('is_active')->default(true);
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('subscriptions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('member_id')->constrained()->cascadeOnDelete();
            $table->foreignId('plan_id')->constrained()->restrictOnDelete();
            $table->date('start_date');
            $table->date('end_date')->index();
            $table->string('status', 12)->default('active')->index();
            $table->unsignedSmallInteger('frozen_days_used')->default(0);
            $table->unsignedBigInteger('price_minor');
            $table->unsignedBigInteger('discount_minor')->default(0);
            $table->string('currency', 3)->default('ILS');
            $table->timestamp('cancelled_at')->nullable();
            $table->timestamp('reminded_at')->nullable();
            $table->string('notes', 500)->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->softDeletes();
            $table->index(['member_id', 'status']);
        });

        Schema::create('subscription_freezes', function (Blueprint $table) {
            $table->id();
            $table->foreignId('subscription_id')->constrained()->cascadeOnDelete();
            $table->date('from_date');
            $table->date('to_date');
            $table->unsignedSmallInteger('days');
            $table->string('reason', 255);
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->index(['subscription_id', 'from_date']);
        });

        Schema::create('payments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('subscription_id')->constrained()->cascadeOnDelete();
            $table->unsignedBigInteger('amount_minor');
            $table->string('currency', 3);
            $table->decimal('rate_to_ils', 12, 6); // snapshot: 1 major unit = rate ILS
            $table->unsignedBigInteger('amount_ils_minor');
            $table->string('method', 10)->index();
            $table->timestamp('paid_at')->index();
            $table->string('receipt_no', 20)->unique();
            $table->foreignId('received_by')->nullable()->constrained('users')->nullOnDelete();
            $table->string('notes', 255)->nullable();
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('check_ins', function (Blueprint $table) {
            $table->id();
            $table->foreignId('member_id')->nullable()->constrained()->nullOnDelete();
            $table->string('scanned_token', 64)->nullable();
            $table->foreignId('section_id')->constrained()->restrictOnDelete();
            $table->timestamp('checked_at')->index();
            $table->string('result', 10)->index();
            $table->string('reason', 20)->nullable();
            $table->boolean('counted')->default(false);
            $table->string('client_result', 10)->nullable(); // what the offline device decided
            $table->string('device_id', 80)->nullable();
            $table->uuid('client_uuid')->nullable()->unique();
            $table->foreignId('checked_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->index(['member_id', 'checked_at']);
        });

        Schema::create('trainers', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->unique()->constrained()->cascadeOnDelete();
            $table->string('specialty', 120)->nullable();
            $table->text('bio')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('member_trainer', function (Blueprint $table) {
            $table->id();
            $table->foreignId('trainer_id')->constrained()->cascadeOnDelete();
            $table->foreignId('member_id')->constrained()->cascadeOnDelete();
            $table->timestamps();
            $table->unique(['trainer_id', 'member_id']);
        });

        Schema::create('gym_classes', function (Blueprint $table) {
            $table->id();
            $table->string('name', 80);
            $table->foreignId('trainer_id')->constrained()->restrictOnDelete();
            $table->foreignId('section_id')->constrained()->restrictOnDelete();
            $table->unsignedTinyInteger('weekday'); // Carbon dayOfWeek: 0 = Sunday … 6 = Saturday
            $table->string('start_time', 5); // HH:MM Asia/Gaza
            $table->unsignedSmallInteger('duration_minutes');
            $table->unsignedSmallInteger('capacity');
            $table->boolean('is_active')->default(true);
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('class_sessions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('gym_class_id')->constrained()->cascadeOnDelete();
            $table->timestamp('starts_at')->index();
            $table->timestamp('ends_at');
            $table->unsignedSmallInteger('capacity');
            $table->boolean('is_cancelled')->default(false);
            $table->timestamps();
            $table->unique(['gym_class_id', 'starts_at']);
        });

        Schema::create('bookings', function (Blueprint $table) {
            $table->id();
            $table->foreignId('class_session_id')->constrained()->cascadeOnDelete();
            $table->foreignId('member_id')->constrained()->cascadeOnDelete();
            $table->foreignId('subscription_id')->constrained()->cascadeOnDelete();
            $table->string('status', 10)->default('booked')->index();
            $table->boolean('credit_refunded')->default(false);
            $table->uuid('client_uuid')->unique();
            $table->timestamp('cancelled_at')->nullable();
            $table->foreignId('marked_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->unique(['class_session_id', 'member_id']);
            $table->index(['subscription_id', 'status']);
        });

        Schema::create('workout_plans', function (Blueprint $table) {
            $table->id();
            $table->foreignId('member_id')->unique()->constrained()->cascadeOnDelete();
            $table->foreignId('trainer_id')->nullable()->constrained()->nullOnDelete();
            $table->string('title', 120);
            // [{"name":"اليوم 1 — صدر","exercises":[{"name":"ضغط بار","sets":4,"reps":"8-10","rest_sec":90,"notes":null}]}]
            $table->json('days');
            $table->string('notes', 1000)->nullable();
            $table->timestamps();
        });

        Schema::create('measurements', function (Blueprint $table) {
            $table->id();
            $table->foreignId('member_id')->constrained()->cascadeOnDelete();
            $table->foreignId('trainer_id')->nullable()->constrained()->nullOnDelete();
            $table->date('measured_on');
            $table->decimal('weight_kg', 5, 2);
            $table->decimal('body_fat_pct', 4, 1)->nullable();
            $table->json('circumferences')->nullable(); // {"chest":100,"waist":84,"hips":98,"arm":35,"thigh":58} cm
            $table->string('notes', 500)->nullable();
            $table->uuid('client_uuid')->nullable()->unique();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->index(['member_id', 'measured_on']);
        });
    }

    public function down(): void
    {
        foreach (['measurements', 'workout_plans', 'bookings', 'class_sessions', 'gym_classes', 'member_trainer', 'trainers',
            'check_ins', 'payments', 'subscription_freezes', 'subscriptions', 'plans', 'members', 'sections', 'settings'] as $t) {
            Schema::dropIfExists($t);
        }
    }
};
