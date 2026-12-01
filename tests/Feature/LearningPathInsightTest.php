<?php

namespace Tests\Feature;

use App\Models\CompetencyMastery;
use App\Models\LearningMaterial;
use App\Models\QuizAttempt;
use App\Models\Role;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;

class LearningPathInsightTest extends InklusiaTestCase
{
    private function setupCompetency(): array
    {
        [$parent, $teacher, $student, $account] = $this->studentFamily();
        $competency = $this->competency(['name' => 'Pecahan Sederhana']);
        $basic = LearningMaterial::factory()->public()->create(['author_id' => $teacher->id, 'title' => 'Pecahan Dasar', 'difficulty_level' => 1]);
        $advanced = LearningMaterial::factory()->public()->create(['author_id' => $teacher->id, 'title' => 'Pecahan Lanjutan', 'difficulty_level' => 3]);
        $basic->competencies()->attach($competency->id);
        $advanced->competencies()->attach($competency->id);
        $quiz = $this->quiz($teacher, ['competency_id' => $competency->id, 'title' => 'Latihan Pecahan'], 1, $student);

        return [$parent, $teacher, $student, $account, $competency, $basic, $quiz];
    }

    public function test_learning_path_orders_steps_and_suggests_next(): void
    {
        [, , $student, $account, , $basic, $quiz] = $this->setupCompetency();
        $student->goals()->create(['title' => 'Paham pecahan', 'competency_id' => $quiz->competency_id, 'target_mastery' => 80]);

        $this->actingAs($account)->get(route('student.path'))->assertOk()
            ->assertSee('Pecahan Sederhana')->assertSee('Target: Paham pecahan')
            ->assertSeeInOrder(['Langkah berikutnya:', 'Pecahan Dasar']);

        $this->actingAs($account)->post(route('learning.complete', $basic));
        $this->actingAs($account)->post(route('student.practice.start', $quiz));
        $attempt = QuizAttempt::firstOrFail();
        $q = $quiz->questions->first();
        $this->actingAs($account)->postJson(route('student.attempts.answer', $attempt), ['question_id' => $q->id, 'option' => $this->wrongOption($q)]);
        $this->actingAs($account)->postJson(route('student.attempts.answer', $attempt), ['question_id' => $q->id, 'option' => $this->wrongOption($q)]);
        $this->actingAs($account)->post(route('student.attempts.finish', $attempt));

        $this->actingAs($account)->get(route('student.path'))->assertOk()
            ->assertSeeInOrder(['Langkah berikutnya:', 'Latihan Pecahan', 'coba lagi untuk penguatan']);
    }

    public function test_path_handles_competency_with_only_a_quiz_or_only_a_goal(): void
    {
        [, $teacher, $student, $account] = $this->studentFamily();
        $quizOnly = $this->competency(['name' => 'Hanya Latihan']);
        $this->quiz($teacher, ['competency_id' => $quizOnly->id, 'title' => 'Kuis Tunggal'], 1, $student);
        $goalOnly = $this->competency(['name' => 'Hanya Target']);
        $student->goals()->create(['title' => 'Target kosong', 'competency_id' => $goalOnly->id, 'target_mastery' => 80]);

        $this->actingAs($account)->get(route('student.path'))->assertOk()->assertSee('Kuis Tunggal')->assertSee('Hanya Target');
    }

    public function test_session_summary_shows_today_activity(): void
    {
        [, , $student, $account, , $basic, $quiz] = $this->setupCompetency();
        $this->actingAs($account)->get(route('student.today'))->assertOk()->assertSee('Belum ada kegiatan belajar hari ini');

        $this->actingAs($account)->get(route('learning.show', $basic));
        $this->actingAs($account)->post(route('learning.complete', $basic));
        $this->actingAs($account)->post(route('student.practice.start', $quiz));
        $attempt = QuizAttempt::firstOrFail();
        $q = $quiz->questions->first();
        $this->actingAs($account)->postJson(route('student.attempts.answer', $attempt), ['question_id' => $q->id, 'option' => $this->correctOption($q)]);
        $this->actingAs($account)->post(route('student.attempts.finish', $attempt));

        $this->actingAs($account)->get(route('student.today'))->assertOk()
            ->assertSee('Pecahan Dasar')->assertSee('Latihan Pecahan')->assertSee('100%')
            ->assertSee('Tuntas di latihan hari ini')->assertSee('Pecahan Sederhana');
    }

    public function test_teacher_insight_respects_evidence_and_assignment(): void
    {
        [$parent, $teacher, $student, , $competency] = $this->setupCompetency();
        [, , $foreign] = $this->family();
        CompetencyMastery::create(['student_profile_id' => $foreign->id, 'competency_id' => $competency->id, 'mastery' => 10, 'evidence_count' => 5]);
        CompetencyMastery::create(['student_profile_id' => $student->id, 'competency_id' => $competency->id, 'mastery' => 20, 'evidence_count' => 1]);

        $html = $this->actingAs($teacher)->get(route('teacher.insight'))->assertOk()
            ->assertSee('Pecahan Sederhana')->assertSee('Bukti belum cukup')
            ->assertDontSee($foreign->full_name)->getContent();
        $this->assertStringContainsString('belum punya cukup bukti', $html);

        CompetencyMastery::where('student_profile_id', $student->id)->update(['evidence_count' => 3]);
        $this->actingAs($teacher)->get(route('teacher.insight'))->assertSee('1 siswa masih berlatih');

        $this->actingAs($parent)->get(route('teacher.insight'))->assertForbidden();
        $this->actingAs($this->makeUser(Role::TEACHER))->get(route('teacher.insight'))->assertOk()->assertDontSee($student->full_name);
    }

    public function test_db_check_is_read_only_and_reports_clean_database(): void
    {
        $tables = count(\Illuminate\Support\Facades\Schema::getAllTables());
        $this->artisan('inklusia:db-check')->expectsOutputToContain('Semua migration sudah dijalankan.')->assertExitCode(0);
        $this->assertSame($tables, count(\Illuminate\Support\Facades\Schema::getAllTables()));
    }

    public function test_demo_data_is_not_seeded_unless_requested(): void
    {
        $this->seed(DatabaseSeeder::class);
        $this->assertFalse(User::where('email', 'siswa@inklusia.test')->exists());
        $this->assertTrue(User::where('email', 'admin@inklusia.test')->exists());
    }
}
