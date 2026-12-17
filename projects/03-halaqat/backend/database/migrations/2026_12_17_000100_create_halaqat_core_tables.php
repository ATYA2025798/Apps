<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // ---- Quran reference data (Tanzil metadata, imported by `php artisan halaqat:import-quran`) ----
        Schema::create('surahs', function (Blueprint $table) {
            $table->unsignedSmallInteger('id')->primary(); // surah number 1..114
            $table->string('name_ar', 40);
            $table->string('name_en', 40);
            $table->unsignedSmallInteger('ayah_count');
            $table->unsignedSmallInteger('start_page');
            $table->unsignedSmallInteger('end_page');
            $table->string('revelation', 10); // meccan | medinan
        });

        Schema::create('quran_pages', function (Blueprint $table) {
            $table->unsignedSmallInteger('id')->primary(); // page number 1..604
            $table->unsignedSmallInteger('first_surah');
            $table->unsignedSmallInteger('first_ayah');
            $table->unsignedSmallInteger('last_surah');
            $table->unsignedSmallInteger('last_ayah');
            $table->unsignedTinyInteger('juz');
            $table->unsignedTinyInteger('hizb');
            $table->index(['first_surah', 'first_ayah']);
            $table->index('juz');
        });

        // ---- Organisation ----
        Schema::create('centers', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('address')->nullable();
            $table->string('phone', 20)->nullable();
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::table('users', function (Blueprint $table) {
            $table->foreign('center_id')->references('id')->on('centers')->nullOnDelete();
        });

        Schema::create('circles', function (Blueprint $table) {
            $table->id();
            $table->foreignId('center_id')->constrained()->cascadeOnDelete();
            $table->foreignId('teacher_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('name');
            $table->time('starts_at')->nullable();
            $table->time('ends_at')->nullable();
            $table->json('days')->nullable(); // ["sat","sun",...]
            $table->string('gender', 10)->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
            $table->softDeletes();
            $table->unique(['center_id', 'name']);
        });

        Schema::create('students', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->date('birth_date')->nullable();
            $table->string('gender', 10);
            $table->foreignId('circle_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('parent_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('level', 20)->default('beginner');
            $table->unsignedSmallInteger('prior_pages')->default(0); // pages memorized before joining (in plan direction)
            $table->date('joined_on')->nullable();
            $table->boolean('is_active')->default(true);
            $table->text('notes')->nullable();
            $table->timestamps();
            $table->softDeletes();
            $table->index(['circle_id', 'is_active']);
        });

        Schema::create('plans', function (Blueprint $table) {
            $table->id();
            $table->foreignId('student_id')->unique()->constrained()->cascadeOnDelete();
            $table->unsignedSmallInteger('daily_new_lines')->default(5);   // 15 lines = one page
            $table->unsignedSmallInteger('daily_review_pages')->default(5);
            $table->string('direction', 20)->default('from_nas');
            $table->timestamps();
        });

        // ---- Daily work ----
        Schema::create('recitations', function (Blueprint $table) {
            $table->id();
            $table->uuid('client_uuid')->unique();
            $table->foreignId('student_id')->constrained()->cascadeOnDelete();
            $table->foreignId('teacher_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('type', 20);
            $table->unsignedSmallInteger('from_surah');
            $table->unsignedSmallInteger('from_ayah');
            $table->unsignedSmallInteger('to_surah');
            $table->unsignedSmallInteger('to_ayah');
            $table->unsignedSmallInteger('from_page');
            $table->unsignedSmallInteger('to_page');
            $table->unsignedSmallInteger('pages_count');
            $table->unsignedTinyInteger('grade'); // 1..5
            $table->unsignedSmallInteger('mistakes')->default(0);
            $table->string('note', 500)->nullable();
            $table->date('recited_on');
            $table->timestamps();
            $table->softDeletes();
            $table->index(['student_id', 'recited_on']);
            $table->index('recited_on');
            $table->index('updated_at');
        });

        Schema::create('page_progress', function (Blueprint $table) {
            $table->id();
            $table->foreignId('student_id')->constrained()->cascadeOnDelete();
            $table->unsignedSmallInteger('page');
            $table->string('status', 20);
            $table->unsignedTinyInteger('last_grade')->nullable();
            $table->date('last_recited_on')->nullable();
            $table->date('due_on')->nullable();
            $table->unsignedSmallInteger('times_recited')->default(0);
            $table->timestamps();
            $table->unique(['student_id', 'page']);
            $table->index(['student_id', 'due_on']);
            $table->index('status');
        });

        Schema::create('attendances', function (Blueprint $table) {
            $table->id();
            $table->uuid('client_uuid')->nullable()->unique();
            $table->foreignId('student_id')->constrained()->cascadeOnDelete();
            $table->foreignId('circle_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('recorded_by')->nullable()->constrained('users')->nullOnDelete();
            $table->date('date');
            $table->string('status', 10);
            $table->timestamp('parent_notified_at')->nullable();
            $table->timestamps();
            $table->unique(['student_id', 'date']);
            $table->index(['circle_id', 'date']);
            $table->index('updated_at');
        });

        Schema::create('exams', function (Blueprint $table) {
            $table->id();
            $table->foreignId('student_id')->constrained()->cascadeOnDelete();
            $table->foreignId('examiner_id')->nullable()->constrained('users')->nullOnDelete();
            $table->unsignedTinyInteger('juz_from');
            $table->unsignedTinyInteger('juz_to');
            $table->unsignedTinyInteger('score'); // 0..100
            $table->date('exam_date');
            $table->string('notes', 500)->nullable();
            $table->timestamps();
            $table->softDeletes();
            $table->index(['student_id', 'exam_date']);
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
        Schema::dropIfExists('exams');
        Schema::dropIfExists('attendances');
        Schema::dropIfExists('page_progress');
        Schema::dropIfExists('recitations');
        Schema::dropIfExists('plans');
        Schema::dropIfExists('students');
        Schema::dropIfExists('circles');
        Schema::table('users', fn (Blueprint $table) => $table->dropForeign(['center_id']));
        Schema::dropIfExists('centers');
        Schema::dropIfExists('quran_pages');
        Schema::dropIfExists('surahs');
    }
};
