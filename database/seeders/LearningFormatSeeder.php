<?php

namespace Database\Seeders;

use App\Models\LearningFormat;
use Illuminate\Database\Seeder;

class LearningFormatSeeder extends Seeder
{
    public function run(): void
    {
        $formats = [
            ['code' => 'text', 'name' => 'Teks', 'icon' => 'bi-file-text'],
            ['code' => 'pdf', 'name' => 'Dokumen PDF', 'icon' => 'bi-file-earmark-pdf'],
            ['code' => 'image', 'name' => 'Gambar', 'icon' => 'bi-image'],
            ['code' => 'audio', 'name' => 'Audio', 'icon' => 'bi-volume-up'],
            ['code' => 'video', 'name' => 'Video', 'icon' => 'bi-play-btn'],
            // Preferensi belajar lewat kuis, flashcard, dan latihan (bukan format unggahan).
            ['code' => 'interactive', 'name' => 'Interaktif', 'icon' => 'bi-controller'],
        ];

        foreach ($formats as $f) {
            LearningFormat::updateOrCreate(['code' => $f['code']], $f);
        }
    }
}
