<?php

namespace Tests\Feature;

use App\Models\CompetencyMastery;
use App\Models\LearningGoal;
use App\Models\LearningMaterial;
use App\Models\QuizAttempt;
use App\Services\Ai\SafetyGuard;
use App\Services\Learning\MasteryService;
use App\Services\Learning\RecommendationService;

/**
 * Regresi untuk bug yang ditemukan pada audit Desember 2026.
 */
class AuditFixesTest extends InklusiaTestCase
{
    public function test_goal_with_empty_target_uses_default(): void
    {
        [$parent, , $student] = $this->family();
        $this->actingAs($parent)->post(route('goals.store', $student), ['title' => 'Target', 'target_mastery' => ''])->assertRedirect();
        $this->assertSame(80, LearningGoal::firstOrFail()->target_mastery);
    }

    public function test_points_cannot_be_farmed(): void
    {
        [, $teacher, $student, $account] = $this->studentFamily();
        $material = $this->assignedMaterial($teacher, $student);
        foreach (range(1, 5) as $i) {
            $this->actingAs($account)->post(route('learning.complete', $material));
        }
        // 10 (selesai pertama) + 3 (mengulang, sekali per hari) + 5 (lencana Langkah Pertama).
        $this->assertSame(18, $student->totalPoints());

        $quiz = $this->quiz($teacher, [], 1, $student);
        $q = $quiz->questions->first();
        foreach (range(1, 3) as $i) {
            $this->actingAs($account)->post(route('student.practice.start', $quiz));
            $attempt = QuizAttempt::latest('id')->first();
            $this->actingAs($account)->postJson(route('student.attempts.answer', $attempt), ['question_id' => $q->id, 'option' => $this->correctOption($q)]);
            $this->actingAs($account)->post(route('student.attempts.finish', $attempt));
        }
        $quizPoints = $student->pointTransactions()->where('reason', 'like', 'Menyelesaikan latihan%')->sum('points');
        $this->assertSame(10, (int) $quizPoints, 'Poin latihan hanya sekali per latihan per hari.');
    }

    public function test_quiz_cannot_be_finished_without_answers_and_no_hint_after_finish(): void
    {
        [, $teacher, $student, $account] = $this->studentFamily();
        $quiz = $this->quiz($teacher, [], 2, $student);
        $this->actingAs($account)->post(route('student.practice.start', $quiz));
        $attempt = QuizAttempt::firstOrFail();

        $this->actingAs($account)->post(route('student.attempts.finish', $attempt))->assertRedirect(route('student.attempts.play', $attempt));
        $this->assertFalse($attempt->fresh()->isFinished());
        $this->assertSame(0, $student->totalPoints());

        foreach ($quiz->questions as $q) {
            $this->actingAs($account)->postJson(route('student.attempts.answer', $attempt), ['question_id' => $q->id, 'option' => $this->correctOption($q)]);
        }
        $this->actingAs($account)->post(route('student.attempts.finish', $attempt))->assertRedirect(route('student.attempts.result', $attempt));
        $this->actingAs($account)->postJson(route('student.attempts.hint', [$attempt, $quiz->questions->first()]))->assertStatus(409);
    }

    public function test_dismissed_items_do_not_shrink_recommendations_and_finish_refreshes_them(): void
    {
        [, $teacher, $student, $account] = $this->studentFamily();
        LearningMaterial::factory()->count(12)->public()->create(['author_id' => $teacher->id]);
        $service = app(RecommendationService::class);
        $service->refresh($student)->take(3)->each->update(['status' => 'dismissed']);
        $this->assertCount(6, $service->refresh($student));

        $quiz = $this->quiz($teacher, [], 1, $student);
        $this->actingAs($account)->post(route('student.practice.start', $quiz));
        $attempt = QuizAttempt::firstOrFail();
        $q = $quiz->questions->first();
        $this->actingAs($account)->postJson(route('student.attempts.answer', $attempt), ['question_id' => $q->id, 'option' => $this->correctOption($q)]);
        $this->actingAs($account)->post(route('student.attempts.finish', $attempt));
        $this->assertFalse(
            $student->recommendations()->where('status', 'active')->where('recommendable_id', $quiz->id)->where('recommendable_type', $quiz->getMorphClass())->exists(),
            'Latihan yang sudah dituntaskan tidak lagi direkomendasikan.'
        );
    }

