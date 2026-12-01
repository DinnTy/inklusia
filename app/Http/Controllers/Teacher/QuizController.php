<?php

namespace App\Http\Controllers\Teacher;

use App\Http\Controllers\Controller;
use App\Http\Requests\Teacher\QuizRequest;
use App\Models\Competency;
use App\Models\LearningMaterial;
use App\Models\Quiz;
use App\Models\QuizAttempt;
use App\Support\ActivityLogger;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

/**
 * Pembuat kuis, latihan, dan flashcard untuk guru (dan admin untuk latihan publik).
 */
class QuizController extends Controller
{
    public function index(Request $request): View
    {
        $user = $request->user();
        $quizzes = Quiz::query()
            ->when(! $user->isAdmin(), fn ($q) => $q->where('author_id', $user->id))
            ->withCount(['questions', 'attempts' => fn ($q) => $q->whereNotNull('finished_at')])
            ->with(['competency:id,name', 'material:id,title,slug'])
            ->latest()->paginate(15);

        return view('teacher.quizzes.index', compact('quizzes'));
    }

    public function create(Request $request): View
    {
        $quiz = new Quiz([
            'type' => $request->query('type') === 'flashcard' ? 'flashcard' : 'quiz',
            'visibility' => $request->user()->isAdmin() ? 'public' : 'assigned',
            'education_level' => 'sd', 'difficulty_level' => 1, 'passing_score' => 70, 'show_hints' => true,
            'learning_material_id' => $request->integer('material') ?: null,
        ]);

        return view('teacher.quizzes.form', $this->formData($request, $quiz));
    }

    public function store(QuizRequest $request): RedirectResponse
    {
        $this->authorize('create', Quiz::class);
        $quiz = DB::transaction(function () use ($request) {
            $data = $request->validated();
            $quiz = Quiz::create(Arr::except($data, ['students']) + ['author_id' => $request->user()->id]);
            $quiz->students()->sync($data['visibility'] === 'assigned' ? ($data['students'] ?? []) : []);

            return $quiz;
        });
        ActivityLogger::log('quiz.created', "Membuat latihan {$quiz->title}", $quiz);

        return redirect()->route('quizzes.show', $quiz)->with('success', 'Latihan dibuat. Sekarang tambahkan soal.');
    }

    public function show(Quiz $quiz): View
    {
        $this->authorize('update', $quiz);
        $quiz->load(['questions.options', 'competency', 'material:id,title,slug', 'students:id,full_name']);

        return view('teacher.quizzes.show', compact('quiz'));
    }

    public function edit(Request $request, Quiz $quiz): View
    {
        $this->authorize('update', $quiz);
        $quiz->load('students:id');

        return view('teacher.quizzes.form', $this->formData($request, $quiz));
    }

    public function update(QuizRequest $request, Quiz $quiz): RedirectResponse
    {
        $this->authorize('update', $quiz);
        DB::transaction(function () use ($request, $quiz) {
            $data = $request->validated();
            $quiz->update(Arr::except($data, ['students', 'type']));
            $quiz->students()->sync($data['visibility'] === 'assigned' ? ($data['students'] ?? []) : []);
        });

        return redirect()->route('quizzes.show', $quiz)->with('success', 'Latihan diperbarui.');
    }

    public function destroy(Quiz $quiz): RedirectResponse
    {
        $this->authorize('delete', $quiz);
        $title = $quiz->title;
        $quiz->delete();
        ActivityLogger::log('quiz.deleted', "Menghapus latihan {$title}");

        return redirect()->route('quizzes.index')->with('success', 'Latihan dihapus.');
    }

    public function results(Request $request, Quiz $quiz): View
    {
        $this->authorize('update', $quiz);
        $user = $request->user();
        $allowed = $user->isAdmin() ? null : $user->relatedStudentIds();

        $attempts = QuizAttempt::where('quiz_id', $quiz->id)->whereNotNull('finished_at')
            ->when($allowed !== null, fn ($q) => $q->whereIn('student_profile_id', $allowed ?: [0]))
            ->with('student:id,full_name,nickname')->latest('finished_at')->paginate(25);

        $quiz->load('questions');
        $perQuestion = $quiz->questions->map(function ($q) use ($quiz, $allowed) {
            $answers = \App\Models\QuizAnswer::where('quiz_question_id', $q->id)
                ->whereHas('attempt', fn ($a) => $a->where('quiz_id', $quiz->id)->whereNotNull('finished_at')
                    ->when($allowed !== null, fn ($w) => $w->whereIn('student_profile_id', $allowed ?: [0])));

            return [
                'question' => $q,
                'total' => (clone $answers)->count(),
                'correct' => (clone $answers)->where('is_correct', true)->count(),
                'hints' => (clone $answers)->where('used_hint', true)->count(),
            ];
        });

        return view('teacher.quizzes.results', compact('quiz', 'attempts', 'perQuestion'));
    }

    private function formData(Request $request, Quiz $quiz): array
    {
        $user = $request->user();

        return [
            'quiz' => $quiz,
            'materials' => LearningMaterial::visibleTo($user)->orderBy('title')->get(['id', 'title']),
            'competencies' => Competency::orderBy('subject')->orderBy('name')->get(),
            'students' => $user->isTeacher() ? $user->assignedStudents()->orderBy('full_name')->get() : collect(),
        ];
    }
}
