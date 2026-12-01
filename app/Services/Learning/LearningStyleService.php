<?php

namespace App\Services\Learning;

use App\Models\LearningFormat;
use App\Models\StudentFormatPreference;
use App\Models\StudentProfile;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

/**
 * Preferensi gaya belajar (urutan format, bahasa sederhana, langkah bertahap, kecepatan).
 * Dipakai oleh orang tua (EduProfile) dan siswa (pengaturan "Gaya belajarku").
 */
class LearningStyleService
{
    public static function rules(): array
    {
        return [
            'format_rank' => ['nullable', 'array'],
            'format_rank.*' => ['nullable', 'integer', 'between:1,6'],
            'prefers_simplified_text' => ['boolean'],
            'prefers_step_by_step' => ['boolean'],
            'learning_pace' => ['nullable', Rule::in(array_keys(StudentProfile::PACES))],
        ];
    }

    /** @param array<int|string, mixed> $ranks format_id => peringkat (kosong = tidak dipilih) */
    public function sync(StudentProfile $student, array $data): void
    {
        DB::transaction(function () use ($student, $data) {
            $validIds = LearningFormat::pluck('id')->map(fn ($v) => (int) $v)->all();
            $ranked = collect((array) ($data['format_rank'] ?? []))
                ->filter(fn ($rank, $id) => filled($rank) && in_array((int) $id, $validIds, true))
                ->map(fn ($rank) => (int) $rank)
                ->sort()
                ->keys()
                ->map(fn ($id) => (int) $id)
                ->values();

            StudentFormatPreference::where('student_profile_id', $student->id)->delete();
            foreach ($ranked as $i => $formatId) {
                StudentFormatPreference::create([
                    'student_profile_id' => $student->id, 'learning_format_id' => $formatId, 'rank' => $i + 1,
                ]);
            }

            $student->update([
                // Kolom lama tetap diisi agar fitur lama yang memakainya tetap berjalan.
                'preferred_format_id' => $ranked->first(),
                'prefers_simplified_text' => (bool) ($data['prefers_simplified_text'] ?? false),
                'prefers_step_by_step' => (bool) ($data['prefers_step_by_step'] ?? false),
                'learning_pace' => $data['learning_pace'] ?? 'normal',
            ]);
        });
    }

    /** @return array<int, int> format_id => peringkat */
    public function currentRanks(StudentProfile $student): array
    {
        if (! $student->exists) {
            return [];
        }

        $ranks = $student->formatPreferences()->pluck('rank', 'learning_format_id')->map(fn ($v) => (int) $v)->all();
        if (! $ranks && $student->preferred_format_id) {
            $ranks = [$student->preferred_format_id => 1];
        }

        return $ranks;
    }
}
