<?php

namespace App\Services\Learning;

use App\Models\LearningGoal;
use App\Models\LearningMaterial;
use App\Models\LearningRecommendation;
use App\Models\Quiz;
use App\Models\QuizAttempt;
use App\Models\StudentMaterialProgress;
use App\Models\StudentProfile;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * Mesin rekomendasi Adaptive Smart Learning.
 *
 * Setiap kandidat (materi atau latihan) diberi skor dari aturan yang dapat dijelaskan.
 * Tidak ada unsur acak: kandidat dengan skor sama diurutkan menurut id.
 * Alasan disimpan agar siswa, orang tua, dan guru dapat melihat MENGAPA sesuatu direkomendasikan.
 *
 * Sumber data: urutan preferensi format, preferensi bahasa sederhana & langkah bertahap,
 * kebutuhan dukungan, jenjang, penguasaan kompetensi, target belajar aktif, status materi,
 * hasil latihan sebelumnya, dan penugasan guru.
 */
class RecommendationService
{
    public const LIMIT = 6;

    public function __construct(private MasteryService $mastery) {}

    /**
     * Hitung ulang & simpan rekomendasi aktif.
     *
     * @return Collection<int, LearningRecommendation>
     */
    public function refresh(StudentProfile $student, int $limit = self::LIMIT): Collection
    {
        // Yang dilewati siswa (7 hari terakhir) disaring SEBELUM dibatasi, agar daftar tetap penuh.
        $dismissed = LearningRecommendation::where('student_profile_id', $student->id)->where('status', 'dismissed')
            ->where('updated_at', '>=', now()->subDays(7))
            ->get()->map(fn ($r) => $r->recommendable_type.'#'.$r->recommendable_id)->all();

        $scored = $this->score($student)
            ->reject(fn ($c) => in_array($c['item']->getMorphClass().'#'.$c['item']->getKey(), $dismissed, true))
            ->take($limit)->values();

        return DB::transaction(function () use ($student, $scored) {
            LearningRecommendation::where('student_profile_id', $student->id)->where('status', 'active')->delete();

            return $scored
                ->map(fn ($c) => LearningRecommendation::create([
                    'student_profile_id' => $student->id,
                    'recommendable_type' => $c['item']->getMorphClass(),
                    'recommendable_id' => $c['item']->getKey(),
                    'score' => $c['score'],
                    'reasons' => $c['reasons'],
                    'generated_at' => now(),
                ])->setRelation('recommendable', $c['item']));
        });
    }

    /**
     * Rekomendasi aktif; dihitung ulang bila belum ada atau sudah lebih dari 1 jam.
     *
     * @return Collection<int, LearningRecommendation>
     */
    public function current(StudentProfile $student, int $limit = self::LIMIT): Collection
    {
        $active = LearningRecommendation::where('student_profile_id', $student->id)->where('status', 'active')
            ->with('recommendable')->orderByDesc('score')->orderBy('id')->get()
            ->filter(fn ($r) => $r->recommendable !== null);

        // Hitung ulang bila kosong, sudah > 1 jam, atau sebagian besar sudah dibuka/dilewati.
        if ($active->count() < min(3, $limit) || $active->min('generated_at') < now()->subHour()) {
            return $this->refresh($student, $limit);
        }

        return $active->take($limit)->values();
    }

