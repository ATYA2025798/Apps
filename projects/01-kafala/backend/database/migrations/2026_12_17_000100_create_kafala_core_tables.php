<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('guardians', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('relationship', 50);
            $table->string('phone', 20)->index();
            $table->string('address')->nullable();
            $table->string('region', 100)->index();
            $table->text('notes')->nullable();
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('orphans', function (Blueprint $table) {
            $table->id();
            $table->string('code', 20)->unique();
            $table->string('full_name');
            $table->string('display_name', 60);
            $table->date('birth_date');
            $table->string('gender', 10);
            $table->foreignId('guardian_id')->constrained()->restrictOnDelete();
            $table->foreignId('agent_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('father_status', 20);
            $table->string('mother_status', 20);
            $table->string('education_stage', 100)->nullable();
            $table->text('health_summary')->nullable();
            $table->string('photo_path')->nullable();
            $table->string('privacy_level', 20)->default('initials');
            $table->string('status', 20)->default('waiting')->index();
            $table->timestamp('documents_reviewed_at')->nullable();
            $table->timestamps();
            $table->softDeletes();
            $table->index(['agent_id', 'status']);
            $table->index('updated_at');
        });

        Schema::create('orphan_documents', function (Blueprint $table) {
            $table->id();
            $table->foreignId('orphan_id')->constrained()->cascadeOnDelete();
            $table->string('type', 30);
            $table->string('file_path');
            $table->string('original_name')->nullable();
            $table->timestamps();
        });

        Schema::create('sponsors', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->nullable()->unique()->constrained()->nullOnDelete();
            $table->string('name');
            $table->string('country', 2);
            $table->string('phone', 20)->index();
            $table->string('email')->nullable();
            $table->string('preferred_currency', 3)->default('USD');
            $table->string('contact_method', 20)->default('whatsapp');
            $table->text('notes')->nullable();
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('sponsorships', function (Blueprint $table) {
            $table->id();
            $table->foreignId('orphan_id')->constrained()->restrictOnDelete();
            $table->foreignId('sponsor_id')->constrained()->restrictOnDelete();
            $table->unsignedBigInteger('amount_minor');
            $table->string('currency', 3);
            $table->string('frequency', 20)->default('monthly');
            $table->date('start_date');
            $table->date('end_date')->nullable();
            $table->string('status', 20)->default('active')->index();
            $table->unsignedTinyInteger('share_percent')->default(100);
            $table->timestamps();
            $table->softDeletes();
            $table->index(['orphan_id', 'status']);
            $table->index(['sponsor_id', 'status']);
            $table->index('updated_at');
        });

        Schema::create('exchange_rates', function (Blueprint $table) {
            $table->id();
            $table->string('from_currency', 3);
            $table->string('to_currency', 3);
            $table->decimal('rate', 14, 6);
            $table->date('date');
            $table->timestamps();
            $table->unique(['from_currency', 'to_currency', 'date']);
        });

        Schema::create('payments', function (Blueprint $table) {
            $table->id();
            $table->string('receipt_number', 30)->unique();
            $table->foreignId('sponsorship_id')->constrained()->restrictOnDelete();
            $table->unsignedBigInteger('amount_minor');
            $table->string('currency', 3);
            $table->decimal('exchange_rate', 14, 6);
            $table->unsignedBigInteger('amount_ils_minor');
            $table->char('period_month', 7); // YYYY-MM
            $table->date('paid_at');
            $table->string('method', 30);
            $table->string('reference')->nullable();
            $table->foreignId('recorded_by')->nullable()->constrained('users')->nullOnDelete();
            $table->string('receipt_path')->nullable();
            $table->text('notes')->nullable();
            $table->timestamps();
            $table->softDeletes();
            $table->unique(['sponsorship_id', 'period_month']);
            $table->index('period_month');
            $table->index('updated_at');
        });

        Schema::create('delivery_sessions', function (Blueprint $table) {
            $table->id();
            $table->uuid('client_uuid')->unique();
            $table->foreignId('agent_id')->constrained('users')->restrictOnDelete();
            $table->date('date');
            $table->string('region', 100);
            $table->string('status', 20)->default('open')->index();
            $table->timestamps();
            $table->index(['agent_id', 'date']);
        });

        Schema::create('videos', function (Blueprint $table) {
            $table->id();
            $table->uuid('upload_id')->unique();
            $table->foreignId('uploaded_by')->constrained('users')->restrictOnDelete();
            $table->unsignedBigInteger('upload_length');
            $table->unsignedBigInteger('upload_offset')->default(0);
            $table->string('original_name')->nullable();
            $table->string('mime', 100)->nullable();
            $table->string('path')->nullable();
            $table->string('thumbnail_path')->nullable();
            $table->unsignedInteger('duration_seconds')->nullable();
            $table->unsignedBigInteger('size_bytes')->nullable();
            $table->string('processing_status', 20)->default('uploading')->index();
            $table->text('processing_error')->nullable();
            $table->timestamps();
        });

        Schema::create('deliveries', function (Blueprint $table) {
            $table->id();
            $table->uuid('client_uuid')->unique();
            $table->foreignId('session_id')->constrained('delivery_sessions')->restrictOnDelete();
            $table->foreignId('sponsorship_id')->constrained()->restrictOnDelete();
            $table->foreignId('payment_id')->constrained()->restrictOnDelete();
            $table->char('period_month', 7);
            $table->unsignedBigInteger('amount_ils_minor');
            $table->foreignId('video_id')->nullable()->constrained()->nullOnDelete();
            $table->string('photo_path')->nullable();
            $table->string('signature_path')->nullable();
            $table->decimal('lat', 10, 7)->nullable();
            $table->decimal('lng', 10, 7)->nullable();
            $table->timestamp('delivered_at');
            $table->string('status', 20)->default('pending_upload')->index();
            $table->string('rejection_reason')->nullable();
            $table->foreignId('reviewed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('reviewed_at')->nullable();
            $table->timestamps();
            $table->softDeletes();
            $table->index(['payment_id', 'status']);
            $table->index('period_month');
            $table->index('updated_at');
        });

        Schema::create('share_links', function (Blueprint $table) {
            $table->id();
            $table->foreignId('delivery_id')->constrained()->cascadeOnDelete();
            $table->string('token', 64)->unique();
            $table->timestamp('expires_at')->nullable();
            $table->timestamp('first_viewed_at')->nullable();
            $table->timestamp('last_viewed_at')->nullable();
            $table->unsignedInteger('views_count')->default(0);
            $table->timestamp('sent_at')->nullable();
            $table->timestamps();
        });

        Schema::create('orphan_updates', function (Blueprint $table) {
            $table->id();
            $table->uuid('client_uuid')->nullable()->unique();
            $table->foreignId('orphan_id')->constrained()->cascadeOnDelete();
            $table->foreignId('author_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('type', 20);
            $table->text('body');
            $table->json('photos')->nullable();
            $table->boolean('visible_to_sponsor')->default(true);
            $table->timestamps();
            $table->softDeletes();
            $table->index(['orphan_id', 'created_at']);
        });

        Schema::create('quarterly_reports', function (Blueprint $table) {
            $table->id();
            $table->foreignId('orphan_id')->constrained()->cascadeOnDelete();
            $table->char('period', 7); // YYYY-QN
            $table->string('pdf_path');
            $table->timestamp('generated_at');
            $table->timestamps();
            $table->unique(['orphan_id', 'period']);
        });

        Schema::create('settings', function (Blueprint $table) {
            $table->string('key')->primary();
            $table->text('value')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        foreach (['settings', 'quarterly_reports', 'orphan_updates', 'share_links', 'deliveries', 'videos', 'delivery_sessions',
            'payments', 'exchange_rates', 'sponsorships', 'sponsors', 'orphan_documents', 'orphans', 'guardians'] as $t) {
            Schema::dropIfExists($t);
        }
    }
};
