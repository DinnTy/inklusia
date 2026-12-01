<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Ekosistem pembelajaran adaptif INKLUSIA.
 * Hanya MENAMBAH tabel baru — tidak mengubah atau menghapus data yang sudah ada.
 */
return new class extends Migration
{
    public function up(): void
    {
        // Kompetensi / kemampuan yang dikembangkan (dibuat guru atau admin).
        Schema::create('competencies', function (Blueprint $table) {
            $table->id();
            $table->string('code', 40)->nullable()->unique();
            $table->string('name', 150);
            $table->string('subject', 100);
            $table->string('education_level', 10)->default('umum');
            $table->text('description')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->index(['subject', 'education_level']);
        });

        Schema::create('material_competencies', function (Blueprint $table) {
            $table->id();
            $table->foreignId('learning_material_id')->constrained()->cascadeOnDelete();
            $table->foreignId('competency_id')->constrained()->cascadeOnDelete();
            $table->timestamps();
            $table->unique(['learning_material_id', 'competency_id']);
        });

        // Urutan preferensi format belajar siswa (1 = paling disukai).
        Schema::create('student_format_preferences', function (Blueprint $table) {
            $table->id();
            $table->foreignId('student_profile_id')->constrained()->cascadeOnDelete();
            $table->foreignId('learning_format_id')->constrained()->cascadeOnDelete();
            $table->unsignedTinyInteger('rank')->default(1);
            $table->timestamps();
            $table->unique(['student_profile_id', 'learning_format_id'], 'sfp_student_format_unique');
        });

        // Status belajar siswa per materi (dimulai / selesai / diulang) + total durasi.
        Schema::create('student_material_progress', function (Blueprint $table) {
            $table->id();
            $table->foreignId('student_profile_id')->constrained()->cascadeOnDelete();
            $table->foreignId('learning_material_id')->constrained()->cascadeOnDelete();
            $table->enum('status', ['in_progress', 'completed'])->default('in_progress');
            $table->unsignedInteger('seconds_spent')->default(0);
            $table->unsignedSmallInteger('times_completed')->default(0);
            $table->foreignId('last_format_id')->nullable()->constrained('learning_formats')->nullOnDelete();
            $table->timestamp('started_at')->nullable();
            $table->timestamp('completed_at')->nullable();
            $table->timestamp('last_seen_at')->nullable();
            $table->timestamps();

            $table->unique(['student_profile_id', 'learning_material_id'], 'smp_student_material_unique');
            $table->index(['student_profile_id', 'status']);
        });

        // Kuis, flashcard, dan latihan interaktif.
        Schema::create('quizzes', function (Blueprint $table) {
            $table->id();
            $table->foreignId('author_id')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('learning_material_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('competency_id')->nullable()->constrained()->nullOnDelete();
            $table->string('title', 180);
            $table->text('description')->nullable();
            $table->enum('type', ['quiz', 'flashcard'])->default('quiz');
            $table->string('education_level', 10)->default('umum');
            $table->unsignedTinyInteger('difficulty_level')->default(1);
            $table->enum('visibility', ['public', 'assigned'])->default('assigned');
            $table->boolean('is_published')->default(false);
            $table->unsignedTinyInteger('passing_score')->default(70);
            $table->boolean('show_hints')->default(true);
            $table->timestamps();

            $table->index(['visibility', 'is_published']);
        });

        Schema::create('quiz_students', function (Blueprint $table) {
            $table->id();
            $table->foreignId('quiz_id')->constrained()->cascadeOnDelete();
            $table->foreignId('student_profile_id')->constrained()->cascadeOnDelete();
            $table->timestamps();
            $table->unique(['quiz_id', 'student_profile_id']);
        });

        Schema::create('quiz_questions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('quiz_id')->constrained()->cascadeOnDelete();
            $table->enum('type', ['multiple_choice', 'true_false', 'matching', 'ordering', 'flashcard']);
            $table->text('prompt');
            $table->text('hint')->nullable();
            $table->text('explanation')->nullable();
            $table->unsignedTinyInteger('points')->default(1);
            $table->unsignedSmallInteger('position')->default(0);
            $table->timestamps();

            $table->index(['quiz_id', 'position']);
        });

        // Pilihan jawaban. matching: label ↔ match_text. ordering: position = urutan benar.
        Schema::create('quiz_options', function (Blueprint $table) {
            $table->id();
            $table->foreignId('quiz_question_id')->constrained()->cascadeOnDelete();
            $table->string('label', 500);
            $table->string('match_text', 500)->nullable();
            $table->boolean('is_correct')->default(false);
            $table->unsignedSmallInteger('position')->default(0);
            $table->timestamps();
        });

        Schema::create('quiz_attempts', function (Blueprint $table) {
            $table->id();
            $table->foreignId('quiz_id')->constrained()->cascadeOnDelete();
            $table->foreignId('student_profile_id')->constrained()->cascadeOnDelete();
            $table->timestamp('started_at')->useCurrent();
            $table->timestamp('finished_at')->nullable();
            $table->unsignedTinyInteger('score_percent')->nullable();
            $table->unsignedSmallInteger('correct_count')->default(0);
            $table->unsignedSmallInteger('total_count')->default(0);
            $table->unsignedSmallInteger('hints_used')->default(0);
            $table->unsignedInteger('duration_seconds')->default(0);
            $table->timestamps();

            $table->index(['student_profile_id', 'quiz_id']);
            $table->index(['student_profile_id', 'finished_at']);
        });

        Schema::create('quiz_answers', function (Blueprint $table) {
            $table->id();
            $table->foreignId('quiz_attempt_id')->constrained()->cascadeOnDelete();
            $table->foreignId('quiz_question_id')->constrained()->cascadeOnDelete();
            $table->text('response')->nullable();
            $table->boolean('is_correct')->default(false);
            $table->boolean('used_hint')->default(false);
            $table->timestamps();
            $table->unique(['quiz_attempt_id', 'quiz_question_id']);
        });

        // Penguasaan kompetensi (0–100), dihitung ulang dari latihan & catatan guru.
        Schema::create('competency_mastery', function (Blueprint $table) {
            $table->id();
            $table->foreignId('student_profile_id')->constrained()->cascadeOnDelete();
            $table->foreignId('competency_id')->constrained()->cascadeOnDelete();
            $table->unsignedTinyInteger('mastery')->default(0);
            $table->unsignedSmallInteger('evidence_count')->default(0);
            $table->timestamp('last_practiced_at')->nullable();
            $table->timestamps();
            $table->unique(['student_profile_id', 'competency_id']);
        });

        Schema::create('learning_goals', function (Blueprint $table) {
            $table->id();
            $table->foreignId('student_profile_id')->constrained()->cascadeOnDelete();
            $table->foreignId('competency_id')->nullable()->constrained()->nullOnDelete();
            $table->string('title', 180);
            $table->text('description')->nullable();
            $table->unsignedTinyInteger('target_mastery')->default(80);
            $table->date('target_date')->nullable();
            $table->enum('status', ['active', 'achieved', 'archived'])->default('active');
            $table->timestamp('achieved_at')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->index(['student_profile_id', 'status']);
        });

        // Gamifikasi.
        Schema::create('achievements', function (Blueprint $table) {
            $table->id();
            $table->string('code', 50)->unique();
            $table->string('name', 100);
            $table->string('description');
            $table->string('icon', 50)->default('bi-star');
            $table->string('criteria_type', 40);
            $table->unsignedInteger('criteria_value')->default(1);
            $table->unsignedSmallInteger('points')->default(0);
            $table->timestamps();
        });

        Schema::create('student_achievements', function (Blueprint $table) {
            $table->id();
            $table->foreignId('student_profile_id')->constrained()->cascadeOnDelete();
            $table->foreignId('achievement_id')->constrained()->cascadeOnDelete();
            $table->timestamp('awarded_at')->useCurrent();
            $table->timestamps();
            $table->unique(['student_profile_id', 'achievement_id']);
        });

        Schema::create('point_transactions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('student_profile_id')->constrained()->cascadeOnDelete();
            $table->integer('points');
            $table->string('reason', 150);
            $table->nullableMorphs('source');
            $table->timestamp('created_at')->useCurrent();

            $table->index(['student_profile_id', 'created_at']);
        });

        // Rekomendasi yang pernah ditampilkan beserta alasannya (dapat ditelusuri).
        Schema::create('learning_recommendations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('student_profile_id')->constrained()->cascadeOnDelete();
            $table->morphs('recommendable', 'lr_recommendable_index');
            $table->smallInteger('score')->default(0);
            $table->text('reasons');
            $table->enum('status', ['active', 'opened', 'dismissed'])->default('active');
            $table->timestamp('generated_at')->useCurrent();
            $table->timestamp('opened_at')->nullable();
            $table->timestamps();

            $table->index(['student_profile_id', 'status']);
        });

        // AI Learning Assistant.
        Schema::create('ai_conversations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('student_profile_id')->nullable()->constrained()->cascadeOnDelete();
            $table->foreignId('learning_material_id')->nullable()->constrained()->nullOnDelete();
            $table->string('title', 180)->nullable();
            $table->timestamps();

            $table->index(['user_id', 'updated_at']);
        });

        Schema::create('ai_messages', function (Blueprint $table) {
            $table->id();
            $table->foreignId('ai_conversation_id')->constrained()->cascadeOnDelete();
            $table->enum('role', ['user', 'assistant']);
            $table->text('content');
            $table->string('driver', 30)->nullable();
            $table->string('intent', 30)->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        foreach ([
            'ai_messages', 'ai_conversations', 'learning_recommendations', 'point_transactions',
            'student_achievements', 'achievements', 'learning_goals', 'competency_mastery',
            'quiz_answers', 'quiz_attempts', 'quiz_options', 'quiz_questions', 'quiz_students',
            'quizzes', 'student_material_progress', 'student_format_preferences',
            'material_competencies', 'competencies',
        ] as $table) {
            Schema::dropIfExists($table);
        }
    }
};
