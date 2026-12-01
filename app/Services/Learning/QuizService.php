<?php

namespace App\Services\Learning;

use App\Models\LearningRecommendation;
use App\Models\Quiz;
use App\Models\QuizAnswer;
use App\Models\QuizAttempt;
use App\Models\QuizOption;
use App\Models\QuizQuestion;
use App\Models\StudentProfile;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * Alur latihan interaktif: mulai, sajikan soal, nilai jawaban, beri umpan balik, selesai.
 *
 * Prinsip:
 *  - Kunci jawaban tidak pernah dikirim ke browser sebelum siswa menjawab.
 *  - Jawaban belum tepat pada percobaan pertama → siswa mendapat petunjuk dan boleh mencoba sekali lagi.
 *  - Umpan balik membangun, tanpa kata yang mempermalukan.
 */
class QuizService
{
    public const MAX_TRIES = 2;

    private const PRAISE = ['Hebat, jawabanmu tepat!', 'Tepat sekali! Kerja bagus.', 'Benar! Kamu makin paham.', 'Mantap, lanjutkan!'];

    private const ENCOURAGE = [
        'Belum tepat — tidak apa-apa, salah adalah bagian dari belajar.',
        'Hampir! Coba baca lagi pertanyaannya pelan-pelan.',
        'Belum pas. Yuk lihat petunjuknya lalu coba lagi.',
    ];

    public function __construct(
        private MasteryService $mastery,
        private GamificationService $gamification,
    ) {}

    /** Lanjutkan percobaan yang belum selesai, atau buat yang baru. */
    public function start(Quiz $quiz, StudentProfile $student): QuizAttempt
    {
        $attempt = QuizAttempt::where('quiz_id', $quiz->id)->where('student_profile_id', $student->id)
            ->whereNull('finished_at')->latest('id')->first();

        if (! $attempt) {
            $attempt = QuizAttempt::create([
                'quiz_id' => $quiz->id,
                'student_profile_id' => $student->id,
                'started_at' => now(),
                'total_count' => $quiz->questions()->count(),
            ]);
        }

        LearningRecommendation::where('student_profile_id', $student->id)
            ->where('recommendable_type', $quiz->getMorphClass())->where('recommendable_id', $quiz->id)
            ->where('status', 'active')->update(['status' => 'opened', 'opened_at' => now()]);

        return $attempt;
    }

    /** Soal berikutnya yang belum selesai dijawab (null bila semua sudah). */
    public function nextQuestion(QuizAttempt $attempt): ?QuizQuestion
    {
        $done = $attempt->answers()->get()->filter(fn (QuizAnswer $a) => $this->isSettled($a))->pluck('quiz_question_id')->all();

        return $attempt->quiz->questions()->whereNotIn('id', $done ?: [0])->with('options')->first();
    }

    public function isSettled(QuizAnswer $answer): bool
    {
        return $answer->is_correct || (int) ($answer->response['tries'] ?? 0) >= self::MAX_TRIES
            || $answer->question?->type === 'flashcard';
    }

    /**
     * Data soal yang aman ditampilkan ke siswa (tanpa kunci jawaban). Urutan pilihan diacak
     * secara deterministik per percobaan agar tidak berubah saat halaman dimuat ulang.
     */
    public function present(QuizQuestion $question, QuizAttempt $attempt): array
    {
        $shuffle = function (Collection $items, string $salt) use ($attempt) {
            return $items->sortBy(fn ($o) => crc32($attempt->id.'-'.$salt.'-'.$o->id))->values();
        };

        $options = $question->options;

        return match ($question->type) {
            'matching' => [
                'left' => $options->map(fn (QuizOption $o) => ['id' => $o->id, 'label' => $o->label])->all(),
                'right' => $shuffle($options, 'r')->map(fn (QuizOption $o) => ['id' => $o->id, 'label' => $o->match_text])->all(),
            ],
            'ordering' => ['items' => $shuffle($options, 'o')->map(fn (QuizOption $o) => ['id' => $o->id, 'label' => $o->label])->all()],
            'flashcard' => ['back' => $question->explanation],
            default => ['choices' => ($question->type === 'true_false' ? $options : $shuffle($options, 'c'))
                ->map(fn (QuizOption $o) => ['id' => $o->id, 'label' => $o->label])->all()],
        };
    }

    /** Normalisasi input form menjadi respons yang dapat dinilai. */
    public function normalize(QuizQuestion $question, array $input): array
    {
        return match ($question->type) {
            'matching' => ['pairs' => collect((array) ($input['pairs'] ?? []))->mapWithKeys(fn ($v, $k) => [(int) $k => (int) $v])->all()],
            'ordering' => ['order' => array_values(array_map('intval', (array) ($input['order'] ?? [])))],
            'flashcard' => ['known' => filter_var($input['known'] ?? false, FILTER_VALIDATE_BOOLEAN)],
            default => ['option' => (int) ($input['option'] ?? 0)],
        };
    }

    public function isCorrect(QuizQuestion $question, array $response): bool
    {
        $options = $question->options;

        return match ($question->type) {
            'matching' => $options->isNotEmpty() && $options->every(fn (QuizOption $o) => ($response['pairs'][$o->id] ?? null) === $o->id),
            'ordering' => $response['order'] === $options->sortBy('position')->pluck('id')->map(fn ($v) => (int) $v)->values()->all(),
            'flashcard' => (bool) ($response['known'] ?? false),
            default => (bool) $options->firstWhere('id', $response['option'] ?? 0)?->is_correct,
        };
    }

