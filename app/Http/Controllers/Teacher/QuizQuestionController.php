<?php

namespace App\Http\Controllers\Teacher;

use App\Http\Controllers\Controller;
use App\Http\Requests\Teacher\QuizQuestionRequest;
use App\Models\Quiz;
use App\Models\QuizQuestion;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class QuizQuestionController extends Controller
{
    public function create(Quiz $quiz): View
    {
        $this->authorize('update', $quiz);

        return view('teacher.quizzes.question-form', [
            'quiz' => $quiz,
            'question' => new QuizQuestion(['type' => $quiz->isFlashcard() ? 'flashcard' : request('type', 'multiple_choice'), 'points' => 1]),
        ]);
    }

    public function store(QuizQuestionRequest $request, Quiz $quiz): RedirectResponse
    {
        DB::transaction(function () use ($request, $quiz) {
            $question = $quiz->questions()->create($this->attributes($request) + [
                'position' => (int) $quiz->questions()->max('position') + 1,
            ]);
            $this->syncOptions($question, $request);
        });

        return redirect()->route($request->boolean('add_another') ? 'quizzes.questions.create' : 'quizzes.show', $quiz)
            ->with('success', 'Soal disimpan.');
    }

    public function edit(Quiz $quiz, QuizQuestion $question): View
    {
        $this->authorize('update', $quiz);
        abort_unless($question->quiz_id === $quiz->id, 404);
        $question->load('options');

        return view('teacher.quizzes.question-form', compact('quiz', 'question'));
    }

    public function update(QuizQuestionRequest $request, Quiz $quiz, QuizQuestion $question): RedirectResponse
    {
        abort_unless($question->quiz_id === $quiz->id, 404);
        DB::transaction(function () use ($request, $question) {
            $question->update($this->attributes($request));
            $this->syncOptions($question, $request);
        });

        return redirect()->route('quizzes.show', $quiz)->with('success', 'Soal diperbarui.');
    }

    public function destroy(Quiz $quiz, QuizQuestion $question): RedirectResponse
    {
        $this->authorize('update', $quiz);
        abort_unless($question->quiz_id === $quiz->id, 404);
        $question->delete();

        return redirect()->route('quizzes.show', $quiz)->with('success', 'Soal dihapus.');
    }

    /** Pindahkan soal ke atas/bawah (alternatif keyboard untuk drag-and-drop). */
    public function move(Quiz $quiz, QuizQuestion $question, string $direction): RedirectResponse
    {
        $this->authorize('update', $quiz);
        abort_unless($question->quiz_id === $quiz->id && in_array($direction, ['up', 'down'], true), 404);

        $ids = $quiz->questions()->pluck('id')->all();
        $i = array_search($question->id, $ids, true);
        $j = $direction === 'up' ? $i - 1 : $i + 1;
        if (isset($ids[$j])) {
            [$ids[$i], $ids[$j]] = [$ids[$j], $ids[$i]];
            DB::transaction(fn () => collect($ids)->each(fn ($id, $pos) => QuizQuestion::whereKey($id)->update(['position' => $pos + 1])));
        }

        return redirect()->route('quizzes.show', $quiz)->withFragment('q-'.$question->id);
    }

    private function attributes(QuizQuestionRequest $request): array
    {
        $data = $request->validated();

        return [
            'type' => $data['type'],
            'prompt' => $data['prompt'],
            'hint' => $data['hint'] ?? null,
            'explanation' => $data['explanation'] ?? null,
            'points' => $data['points'] ?? 1,
        ];
    }

    private function syncOptions(QuizQuestion $question, QuizQuestionRequest $request): void
    {
        $question->options()->delete();
        $options = $request->validated()['options'] ?? [];
        $correct = $request->input('correct');

        match ($question->type) {
            'true_false' => collect(['Benar' => 'true', 'Salah' => 'false'])->values()->each(fn ($v, $i) => $question->options()->create([
                'label' => $i === 0 ? 'Benar' : 'Salah', 'is_correct' => $v === $correct, 'position' => $i + 1,
            ])),
            'flashcard' => null,
            default => collect($options)->each(fn ($o, $i) => $question->options()->create([
                'label' => $o['label'],
                'match_text' => $question->type === 'matching' ? $o['match_text'] : null,
                'is_correct' => $question->type === 'multiple_choice' ? (string) $i === (string) $correct : true,
                'position' => $i + 1,
            ])),
        };
    }
}
