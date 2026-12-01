<?php

namespace Tests\Feature;

use App\Models\CompetencyMastery;
use App\Models\Quiz;
use App\Models\QuizAttempt;
use App\Models\Role;

class QuizFlowTest extends InklusiaTestCase
{
    public function test_quiz_page_never_contains_answer_key(): void
    {
        [, $teacher, $student, $account] = $this->studentFamily();
        $quiz = $this->quiz($teacher, [], 1, $student);

        $this->actingAs($account)->post(route('student.practice.start', $quiz))->assertRedirect();
        $attempt = QuizAttempt::firstOrFail();

        $html = $this->actingAs($account)->get(route('student.attempts.play', $attempt))->assertOk()
            ->assertSee('Soal nomor 1?')->getContent();

        $this->assertStringNotContainsString('is_correct', $html);
        $this->assertStringNotContainsString('Penjelasan 1', $html, 'Penjelasan tidak boleh tampil sebelum menjawab.');
        $this->assertArrayNotHasKey('is_correct', $quiz->questions->first()->options->first()->toArray());
    }

    public function test_wrong_answer_gets_hint_and_retry_then_explanation(): void
    {
        [, $teacher, $student, $account] = $this->studentFamily();
        $quiz = $this->quiz($teacher, [], 1, $student);
        $q = $quiz->questions->first();
        $this->actingAs($account)->post(route('student.practice.start', $quiz));
        $attempt = QuizAttempt::firstOrFail();

        $first = $this->actingAs($account)->postJson(route('student.attempts.answer', $attempt), ['question_id' => $q->id, 'option' => $this->wrongOption($q)])
            ->assertOk()->assertJson(['correct' => false, 'settled' => false, 'hint' => 'Petunjuk 1', 'explanation' => null])->json();
        $this->assertStringNotContainsString('salah kamu', strtolower($first['message']));

        $this->actingAs($account)->postJson(route('student.attempts.answer', $attempt), ['question_id' => $q->id, 'option' => $this->wrongOption($q)])
            ->assertOk()->assertJson(['correct' => false, 'settled' => true, 'explanation' => 'Penjelasan 1']);

        // Soal yang sudah selesai tidak bisa dijawab ulang.
        $this->actingAs($account)->postJson(route('student.attempts.answer', $attempt), ['question_id' => $q->id, 'option' => $this->correctOption($q)])
            ->assertStatus(409);
    }

    public function test_finishing_quiz_scores_updates_mastery_points_and_achievements(): void
    {
        [, $teacher, $student, $account] = $this->studentFamily();
        $competency = $this->competency();
        $quiz = $this->quiz($teacher, ['competency_id' => $competency->id], 2, $student);
        [$q1, $q2] = $quiz->questions->all();

        $this->actingAs($account)->post(route('student.practice.start', $quiz));
        $attempt = QuizAttempt::firstOrFail();
        $this->actingAs($account)->postJson(route('student.attempts.answer', $attempt), ['question_id' => $q1->id, 'option' => $this->correctOption($q1)])->assertJson(['correct' => true, 'settled' => true]);
        $this->actingAs($account)->postJson(route('student.attempts.answer', $attempt), ['question_id' => $q2->id, 'option' => $this->correctOption($q2)])->assertJson(['correct' => true]);

        $this->actingAs($account)->get(route('student.attempts.play', $attempt))->assertOk()->assertSee('Semua soal sudah kamu jawab');
        $this->actingAs($account)->post(route('student.attempts.finish', $attempt))->assertRedirect(route('student.attempts.result', $attempt));

        $attempt->refresh();
        $this->assertSame(100, $attempt->score_percent);
        $this->assertSame(100, CompetencyMastery::where('student_profile_id', $student->id)->value('mastery'));
        $this->assertTrue($student->achievements()->where('code', 'first_quiz')->exists());
        $this->assertTrue($student->achievements()->where('code', 'perfect_score')->exists());
        $this->assertGreaterThan(0, $student->totalPoints());

        // Selesai dua kali tidak memberi poin dua kali.
        $points = $student->totalPoints();
        $this->actingAs($account)->post(route('student.attempts.finish', $attempt));
        $this->assertSame($points, $student->fresh()->totalPoints());

        $this->actingAs($account)->get(route('student.attempts.result', $attempt))->assertOk()->assertSee('100%')->assertSee('Penjelasan 1');
    }

    public function test_matching_and_ordering_are_graded_on_server(): void
    {
        [, $teacher, $student, $account] = $this->studentFamily();
        $quiz = $this->quiz($teacher, [], 0, $student);
        $match = $quiz->questions()->create(['type' => 'matching', 'prompt' => 'Cocokkan', 'position' => 1]);
        $a = $match->options()->create(['label' => 'Kucing', 'match_text' => 'Mengeong', 'is_correct' => true, 'position' => 1]);
        $b = $match->options()->create(['label' => 'Anjing', 'match_text' => 'Menggonggong', 'is_correct' => true, 'position' => 2]);
        $order = $quiz->questions()->create(['type' => 'ordering', 'prompt' => 'Urutkan', 'position' => 2]);
        $o1 = $order->options()->create(['label' => 'Bangun', 'is_correct' => true, 'position' => 1]);
        $o2 = $order->options()->create(['label' => 'Mandi', 'is_correct' => true, 'position' => 2]);
        $o3 = $order->options()->create(['label' => 'Sarapan', 'is_correct' => true, 'position' => 3]);

        $this->actingAs($account)->post(route('student.practice.start', $quiz));
        $attempt = QuizAttempt::firstOrFail();

        $this->actingAs($account)->get(route('student.attempts.play', $attempt))->assertOk()->assertSee('Mengeong')->assertSee('Pilih pasangan');
        $this->actingAs($account)->postJson(route('student.attempts.answer', $attempt), ['question_id' => $match->id, 'pairs' => [$a->id => $b->id, $b->id => $a->id]])->assertJson(['correct' => false]);
        $this->actingAs($account)->postJson(route('student.attempts.answer', $attempt), ['question_id' => $match->id, 'pairs' => [$a->id => $a->id, $b->id => $b->id]])->assertJson(['correct' => true]);

        $this->actingAs($account)->get(route('student.attempts.play', $attempt))->assertOk()->assertSee('Naikkan:', false);
        $this->actingAs($account)->postJson(route('student.attempts.answer', $attempt), ['question_id' => $order->id, 'order' => [$o1->id, $o2->id, $o3->id]])->assertJson(['correct' => true]);
    }

