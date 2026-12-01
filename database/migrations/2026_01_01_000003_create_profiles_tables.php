<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('parent_profiles', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->unique()->constrained()->cascadeOnDelete();
            $table->string('address')->nullable();
            $table->string('city', 100)->nullable();
            $table->enum('preferred_contact', ['platform', 'email', 'phone'])->default('platform');
            $table->timestamps();
        });

        // Satu guru terikat ke satu sekolah (menggantikan tabel school_teacher_assignments).
        Schema::create('teacher_profiles', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->unique()->constrained()->cascadeOnDelete();
            $table->foreignId('school_id')->nullable()->constrained()->nullOnDelete();
            $table->string('nip', 30)->nullable();
            $table->string('specialization', 150)->nullable();
            $table->text('bio')->nullable();
            $table->timestamps();
        });

        Schema::create('learning_formats', function (Blueprint $table) {
            $table->id();
            $table->string('code', 20)->unique();
            $table->string('name', 50);
            $table->string('icon', 50)->nullable();
            $table->timestamps();
        });

        Schema::create('learning_needs', function (Blueprint $table) {
            $table->id();
            $table->string('name', 100)->unique();
            $table->string('slug', 120)->unique();
            $table->string('icon', 50)->nullable();
            $table->string('description')->nullable();
            $table->timestamps();
        });

        Schema::create('student_profiles', function (Blueprint $table) {
            $table->id();
            $table->foreignId('parent_id')->constrained('users')->cascadeOnDelete();
            // Akun login siswa bersifat opsional.
            $table->foreignId('user_id')->nullable()->unique()->constrained('users')->nullOnDelete();
            $table->foreignId('school_id')->nullable()->constrained()->nullOnDelete();
            $table->string('full_name', 120);
            $table->string('nickname', 50)->nullable();
            $table->date('birth_date')->nullable();
            $table->enum('education_level', ['paud', 'sd', 'smp', 'sma', 'smk', 'slb']);
            $table->string('grade', 20)->nullable();
            $table->foreignId('preferred_format_id')->nullable()->constrained('learning_formats')->nullOnDelete();
            $table->text('communication_preferences')->nullable();
            $table->text('support_notes')->nullable();
            // Persetujuan penggunaan data (diatur orang tua).
            $table->boolean('share_preferences_with_teacher')->default(false);
            $table->boolean('share_progress_with_student')->default(true);
            $table->timestamp('consent_given_at')->nullable();
            $table->timestamps();

            $table->index('education_level');
        });

        Schema::create('student_learning_needs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('student_profile_id')->constrained()->cascadeOnDelete();
            $table->foreignId('learning_need_id')->constrained()->cascadeOnDelete();
            $table->string('notes')->nullable();
            $table->timestamps();
            $table->unique(['student_profile_id', 'learning_need_id'], 'sln_student_need_unique');
        });

        Schema::create('student_teacher_assignments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('student_profile_id')->constrained()->cascadeOnDelete();
            $table->foreignId('teacher_id')->constrained('users')->cascadeOnDelete();
            $table->string('subject', 100)->nullable();
            $table->boolean('is_active')->default(true);
            $table->foreignId('assigned_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->unique(['student_profile_id', 'teacher_id']);
            $table->index(['teacher_id', 'is_active']);
        });

        Schema::create('accessibility_preferences', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->unique()->constrained()->cascadeOnDelete();
            $table->unsignedSmallInteger('font_scale')->default(100);
            $table->boolean('high_contrast')->default(false);
            $table->enum('text_spacing', ['normal', 'wide'])->default('normal');
            $table->boolean('readable_font')->default(false);
            $table->boolean('underline_links')->default(false);
            $table->boolean('reduce_motion')->default(false);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('accessibility_preferences');
        Schema::dropIfExists('student_teacher_assignments');
        Schema::dropIfExists('student_learning_needs');
        Schema::dropIfExists('student_profiles');
        Schema::dropIfExists('learning_needs');
        Schema::dropIfExists('learning_formats');
        Schema::dropIfExists('teacher_profiles');
        Schema::dropIfExists('parent_profiles');
    }
};