    /**
     * @return Collection<int, array{item: LearningMaterial|Quiz, score: int, reasons: array<int, string>}>
     */
    public function score(StudentProfile $student): Collection
    {
        $student->loadMissing('learningNeeds:id,name', 'preferredFormat');
        $ctx = [
            'formats' => $student->rankedFormatCodes(),
            'needs' => $student->learningNeeds->pluck('name', 'id')->all(),
            'mastery' => $this->mastery->masteryMap($student),
            'evidence' => $this->mastery->evidenceMap($student),
            'goals' => LearningGoal::where('student_profile_id', $student->id)->where('status', 'active')
                ->whereNotNull('competency_id')->pluck('title', 'competency_id')->all(),
            'progress' => StudentMaterialProgress::where('student_profile_id', $student->id)->get()->keyBy('learning_material_id'),
            'enrolled' => $student->materials()->pluck('learning_materials.id')->all(),
            'assignedQuizzes' => $student->quizzes()->pluck('quizzes.id')->all(),
            'bestScores' => QuizAttempt::where('student_profile_id', $student->id)->whereNotNull('finished_at')
                ->selectRaw('quiz_id, max(score_percent) as best')->groupBy('quiz_id')->pluck('best', 'quiz_id')->map(fn ($v) => (int) $v)->all(),
        ];

        $materials = LearningMaterial::query()->visibleToStudents([$student->id])
            ->with(['formats.format', 'learningNeeds:id', 'competencies:id,name'])
            ->withCount(['quizzes as published_quizzes_count' => fn ($q) => $q->where('is_published', true)])
            ->get()->toBase()
            ->map(fn (LearningMaterial $m) => $this->scoreMaterial($m, $student, $ctx));

        $quizzes = Quiz::query()->visibleToStudents([$student->id])
            ->whereHas('questions')
            ->with(['competency:id,name', 'material:id,title'])
            ->get()->toBase()
            ->map(fn (Quiz $q) => $this->scoreQuiz($q, $student, $ctx));

        return $materials->merge($quizzes)
            ->filter(fn ($c) => $c['score'] > 0)
            ->sort(function ($a, $b) {
                return [$b['score'], $a['item'] instanceof Quiz ? 1 : 0, $a['item']->getKey()]
                    <=> [$a['score'], $b['item'] instanceof Quiz ? 1 : 0, $b['item']->getKey()];
            })
            ->values();
    }

    private function scoreMaterial(LearningMaterial $m, StudentProfile $student, array $ctx): array
    {
        $score = 10;
        $reasons = [];
        $add = function (int $points, ?string $reason = null) use (&$score, &$reasons) {
            $score += $points;
            if ($reason) {
                $reasons[] = ['points' => $points, 'text' => $reason];
            }
        };

        if (in_array($m->id, $ctx['enrolled'], true)) {
            $add(30, 'Disiapkan gurumu khusus untukmu');
        }

        // Kecocokan format (peringkat 1 bernilai paling tinggi).
        $codes = $m->formats->map(fn ($f) => $f->format?->code)->filter()->all();
        if (($m->published_quizzes_count ?? 0) > 0) {
            $codes[] = 'interactive';
        }
        foreach (array_slice($ctx['formats'], 0, 3) as $rank => $code) {
            if (in_array($code, $codes, true)) {
                $add([25, 15, 8][$rank], 'Ada versi '.self::formatName($code).($rank === 0 ? ' — format favoritmu' : ' yang kamu sukai'));
                break;
            }
        }

        if ($student->prefers_simplified_text && $m->hasSimplified()) {
            $add(15, 'Tersedia penjelasan dengan bahasa sederhana');
        }
        if ($student->prefers_step_by_step && count($m->stepList()) > 0) {
            $add(12, 'Dijelaskan langkah demi langkah');
        }

        $needMatch = $m->learningNeeds->pluck('id')->intersect(array_keys($ctx['needs']));
        if ($needMatch->isNotEmpty()) {
            $add(min(20, 10 * $needMatch->count()), 'Sesuai kebutuhan belajarmu: '.$ctx['needs'][$needMatch->first()]);
        }

        if ($m->education_level !== 'umum' && $m->education_level !== $student->education_level) {
            $add(-15);
        }

        // Kompetensi: utamakan yang masih dilatih & yang menjadi target.
        $lowest = null;
        foreach ($m->competencies as $c) {
            $mv = $ctx['mastery'][$c->id] ?? null;
            if ($lowest === null || ($mv ?? -1) < ($lowest[1] ?? -1)) {
                $lowest = [$c, $mv];
            }
            if (isset($ctx['goals'][$c->id])) {
                $add(15, 'Mendukung targetmu: '.$ctx['goals'][$c->id]);
            }
        }
        if ($lowest) {
            [$c, $mv] = $lowest;
            $ev = $ctx['evidence'][$c->id] ?? 0;
            if ($mv !== null && $mv < 60) {
                $add($ev >= \App\Models\CompetencyMastery::MIN_EVIDENCE ? 20 : 12, $ev >= \App\Models\CompetencyMastery::MIN_EVIDENCE
                    ? "Kamu masih berlatih {$c->name} ({$mv}%)"
                    : "Latih lagi {$c->name} supaya makin yakin");
            } elseif ($mv === null) {
                $add(6, "Mengenalkan kompetensi baru: {$c->name}");
            }
            $target = MasteryService::targetDifficulty($mv, $ev);
            if ($m->difficulty_level === $target) {
                $add(12, 'Tingkat kesulitannya pas untukmu ('.$m->difficultyLabel().')');
            } elseif ($m->difficulty_level > $target + 1) {
                $add(-20);
            } elseif ($m->difficulty_level < $target && ($mv ?? 0) >= 80) {
                $add(-10);
            }
        } elseif ($m->difficulty_level === 1) {
            $add(4);
        }

        // Status belajar: lanjutkan, ulangi, atau lewati yang sudah tuntas.
        $progress = $ctx['progress'][$m->id] ?? null;
        if ($progress && $progress->status === 'in_progress') {
            $add(18, 'Lanjutkan materi yang sudah kamu mulai');
        } elseif ($progress && $progress->isCompleted()) {
            $weak = $lowest && ($lowest[1] ?? 100) < 60;
            if ($weak) {
                $add(-5, 'Ulangi sekali lagi agar makin paham');
            } else {
                $add(-60);
            }
        } elseif (! $progress && empty($reasons)) {
            $add(0, 'Materi baru untuk jenjangmu');
        }

        return ['item' => $m, 'score' => $score, 'reasons' => $this->topReasons($reasons)];
    }

