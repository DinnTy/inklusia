<?php

namespace Database\Seeders;

use App\Models\LearningCategory;
use App\Models\LearningNeed;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

/**
 * Daftar pilihan (master data): kebutuhan dukungan belajar & kategori materi.
 * (Fasilitas/layanan sekolah tidak lagi di-seed karena fitur peta sekolah dihapus.)
 */
class ReferenceDataSeeder extends Seeder
{
    public function run(): void
    {

        // Kebutuhan dukungan pembelajaran — sengaja tidak berupa label diagnosis.
        $this->seed(LearningNeed::class, [
            ['Dukungan visual (gambar, diagram)', 'bi-image', 'Materi lebih mudah dipahami dengan gambar.'],
            ['Dukungan audio', 'bi-volume-up', 'Materi dibacakan atau disediakan dalam audio.'],
            ['Teks berukuran besar', 'bi-type', 'Membutuhkan ukuran huruf lebih besar.'],
            ['Instruksi bertahap', 'bi-list-ol', 'Instruksi dipecah menjadi langkah-langkah kecil.'],
            ['Waktu tambahan', 'bi-hourglass-split', 'Membutuhkan waktu lebih untuk menyelesaikan tugas.'],
            ['Bahasa isyarat', 'bi-hand-index', 'Komunikasi menggunakan bahasa isyarat.'],
            ['Lingkungan minim distraksi', 'bi-volume-mute', 'Belajar lebih fokus di lingkungan tenang.'],
            ['Dukungan mobilitas', 'bi-universal-access', 'Membutuhkan akses fisik yang mudah dijangkau.'],
            ['Jadwal & pengingat visual', 'bi-calendar-check', 'Terbantu dengan jadwal bergambar dan pengingat.'],
        ]);

        $this->seed(LearningCategory::class, [
            ['Literasi', 'bi-book-half', 'Membaca, menulis, dan memahami teks.'],
            ['Numerasi', 'bi-123', 'Berhitung dan logika matematika.'],
            ['Sains', 'bi-flask', 'Mengenal alam dan lingkungan sekitar.'],
            ['Keterampilan Hidup', 'bi-house-heart', 'Kemandirian dan keterampilan sehari-hari.'],
            ['Seni & Kreativitas', 'bi-palette', 'Ekspresi melalui seni, musik, dan karya.'],
            ['Sosial-Emosional', 'bi-emoji-smile', 'Mengenali emosi dan berinteraksi dengan orang lain.'],
        ]);
    }

    /**
     * @param  class-string<\Illuminate\Database\Eloquent\Model>  $model
     */
    private function seed(string $model, array $rows): void
    {
        foreach ($rows as [$name, $icon, $description]) {
            $model::updateOrCreate(['slug' => Str::slug($name)], [
                'name' => $name, 'icon' => $icon, 'description' => $description,
            ]);
        }
    }
}
