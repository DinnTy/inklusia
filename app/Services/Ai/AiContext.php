<?php

namespace App\Services\Ai;

use App\Models\LearningMaterial;
use App\Models\QuizQuestion;
use App\Models\StudentProfile;

/**
 * Konteks yang boleh diketahui asisten. Kunci jawaban latihan TIDAK pernah dimasukkan ke sini,
 * sehingga driver mana pun (lokal atau eksternal) tidak bisa membocorkannya.
 */
final class AiContext
{
    /** @param array<int, array{title: string, reasons: array}> $recommendations */
    public function __construct(
        public readonly ?StudentProfile $student = null,
        public readonly ?LearningMaterial $material = null,
        public readonly ?QuizQuestion $question = null,
        public readonly array $recommendations = [],
    ) {}

    /** Teks materi yang menjadi sumber jawaban (versi sederhana, isi utama, langkah, transkrip). */
    public function materialText(int $limit = 12000): string
    {
        if (! $this->material) {
            return '';
        }
        $m = $this->material;
        $parts = array_filter([
            $m->description,
            $m->simplified_content,
            $m->content,
            collect($m->stepList())->map(fn ($s) => trim($s['title'].'. '.$s['body']))->implode("\n"),
            $m->formats->pluck('transcript')->filter()->implode("\n"),
        ]);

        return mb_substr(trim(implode("\n\n", $parts)), 0, $limit);
    }

    /** Data soal yang aman: hanya pertanyaan & petunjuk. */
    public function questionText(): ?string
    {
        return $this->question?->prompt;
    }
}
