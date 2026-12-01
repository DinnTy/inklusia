<?php

namespace App\Services\Learning;

use App\Models\Competency;
use App\Models\CompetencyMastery;
use App\Models\LearningGoal;
use App\Models\LearningMaterial;
use App\Models\Quiz;
use App\Models\QuizAttempt;
use App\Models\StudentMaterialProgress;
use App\Models\StudentProfile;
use Illuminate\Support\Collection;

/**
 * Personalized Learning Path — jalur belajar per kompetensi, disusun dari data yang sudah ada:
 * target siswa, materi & latihan yang terhubung ke kompetensi, status penyelesaian, hasil latihan,
 * dan tingkat kesulitan. Tidak ada tabel baru; jalur dihitung ulang setiap kali dibuka.
 */
class LearningPathService
{
    /**
     * @return Collection<int, array<string, mixed>>
     */
    public function for(StudentProfile $student): Collection
    {
        $materials = LearningMaterial::query()->visibleToStudents([$student->id])
            ->whereHas('competencies')->with('competencies:id')
            ->whereIn('education_level', ['umum', $student->education_level])
            ->get(['learning_materials.id', 'title', 'slug', 'difficulty_level', 'estimated_minutes']);
        $quizzes = Quiz::query()->visibleToStudents([$student->id])->whereNotNull('competency_id')->whereHas('questions')
            ->whereIn('education_level', ['umum', $student->education_level])
            ->get(['id', 'title', 'type', 'competency_id', 'difficulty_level', 'passing_score', 'learning_material_id']);

        $goals = LearningGoal::where('student_profile_id', $student->id)->where('status', 'active')->whereNotNull('competency_id')
            ->pluck('title', 'competency_id');
        $competencyIds = $materials->flatMap(fn ($m) => $m->competencies->pluck('id'))
            ->merge($quizzes->pluck('competency_id'))->merge($goals->keys())->unique()->values();

        $progress = StudentMaterialProgress::where('student_profile_id', $student->id)->get()->keyBy('learning_material_id');
        $best = QuizAttempt::where('student_profile_id', $student->id)->whereNotNull('finished_at')
            ->selectRaw('quiz_id, max(score_percent) as best')->groupBy('quiz_id')->pluck('best', 'quiz_id');
        $mastery = CompetencyMastery::where('student_profile_id', $student->id)->get()->keyBy('competency_id');

        return Competency::whereIn('id', $competencyIds)->get()
            ->map(function (Competency $c) use ($materials, $quizzes, $progress, $best, $mastery, $goals) {
                $m = $mastery->get($c->id);
                $target = MasteryService::targetDifficulty($m?->mastery, $m?->evidence_count);

                $steps = $materials->toBase()->filter(fn ($x) => $x->competencies->contains('id', $c->id))
                    ->map(fn ($x) => [
                        'kind' => 'material', 'id' => $x->id, 'title' => $x->title, 'slug' => $x->slug,
                        'difficulty' => (int) $x->difficulty_level, 'minutes' => $x->estimated_minutes,
                        'status' => match (true) {
                            $progress->get($x->id)?->isCompleted() => 'done',
                            $progress->has($x->id) => 'doing',
                            default => 'todo',
                        },
                    ])
                    ->merge($quizzes->where('competency_id', $c->id)->map(fn ($q) => [
                        'kind' => 'quiz', 'id' => $q->id, 'title' => $q->title, 'type' => $q->type,
                        'difficulty' => (int) $q->difficulty_level, 'minutes' => null,
                        'best' => $best->has($q->id) ? (int) $best[$q->id] : null,
                        'status' => match (true) {
                            ! $best->has($q->id) => 'todo',
                            $q->type === 'flashcard' || (int) $best[$q->id] >= $q->passing_score => 'done',
                            default => 'retry',
                        },
                    ]))
                    // Urutan jalur: tingkat kesulitan, lalu materi sebelum latihannya.
                    ->sortBy(fn ($s) => [$s['difficulty'], $s['kind'] === 'material' ? 0 : 1, $s['title']])
                    ->values();

                $next = $steps->first(fn ($s) => in_array($s['status'], ['doing', 'retry'], true) && $s['difficulty'] <= $target)
                    ?? $steps->first(fn ($s) => $s['status'] === 'todo' && $s['difficulty'] <= $target)
                    ?? $steps->first(fn ($s) => $s['status'] !== 'done');

                [$stage, $stageLabel, $tone] = $m ? $m->stage() : ['none', 'Belum ada data', 'sky'];

                return [
                    'competency' => $c,
                    'goal' => $goals->get($c->id),
                    'mastery' => $m?->mastery,
                    'evidence' => (int) ($m?->evidence_count ?? 0),
                    'stage' => $stage, 'stageLabel' => $stageLabel, 'tone' => $tone,
                    'targetDifficulty' => $target,
                    'steps' => $steps,
                    'next' => $next,
                    'done' => $steps->where('status', 'done')->count(),
                ];
            })
            // Kompetensi bertarget dulu, lalu yang masih perlu latihan, lalu sisanya.
            ->sortBy(fn ($p) => [$p['goal'] ? 0 : 1, $p['next'] ? 0 : 1, $p['mastery'] ?? -1, $p['competency']->name])
            ->values();
    }
}
