<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('learning_categories', function (Blueprint $table) {
            $table->id();
            $table->string('name', 100)->unique();
            $table->string('slug', 120)->unique();
            $table->string('icon', 50)->nullable();
            $table->string('description')->nullable();
            $table->timestamps();
        });

        Schema::create('learning_materials', function (Blueprint $table) {
            $table->id();
            // Pembuat materi (guru atau admin). Null bila akun pembuat dihapus.
            $table->foreignId('author_id')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('learning_category_id')->nullable()->constrained()->nullOnDelete();
            $table->string('title', 180);
            $table->string('slug', 200)->unique();
            $table->string('subject', 100);
            $table->enum('education_level', ['umum', 'paud', 'sd', 'smp', 'sma', 'smk', 'slb'])->default('umum');
            $table->text('description')->nullable();
            $table->longText('content')->nullable();
            $table->enum('visibility', ['public', 'assigned'])->default('assigned');
            $table->boolean('is_published')->default(false);
            $table->timestamp('published_at')->nullable();
            $table->timestamps();

            $table->index(['visibility', 'is_published']);
            $table->index(['subject', 'education_level']);
        });

        // Pengelompokan materi berdasarkan kebutuhan dukungan belajar (many-to-many).
        Schema::create('material_learning_needs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('learning_material_id')->constrained()->cascadeOnDelete();
            $table->foreignId('learning_need_id')->constrained()->cascadeOnDelete();
            $table->timestamps();
            $table->unique(['learning_material_id', 'learning_need_id'], 'mln_material_need_unique');
        });

        // Satu materi dapat memiliki beberapa representasi format (teks, PDF, gambar, audio, video).
        Schema::create('material_formats', function (Blueprint $table) {
            $table->id();
            $table->foreignId('learning_material_id')->constrained()->cascadeOnDelete();
            $table->foreignId('learning_format_id')->constrained()->restrictOnDelete();
            $table->string('file_path')->nullable();
            $table->string('original_name')->nullable();
            $table->string('mime_type', 100)->nullable();
            $table->unsignedBigInteger('file_size')->nullable();
            $table->string('external_url')->nullable();
            $table->string('caption_path')->nullable();
            $table->string('alt_text')->nullable();
            $table->text('transcript')->nullable();
            $table->timestamps();

            $table->unique(['learning_material_id', 'learning_format_id']);
        });

        // Pendaftaran siswa pada materi (materi khusus untuk siswa tertentu).
        Schema::create('student_enrollments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('learning_material_id')->constrained()->cascadeOnDelete();
            $table->foreignId('student_profile_id')->constrained()->cascadeOnDelete();
            $table->timestamps();
            $table->unique(['learning_material_id', 'student_profile_id'], 'se_material_student_unique');
        });

        Schema::create('material_access_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('learning_material_id')->constrained()->cascadeOnDelete();
            $table->foreignId('student_profile_id')->constrained()->cascadeOnDelete();
            $table->foreignId('learning_format_id')->nullable()->constrained()->nullOnDelete();
            $table->timestamp('accessed_at')->useCurrent();

            $table->index(['student_profile_id', 'accessed_at']);
            $table->index('accessed_at');
        });

        Schema::create('learning_activities', function (Blueprint $table) {
            $table->id();
            $table->foreignId('teacher_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('learning_material_id')->nullable()->constrained()->nullOnDelete();
            $table->string('title', 180);
            $table->text('instructions');
            $table->enum('type', ['task', 'reflection', 'practice'])->default('task');
            $table->enum('response_format', ['any', 'text', 'file'])->default('any');
            $table->dateTime('due_at')->nullable();
            $table->unsignedSmallInteger('max_score')->default(100);
            $table->timestamps();

            $table->index(['teacher_id', 'due_at']);
        });

        Schema::create('activity_assignments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('learning_activity_id')->constrained()->cascadeOnDelete();
            $table->foreignId('student_profile_id')->constrained()->cascadeOnDelete();
            $table->timestamps();
            $table->unique(['learning_activity_id', 'student_profile_id'], 'aa_activity_student_unique');
        });

        Schema::create('learning_submissions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('learning_activity_id')->constrained()->cascadeOnDelete();
            $table->foreignId('student_profile_id')->constrained()->cascadeOnDelete();
            $table->text('answer')->nullable();
            $table->string('file_path')->nullable();
            $table->string('original_name')->nullable();
            $table->enum('status', ['submitted', 'needs_revision', 'completed'])->default('submitted');
            $table->unsignedSmallInteger('score')->nullable();
            $table->text('feedback')->nullable();
            $table->timestamp('submitted_at')->useCurrent();
            $table->timestamp('reviewed_at')->nullable();
            $table->foreignId('reviewed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->unique(['learning_activity_id', 'student_profile_id'], 'ls_activity_student_unique');
            $table->index(['student_profile_id', 'status']);
        });

        // Catatan progres pembelajaran dari guru.
        // Skala capaian 1-4 hanya dibandingkan dengan diri siswa sendiri, bukan antarsiswa.
        Schema::create('learning_progress', function (Blueprint $table) {
            $table->id();
            $table->foreignId('student_profile_id')->constrained()->cascadeOnDelete();
            $table->foreignId('teacher_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('subject', 100);
            $table->string('title', 180);
            $table->text('note');
            $table->unsignedTinyInteger('achievement_level')->default(2);
            $table->date('observed_on');
            $table->boolean('visible_to_parent')->default(true);
            $table->boolean('visible_to_student')->default(false);
            $table->timestamps();

            $table->index(['student_profile_id', 'observed_on']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('learning_progress');
        Schema::dropIfExists('learning_submissions');
        Schema::dropIfExists('activity_assignments');
        Schema::dropIfExists('learning_activities');
        Schema::dropIfExists('material_access_logs');
        Schema::dropIfExists('student_enrollments');
        Schema::dropIfExists('material_formats');
        Schema::dropIfExists('material_learning_needs');
        Schema::dropIfExists('learning_materials');
        Schema::dropIfExists('learning_categories');
    }
};
