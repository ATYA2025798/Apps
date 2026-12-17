<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Academia domain (spec §2). Money is stored in integer minor units + currency.
 * Dates/times: UTC instants in *_at columns; "local" date/time columns are Asia/Gaza wall-clock values.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('courses', function (Blueprint $table) {
            $table->id();
            $table->string('title');
            $table->string('slug')->unique();
            $table->text('description')->nullable();
            $table->string('category', 60)->nullable();
            $table->unsignedSmallInteger('duration_hours');
            $table->unsignedInteger('price_minor');
            $table->string('currency', 3)->default('ILS');
            $table->string('image_path')->nullable();
            $table->string('status', 20)->default('draft')->index();
            // Certificate conditions
            $table->unsignedTinyInteger('min_attendance_pct')->default(75);
            $table->unsignedTinyInteger('min_grade_pct')->default(60);
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('trainers', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->nullable()->unique()->constrained()->nullOnDelete();
            $table->string('name');
            $table->string('phone', 20);
            $table->string('email')->nullable();
            $table->string('specialty')->nullable();
            $table->text('bio')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('rooms', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->unsignedSmallInteger('capacity');
            $table->string('location')->nullable();
            $table->boolean('has_screen')->default(true);
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('groups', function (Blueprint $table) {
            $table->id();
            $table->string('code', 30)->unique();
            $table->foreignId('course_id')->constrained()->restrictOnDelete();
            $table->foreignId('trainer_id')->constrained()->restrictOnDelete();
            $table->foreignId('room_id')->nullable()->constrained()->nullOnDelete();
            $table->date('start_date');
            $table->date('end_date');
            $table->json('days'); // ISO weekdays 1 (Mon) … 7 (Sun)
            $table->time('start_time');
            $table->time('end_time');
            $table->unsignedSmallInteger('capacity');
            $table->string('status', 20)->default('open')->index();
            $table->timestamps();
            $table->softDeletes();
            $table->index(['start_date', 'end_date']);
        });

        Schema::create('group_sessions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('group_id')->constrained()->cascadeOnDelete();
            $table->unsignedSmallInteger('number');
            $table->date('date')->index();
            $table->time('start_time');
            $table->time('end_time');
            $table->string('topic')->nullable();
            $table->string('status', 20)->default('scheduled')->index();
            $table->timestamp('opened_at')->nullable();
            $table->timestamp('closed_at')->nullable();
            $table->foreignId('opened_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->unique(['group_id', 'date', 'start_time']);
        });

        Schema::create('students', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->nullable()->unique()->constrained()->nullOnDelete();
            $table->string('name');
            $table->string('phone', 20)->unique();
            $table->string('email')->nullable();
            $table->date('birth_date')->nullable();
            $table->string('city')->nullable();
            $table->text('notes')->nullable();
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('enrollments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('student_id')->constrained()->restrictOnDelete();
            $table->foreignId('group_id')->constrained()->restrictOnDelete();
            $table->unsignedInteger('list_price_minor');
            $table->unsignedInteger('discount_minor')->default(0);
            $table->unsignedInteger('price_minor'); // after discount
            $table->string('currency', 3);
            $table->string('payment_plan', 20);
            $table->string('status', 20)->default('active')->index();
            $table->timestamp('enrolled_at');
            $table->timestamp('dropped_at')->nullable();
            $table->text('notes')->nullable();
            $table->timestamps();
            $table->softDeletes();
            $table->unique(['student_id', 'group_id']);
        });

        Schema::create('installments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('enrollment_id')->constrained()->cascadeOnDelete();
            $table->unsignedTinyInteger('sequence');
            $table->unsignedInteger('amount_minor');
            $table->string('currency', 3);
            $table->date('due_date')->index();
            $table->timestamp('paid_at')->nullable()->index();
            $table->string('payment_method', 20)->nullable();
            $table->string('receipt_no', 30)->nullable()->unique();
            $table->decimal('fx_rate_to_ils', 10, 4)->nullable(); // snapshot at payment time
            $table->foreignId('received_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('reminded_at')->nullable();
            $table->timestamps();
            $table->unique(['enrollment_id', 'sequence']);
        });

        Schema::create('attendances', function (Blueprint $table) {
            $table->id();
            $table->foreignId('group_session_id')->constrained()->cascadeOnDelete();
            $table->foreignId('student_id')->constrained()->cascadeOnDelete();
            $table->string('status', 20);
            $table->string('method', 20);
            $table->timestamp('scanned_at')->nullable();
            $table->foreignId('recorded_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            // Acceptance: no double attendance for a session.
            $table->unique(['group_session_id', 'student_id']);
            $table->index(['student_id', 'status']);
        });

        Schema::create('assessments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('group_id')->constrained()->cascadeOnDelete();
            $table->string('title');
            $table->unsignedTinyInteger('weight'); // relative weight, e.g. 30
            $table->unsignedSmallInteger('max_score')->default(100);
            $table->date('held_on')->nullable();
            $table->timestamps();
        });

        Schema::create('grades', function (Blueprint $table) {
            $table->id();
            $table->foreignId('assessment_id')->constrained()->cascadeOnDelete();
            $table->foreignId('student_id')->constrained()->cascadeOnDelete();
            $table->decimal('score', 6, 2);
            $table->foreignId('graded_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->unique(['assessment_id', 'student_id']);
        });

        Schema::create('certificates', function (Blueprint $table) {
            $table->id();
            $table->foreignId('enrollment_id')->constrained()->restrictOnDelete();
            $table->string('serial', 20)->unique();
            $table->string('verify_token', 64)->unique();
            $table->decimal('attendance_pct', 5, 2);
            $table->decimal('grade_pct', 5, 2)->nullable();
            $table->timestamp('issued_at');
            $table->foreignId('issued_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('revoked_at')->nullable();
            $table->string('revoke_reason')->nullable();
            $table->timestamps();
        });

        Schema::create('registration_requests', function (Blueprint $table) {
            $table->id();
            $table->foreignId('course_id')->constrained()->cascadeOnDelete();
            $table->foreignId('group_id')->nullable()->constrained()->nullOnDelete();
            $table->string('name');
            $table->string('phone', 20);
            $table->string('city')->nullable();
            $table->text('message')->nullable();
            $table->string('status', 20)->default('new')->index();
            $table->foreignId('student_id')->nullable()->constrained()->nullOnDelete();
            $table->timestamps();
            $table->index(['phone', 'course_id']);
        });
    }

    public function down(): void
    {
        foreach (['registration_requests', 'certificates', 'grades', 'assessments', 'attendances', 'installments', 'enrollments', 'students', 'group_sessions', 'groups', 'rooms', 'trainers', 'courses'] as $t) {
            Schema::dropIfExists($t);
        }
    }
};
