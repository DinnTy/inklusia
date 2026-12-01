<?php

namespace App\Http\Controllers\Student;

use App\Http\Controllers\Controller;
use App\Models\Quiz;
use App\Models\QuizAttempt;
use App\Models\QuizQuestion;
use App\Services\Learning\QuizService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Interactive Learning untuk siswa: kuis, latihan, dan flashcard.
 */
class PracticeController extends Controller
{
    public function __construct(private QuizService $quizzes) {}

    public function index(Request $request): View
    {
        $student = $request->user()->studentProfile;
        abort_unless($student, 403);

        $quizzes = Quiz::query()->visibleToStudents([$student->id])->whereHas('questions')
            ->withCount('questions')->with(['competency:id,name', 'material:id,title,slug'])
            ->when($request->query('type'), fn ($q, $t) => $q->where('type', $t))
            ->latest()->paginate(12)->withQueryString();

        $best = $student->quizAttempts()->whereNotNull('finished_at')
            ->selectRaw('quiz_id, max(score_percent) as best, count(*) as tries')->groupBy('quiz_id')->get()->keyBy('quiz_id');

        return view('student.practice.index', compact('quizzes', 'best'));
    }

    public function show(Request $request, Quiz $quiz): View
    {
        $this->authorize('attempt', $quiz);
        $student = $request->user()->studentProfile;
        $quiz->loadCount('questions')->load('competency:id,name', 'material:id,title,slug');

        return view('student.practice.show', [
            'quiz' => $quiz,
            'history' => $student->quizAttempts()->where('quiz_id', $quiz->id)->whereNotNull('finished_at')->latest('finished_at')->take(5)->get(),
            'open' => $student->quizAttempts()->where('quiz_id', $quiz->id)->whereNull('finished_at')->latest('id')->first(),
        ]);
    }

    public function start(Request $request, Quiz $quiz): RedirectResponse
    {
        $this->authorize('attempt', $quiz);
        abort_if($quiz->questions()->doesntExist(), 404);
        $attempt = $this->quizzes->start($quiz, $request->user()->studentProfile);

        return redirect()->route('student.attempts.play', $attempt);
    }

    public function play(QuizAttempt $attempt): View|RedirectResponse
    {
        $this->authorize('work', $attempt);
        if ($attempt->isFinished()) {
            return redirect()->route('student.attempts.result', $attempt);
        }
        $attempt->load('quiz');

        if ($attempt->quiz->isFlashcard()) {
            $cards = $attempt->quiz->questions()->get();

            return view('student.practice.flashcards', [
                'attempt' => $attempt,
                'quiz' => $attempt->quiz,
                'cards' => $cards->map(fn (QuizQuestion $q) => ['id' => $q->id, 'front' => $q->prompt, 'back' => $q->explanation, 'hint' => $q->hint])->values(),
            ]);
        }

        $question = $this->quizzes->nextQuestion($attempt);
        if (! $question) {
            return view('student.practice.ready', ['attempt' => $attempt]);
        }

        $answered = $attempt->answers()->count();
        $existing = $attempt->answers()->where('quiz_question_id', $question->id)->first();

        return view('student.practice.play', [
            'attempt' => $attempt,
            'quiz' => $attempt->quiz,
            'question' => $question,
            'data' => $this->quizzes->present($question, $attempt),
            'number' => $attempt->quiz->questions()->where(fn ($q) => $q->where('position', '<', $question->position)
                ->orWhere(fn ($w) => $w->where('position', $question->position)->where('id', '<', $question->id)))->count() + 1,
            'total' => $attempt->total_count ?: $attempt->quiz->questions()->count(),
            'answered' => $answered,
            'tries' => (int) ($existing?->response['tries'] ?? 0),
            'hintUsed' => (bool) $existing?->used_hint,
        ]);
    }

    public function answer(Request $request, QuizAttempt $attempt): JsonResponse|RedirectResponse
    {
        $this->authorize('work', $attempt);
        $data = $request->validate([
            'question_id' => ['required', 'integer'],
            'option' => ['nullable', 'integer'],
            'pairs' => ['nullable', 'array'],
            'pairs.*' => ['nullable', 'integer'],
            'order' => ['nullable', 'array'],
            'order.*' => ['integer'],
            'known' => ['nullable'],
            'used_hint' => ['nullable', 'boolean'],
        ]);

        $question = QuizQuestion::where('quiz_id', $attempt->quiz_id)->findOrFail($data['question_id']);
        $result = $this->quizzes->answer($attempt, $question, $data, (bool) ($data['used_hint'] ?? false));

        if ($request->expectsJson()) {
            return response()->json($result);
        }

        return redirect()->route('student.attempts.play', $attempt)->with('quiz_feedback', $result + ['question_id' => $question->id]);
    }

    public function hint(QuizAttempt $attempt, QuizQuestion $question): JsonResponse
    {
        $this->authorize('work', $attempt);

        return response()->json(['hint' => $this->quizzes->hint($attempt, $question) ?? 'Gurumu belum menuliskan petunjuk untuk soal ini. Coba baca ulang soalnya pelan-pelan, ya.']);
    }

    public function finish(QuizAttempt $attempt): RedirectResponse
    {
        $this->authorize('work', $attempt);
        if (! $this->quizzes->canFinish($attempt)) {
            return redirect()->route('student.attempts.play', $attempt)->with('success', 'Jawab dulu semua soal, ya. Kamu bisa melanjutkan dari soal terakhir.');
        }
        $result = $this->quizzes->finish($attempt);
        // Rekomendasi langsung menyesuaikan hasil latihan terbaru.
        app(\App\Services\Learning\RecommendationService::class)->refresh($attempt->student);

        return redirect()->route('student.attempts.result', $attempt)->with('quiz_reward', [
            'points' => $result['points'],
            'achievements' => $result['achievements']->map->only(['name', 'icon', 'description'])->all(),
            'mastery' => $result['mastery'],
        ]);
    }

    public function result(Request $request, QuizAttempt $attempt): View|RedirectResponse
    {
        $this->authorize('view', $attempt);
        if (! $attempt->isFinished()) {
            return redirect()->route('student.attempts.play', $attempt);
        }
        $attempt->load(['quiz.questions.options', 'answers', 'quiz.competency', 'quiz.material:id,title,slug']);

        return view('student.practice.result', [
            'attempt' => $attempt,
            'quiz' => $attempt->quiz,
            'answers' => $attempt->answers->keyBy('quiz_question_id'),
            'reward' => session('quiz_reward'),
        ]);
    }
}
