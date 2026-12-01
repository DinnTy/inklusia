<?php

namespace App\Services\Learning;

use App\Models\Competency;
use App\Models\CompetencyMastery;
use App\Models\LearningMaterial;
use App\Models\MaterialAccessLog;
use App\Models\Quiz;
use App\Models\QuizAttempt;
use App\Models\StudentProfile;
use App\Models\User;

/**
 * Learning Gap Analysis & Smart Teacher Insight.
 * Semua kesimpulan berasal dari data aktivitas; kompetensi dengan bukti < MIN_EVIDENCE ditampilkan
 * sebagai "bukti belum cukup" — bukan sebagai kelemahan siswa.
 */
class TeacherInsightService
{
    public function for(User $teacher): array
    {
        $students = StudentProfile::whereIn('id', $teacher->relatedStudentIds() ?: [0])->orderBy('full_name')->get(['id', 'full_name', 'nickname', 'education_level']);
        $ids = $students->pluck('id')->all();
        $masteries = CompetencyMastery::whereIn('student_profile_id', $ids ?: [0])->get();

        $competencyIds = $masteries->pluck('competency_id')
            ->merge(Quiz::where('author_id', $teacher->id)->whereNotNull('competency_id')->pluck('competency_id'))
            ->merge(LearningMaterial::where('author_id', $teacher->id)->with('competencies:id')->get()->flatMap(fn ($m) => $m->competencies->pluck('id')))
            ->unique();

        $rows = Competency::whereIn('id', $competencyIds)->orderBy('subject')->orderBy('name')
            ->withCount(['materials', 'quizzes'])->get()
            ->map(function (Competency $c) use ($students, $masteries) {
                $buckets = ['mastered' => [], 'developing' => [], 'practicing' => [], 'early' => [], 'none' => []];
                foreach ($students as $s) {
                    $m = $masteries->first(fn ($x) => $x->student_profile_id === $s->id && $x->competency_id === $c->id);
                    $buckets[$m ? $m->stage()[0] : 'none'][] = $s;
                }

                return ['competency' => $c, 'buckets' => $buckets, 'actions' => $this->actionsFor($c, $buckets, $students->count())];
            });

        $activeIds = MaterialAccessLog::whereIn('student_profile_id', $ids ?: [0])->where('accessed_at', '>=', now()->subDays(7))->pluck('student_profile_id')
            ->merge(QuizAttempt::whereIn('student_profile_id', $ids ?: [0])->where('started_at', '>=', now()->subDays(7))->pluck('student_profile_id'))
            ->unique()->all();

        return [
            'students' => $students,
            'rows' => $rows,
            'inactive' => $students->reject(fn ($s) => in_array($s->id, $activeIds, true))->values(),
            'hintHeavy' => QuizAttempt::whereIn('student_profile_id', $ids ?: [0])->whereNotNull('finished_at')
                ->where('finished_at', '>=', now()->subDays(30))->where('hints_used', '>=', 2)
                ->with('student:id,full_name,nickname', 'quiz:id,title')->latest('finished_at')->take(8)->get(),
        ];
    }

    /** Rekomendasi tindak lanjut berbasis data, bukan tebakan. */
    private function actionsFor(Competency $c, array $buckets, int $total): array
    {
        $actions = [];
        $needs = count($buckets['practicing']);
        $early = count($buckets['early']) + count($buckets['none']);

        if ($needs > 0) {
            $simplified = $c->materials()->whereNotNull('simplified_content')->exists();
            $actions[] = "{$needs} siswa masih berlatih: berikan latihan penguatan"
                .($simplified ? ' dan arahkan ke versi bahasa sederhana materinya.' : '; pertimbangkan menambah versi bahasa sederhana pada materinya.');
        }
        if ($c->quizzes_count === 0) {
            $actions[] = 'Belum ada latihan yang mengukur kompetensi ini — buat latihan agar perkembangan dapat terukur.';
        } elseif ($early > 0 && $total > 0) {
            $actions[] = "{$early} siswa belum punya cukup bukti — tugaskan latihan atau catat pengamatan sebelum menyimpulkan.";
        }
        if ($total > 0 && count($buckets['mastered']) === $total) {
            $actions[] = 'Semua siswa sudah menguasai — siapkan materi tingkat berikutnya.';
        }

        return $actions;
    }
}
