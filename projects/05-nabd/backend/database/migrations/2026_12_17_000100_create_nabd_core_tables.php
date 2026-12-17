<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('hospitals', function (Blueprint $table) {
            $table->id();
            $table->string('name', 150);
            $table->string('city', 60)->index();
            $table->string('address', 255)->nullable();
            $table->string('blood_bank_phone', 20);
            $table->decimal('lat', 9, 6)->nullable();
            $table->decimal('lng', 9, 6)->nullable();
            $table->timestamp('verified_at')->nullable()->index();
            $table->foreignId('verified_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::table('users', function (Blueprint $table) {
            $table->foreign('hospital_id')->references('id')->on('hospitals')->nullOnDelete();
        });

        // Only blood type and donation dates are health data (acceptance criterion §8.4).
        Schema::create('donors', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->unique()->constrained()->cascadeOnDelete();
            $table->string('name', 120);
            $table->string('phone', 20)->unique();
            $table->string('gender', 10);
            $table->unsignedSmallInteger('birth_year');
            $table->string('blood_type', 3)->index();
            $table->string('city', 60)->index();
            $table->decimal('lat', 6, 2)->nullable(); // approximate (~1 km)
            $table->decimal('lng', 6, 2)->nullable();
            $table->boolean('available')->default(true)->index();
            $table->date('last_donation_at')->nullable();
            $table->string('last_donation_component', 12)->nullable();
            $table->unsignedSmallInteger('notify_radius_km')->default(15);
            $table->timestamps();
            $table->softDeletes();
            $table->index(['available', 'blood_type']);
        });

        Schema::create('blood_requests', function (Blueprint $table) {
            $table->id();
            $table->uuid('client_uuid')->nullable()->unique();
            $table->foreignId('hospital_id')->constrained()->restrictOnDelete();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->string('blood_type', 3)->index();
            $table->string('component', 12);
            $table->unsignedSmallInteger('units_needed');
            $table->unsignedSmallInteger('units_received')->default(0);
            $table->string('urgency', 10)->index();
            $table->string('patient_initials', 5);
            $table->string('department', 80)->nullable();
            $table->string('notes', 255)->nullable();
            $table->timestamp('expires_at')->index();
            $table->string('status', 12)->default('open')->index();
            $table->timestamp('fulfilled_at')->nullable();
            $table->timestamp('closed_at')->nullable();
            $table->unsignedSmallInteger('last_batch_no')->default(0);
            $table->timestamp('last_batch_at')->nullable();
            $table->timestamps();
            $table->softDeletes();
            $table->index(['status', 'expires_at']);
        });

        Schema::create('request_responses', function (Blueprint $table) {
            $table->id();
            $table->foreignId('blood_request_id')->constrained()->cascadeOnDelete();
            $table->foreignId('donor_id')->constrained()->cascadeOnDelete();
            $table->string('status', 12)->index();
            $table->timestamp('accepted_at')->nullable();
            $table->timestamp('arrived_at')->nullable();
            $table->timestamp('donated_at')->nullable();
            $table->timestamp('no_show_at')->nullable();
            $table->timestamp('declined_at')->nullable();
            $table->timestamp('released_at')->nullable(); // request fulfilled before this donor arrived
            $table->timestamps();
            $table->unique(['blood_request_id', 'donor_id']);
        });

        Schema::create('request_notifications', function (Blueprint $table) {
            $table->id();
            $table->foreignId('blood_request_id')->constrained()->cascadeOnDelete();
            $table->foreignId('donor_id')->constrained()->cascadeOnDelete();
            $table->unsignedSmallInteger('batch_no');
            $table->decimal('distance_km', 7, 2)->nullable();
            $table->timestamp('notified_at');
            $table->unique(['blood_request_id', 'donor_id']);
        });

        Schema::create('donations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('donor_id')->constrained()->restrictOnDelete();
            $table->foreignId('hospital_id')->constrained()->restrictOnDelete();
            $table->foreignId('blood_request_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('request_response_id')->nullable()->unique()->constrained()->nullOnDelete();
            $table->date('donated_on')->index();
            $table->string('component', 12);
            $table->timestamp('confirmed_at')->nullable()->index();
            $table->foreignId('confirmed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('settings', function (Blueprint $table) {
            $table->id();
            $table->string('key', 60)->unique();
            $table->string('value', 255);
            $table->timestamps();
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
        Schema::dropIfExists('settings');
        Schema::dropIfExists('donations');
        Schema::dropIfExists('request_notifications');
        Schema::dropIfExists('request_responses');
        Schema::dropIfExists('blood_requests');
        Schema::dropIfExists('donors');
        Schema::table('users', fn (Blueprint $table) => $table->dropForeign(['hospital_id']));
        Schema::dropIfExists('hospitals');
    }
};
