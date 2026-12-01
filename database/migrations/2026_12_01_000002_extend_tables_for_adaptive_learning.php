<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Learning materials
        $columns = [
            'simplified_content' => fn (Blueprint $t) => $t->longText('simplified_content')->nullable(),
            'steps' => fn (Blueprint $t) => $t->text('steps')->nullable(),
            'difficulty_level' => fn (Blueprint $t) => $t->unsignedTinyInteger('difficulty_level')->default(1),
            'estimated_minutes' => fn (Blueprint $t) => $t->unsignedSmallInteger('estimated_minutes')->nullable(),
        ];

        foreach ($columns as $name => $definition) {
            if (!Schema::hasColumn('learning_materials', $name)) {
                Schema::table('learning_materials', $definition);
            }
        }

        // Student profiles
        $columns = [
            'prefers_simplified_text' => fn (Blueprint $t) => $t->boolean('prefers_simplified_text')->default(false),
            'prefers_step_by_step' => fn (Blueprint $t) => $t->boolean('prefers_step_by_step')->default(false),
            'learning_pace' => fn (Blueprint $t) => $t->enum('learning_pace', ['relaxed', 'normal', 'fast'])->default('normal'),
        ];

        foreach ($columns as $name => $definition) {
            if (!Schema::hasColumn('student_profiles', $name)) {
                Schema::table('student_profiles', $definition);
            }
        }

        // Accessibility preferences
        $columns = [
            'dyslexia_mode' => fn (Blueprint $t) => $t->boolean('dyslexia_mode')->default(false),
            'reading_guide' => fn (Blueprint $t) => $t->boolean('reading_guide')->default(false),
            'tts_rate' => fn (Blueprint $t) => $t->unsignedTinyInteger('tts_rate')->default(100),
        ];

        foreach ($columns as $name => $definition) {
            if (!Schema::hasColumn('accessibility_preferences', $name)) {
                Schema::table('accessibility_preferences', $definition);
            }
        }

        // Material access logs
        if (!Schema::hasColumn('material_access_logs', 'duration_seconds')) {
            Schema::table('material_access_logs', function (Blueprint $t) {
                $t->unsignedInteger('duration_seconds')->default(0);
            });
        }

        // Learning progress
        if (!Schema::hasColumn('learning_progress', 'competency_id')) {
            Schema::table('learning_progress', function (Blueprint $t) {
                $t->foreignId('competency_id')->nullable()->constrained()->nullOnDelete();
            });
        }

        if (!Schema::hasColumn('learning_progress', 'next_steps')) {
            Schema::table('learning_progress', function (Blueprint $t) {
                $t->text('next_steps')->nullable();
            });
        }

        if (!Schema::hasColumn('learning_progress', 'home_support')) {
            Schema::table('learning_progress', function (Blueprint $t) {
                $t->text('home_support')->nullable();
            });
        }

        // Interactive learning format
        if (!DB::table('learning_formats')->where('code', 'interactive')->exists()) {
            DB::table('learning_formats')->insert([
                'code' => 'interactive',
                'name' => 'Interaktif',
                'icon' => 'bi-controller',
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }

        // Migrate existing student preferences
        DB::table('student_profiles')
            ->whereNotNull('preferred_format_id')
            ->orderBy('id')
            ->each(function ($row) {
                DB::table('student_format_preferences')->insertOrIgnore([
                    'student_profile_id' => $row->id,
                    'learning_format_id' => $row->preferred_format_id,
                    'rank' => 1,
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
            });
    }

    public function down(): void
    {
        // Jangan rollback migration ini pada database produksi.
        // Data dan struktur yang sudah ada harus dipertahankan.
    }
};
