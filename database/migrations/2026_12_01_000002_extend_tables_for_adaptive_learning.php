<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Menambah kolom pada tabel lama. Semua kolom baru nullable atau memiliki default,
 * sehingga data yang sudah ada tetap valid. Tidak ada kolom yang diubah atau dihapus.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasColumn('learning_materials', 'simplified_content')) {
            Schema::table('learning_materials', function (Blueprint $table) {
                // Versi bahasa sederhana yang ditulis guru (bukan hasil mesin).
                $table->longText('simplified_content')->nullable()->after('content');
                // Langkah-langkah belajar bertahap: [{"title": "...", "body": "..."}].
                $table->text('steps')->nullable()->after('simplified_content');
                $table->unsignedTinyInteger('difficulty_level')->default(1)->after('education_level');
                $table->unsignedSmallInteger('estimated_minutes')->nullable()->after('difficulty_level');
            });
        }

        if (! Schema::hasColumn('student_profiles', 'prefers_simplified_text')) {
            Schema::table('student_profiles', function (Blueprint $table) {
                $table->boolean('prefers_simplified_text')->default(false)->after('preferred_format_id');
                $table->boolean('prefers_step_by_step')->default(false)->after('prefers_simplified_text');
                $table->enum('learning_pace', ['relaxed', 'normal', 'fast'])->default('normal')->after('prefers_step_by_step');
            });
        }

        if (! Schema::hasColumn('accessibility_preferences', 'dyslexia_mode')) {
            Schema::table('accessibility_preferences', function (Blueprint $table) {
                $table->boolean('dyslexia_mode')->default(false)->after('reduce_motion');
                $table->boolean('reading_guide')->default(false)->after('dyslexia_mode');
                $table->unsignedTinyInteger('tts_rate')->default(100)->after('reading_guide');
            });
        }

        if (! Schema::hasColumn('material_access_logs', 'duration_seconds')) {
            Schema::table('material_access_logs', function (Blueprint $table) {
                $table->unsignedInteger('duration_seconds')->default(0)->after('learning_format_id');
            });
        }

        if (! Schema::hasColumn('learning_progress', 'next_steps')) {
            Schema::table('learning_progress', function (Blueprint $table) {
                $table->foreignId('competency_id')->nullable()->after('teacher_id')->constrained()->nullOnDelete();
                $table->text('next_steps')->nullable()->after('note');
                $table->text('home_support')->nullable()->after('next_steps');
            });
        }

        // Format "interaktif" sebagai pilihan preferensi belajar (kuis, flashcard, latihan).
        if (! DB::table('learning_formats')->where('code', 'interactive')->exists()) {
            DB::table('learning_formats')->insert([
                'code' => 'interactive', 'name' => 'Interaktif', 'icon' => 'bi-controller',
                'created_at' => now(), 'updated_at' => now(),
            ]);
        }

        // Pindahkan format favorit lama ke tabel preferensi berperingkat.
        DB::table('student_profiles')->whereNotNull('preferred_format_id')->orderBy('id')
            ->each(function ($row) {
                DB::table('student_format_preferences')->insertOrIgnore([
                    'student_profile_id' => $row->id, 'learning_format_id' => $row->preferred_format_id,
                    'rank' => 1, 'created_at' => now(), 'updated_at' => now(),
                ]);
            });
    }

    public function down(): void
    {
        // SQLite (hanya untuk pengujian) tidak mendukung penghapusan foreign key/kolom tanpa membuat ulang tabel.
        if (DB::connection()->getDriverName() === 'sqlite') {
            return;
        }

        DB::table('student_format_preferences')->delete();
        DB::table('learning_formats')->where('code', 'interactive')->delete();

        Schema::table('learning_progress', function (Blueprint $table) {
            $table->dropConstrainedForeignId('competency_id');
            $table->dropColumn(['next_steps', 'home_support']);
        });
        Schema::table('material_access_logs', fn (Blueprint $t) => $t->dropColumn('duration_seconds'));
        Schema::table('accessibility_preferences', fn (Blueprint $t) => $t->dropColumn(['dyslexia_mode', 'reading_guide', 'tts_rate']));
        Schema::table('student_profiles', fn (Blueprint $t) => $t->dropColumn(['prefers_simplified_text', 'prefers_step_by_step', 'learning_pace']));
        Schema::table('learning_materials', fn (Blueprint $t) => $t->dropColumn(['simplified_content', 'steps', 'difficulty_level', 'estimated_minutes']));
    }
};