    public function test_flashcard_cards_only_in_flashcard_sets(): void
    {
        [, $teacher, $student] = $this->family();
        $quiz = $this->quiz($teacher, [], 0, $student);
        $this->actingAs($teacher)->post(route('quizzes.questions.store', $quiz), ['type' => 'flashcard', 'prompt' => 'p', 'explanation' => 'e'])
            ->assertSessionHasErrors('type');
    }

    public function test_safety_guard_allows_ordinary_lesson_questions(): void
    {
        foreach (['Apa fungsi obat nyamuk bakar?', 'Kenapa ada gangguan sinyal saat hujan?', 'Berapa IQ rata-rata orang dewasa?', 'Apa itu penyakit menular?'] as $ok) {
            $this->assertFalse(SafetyGuard::isDiagnosisRequest($ok), $ok);
        }
        foreach (['Apakah aku disleksia?', 'Apa obat untuk anakku yang susah fokus?', 'IQ saya berapa?', 'Apakah saya punya gangguan belajar?', 'kondisiku kenapa ya'] as $refuse) {
            $this->assertTrue(SafetyGuard::isDiagnosisRequest($refuse), $refuse);
        }
    }

    public function test_inko_uses_conversation_context(): void
    {
        [, $teacher, $student, $account] = $this->studentFamily();
        $material = $this->assignedMaterial($teacher, $student);
        $material->update([
            'content' => 'Contoh hewan herbivora adalah sapi. Contoh hewan karnivora adalah harimau. Misalnya kambing juga herbivora. Contoh lain omnivora adalah ayam. Contoh sederhana: kelinci makan wortel.',
            'simplified_content' => 'Hewan dibagi menurut makanannya.',
            'steps' => [['title' => 'Herbivora', 'body' => 'Makan tumbuhan.'], ['title' => 'Karnivora', 'body' => 'Makan daging.']],
        ]);
        $ask = fn ($m) => $this->actingAs($account)->postJson(route('student.assistant.message'), ['message' => $m, 'material' => $material->slug])->json('reply');

        $first = $ask('Beri contoh');
        $second = $ask('Contoh lain dong');
        $this->assertNotSame($first, $second, 'Contoh berikutnya tidak mengulang yang sama.');

        $this->assertStringContainsString('menurut makanannya', $ask('Jelaskan lebih sederhana'));
        $this->assertStringContainsString('langkah kecil', $ask('Aku masih bingung'));

        $ask('Hewan apa yang makan daging?');
        $this->assertStringContainsString('harimau', $ask('kenapa?'));
    }

    public function test_one_piece_of_evidence_is_not_a_conclusion(): void
    {
        $this->assertSame('early', CompetencyMastery::stageFor(20, 1)[0]);
        $this->assertSame('practicing', CompetencyMastery::stageFor(20, 2)[0]);
        $this->assertSame(2, MasteryService::targetDifficulty(100, 1), 'Belum naik ke tingkat lanjutan dengan satu bukti.');
        $this->assertSame(3, MasteryService::targetDifficulty(100, 2));

        [, $teacher, $student, $account] = $this->studentFamily();
        $competency = $this->competency();
        $quiz = $this->quiz($teacher, ['competency_id' => $competency->id], 1, $student);
        $this->actingAs($account)->post(route('student.practice.start', $quiz));
        $attempt = QuizAttempt::firstOrFail();
        $q = $quiz->questions->first();
        $this->actingAs($account)->postJson(route('student.attempts.answer', $attempt), ['question_id' => $q->id, 'option' => $this->wrongOption($q)]);
        $this->actingAs($account)->postJson(route('student.attempts.answer', $attempt), ['question_id' => $q->id, 'option' => $this->wrongOption($q)]);
        $this->actingAs($account)->post(route('student.attempts.finish', $attempt));

        $this->actingAs($teacher)->get(route('teacher.dashboard'))->assertOk()->assertDontSee('Penjumlahan (0%)');
        $this->actingAs($account)->get(route('student.progress'))->assertSee('Bukti masih sedikit');
    }

    public function test_parent_report_opens_without_period_parameter(): void
    {
        [$parent, , $student] = $this->family();
        $this->actingAs($parent)->get(route('parent.children.report', $student))->assertOk()->assertSee('30 hari', false);
        $this->actingAs($parent)->get(route('parent.children.report', [$student, 'days' => 5]))->assertSessionHasErrors('days');
    }
}