    public function test_flashcard_session_records_known_cards(): void
    {
        [, $teacher, $student, $account] = $this->studentFamily();
        $quiz = Quiz::create(['author_id' => $teacher->id, 'title' => 'Kosakata', 'type' => 'flashcard', 'visibility' => 'public', 'is_published' => true, 'education_level' => 'umum']);
        $card = $quiz->questions()->create(['type' => 'flashcard', 'prompt' => 'Apel', 'explanation' => 'Apple', 'position' => 1]);

        $this->actingAs($account)->post(route('student.practice.start', $quiz));
        $attempt = QuizAttempt::firstOrFail();
        $this->actingAs($account)->get(route('student.attempts.play', $attempt))->assertOk()->assertSee('data-flashcards', false);
        $this->actingAs($account)->postJson(route('student.attempts.answer', $attempt), ['question_id' => $card->id, 'known' => 1])->assertJson(['correct' => true, 'settled' => true]);
        $this->actingAs($account)->post(route('student.attempts.finish', $attempt));
        $this->assertSame(1, $attempt->fresh()->correct_count);
    }

    public function test_students_cannot_access_other_attempts_or_unassigned_quizzes(): void
    {
        [, $teacher, $student, $account] = $this->studentFamily();
        [, , , $otherAccount] = $this->studentFamily();
        $quiz = $this->quiz($teacher, [], 1, $student);

        $this->actingAs($otherAccount)->get(route('student.practice.show', $quiz))->assertForbidden();
        $this->actingAs($account)->post(route('student.practice.start', $quiz));
        $attempt = QuizAttempt::firstOrFail();
        $this->actingAs($otherAccount)->get(route('student.attempts.play', $attempt))->assertForbidden();
        $this->actingAs($otherAccount)->postJson(route('student.attempts.answer', $attempt), ['question_id' => $quiz->questions->first()->id, 'option' => 1])->assertForbidden();

        $draft = $this->quiz($teacher, ['is_published' => false]);
        $this->actingAs($account)->get(route('student.practice.show', $draft))->assertForbidden();
    }

    public function test_teacher_builds_quiz_and_cannot_edit_others(): void
    {
        [, $teacher, $student] = $this->family();
        $other = $this->makeUser(Role::TEACHER);

        $this->actingAs($teacher)->post(route('quizzes.store'), [
            'title' => 'Kuis Pecahan', 'type' => 'quiz', 'education_level' => 'sd', 'difficulty_level' => 2,
            'visibility' => 'assigned', 'students' => [$student->id], 'passing_score' => 70, 'is_published' => 1, 'show_hints' => 1,
        ])->assertRedirect();
        $quiz = Quiz::firstOrFail();
        $this->assertTrue($quiz->students()->whereKey($student->id)->exists());

        $this->actingAs($teacher)->post(route('quizzes.questions.store', $quiz), [
            'type' => 'multiple_choice', 'prompt' => '1/2 + 1/2 = ?', 'hint' => 'Jumlahkan pembilangnya',
            'options' => [['label' => '1'], ['label' => '2/4'], ['label' => '']], 'correct' => '0',
        ])->assertRedirect(route('quizzes.show', $quiz));
        $q = $quiz->questions()->with('options')->first();
        $this->assertCount(2, $q->options);
        $this->assertTrue($q->options->firstWhere('label', '1')->is_correct);

        $this->actingAs($teacher)->post(route('quizzes.questions.store', $quiz), ['type' => 'true_false', 'prompt' => 'Bumi bulat', 'correct' => 'true'])->assertRedirect();
        $this->actingAs($teacher)->post(route('quizzes.questions.store', $quiz), ['type' => 'multiple_choice', 'prompt' => 'Tanpa pilihan'])->assertSessionHasErrors('options');

        $this->actingAs($teacher)->get(route('quizzes.show', $quiz))->assertOk()->assertSee('1/2 + 1/2');
        $this->actingAs($teacher)->get(route('quizzes.results', $quiz))->assertOk();
        $this->actingAs($other)->get(route('quizzes.edit', $quiz))->assertForbidden();
        $this->actingAs($other)->post(route('quizzes.questions.store', $quiz), ['type' => 'true_false', 'prompt' => 'x', 'correct' => 'true'])->assertForbidden();

        // Guru tidak bisa menugaskan siswa yang bukan tanggung jawabnya.
        [, , $foreign] = $this->family();
        $this->actingAs($teacher)->put(route('quizzes.update', $quiz), [
            'title' => 'Kuis Pecahan', 'education_level' => 'sd', 'difficulty_level' => 2, 'visibility' => 'assigned',
            'students' => [$foreign->id], 'passing_score' => 70,
        ])->assertSessionHasErrors('students.0');
    }
}
