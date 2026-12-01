<?php

namespace App\Services\Learning;

use App\Models\CompetencyMastery;
use App\Models\LearningGoal;
use App\Models\LearningProgress;
use App\Models\QuizAttempt;
use App\Models\StudentProfile;

/**
 * Menghitung penguasaan kompetensi (0–100) dari bukti belajar nyata:
 *  - hasil latihan/kuis yang terhubung ke kompetensi (5 percobaan terakhir, yang terbaru berbobot lebih besar)
 *  - catatan perkembangan guru (skala capaian 1–4) untuk kompetensi tersebut
 * Bila tidak ada bukti sama sekali, tidak ada nilai yang dibuat.
 */
class MasteryService
{
    public const QUIZ_WEIGHT = 0.7;

    public const NOTE_WEIGHT = 0.3;

    public function __construct(private GamificationService $gamification) {}

    public function recalculate(StudentProfile $student, int $competencyId): ?CompetencyMastery
    {
        $attempts = QuizAttempt::query()
            ->where('student_profile_id', $student->id)
            ->whereNotNull('finished_at')
            ->whereHas('quiz', fn ($q) => $q->where('competency_id', $competencyId)->where('type', 'quiz'))
            ->latest('finished_at')->latest('id')->take(5)->get()->reverse()->values();

        $notes = LearningProgress::query()
            ->where('student_profile_id', $student->id)
            ->where('competency_id', $competencyId)
            ->latest('observed_on')->take(3)->get();

        if ($attempts->isEmpty() && $notes->isEmpty()) {
            return null;
        }

        $quizScore = null;
        if ($attempts->isNotEmpty()) {
            $weighted = 0;
            $weights = 0;
            foreach ($attempts as $i => $a) {
                $w = $i + 1;
                $weighted += $a->score_percent * $w;
                $weights += $w;
            }
            $quizScore = $weighted / $weights;
        }

        $noteScore = $notes->isNotEmpty() ? $notes->avg(fn ($n) => $n->achievement_level / 4 * 100) : null;

        $mastery = match (true) {
            $quizScore !== null && $noteScore !== null => self::QUIZ_WEIGHT * $quizScore + self::NOTE_WEIGHT * $noteScore,
            $quizScore !== null => $quizScore,
            default => $noteScore,
        };

        $lastPracticed = collect([$attempts->last()?->finished_at, $notes->first()?->observed_on])->filter()->max();

        $record = CompetencyMastery::updateOrCreate(
            ['student_profile_id' => $student->id, 'competency_id' => $competencyId],
            [
                'mastery' => (int) round(max(0, min(100, $mastery))),
                'evidence_count' => $attempts->count() + $notes->count(),
                'last_practiced_at' => $lastPracticed,
            ]
        );

        $this->checkGoals($student, $record);

        return $record;
    }

    /** Tandai target belajar tercapai bila penguasaan sudah memenuhi target. */
    public function checkGoals(StudentProfile $student, CompetencyMastery $mastery): void
    {
        LearningGoal::query()
            ->where('student_profile_id', $student->id)
            ->where('competency_id', $mastery->competency_id)
            ->where('status', 'active')
            ->where('target_mastery', '<=', $mastery->mastery)
            ->get()
            // Target tidak dinyatakan tercapai dari satu bukti saja.
            ->filter(fn () => $mastery->hasEnoughEvidence())
            ->each(function (LearningGoal $goal) use ($student) {
                $goal->update(['status' => 'achieved', 'achieved_at' => now()]);
                $this->gamification->award($student, GamificationService::POINTS['goal_achieved'], 'Target tercapai: '.$goal->title, $goal);
            });
    }

    /** @return array<int, int> competency_id => mastery */
    /** @return array<int, int> competency_id => jumlah bukti */
    public function evidenceMap(StudentProfile $student): array
    {
        return CompetencyMastery::where('student_profile_id', $student->id)->pluck('evidence_count', 'competency_id')->map(fn ($v) => (int) $v)->all();
    }

    public function masteryMap(StudentProfile $student): array
    {
        return CompetencyMastery::where('student_profile_id', $student->id)->pluck('mastery', 'competency_id')->map(fn ($v) => (int) $v)->all();
    }

    /**
     * Tingkat kesulitan yang sesuai: naik bertahap bila sudah menguasai, tetap bila masih berlatih.
     */
    public static function targetDifficulty(?int $mastery, ?int $evidence = null): int
    {
        $enough = $evidence === null || $evidence >= CompetencyMastery::MIN_EVIDENCE;

        return match (true) {
            $mastery === null => 1,
            // Naik ke tingkat lanjutan hanya bila penguasaan didukung cukup bukti.
            $mastery >= CompetencyMastery::MASTERED => $enough ? 3 : 2,
            $mastery >= CompetencyMastery::DEVELOPING => 2,
            default => 1,
        };
    }
}
