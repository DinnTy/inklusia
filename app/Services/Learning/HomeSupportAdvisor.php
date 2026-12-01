<?php

namespace App\Services\Learning;

use App\Models\CompetencyMastery;
use App\Models\StudentProfile;
use Illuminate\Support\Collection;

/**
 * Rekomendasi dukungan belajar di rumah untuk orang tua.
 * Prioritas: saran yang ditulis guru; lalu saran umum yang diturunkan dari data perkembangan nyata.
 */
class HomeSupportAdvisor
{
    /**
     * @param  Collection<int, \App\Models\LearningProgress>  $visibleNotes  catatan yang boleh dilihat orang tua
     * @return array<int, array{source: string, text: string, by: ?string}>
     */
    public function for(StudentProfile $child, Collection $visibleNotes, array $summary): array
    {
        $items = $visibleNotes->filter(fn ($n) => filled($n->home_support))->take(3)
            ->map(fn ($n) => ['source' => 'teacher', 'text' => $n->home_support, 'by' => $n->teacher?->name])
            ->values()->all();

        $formats = $child->rankedFormatCodes();
        $favorite = $formats ? RecommendationService::formatName($formats[0]) : null;

        foreach ($summary['masteries']->filter(fn ($m) => $m->hasEnoughEvidence() && $m->mastery < CompetencyMastery::DEVELOPING)->take(2) as $m) {
            $items[] = [
                'source' => 'system',
                'text' => "Anak sedang berlatih \"{$m->competency->name}\". Ajak mengulang materi terkait selama 10–15 menit"
                    .($favorite ? " dalam format {$favorite} yang ia sukai" : '').', lalu minta ia menjelaskan kembali dengan kata-katanya sendiri.',
                'by' => null,
            ];
        }

        if (($summary['stats']['active_days_28'] ?? 0) < 4) {
            $items[] = [
                'source' => 'system',
                'text' => 'Waktu belajar singkat namun rutin (mis. 15 menit setiap hari pada jam yang sama) membantu anak membangun kebiasaan belajar.',
                'by' => null,
            ];
        }

        if ($child->prefers_step_by_step) {
            $items[] = ['source' => 'system', 'text' => 'Bantu anak memecah tugas menjadi langkah kecil dan rayakan setiap langkah yang selesai.', 'by' => null];
        }

        if (! $items) {
            $items[] = ['source' => 'system', 'text' => 'Tanyakan apa yang paling menyenangkan dari pelajaran minggu ini, dan beri pujian atas usahanya — bukan hanya hasilnya.', 'by' => null];
        }

        return array_slice($items, 0, 5);
    }
}
