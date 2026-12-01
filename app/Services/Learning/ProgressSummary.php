<?php

namespace App\Services\Learning;

use App\Models\CompetencyMastery;
use App\Models\LearningGoal;
use App\Models\QuizAttempt;
use App\Models\StudentMaterialProgress;
use App\Models\StudentProfile;
use Illuminate\Support\Carbon;

/**
 * Ringkasan Smart Progress Tracker untuk satu siswa.
 * Menampilkan usaha (durasi, konsistensi), kompetensi, dan target — bukan hanya nilai.
 */
class ProgressSummary
{
    public function __construct(private GamificationService $gamification) {}

    public function for(StudentProfile $student, int $weeks = 8): array
    {
        $completed = StudentMaterialProgress::where('student_profile_id', $student->id)->where('status', 'completed')
            ->with('material:id,title,slug,subject')->latest('completed_at')->get();
        $inProgress = StudentMaterialProgress::where('student_profile_id', $student->id)->where('status', 'in_progress')
            ->with('material:id,title,slug,subject')->latest('last_seen_at')->take(5)->get();

        $masteries = CompetencyMastery::where('student_profile_id', $student->id)
            ->with('competency:id,name,subject')->orderByDesc('mastery')->get()
            ->filter(fn ($m) => $m->competency);

        $attempts = QuizAttempt::where('student_profile_id', $student->id)->whereNotNull('finished_at')
            ->with('quiz:id,title,type')->latest('finished_at')->take(20)->get();

        $goals = LearningGoal::where('student_profile_id', $student->id)->with('competency:id,name')
            ->orderByRaw("case status when 'active' then 0 when 'achieved' then 1 else 2 end")->latest()->get();

        // Durasi belajar per minggu (menit) — materi + latihan.
        $start = now()->startOfWeek()->subWeeks($weeks - 1);
        $materialSeconds = $student->accessLogs()->where('accessed_at', '>=', $start)->get(['accessed_at', 'duration_seconds']);
        $quizSeconds = QuizAttempt::where('student_profile_id', $student->id)->whereNotNull('finished_at')
            ->where('finished_at', '>=', $start)->get(['finished_at', 'duration_seconds']);

        $weeksList = collect(range(0, $weeks - 1))->map(fn ($i) => $start->copy()->addWeeks($i));
        $minutes = $weeksList->map(function (Carbon $w) use ($materialSeconds, $quizSeconds) {
            $end = $w->copy()->endOfWeek();
            $secs = $materialSeconds->filter(fn ($l) => Carbon::parse($l->accessed_at)->between($w, $end))->sum('duration_seconds')
                + $quizSeconds->filter(fn ($a) => Carbon::parse($a->finished_at)->between($w, $end))->sum('duration_seconds');

            return (int) round($secs / 60);
        });

        $activeDates = $this->gamification->activeDates($student, 28);

        $quizOnly = $attempts->filter(fn ($a) => $a->quiz?->type === 'quiz')->reverse()->values();

        return [
            'stats' => [
                'materials_completed' => $completed->count(),
                'quizzes_finished' => $attempts->count(),
                'mastered' => $masteries->filter(fn ($m) => $m->hasEnoughEvidence() && $m->mastery >= CompetencyMastery::MASTERED)->count(),
                'practicing' => $masteries->filter(fn ($m) => ! $m->hasEnoughEvidence() || $m->mastery < CompetencyMastery::MASTERED)->count(),
                'minutes_total' => (int) round(($student->materialProgress()->sum('seconds_spent') + $student->quizAttempts()->sum('duration_seconds')) / 60),
                'active_days_28' => $activeDates->count(),
                'streak' => $this->gamification->currentStreak($student),
                'points' => $student->totalPoints(),
                'goals_achieved' => $goals->where('status', 'achieved')->count(),
            ],
            'completed' => $completed,
            'inProgress' => $inProgress,
            'masteries' => $masteries->values(),
            'attempts' => $attempts,
            'goals' => $goals,
            'masteryMap' => $masteries->pluck('mastery', 'competency_id')->all(),
            'activeDates' => $activeDates,
            'charts' => [
                'minutes' => [
                    'type' => 'bar',
                    'labels' => $weeksList->map(fn (Carbon $w) => $w->translatedFormat('d M'))->all(),
                    'datasets' => [['label' => 'Menit belajar per minggu', 'data' => $minutes->all()]],
                ],
                'mastery' => [
                    'type' => 'bar',
                    'indexAxis' => 'y',
                    'max' => 100,
                    'labels' => $masteries->map(fn ($m) => $m->competency->name)->values()->all(),
                    'datasets' => [['label' => 'Penguasaan (%)', 'data' => $masteries->pluck('mastery')->values()->all()]],
                ],
                'quiz' => [
                    'type' => 'line',
                    'max' => 100,
                    'labels' => $quizOnly->map(fn ($a) => $a->finished_at->translatedFormat('d M'))->all(),
                    'datasets' => [['label' => 'Hasil latihan (%)', 'data' => $quizOnly->pluck('score_percent')->all()]],
                ],
            ],
        ];
    }

    /**
     * Learning Session Summary — ringkasan satu hari belajar dari data aktual.
     */
    public function session(StudentProfile $student, ?\Illuminate\Support\Carbon $day = null): array
    {
        $day ??= now();
        $from = $day->copy()->startOfDay();
        $to = $day->copy()->endOfDay();

        $logs = $student->accessLogs()->whereBetween('accessed_at', [$from, $to])->with('material:id,title,slug')->get();
        $opened = $logs->pluck('material')->filter()->unique('id')->values();
        $completed = StudentMaterialProgress::where('student_profile_id', $student->id)->whereBetween('completed_at', [$from, $to])
            ->with('material:id,title,slug')->get()->pluck('material')->filter()->values();
        $attempts = QuizAttempt::where('student_profile_id', $student->id)->whereBetween('finished_at', [$from, $to])
            ->with('quiz:id,title,type,competency_id,passing_score', 'quiz.competency:id,name')->get();

        $materialCompetencies = \App\Models\Competency::whereHas('materials', fn ($q) => $q->whereIn('learning_materials.id', $opened->pluck('id')->merge($completed->pluck('id'))->all() ?: [0]))->get();
        $practiced = $materialCompetencies->merge($attempts->pluck('quiz.competency')->filter())->unique('id')->values();

        $understood = $attempts->toBase()->filter(fn ($a) => $a->quiz && $a->quiz->type === 'quiz' && $a->score_percent >= $a->quiz->passing_score)
            ->map(fn ($a) => $a->quiz->competency?->name ?? $a->quiz->title)->unique()->values();
        $toPractice = $attempts->toBase()->filter(fn ($a) => $a->quiz && $a->quiz->type === 'quiz' && $a->score_percent < $a->quiz->passing_score)
            ->map(fn ($a) => $a->quiz->competency?->name ?? $a->quiz->title)->unique()->diff($understood)->values();

        $seconds = (int) $logs->sum('duration_seconds') + (int) $attempts->sum('duration_seconds');

        return [
            'day' => $day,
            'opened' => $opened,
            'completed' => $completed,
            'attempts' => $attempts,
            'practiced' => $practiced,
            'understood' => $understood,
            'toPractice' => $toPractice,
            'minutes' => (int) round($seconds / 60),
            'points' => (int) $student->pointTransactions()->whereBetween('created_at', [$from, $to])->sum('points'),
            'isEmpty' => $opened->isEmpty() && $attempts->isEmpty() && $completed->isEmpty(),
        ];
    }
}