    private function scoreQuiz(Quiz $q, StudentProfile $student, array $ctx): array
    {
        $score = 8;
        $reasons = [];
        $add = function (int $points, ?string $reason = null) use (&$score, &$reasons) {
            $score += $points;
            if ($reason) {
                $reasons[] = ['points' => $points, 'text' => $reason];
            }
        };

        if (in_array($q->id, $ctx['assignedQuizzes'], true)) {
            $add(30, 'Latihan dari gurumu');
        }
        if (($ctx['formats'][0] ?? null) === 'interactive') {
            $add(20, 'Kamu suka belajar secara interaktif');
        } elseif (in_array('interactive', $ctx['formats'], true)) {
            $add(10, 'Latihan interaktif yang kamu sukai');
        }

        $best = $ctx['bestScores'][$q->id] ?? null;
        $materialDone = $q->learning_material_id && ($ctx['progress'][$q->learning_material_id] ?? null)?->isCompleted();
        if ($best === null && $materialDone) {
            $add(22, 'Uji pemahamanmu setelah mempelajari "'.$q->material?->title.'"');
        } elseif ($best !== null && $best < $q->passing_score) {
            $add(15, 'Coba lagi — setiap percobaan membuatmu makin paham');
        } elseif ($best !== null) {
            $add($q->isFlashcard() ? -20 : -45);
        }

        if ($q->education_level !== 'umum' && $q->education_level !== $student->education_level) {
            $add(-15);
        }

        if ($q->competency_id) {
            $mv = $ctx['mastery'][$q->competency_id] ?? null;
            if (isset($ctx['goals'][$q->competency_id])) {
                $add(15, 'Mendukung targetmu: '.$ctx['goals'][$q->competency_id]);
            }
            $ev = $ctx['evidence'][$q->competency_id] ?? 0;
            if ($mv !== null && $mv < 60) {
                $add(18, 'Latihan penguatan untuk '.$q->competency?->name);
            }
            $target = MasteryService::targetDifficulty($mv, $ev);
            if ($q->difficulty_level === $target) {
                $add(10, 'Tingkat kesulitan pas ('.$q->difficultyLabel().')');
            } elseif ($q->difficulty_level > $target + 1) {
                $add(-20);
            }
        }

        if ($q->isFlashcard() && $student->learning_pace === 'relaxed') {
            $add(8, 'Flashcard cocok untuk mengulang pelan-pelan');
        }

        return ['item' => $q, 'score' => $score, 'reasons' => $this->topReasons($reasons)];
    }

    /** Ambil maksimal 3 alasan positif paling kuat (dengan teks yang mudah dipahami). */
    private function topReasons(array $reasons): array
    {
        $texts = collect($reasons)->sortByDesc('points')->pluck('text')->unique()->take(3)->values()->all();

        return $texts ?: ['Pilihan yang sesuai untuk jenjang dan perkembanganmu'];
    }

    public static function formatName(string $code): string
    {
        return [
            'text' => 'teks', 'pdf' => 'PDF', 'image' => 'gambar', 'audio' => 'audio',
            'video' => 'video', 'interactive' => 'interaktif',
        ][$code] ?? $code;
    }
}
