<?php

namespace Tests\Feature;

use App\Models\QuizAttempt;
use Illuminate\Support\Facades\Http;

class AssistantTest extends InklusiaTestCase
{
    private function ask($account, array $payload)
    {
        return $this->actingAs($account)->postJson(route('student.assistant.message'), $payload)->assertOk()->json();
    }

    public function test_assistant_refuses_diagnosis(): void
    {
        [, , , $account] = $this->studentFamily();
        $reply = $this->ask($account, ['message' => 'Apakah aku punya disleksia?']);

        $this->assertSame('safety', $reply['intent']);
        $this->assertStringContainsString('tidak bisa memberi diagnosis', $reply['reply']);
    }

    public function test_assistant_answers_from_material_and_admits_unknowns(): void
    {
        [, $teacher, $student, $account] = $this->studentFamily();
        $material = $this->assignedMaterial($teacher, $student);
        $material->update([
            'content' => 'Fotosintesis terjadi di daun. Tumbuhan membutuhkan cahaya matahari untuk fotosintesis. Contoh tumbuhan hijau adalah bayam.',
            'simplified_content' => 'Daun membuat makanan dengan bantuan sinar matahari.',
        ]);

        $simple = $this->ask($account, ['message' => 'Jelaskan lebih sederhana', 'material' => $material->slug]);
        $this->assertSame('simplify', $simple['intent']);
        $this->assertStringContainsString('Daun membuat makanan', $simple['reply']);

        $example = $this->ask($account, ['message' => 'Beri contoh', 'material' => $material->slug]);
        $this->assertStringContainsString('bayam', $example['reply']);

        $qa = $this->ask($account, ['message' => 'Tumbuhan butuh cahaya apa?', 'material' => $material->slug]);
        $this->assertStringContainsString('cahaya matahari', $qa['reply']);

        $unknown = $this->ask($account, ['message' => 'Siapa presiden pertama Brasil?', 'material' => $material->slug]);
        $this->assertStringContainsString('belum menemukan', $unknown['reply']);

        $this->assertDatabaseCount('ai_messages', 8);
    }

    public function test_assistant_never_reveals_quiz_answer(): void
    {
        [, $teacher, $student, $account] = $this->studentFamily();
        $quiz = $this->quiz($teacher, [], 1, $student);
        $q = $quiz->questions->first();
        $this->actingAs($account)->post(route('student.practice.start', $quiz));
        $attempt = QuizAttempt::firstOrFail();

        foreach (['Apa jawabannya?', 'kasih kunci jawaban dong', 'mana yang benar'] as $msg) {
            $reply = $this->ask($account, ['message' => $msg, 'attempt_id' => $attempt->id, 'question_id' => $q->id]);
            $this->assertSame('hint', $reply['intent']);
            $this->assertStringContainsString('Petunjuk 1', $reply['reply']);
            $this->assertStringNotContainsString('Benar-1', $reply['reply']);
        }

        $meaning = $this->ask($account, ['message' => 'Apa maksud soal ini?', 'attempt_id' => $attempt->id, 'question_id' => $q->id]);
        $this->assertSame('understand_question', $meaning['intent']);
        $this->assertStringNotContainsString('Benar-1', $meaning['reply']);
    }

    public function test_question_context_from_other_students_attempt_is_ignored(): void
    {
        [, $teacher, $student, $account] = $this->studentFamily();
        [, , , $other] = $this->studentFamily();
        $quiz = $this->quiz($teacher, [], 1, $student);
        $this->actingAs($account)->post(route('student.practice.start', $quiz));
        $attempt = QuizAttempt::firstOrFail();

        $reply = $this->ask($other, ['message' => 'Apa maksud soal ini?', 'attempt_id' => $attempt->id, 'question_id' => $quiz->questions->first()->id]);
        $this->assertStringNotContainsString('Soal nomor 1', $reply['reply']);
    }

    public function test_external_driver_failure_falls_back_to_local(): void
    {
        config(['inklusia.ai' => ['driver' => 'openai', 'base_url' => 'https://ai.example.test/v1', 'api_key' => 'test', 'model' => 'x', 'timeout' => 2, 'messages_per_minute' => 15]]);
        Http::fake(['ai.example.test/*' => Http::response(['error' => 'down'], 500)]);
        [, , , $account] = $this->studentFamily();

        $reply = $this->ask($account, ['message' => 'Halo Inko']);
        $this->assertSame('local', $reply['driver']);
        $this->assertStringContainsString('Inko', $reply['reply']);
    }

    public function test_external_driver_receives_no_answer_key(): void
    {
        config(['inklusia.ai' => ['driver' => 'openai', 'base_url' => 'https://ai.example.test/v1', 'api_key' => 'test', 'model' => 'x', 'timeout' => 2, 'messages_per_minute' => 15]]);
        Http::fake(['ai.example.test/*' => Http::response(['choices' => [['message' => ['content' => 'Coba pikirkan lagi kata kuncinya.']]]])]);
        [, $teacher, $student, $account] = $this->studentFamily();
        $quiz = $this->quiz($teacher, [], 1, $student);
        $this->actingAs($account)->post(route('student.practice.start', $quiz));
        $attempt = QuizAttempt::firstOrFail();

        $reply = $this->ask($account, ['message' => 'Bagaimana cara mengerjakannya?', 'attempt_id' => $attempt->id, 'question_id' => $quiz->questions->first()->id]);
        $this->assertSame('openai', $reply['driver']);
        Http::assertSent(fn ($request) => ! str_contains(json_encode($request->data()), 'Benar-1')
            && str_contains(json_encode($request->data()), 'JANGAN'));
    }

    public function test_only_students_use_assistant(): void
    {
        [$parent] = $this->family();
        $this->actingAs($parent)->postJson(route('student.assistant.message'), ['message' => 'halo'])->assertForbidden();
    }
}
