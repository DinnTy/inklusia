<?php

namespace App\Services\Learning;

use App\Models\Achievement;
use App\Models\CompetencyMastery;
use App\Models\LearningGoal;
use App\Models\PointTransaction;
use App\Models\QuizAttempt;
use App\Models\StudentMaterialProgress;
use App\Models\StudentProfile;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Collection;

/**
 * Poin, pencapaian, dan konsistensi belajar.
 * Poin menghargai USAHA (menyelesaikan, mencoba, konsisten) — bukan peringkat antarsiswa.
 */
class GamificationService
{
    public const POINTS = [
        'material_completed' => 10,
        'material_repeated' => 3,
        'quiz_finished' => 5,
        'flashcard_finished' => 5,
        'goal_achieved' => 30,
    ];

    /** Beri poin satu kali per (alasan, sumber). Mengembalikan transaksi baru atau null bila sudah pernah. */
    public function award(StudentProfile $student, int $points, string $reason, ?Model $source = null, bool $once = true): ?PointTransaction
    {
        if ($points === 0) {
            return null;
        }

        if ($once && $source) {
            $exists = PointTransaction::where('student_profile_id', $student->id)
                ->where('reason', $reason)
                ->where('source_type', $source->getMorphClass())
                ->where('source_id', $source->getKey())
                ->exists();
            if ($exists) {
                return null;
            }
        }

        return PointTransaction::create([
            'student_profile_id' => $student->id,
            'points' => $points,
            'reason' => mb_substr($reason, 0, 150),
            'source_type' => $source?->getMorphClass(),
            'source_id' => $source?->getKey(),
            'created_at' => now(),
        ]);
    }

    /**
     * Periksa & berikan pencapaian yang baru terpenuhi.
     *
     * @return Collection<int, Achievement> pencapaian yang baru diraih
     */
    public function checkAchievements(StudentProfile $student): Collection
    {
        $owned = $student->achievements()->pluck('achievements.id')->all();
        $new = collect();

        foreach (Achievement::whereNotIn('id', $owned ?: [0])->get() as $achievement) {
            if ($this->metricFor($student, $achievement->criteria_type) >= $achievement->criteria_value) {
                $student->achievements()->attach($achievement->id, ['awarded_at' => now()]);
                $this->award($student, $achievement->points, 'Pencapaian: '.$achievement->name, $achievement);
                $new->push($achievement);
            }
        }

        return $new;
    }

    public function metricFor(StudentProfile $student, string $type): int
    {
        return match ($type) {
            'materials_completed' => StudentMaterialProgress::where('student_profile_id', $student->id)->where('status', 'completed')->count(),
            'quizzes_completed' => QuizAttempt::where('student_profile_id', $student->id)->whereNotNull('finished_at')->distinct()->count('quiz_id'),
            'perfect_score' => QuizAttempt::where('student_profile_id', $student->id)->where('score_percent', 100)->count(),
            'competencies_mastered' => CompetencyMastery::where('student_profile_id', $student->id)->where('mastery', '>=', CompetencyMastery::MASTERED)
                ->where('evidence_count', '>=', CompetencyMastery::MIN_EVIDENCE)->count(),
            'goals_achieved' => LearningGoal::where('student_profile_id', $student->id)->where('status', 'achieved')->count(),
            'streak_days' => $this->currentStreak($student),
            'retry_after_hint' => QuizAttempt::where('student_profile_id', $student->id)->whereNotNull('finished_at')->where('hints_used', '>', 0)->count(),
            default => 0,
        };
    }

    /**
     * Tanggal-tanggal (Y-m-d) siswa aktif belajar.
     *
     * @return Collection<int, string>
     */
    public function activeDates(StudentProfile $student, int $days = 60): Collection
    {
        $since = now()->subDays($days)->startOfDay();

        return collect()
            ->merge($student->accessLogs()->where('accessed_at', '>=', $since)->pluck('accessed_at'))
            ->merge($student->quizAttempts()->whereNotNull('finished_at')->where('finished_at', '>=', $since)->pluck('finished_at'))
            ->merge($student->materialProgress()->whereNotNull('completed_at')->where('completed_at', '>=', $since)->pluck('completed_at'))
            ->filter()
            ->map(fn ($d) => \Illuminate\Support\Carbon::parse($d)->toDateString())
            ->unique()->sort()->values();
    }

    /** Hari berturut-turut belajar (dihitung dari hari ini atau kemarin). */
    public function currentStreak(StudentProfile $student): int
    {
        $dates = $this->activeDates($student)->flip();
        $day = now()->startOfDay();
        if (! isset($dates[$day->toDateString()])) {
            $day->subDay();
        }

        $streak = 0;
        while (isset($dates[$day->toDateString()])) {
            $streak++;
            $day->subDay();
        }

        return $streak;
    }
}
