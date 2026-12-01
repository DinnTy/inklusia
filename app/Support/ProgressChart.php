<?php

namespace App\Support;

use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;

/**
 * Menyusun data grafik perkembangan individual siswa dari waktu ke waktu.
 * Hanya membandingkan siswa dengan dirinya sendiri — tidak ada peringkat.
 */
final class ProgressChart
{
    /**
     * @param  Collection<int, \App\Models\LearningProgress>  $notes
     * @param  Collection<int, \App\Models\LearningSubmission>  $submissions
     */
    public static function build(Collection $notes, Collection $submissions): array
    {
        $points = [];

        foreach ($notes as $note) {
            $key = $note->observed_on->toDateString();
            $points[$key]['level'][] = $note->achievement_level;
        }

        foreach ($submissions->whereNotNull('score') as $sub) {
            $key = ($sub->reviewed_at ?? $sub->submitted_at)->toDateString();
            $points[$key]['score'][] = $sub->scorePercent();
        }

        ksort($points);

        $avg = fn (?array $v) => $v ? round(array_sum($v) / count($v), 2) : null;

        return [
            'labels' => array_map(fn ($d) => Carbon::parse($d)->translatedFormat('d M Y'), array_keys($points)),
            'levels' => array_values(array_map(fn ($p) => $avg($p['level'] ?? null), $points)),
            'scores' => array_values(array_map(fn ($p) => $avg($p['score'] ?? null), $points)),
            'hasData' => count($points) > 0,
        ];
    }
}