    /**
     * Simpan jawaban & kembalikan umpan balik.
     *
     * @return array{correct: bool, settled: bool, message: string, explanation: ?string, hint: ?string, tries: int}
     */
    public function answer(QuizAttempt $attempt, QuizQuestion $question, array $input, bool $usedHint = false): array
    {
        abort_if($attempt->isFinished(), 409, 'Latihan ini sudah selesai.');
        abort_unless($question->quiz_id === $attempt->quiz_id, 404);

        $question->loadMissing('options');
        $response = $this->normalize($question, $input);
        $correct = $this->isCorrect($question, $response);

        $answer = QuizAnswer::firstOrNew(['quiz_attempt_id' => $attempt->id, 'quiz_question_id' => $question->id]);
        abort_if($answer->exists && $this->isSettled($answer->setRelation('question', $question)), 409, 'Soal ini sudah dijawab.');

        $tries = (int) ($answer->response['tries'] ?? 0) + 1;
        $hadHint = (bool) $answer->used_hint;
        $answer->fill([
            'response' => $response + ['tries' => $tries],
            'is_correct' => $correct,
            'used_hint' => $answer->used_hint || $usedHint,
        ])->save();

        if ($usedHint && ! $hadHint) {
            $attempt->increment('hints_used');
        }

        $settled = $correct || $tries >= self::MAX_TRIES || $question->type === 'flashcard';
        $pick = fn (array $list) => $list[($attempt->id + $question->id + $tries) % count($list)];

        if ($question->type === 'flashcard') {
            $message = $correct ? 'Bagus! Kartu ini sudah kamu ingat.' : 'Tidak apa-apa, kartu ini bisa kamu ulang lagi nanti.';
        } elseif ($correct) {
            $message = $pick(self::PRAISE);
        } elseif ($settled) {
            $message = 'Belum tepat kali ini. Baca penjelasan di bawah, lalu lanjut ke soal berikutnya — kamu tetap belajar!';
        } else {
            $message = $pick(self::ENCOURAGE);
        }

        return [
            'correct' => $correct,
            'settled' => $settled,
            'message' => $message,
            // Penjelasan hanya diberikan setelah soal selesai (benar atau sudah mencoba maksimal).
            'explanation' => $settled && $question->type !== 'flashcard' ? $question->explanation : null,
            'hint' => ! $settled && $attempt->quiz->show_hints ? $question->hint : null,
            'tries' => $tries,
        ];
    }

    /** Petunjuk tanpa membuka jawaban. */
    public function hint(QuizAttempt $attempt, QuizQuestion $question): ?string
    {
        abort_unless($question->quiz_id === $attempt->quiz_id && $attempt->quiz->show_hints, 404);
        abort_if($attempt->isFinished(), 409, 'Latihan ini sudah selesai.');

        $answer = QuizAnswer::firstOrNew(['quiz_attempt_id' => $attempt->id, 'quiz_question_id' => $question->id]);
        if (! $answer->used_hint) {
            $answer->fill(['used_hint' => true, 'response' => $answer->response ?? ['tries' => 0]])->save();
            $attempt->increment('hints_used');
        }

        return $question->hint;
    }

    /**
     * @return array{attempt: QuizAttempt, points: int, achievements: Collection, mastery: ?int}
     */
    /** Latihan baru boleh diselesaikan setelah semua soal dijawab. */
    public function canFinish(QuizAttempt $attempt): bool
    {
        return $attempt->isFinished() || $this->nextQuestion($attempt) === null;
    }

    public function finish(QuizAttempt $attempt): array
    {
        abort_unless($this->canFinish($attempt), 422, 'Masih ada soal yang belum dijawab.');

        return DB::transaction(function () use ($attempt) {
            $attempt->loadMissing('quiz', 'student', 'answers');
            if (! $attempt->isFinished()) {
                $total = $attempt->quiz->questions()->count();
                $correct = $attempt->answers()->where('is_correct', true)->count();
                $attempt->update([
                    'finished_at' => now(),
                    'total_count' => $total,
                    'correct_count' => $correct,
                    'score_percent' => $total ? (int) round($correct / $total * 100) : 0,
                    'duration_seconds' => (int) min(7200, $attempt->started_at->diffInSeconds(now())),
                ]);
            }

            $student = $attempt->student;
            $quiz = $attempt->quiz;
            $points = 0;

            $base = $quiz->isFlashcard() ? GamificationService::POINTS['flashcard_finished'] : GamificationService::POINTS['quiz_finished'];
            // Poin usaha + bonus kecil untuk hasil; tetap ada poin walau hasil belum tinggi.
            // Maksimal sekali per latihan per hari agar poin tidak bisa "dipanen" dengan mengulang terus.
            $earned = $base + ($quiz->isFlashcard() ? 0 : intdiv((int) $attempt->score_percent, 20));
            if ($tx = $this->gamification->award($student, $earned, 'Menyelesaikan latihan ('.now()->toDateString().'): '.$quiz->title, $quiz)) {
                $points += $tx->points;
            }

            $mastery = null;
            if ($quiz->competency_id && ! $quiz->isFlashcard()) {
                $mastery = $this->mastery->recalculate($student, $quiz->competency_id)?->mastery;
            }

            return [
                'attempt' => $attempt->fresh(),
                'points' => $points,
                'achievements' => $this->gamification->checkAchievements($student),
                'mastery' => $mastery,
            ];
        });
    }
}
