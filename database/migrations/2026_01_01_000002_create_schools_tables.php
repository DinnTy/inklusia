<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('schools', function (Blueprint $table) {
            $table->id();
            $table->string('name', 150);
            $table->string('slug', 170)->unique();
            $table->string('npsn', 8)->nullable()->unique();
            $table->enum('education_level', ['paud', 'sd', 'smp', 'sma', 'smk', 'slb']);
            $table->enum('ownership', ['negeri', 'swasta'])->nullable();
            $table->string('address');
            $table->string('district', 100)->nullable();
            $table->string('city', 100);
            $table->string('province', 100);
            $table->string('postal_code', 10)->nullable();
            $table->decimal('latitude', 10, 7);
            $table->decimal('longitude', 10, 7);
            $table->string('phone', 30)->nullable();
            $table->string('email', 150)->nullable();
            $table->string('website')->nullable();
            $table->text('description')->nullable();
            $table->text('accessibility_notes')->nullable();
            $table->enum('verification_status', ['pending', 'verified', 'rejected'])->default('pending');
            $table->timestamp('verified_at')->nullable();
            $table->foreignId('verified_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->index(['province', 'city']);
            $table->index('education_level');
            $table->index('verification_status');
            $table->index('name');
        });

        Schema::create('facilities', function (Blueprint $table) {
            $table->id();
            $table->string('name', 100)->unique();
            $table->string('slug', 120)->unique();
            $table->string('icon', 50)->nullable();
            $table->string('description')->nullable();
            $table->timestamps();
        });

        Schema::create('support_services', function (Blueprint $table) {
            $table->id();
            $table->string('name', 100)->unique();
            $table->string('slug', 120)->unique();
            $table->string('icon', 50)->nullable();
            $table->string('description')->nullable();
            $table->timestamps();
        });

        // Pivot sekolah <-> fasilitas (many-to-many) + catatan spesifik sekolah.
        Schema::create('school_facilities', function (Blueprint $table) {
            $table->id();
            $table->foreignId('school_id')->constrained()->cascadeOnDelete();
            $table->foreignId('facility_id')->constrained()->cascadeOnDelete();
            $table->string('notes')->nullable();
            $table->timestamps();
            $table->unique(['school_id', 'facility_id']);
        });

        // Pivot sekolah <-> layanan pendukung (many-to-many).
        Schema::create('school_services', function (Blueprint $table) {
            $table->id();
            $table->foreignId('school_id')->constrained()->cascadeOnDelete();
            $table->foreignId('support_service_id')->constrained()->cascadeOnDelete();
            $table->string('notes')->nullable();
            $table->timestamps();
            $table->unique(['school_id', 'support_service_id']);
        });

        // Riwayat verifikasi sekolah oleh admin (audit trail).
        Schema::create('school_verifications', function (Blueprint $table) {
            $table->id();
            $table->foreignId('school_id')->constrained()->cascadeOnDelete();
            $table->foreignId('admin_id')->nullable()->constrained('users')->nullOnDelete();
            $table->enum('status', ['pending', 'verified', 'rejected']);
            $table->text('notes')->nullable();
            $table->string('source')->nullable();
            $table->timestamps();
            $table->index(['school_id', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('school_verifications');
        Schema::dropIfExists('school_services');
        Schema::dropIfExists('school_facilities');
        Schema::dropIfExists('support_services');
        Schema::dropIfExists('facilities');
        Schema::dropIfExists('schools');
    }
};
