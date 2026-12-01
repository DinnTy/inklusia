<?php

namespace Database\Seeders;

use App\Models\Achievement;
use Illuminate\Database\Seeder;

/**
 * Definisi pencapaian (aturan sistem, bukan data siswa).
 * Pencapaian menghargai usaha & konsistensi, tidak membandingkan siswa satu sama lain.
 */
class AchievementSeeder extends Seeder
{
    public function run(): void
    {
        $items = [
            ['first_material', 'Langkah Pertama', 'Menyelesaikan materi pertamamu.', 'bi-flag', 'materials_completed', 1, 5],
            ['five_materials', 'Penjelajah Materi', 'Menyelesaikan 5 materi.', 'bi-compass', 'materials_completed', 5, 15],
            ['first_quiz', 'Berani Mencoba', 'Menyelesaikan latihan pertamamu.', 'bi-rocket-takeoff', 'quizzes_completed', 1, 5],
            ['five_quizzes', 'Rajin Berlatih', 'Menyelesaikan 5 latihan berbeda.', 'bi-lightning-charge', 'quizzes_completed', 5, 15],
            ['perfect_score', 'Bintang Fokus', 'Menjawab semua soal dalam satu latihan dengan tepat.', 'bi-star-fill', 'perfect_score', 1, 10],
            ['hint_hero', 'Pantang Menyerah', 'Memakai petunjuk lalu tetap menyelesaikan latihan.', 'bi-life-preserver', 'retry_after_hint', 1, 5],
            ['streak_3', 'Konsisten 3 Hari', 'Belajar 3 hari berturut-turut.', 'bi-calendar-check', 'streak_days', 3, 10],
            ['streak_7', 'Konsisten Seminggu', 'Belajar 7 hari berturut-turut.', 'bi-calendar-heart', 'streak_days', 7, 25],
            ['first_mastery', 'Kompetensi Dikuasai', 'Menguasai satu kompetensi (≥ 80%).', 'bi-award', 'competencies_mastered', 1, 20],
            ['first_goal', 'Target Tercapai', 'Mencapai satu target belajar.', 'bi-bullseye', 'goals_achieved', 1, 15],
        ];

        foreach ($items as [$code, $name, $desc, $icon, $type, $value, $points]) {
            Achievement::updateOrCreate(['code' => $code], [
                'name' => $name, 'description' => $desc, 'icon' => $icon,
                'criteria_type' => $type, 'criteria_value' => $value, 'points' => $points,
            ]);
        }
    }
}
