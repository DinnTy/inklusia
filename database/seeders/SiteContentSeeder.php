<?php

namespace Database\Seeders;

use App\Models\SiteContent;
use Illuminate\Database\Seeder;

class SiteContentSeeder extends Seeder
{
    public function run(): void
    {
        $contents = [
            ['hero', 'Hero (judul utama)', 'Pendidikan inklusif yang mudah dijangkau setiap anak',
                'INKLUSIA menghubungkan orang tua, siswa, guru, dan sekolah dalam satu ekosistem digital yang ramah aksesibilitas.'],
            ['about', 'Tentang platform', 'Mengapa INKLUSIA?',
                'Banyak keluarga kesulitan menemukan sekolah yang menyediakan layanan pendidikan inklusif dan materi belajar yang sesuai cara belajar anak. INKLUSIA membantu menemukan sekolah, menyediakan materi dalam berbagai format, dan memudahkan komunikasi orang tua dengan guru.'],
            ['principle', 'Prinsip platform', 'Berbasis preferensi, bukan label',
                'INKLUSIA tidak mendiagnosis kondisi medis dan tidak memberi label kepada siswa. Informasi kebutuhan dukungan berasal dari orang tua dan digunakan hanya oleh guru yang ditugaskan, sesuai persetujuan.'],
            ['cta', 'Ajakan bergabung', 'Mulai perjalanan belajar tanpa batas',
                'Daftar sebagai orang tua untuk membuat profil belajar anak, memantau perkembangannya, dan terhubung dengan guru.'],
            ['footer', 'Footer', 'INKLUSIA — Inclusive Education Ecosystem',
                'Platform pendidikan inklusif. Data sekolah ditampilkan berdasarkan input dan verifikasi admin.'],
        ];

        foreach ($contents as [$key, $label, $title, $body]) {
            SiteContent::firstOrCreate(['key' => $key], [
                'label' => $label, 'title' => $title, 'body' => $body, 'is_active' => true,
            ]);
        }
    }
}
