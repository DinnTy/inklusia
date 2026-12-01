<?php

namespace App\Services\Learning;

use App\Models\LearningMaterial;
use App\Models\LearningRecommendation;
use App\Models\MaterialAccessLog;
use App\Models\StudentMaterialProgress;
use App\Models\StudentProfile;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * Mencatat perjalanan siswa pada sebuah materi: dibuka, durasi, selesai, diulang.
 */
class MaterialProgressService
{
    /** Batas detik per heartbeat agar durasi tidak membengkak bila tab dibiarkan terbuka. */
    public const MAX_HEARTBEAT_SECONDS = 60;

    public function __construct(private GamificationService $gamification) {}

    public function open(StudentProfile $student, LearningMaterial $material, ?int $formatId): StudentMaterialProgress
    {
        $progress = StudentMaterialProgress::firstOrCreate(
            ['student_profile_id' => $student->id, 'learning_material_id' => $material->id],
            ['status' => 'in_progress', 'started_at' => now()]
        );
        $progress->update(['last_format_id' => $formatId, 'last_seen_at' => now()]);

        LearningRecommendation::where('student_profile_id', $student->id)
            ->where('recommendable_type', $material->getMorphClass())->where('recommendable_id', $material->id)
            ->where('status', 'active')->update(['status' => 'opened', 'opened_at' => now()]);

        return $progress;
    }

    /** Tambah durasi belajar dari heartbeat halaman (hanya saat tab terlihat). */
    public function heartbeat(StudentProfile $student, LearningMaterial $material, int $seconds): int
    {
        $seconds = max(0, min(self::MAX_HEARTBEAT_SECONDS, $seconds));
        $progress = StudentMaterialProgress::where('student_profile_id', $student->id)
            ->where('learning_material_id', $material->id)->first();

        if (! $progress || $seconds === 0) {
            return (int) ($progress?->seconds_spent ?? 0);
        }

        // Tolak heartbeat yang datang terlalu rapat (mis. beberapa tab sekaligus).
        if ($progress->last_seen_at && $progress->last_seen_at->diffInSeconds(now()) < 10) {
            return $progress->seconds_spent;
        }

        DB::transaction(function () use ($progress, $student, $material, $seconds) {
            $progress->increment('seconds_spent', $seconds, ['last_seen_at' => now()]);
            MaterialAccessLog::where('student_profile_id', $student->id)
                ->where('learning_material_id', $material->id)
                ->latest('accessed_at')->latest('id')->first()
                ?->increment('duration_seconds', $seconds);
        });

        return $progress->fresh()->seconds_spent;
    }

    /**
     * @return array{progress: StudentMaterialProgress, points: int, achievements: Collection}
     */
    public function complete(StudentProfile $student, LearningMaterial $material): array
    {
        return DB::transaction(function () use ($student, $material) {
            $progress = StudentMaterialProgress::firstOrCreate(
                ['student_profile_id' => $student->id, 'learning_material_id' => $material->id],
                ['started_at' => now()]
            );
            // (int): model yang baru dibuat belum memuat nilai default kolom dari database.
            $first = (int) $progress->times_completed === 0;
            $progress->update([
                'status' => 'completed',
                'completed_at' => now(),
                'last_seen_at' => now(),
                'times_completed' => (int) $progress->times_completed + 1,
            ]);

            $tx = $first
                ? $this->gamification->award($student, GamificationService::POINTS['material_completed'], 'Menyelesaikan materi: '.$material->title, $material)
                // Poin mengulang maksimal sekali per materi per hari (mencegah "panen" poin dengan klik berulang).
                : $this->gamification->award($student, GamificationService::POINTS['material_repeated'], 'Mengulang materi ('.now()->toDateString().'): '.$material->title, $material);

            return [
                'progress' => $progress,
                'points' => (int) ($tx?->points ?? 0),
                'achievements' => $this->gamification->checkAchievements($student),
            ];
        });
    }
}
