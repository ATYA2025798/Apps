<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Eyadati data model (docs/specs/04-eyadati.md §2).
 * No medical records: appointments, queue and contact data only.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('clinics', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('slug', 60)->unique();               // public links: /book/{slug}, /display/{slug}
            $table->string('address')->nullable();
            $table->string('phone', 20)->nullable();
            $table->string('working_hours')->nullable();         // human text, e.g. "السبت–الخميس 9:00–17:00"
            $table->unsignedSmallInteger('avg_visit_minutes')->default(12);   // fallback until 10 real visits exist
            $table->unsignedTinyInteger('walk_in_every')->default(2);         // N: one walk-in after every N appointments
            $table->unsignedSmallInteger('late_grace_minutes')->default(15);  // later than this → treated as walk-in
            $table->unsignedSmallInteger('no_show_minutes')->default(10);     // called but not started → skipped
            $table->unsignedSmallInteger('booking_days_ahead')->default(14);
            $table->string('display_key', 40);                   // secret for the TV display URL
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::table('users', function (Blueprint $table) {
            $table->foreign('clinic_id')->references('id')->on('clinics')->nullOnDelete();
        });

        Schema::create('doctors', function (Blueprint $table) {
            $table->id();
            $table->foreignId('clinic_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->nullable()->unique()->constrained()->nullOnDelete(); // doctor's login
            $table->string('name');
            $table->string('specialty')->nullable();
            $table->unsignedInteger('fee')->default(0);           // minor units (agorot)
            $table->string('currency', 3)->default('ILS');
            $table->string('room', 30)->nullable();               // announced on the TV: "إلى عيادة …"
            $table->boolean('is_active')->default(true);
            $table->timestamps();
            $table->softDeletes();
            $table->index(['clinic_id', 'is_active']);
        });

        Schema::create('schedules', function (Blueprint $table) {
            $table->id();
            $table->foreignId('doctor_id')->constrained()->cascadeOnDelete();
            $table->string('weekday', 3);                         // sat..fri
            $table->string('starts_at', 5);                       // H:i local time (Asia/Gaza)
            $table->string('ends_at', 5);
            $table->unsignedSmallInteger('slot_minutes')->default(15);
            $table->unsignedSmallInteger('walk_in_capacity')->default(10);
            $table->timestamps();
            $table->unique(['doctor_id', 'weekday', 'starts_at']);
        });

        Schema::create('schedule_exceptions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('doctor_id')->constrained()->cascadeOnDelete();
            $table->date('date');
            $table->string('type', 20);                           // day_off | delay | custom_hours
            $table->unsignedSmallInteger('delay_minutes')->nullable();
            $table->string('starts_at', 5)->nullable();
            $table->string('ends_at', 5)->nullable();
            $table->string('note')->nullable();
            $table->timestamps();
            $table->unique(['doctor_id', 'date']);
        });

        Schema::create('patients', function (Blueprint $table) {
            $table->id();
            $table->foreignId('clinic_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete(); // app account (same phone)
            $table->string('name');
            $table->string('phone', 20);
            $table->unsignedSmallInteger('birth_year')->nullable();
            $table->timestamps();
            $table->softDeletes();
            $table->unique(['clinic_id', 'phone']);
        });

        Schema::create('appointments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('clinic_id')->constrained()->cascadeOnDelete();
            $table->foreignId('doctor_id')->constrained()->cascadeOnDelete();
            $table->foreignId('patient_id')->constrained()->cascadeOnDelete();
            $table->date('date');
            $table->string('time', 5);                            // H:i local
            $table->string('source', 10);                         // app | web | phone | walk_in
            $table->string('status', 15)->default('booked');
            // "doctor:date:time" while the appointment holds the slot; NULL once cancelled.
            // The unique index is the last line of defence against double booking (NULLs never collide).
            $table->string('slot_key', 40)->nullable()->unique();
            $table->uuid('client_uuid')->nullable()->unique();
            $table->string('code', 12)->unique();                 // public tracking link /b/{code}
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('cancelled_at')->nullable();
            $table->string('cancel_reason')->nullable();
            $table->timestamp('reminded_at')->nullable();
            $table->timestamps();
            $table->softDeletes();
            $table->index(['doctor_id', 'date', 'status']);
            $table->index(['clinic_id', 'date']);
            $table->index('updated_at');
        });

        Schema::create('queue_tickets', function (Blueprint $table) {
            $table->id();
            $table->foreignId('clinic_id')->constrained()->cascadeOnDelete();
            $table->foreignId('doctor_id')->constrained()->cascadeOnDelete();
            $table->date('date');
            $table->unsignedSmallInteger('number');
            $table->foreignId('appointment_id')->nullable()->unique()->constrained()->nullOnDelete();
            $table->foreignId('patient_id')->nullable()->constrained()->nullOnDelete();
            $table->string('kind', 12);                           // appointment | walk_in
            $table->string('status', 10)->default('waiting');     // waiting | called | serving | done | skipped
            $table->timestamp('checked_in_at');
            $table->timestamp('called_at')->nullable();
            $table->timestamp('served_at')->nullable();
            $table->timestamp('done_at')->nullable();
            $table->timestamp('skipped_at')->nullable();
            $table->timestamp('promoted_at')->nullable();         // "تقديم للدور التالي"
            $table->unsignedTinyInteger('recalls')->default(0);
            $table->timestamp('approaching_notified_at')->nullable();
            $table->timestamps();
            $table->unique(['doctor_id', 'date', 'number']);
            $table->index(['doctor_id', 'date', 'status']);
            $table->index(['clinic_id', 'date']);
            $table->index('updated_at');
        });

        Schema::create('notifications', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->string('type');
            $table->morphs('notifiable');
            $table->text('data');
            $table->timestamp('read_at')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('notifications');
        Schema::dropIfExists('queue_tickets');
        Schema::dropIfExists('appointments');
        Schema::dropIfExists('patients');
        Schema::dropIfExists('schedule_exceptions');
        Schema::dropIfExists('schedules');
        Schema::dropIfExists('doctors');
        Schema::table('users', fn (Blueprint $table) => $table->dropForeign(['clinic_id']));
        Schema::dropIfExists('clinics');
    }
};
