<?php

namespace Database\Seeders;

use App\Models\AccessibilityPreference;
use App\Models\Competency;
use App\Models\Consultation;
use App\Models\ConsultationMessage;
use App\Models\LearningActivity;
use App\Models\LearningCategory;
use App\Models\LearningFormat;
use App\Models\LearningMaterial;
use App\Models\LearningNeed;
use App\Models\LearningProgress;
use App\Models\LearningSubmission;
use App\Models\MaterialAccessLog;
use App\Models\MaterialFormat;
use App\Models\ParentProfile;
use App\Models\Quiz;
use App\Models\Role;
use App\Models\School;
use App\Models\StudentFormatPreference;
use App\Models\StudentProfile;
use App\Models\StudentTeacherAssignment;
use App\Models\TeacherProfile;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

/**
 * DATA CONTOH untuk demo dan pengujian fitur.
 * Seluruh sekolah, akun, dan materi di sini FIKTIF (diberi label "Contoh").
 * Seeder TIDAK membuat hasil latihan, poin, atau penguasaan kompetensi palsu:
 * data itu hanya muncul setelah akun siswa demo benar-benar mengerjakan latihan.
 * Matikan dengan SEED_DEMO_DATA=false untuk penggunaan nyata.
 */
class DemoSeeder extends Seeder
{
    private const PASSWORD = 'Password123!';

    public function run(): void
    {
        if (app()->environment('production')) {
            $this->command?->warn('DemoSeeder dilewati: APP_ENV=production. Data contoh tidak dibuat di database produksi.');

            return;
        }

        DB::transaction(function () {
            $admin = User::where('email', 'admin@inklusia.test')->first();
            $schools = $this->schools($admin);

            // --- Guru
            $teacher = $this->user('guru@inklusia.test', 'Sari Wulandari, S.Pd.', Role::TEACHER);
            TeacherProfile::updateOrCreate(['user_id' => $teacher->id], [
                'school_id' => $schools[0]->id, 'nip' => null,
                'specialization' => 'Guru Pembimbing Khusus — Literasi & Numerasi',
                'bio' => 'Akun guru contoh untuk demo INKLUSIA.',
            ]);
            $teacher2 = $this->user('guru2@inklusia.test', 'Andi Pratama, S.Pd.', Role::TEACHER);
            TeacherProfile::updateOrCreate(['user_id' => $teacher2->id], [
                'school_id' => $schools[1]->id, 'specialization' => 'Sains & Keterampilan Hidup',
                'bio' => 'Akun guru contoh kedua.',
            ]);

            // --- Orang tua
            $parent = $this->user('orangtua@inklusia.test', 'Budi Santoso', Role::PARENT);
            ParentProfile::updateOrCreate(['user_id' => $parent->id], ['city' => 'Kota Bandung', 'preferred_contact' => 'platform']);
            $parent2 = $this->user('orangtua2@inklusia.test', 'Dewi Lestari', Role::PARENT);
            ParentProfile::updateOrCreate(['user_id' => $parent2->id], ['city' => 'Kota Yogyakarta', 'preferred_contact' => 'email']);

            // --- Siswa (profil + akun login opsional)
            $studentUser = $this->user('siswa@inklusia.test', 'Raka Santoso', Role::STUDENT);
            $formats = LearningFormat::pluck('id', 'code');

            $raka = StudentProfile::updateOrCreate(['user_id' => $studentUser->id], [
                'parent_id' => $parent->id, 'school_id' => $schools[0]->id,
                'full_name' => 'Raka Santoso', 'nickname' => 'Raka', 'birth_date' => now()->subYears(9)->startOfYear(),
                'education_level' => 'sd', 'grade' => 'Kelas 3',
                'preferred_format_id' => $formats['image'] ?? null,
                'communication_preferences' => 'Lebih nyaman dengan instruksi singkat disertai gambar. Suka diberi contoh terlebih dahulu.',
                'support_notes' => 'Terbantu bila tugas dipecah menjadi beberapa langkah.',
                'share_preferences_with_teacher' => true, 'share_progress_with_student' => true,
                'consent_given_at' => now(),
            ]);
            $raka->learningNeeds()->sync(LearningNeed::whereIn('slug', ['dukungan-visual-gambar-diagram', 'instruksi-bertahap'])->pluck('id'));

            $nadia = StudentProfile::updateOrCreate(['parent_id' => $parent->id, 'full_name' => 'Nadia Santoso'], [
                'school_id' => $schools[0]->id, 'nickname' => 'Nadia', 'birth_date' => now()->subYears(12)->startOfYear(),
                'education_level' => 'smp', 'grade' => 'Kelas 7',
                'preferred_format_id' => $formats['audio'] ?? null,
                'communication_preferences' => 'Lebih mudah memahami penjelasan lisan.',
                'share_preferences_with_teacher' => false, 'share_progress_with_student' => true,
                'consent_given_at' => now(),
            ]);
            $nadia->learningNeeds()->sync(LearningNeed::whereIn('slug', ['dukungan-audio', 'waktu-tambahan'])->pluck('id'));

            $ayu = StudentProfile::updateOrCreate(['parent_id' => $parent2->id, 'full_name' => 'Ayu Lestari'], [
                'school_id' => $schools[1]->id, 'nickname' => 'Ayu', 'birth_date' => now()->subYears(10)->startOfYear(),
                'education_level' => 'sd', 'grade' => 'Kelas 4',
                'preferred_format_id' => $formats['video'] ?? null,
                'share_preferences_with_teacher' => true, 'share_progress_with_student' => false,
                'consent_given_at' => now(),
            ]);

            // --- Penugasan guru-siswa (oleh admin)
            foreach ([[$raka, $teacher, 'Literasi & Numerasi'], [$nadia, $teacher, 'Bahasa Indonesia'], [$ayu, $teacher2, 'Sains'], [$raka, $teacher2, 'Sains']] as [$s, $t, $subject]) {
                StudentTeacherAssignment::updateOrCreate(
                    ['student_profile_id' => $s->id, 'teacher_id' => $t->id],
                    ['subject' => $subject, 'is_active' => true, 'assigned_by' => $admin?->id]
                );
            }

            // --- Materi
            $cat = LearningCategory::pluck('id', 'slug');
            $m1 = $this->material($teacher, [
                'title' => 'Mengenal Bilangan 1 sampai 20', 'subject' => 'Matematika', 'education_level' => 'sd',
                'learning_category_id' => $cat['numerasi'] ?? null, 'visibility' => 'assigned',
                'description' => 'Belajar membilang benda di sekitar secara bertahap.',
                'content' => "Langkah 1: Siapkan 20 benda kecil, misalnya kancing atau tutup botol.\n\nLangkah 2: Hitung benda satu per satu sambil menyentuhnya.\n\nLangkah 3: Kelompokkan setiap 5 benda agar lebih mudah dihitung.\n\nLangkah 4: Tuliskan angka yang sesuai dengan jumlah benda.",
            ], [$raka->id]);
            $this->pdfFormat($m1, 'Lembar kerja: Mengenal Bilangan 1-20');

            $m2 = $this->material($teacher, [
                'title' => 'Membaca Cerita Pendek: Kebun Sekolah', 'subject' => 'Bahasa Indonesia', 'education_level' => 'umum',
                'learning_category_id' => $cat['literasi'] ?? null, 'visibility' => 'public',
                'description' => 'Cerita pendek dengan kalimat sederhana dan pertanyaan pemahaman.',
                'content' => "Di belakang sekolah ada kebun kecil. Setiap pagi, Dina dan teman-temannya menyiram tanaman.\n\nMereka menanam cabai, tomat, dan bayam. Setelah beberapa minggu, tomat mulai berwarna merah.\n\nPertanyaan:\n1. Apa saja yang ditanam di kebun?\n2. Kapan anak-anak menyiram tanaman?",
            ], [$raka->id, $nadia->id]);

            $m3 = $this->material($teacher2, [
                'title' => 'Siklus Air di Sekitar Kita', 'subject' => 'IPA', 'education_level' => 'sd',
                'learning_category_id' => $cat['sains'] ?? null, 'visibility' => 'assigned',
                'description' => 'Penguapan, pengembunan, dan hujan dijelaskan dengan bahasa sederhana.',
                'content' => "Air di laut dan sungai menjadi uap ketika terkena panas matahari (penguapan).\n\nUap air naik dan menjadi awan (pengembunan).\n\nAwan yang berat menurunkan hujan (presipitasi). Air hujan kembali ke sungai dan laut.",
            ], [$ayu->id, $raka->id]);
            $this->pdfFormat($m3, 'Ringkasan: Siklus Air');

            $this->material($admin ?? $teacher, [
                'title' => 'Panduan Orang Tua: Mendampingi Anak Belajar di Rumah', 'subject' => 'Panduan', 'education_level' => 'umum',
                'learning_category_id' => $cat['keterampilan-hidup'] ?? null, 'visibility' => 'public',
                'description' => 'Tips praktis menyiapkan rutinitas belajar yang nyaman.',
                'content' => "1. Buat jadwal belajar yang konsisten dan mudah dilihat anak.\n2. Pecah tugas menjadi bagian kecil.\n3. Beri jeda istirahat secara teratur.\n4. Rayakan usaha, bukan hanya hasil.\n5. Komunikasikan perkembangan anak dengan guru melalui fitur Konsultasi.",
            ], []);

            // --- Pengelompokan materi berdasarkan kebutuhan dukungan belajar
            $need = LearningNeed::pluck('id', 'slug');
            $m1->learningNeeds()->sync(array_filter([$need['dukungan-visual-gambar-diagram'] ?? null, $need['instruksi-bertahap'] ?? null]));
            $m2->learningNeeds()->sync(array_filter([$need['dukungan-audio'] ?? null, $need['teks-berukuran-besar'] ?? null, $need['waktu-tambahan'] ?? null]));
            $m3->learningNeeds()->sync(array_filter([$need['dukungan-visual-gambar-diagram'] ?? null]));

            // --- Adaptive learning: preferensi berperingkat, kompetensi, versi sederhana, langkah, latihan
            foreach ([[$raka, ['image', 'interactive', 'text']], [$nadia, ['audio', 'text']], [$ayu, ['video', 'interactive']]] as [$s, $codes]) {
                StudentFormatPreference::where('student_profile_id', $s->id)->delete();
                foreach ($codes as $rank => $code) {
                    StudentFormatPreference::create(['student_profile_id' => $s->id, 'learning_format_id' => $formats[$code], 'rank' => $rank + 1]);
                }
            }
            $raka->update(['prefers_step_by_step' => true, 'learning_pace' => 'relaxed']);
            $nadia->update(['prefers_simplified_text' => true]);

            $cBilangan = Competency::updateOrCreate(['code' => 'CONTOH-MAT-01'], ['name' => 'Membilang benda 1–20', 'subject' => 'Matematika', 'education_level' => 'sd', 'created_by' => $teacher->id]);
            $cBaca = Competency::updateOrCreate(['code' => 'CONTOH-BIN-01'], ['name' => 'Memahami cerita pendek', 'subject' => 'Bahasa Indonesia', 'education_level' => 'umum', 'created_by' => $teacher->id]);
            $cAir = Competency::updateOrCreate(['code' => 'CONTOH-IPA-01'], ['name' => 'Menjelaskan siklus air', 'subject' => 'IPA', 'education_level' => 'sd', 'created_by' => $teacher2->id]);
            $m1->competencies()->sync([$cBilangan->id]);
            $m2->competencies()->sync([$cBaca->id]);
            $m3->competencies()->sync([$cAir->id]);

            $m1->update([
                'difficulty_level' => 1, 'estimated_minutes' => 15,
                'simplified_content' => 'Kita belajar menghitung benda. Ambil benda kecil. Hitung satu, dua, tiga, sampai dua puluh. Kelompokkan lima-lima supaya mudah.',
                'steps' => [
                    ['title' => 'Siapkan benda', 'body' => 'Siapkan 20 benda kecil, misalnya kancing atau tutup botol.'],
                    ['title' => 'Hitung satu per satu', 'body' => 'Sentuh setiap benda sambil menyebut angkanya.'],
                    ['title' => 'Kelompokkan', 'body' => 'Buat kelompok berisi 5 benda. Empat kelompok berarti 20 benda.'],
                    ['title' => 'Tulis angkanya', 'body' => 'Tuliskan angka yang sesuai dengan jumlah benda.'],
                ],
            ]);
            $m2->update(['difficulty_level' => 1, 'simplified_content' => 'Dina dan teman-teman merawat kebun sekolah. Mereka menyiram tanaman setiap pagi. Mereka menanam cabai, tomat, dan bayam.']);
            $m3->update([
                'difficulty_level' => 2, 'estimated_minutes' => 20,
                'simplified_content' => 'Matahari memanaskan air sehingga air menjadi uap. Uap naik dan menjadi awan. Awan menjadi hujan. Hujan kembali ke sungai dan laut. Contoh: embun di gelas dingin terjadi karena pengembunan.',
                'steps' => [
                    ['title' => 'Penguapan', 'body' => 'Panas matahari mengubah air menjadi uap.'],
                    ['title' => 'Pengembunan', 'body' => 'Uap air naik lalu menjadi awan.'],
                    ['title' => 'Hujan', 'body' => 'Awan yang berat menurunkan hujan, lalu air kembali ke sungai dan laut.'],
                ],
            ]);

            $q1 = Quiz::updateOrCreate(['title' => 'Latihan: Membilang Benda (contoh)'], [
                'author_id' => $teacher->id, 'learning_material_id' => $m1->id, 'competency_id' => $cBilangan->id,
                'type' => 'quiz', 'education_level' => 'sd', 'difficulty_level' => 1, 'visibility' => 'assigned',
                'is_published' => true, 'passing_score' => 70, 'show_hints' => true,
                'description' => 'Empat soal singkat. Kamu boleh minta petunjuk.',
            ]);
            $q1->students()->sync([$raka->id]);
            if ($q1->questions()->doesntExist()) {
                $mc = $q1->questions()->create(['type' => 'multiple_choice', 'position' => 1, 'prompt' => 'Ada 3 kelompok, setiap kelompok berisi 5 kancing. Berapa jumlah kancing seluruhnya?', 'hint' => 'Hitung lima-lima: 5, 10, …', 'explanation' => '5 + 5 + 5 = 15 kancing.']);
                foreach ([['15', true], ['10', false], ['20', false], ['8', false]] as $i => [$label, $ok]) {
                    $mc->options()->create(['label' => $label, 'is_correct' => $ok, 'position' => $i + 1]);
                }
                $tf = $q1->questions()->create(['type' => 'true_false', 'position' => 2, 'prompt' => 'Angka 12 lebih besar daripada angka 9.', 'hint' => 'Bayangkan garis bilangan.', 'explanation' => 'Benar. 12 berada setelah 9 pada garis bilangan.']);
                $tf->options()->create(['label' => 'Benar', 'is_correct' => true, 'position' => 1]);
                $tf->options()->create(['label' => 'Salah', 'is_correct' => false, 'position' => 2]);
                $ord = $q1->questions()->create(['type' => 'ordering', 'position' => 3, 'prompt' => 'Urutkan angka dari yang paling kecil.', 'hint' => 'Mulai dari angka yang paling sedikit bendanya.', 'explanation' => 'Urutannya 4, 9, 13, 18.']);
                foreach (['4', '9', '13', '18'] as $i => $label) {
                    $ord->options()->create(['label' => $label, 'is_correct' => true, 'position' => $i + 1]);
                }
                $match = $q1->questions()->create(['type' => 'matching', 'position' => 4, 'prompt' => 'Cocokkan angka dengan tulisannya.', 'hint' => 'Baca tulisannya pelan-pelan.', 'explanation' => '10 = sepuluh, 15 = lima belas, 20 = dua puluh.']);
                foreach ([['10', 'sepuluh'], ['15', 'lima belas'], ['20', 'dua puluh']] as $i => [$l, $r]) {
                    $match->options()->create(['label' => $l, 'match_text' => $r, 'is_correct' => true, 'position' => $i + 1]);
                }
            }

            $q2 = Quiz::updateOrCreate(['title' => 'Flashcard: Istilah Siklus Air (contoh)'], [
                'author_id' => $teacher2->id, 'learning_material_id' => $m3->id, 'competency_id' => $cAir->id,
                'type' => 'flashcard', 'education_level' => 'sd', 'difficulty_level' => 1, 'visibility' => 'assigned', 'is_published' => true,
            ]);
            $q2->students()->sync([$ayu->id, $raka->id]);
            if ($q2->questions()->doesntExist()) {
                foreach ([['Penguapan', 'Air berubah menjadi uap karena panas.'], ['Pengembunan', 'Uap air berubah menjadi titik air dan membentuk awan.'], ['Presipitasi', 'Air turun dari awan, misalnya hujan.']] as $i => [$front, $back]) {
                    $q2->questions()->create(['type' => 'flashcard', 'prompt' => $front, 'explanation' => $back, 'position' => $i + 1]);
                }
            }

            // --- Aktivitas & pengumpulan
            $a1 = LearningActivity::updateOrCreate(['teacher_id' => $teacher->id, 'title' => 'Hitung benda di rumahmu'], [
                'learning_material_id' => $m1->id, 'type' => 'task', 'response_format' => 'any', 'max_score' => 100,
                'instructions' => "Hitung 10 benda yang ada di rumahmu.\nTuliskan nama benda dan jumlahnya.",
                'due_at' => now()->addDays(7),
            ]);
            $a1->students()->sync([$raka->id]);

            $a2 = LearningActivity::updateOrCreate(['teacher_id' => $teacher->id, 'title' => 'Jawab pertanyaan cerita Kebun Sekolah'], [
                'learning_material_id' => $m2->id, 'type' => 'practice', 'response_format' => 'text', 'max_score' => 100,
                'instructions' => 'Bacalah cerita lalu jawab dua pertanyaan di akhir cerita.',
                'due_at' => now()->subDays(3),
            ]);
            $a2->students()->sync([$raka->id, $nadia->id]);

            LearningSubmission::updateOrCreate(['learning_activity_id' => $a2->id, 'student_profile_id' => $raka->id], [
                'answer' => "1. Cabai, tomat, dan bayam.\n2. Setiap pagi.", 'status' => 'completed', 'score' => 90,
                'feedback' => 'Jawaban tepat dan lengkap. Hebat, Raka!', 'submitted_at' => now()->subDays(4),
                'reviewed_at' => now()->subDays(3), 'reviewed_by' => $teacher->id,
            ]);

            $a3 = LearningActivity::updateOrCreate(['teacher_id' => $teacher2->id, 'title' => 'Gambar siklus air'], [
                'learning_material_id' => $m3->id, 'type' => 'task', 'response_format' => 'file', 'max_score' => 100,
                'instructions' => 'Gambarlah siklus air dan beri keterangan pada setiap tahap. Unggah foto gambarmu.',
                'due_at' => now()->addDays(10),
            ]);
            $a3->students()->sync([$ayu->id, $raka->id]);

            // --- Catatan perkembangan (riwayat 5 bulan untuk grafik)
            $notes = [
                [5, 1, 'Mulai mengenal angka 1-10', 'Raka mengenali angka 1-10 dengan bantuan kartu bergambar.'],
                [4, 2, 'Membilang benda sampai 15', 'Raka mampu membilang benda hingga 15 dengan pendampingan.'],
                [3, 2, 'Membaca kalimat sederhana', 'Membaca kalimat 3-4 kata dengan bantuan gambar.'],
                [2, 3, 'Membilang hingga 20 secara mandiri', 'Raka mengelompokkan benda per lima tanpa bantuan.'],
                [1, 3, 'Pemahaman cerita pendek', 'Menjawab pertanyaan cerita dengan tepat.'],
                [0, 4, 'Kemandirian menyelesaikan tugas', 'Menyelesaikan tugas bertahap secara mandiri dan tepat waktu.'],
            ];
            foreach ($notes as [$monthsAgo, $level, $title, $text]) {
                LearningProgress::updateOrCreate(['student_profile_id' => $raka->id, 'title' => $title], [
                    'teacher_id' => $teacher->id, 'subject' => 'Literasi & Numerasi', 'note' => $text,
                    'achievement_level' => $level, 'observed_on' => now()->subMonths($monthsAgo)->startOfMonth()->addDays(10),
                    'visible_to_parent' => true, 'visible_to_student' => true,
                ]);
            }
            LearningProgress::updateOrCreate(['student_profile_id' => $ayu->id, 'title' => 'Mengenal tahap siklus air'], [
                'teacher_id' => $teacher2->id, 'subject' => 'Sains', 'note' => 'Ayu menyebutkan tiga tahap siklus air dengan bantuan video.',
                'achievement_level' => 3, 'observed_on' => now()->subWeeks(2), 'visible_to_parent' => true, 'visible_to_student' => false,
            ]);

            // --- Riwayat akses materi
            if (! MaterialAccessLog::where('student_profile_id', $raka->id)->exists()) {
                foreach (range(1, 12) as $i) {
                    MaterialAccessLog::create([
                        'learning_material_id' => [$m1->id, $m2->id, $m3->id][$i % 3],
                        'student_profile_id' => $raka->id,
                        'learning_format_id' => $formats[$i % 2 ? 'text' : 'pdf'] ?? null,
                        'accessed_at' => now()->subDays(30 - $i * 2),
                    ]);
                }
            }

            // --- Konsultasi
            $c = Consultation::firstOrCreate(
                ['parent_id' => $parent->id, 'teacher_id' => $teacher->id, 'student_profile_id' => $raka->id, 'subject' => 'Strategi belajar membaca di rumah'],
                [
                    'status' => 'active', 'preferred_at' => now()->addDays(2)->setTime(15, 0),
                    'scheduled_at' => now()->addDays(3)->setTime(14, 0), 'meeting_mode' => 'offline',
                    'meeting_location' => 'Ruang guru lantai 1 (contoh)', 'last_message_at' => now()->subHours(5),
                ]
            );
            if (! $c->messages()->exists()) {
                ConsultationMessage::forceCreate(['consultation_id' => $c->id, 'sender_id' => $parent->id, 'body' => 'Selamat siang Bu Sari, bagaimana cara mendampingi Raka membaca di rumah?', 'read_at' => now()->subHours(20), 'created_at' => now()->subDay(), 'updated_at' => now()->subDay()]);
                ConsultationMessage::forceCreate(['consultation_id' => $c->id, 'sender_id' => $teacher->id, 'body' => 'Selamat siang Pak Budi. Coba gunakan buku bergambar dan baca bersama 10-15 menit setiap hari. Raka sangat terbantu dengan gambar.', 'created_at' => now()->subHours(5), 'updated_at' => now()->subHours(5)]);
            }
        });
    }

    private function user(string $email, string $name, string $role): User
    {
        $user = User::firstOrCreate(['email' => $email], [
            'role_id' => Role::idFor($role), 'name' => $name, 'password' => self::PASSWORD,
            'status' => 'active', 'email_verified_at' => now(),
        ]);
        AccessibilityPreference::firstOrCreate(['user_id' => $user->id], AccessibilityPreference::DEFAULTS);

        return $user;
    }

    /** @return array<int, School> */
    private function schools(?User $admin): array
    {
        $rows = [
            ['Sekolah Contoh Inklusi Bandung', 'sd', 'Kota Bandung', 'Jawa Barat'],
            ['Sekolah Contoh Inklusi Yogyakarta', 'sd', 'Kota Yogyakarta', 'DI Yogyakarta'],
            ['Sekolah Contoh SMP Inklusi Bogor', 'smp', 'Kota Bogor', 'Jawa Barat'],
        ];

        return collect($rows)->map(fn ($r, $i) => School::updateOrCreate(['name' => $r[0]], [
            'education_level' => $r[1], 'city' => $r[2], 'province' => $r[3],
            'address' => 'Alamat fiktif (data contoh)', 'verification_status' => 'verified', 'created_by' => $admin?->id,
            'description' => 'DATA CONTOH untuk demo aplikasi. Bukan sekolah nyata.',
        ]))->all();
    }

    private function material(User $author, array $data, array $studentIds): LearningMaterial
    {
        $material = LearningMaterial::updateOrCreate(
            ['title' => $data['title']],
            $data + ['author_id' => $author->id, 'is_published' => true]
        );
        $material->students()->sync($studentIds);

        if (filled($data['content'] ?? null)) {
            MaterialFormat::updateOrCreate(
                ['learning_material_id' => $material->id, 'learning_format_id' => LearningFormat::idFor('text')],
                []
            );
        }

        return $material;
    }

    /** Membuat file PDF sederhana yang valid agar fitur unduh materi dapat diuji. */
    private function pdfFormat(LearningMaterial $material, string $text): void
    {
        $path = 'materials/'.$material->id.'/contoh-'.$material->slug.'.pdf';
        $content = $this->simplePdf($text);
        Storage::disk('local')->put($path, $content);

        MaterialFormat::updateOrCreate(
            ['learning_material_id' => $material->id, 'learning_format_id' => LearningFormat::idFor('pdf')],
            ['file_path' => $path, 'original_name' => basename($path), 'mime_type' => 'application/pdf', 'file_size' => strlen($content)]
        );
    }

    private function simplePdf(string $text): string
    {
        $safe = str_replace(['\\', '(', ')'], ['\\\\', '\\(', '\\)'], $text);
        $stream = "BT /F1 20 Tf 60 760 Td ({$safe}) Tj 0 -40 Td /F1 12 Tf (Dokumen contoh INKLUSIA - Education Without Barriers.) Tj ET";
        $objects = [
            '<< /Type /Catalog /Pages 2 0 R >>',
            '<< /Type /Pages /Kids [3 0 R] /Count 1 >>',
            '<< /Type /Page /Parent 2 0 R /MediaBox [0 0 595 842] /Contents 4 0 R /Resources << /Font << /F1 5 0 R >> >> >>',
            '<< /Length '.strlen($stream)." >>\nstream\n{$stream}\nendstream",
            '<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica >>',
        ];

        $pdf = "%PDF-1.4\n";
        $offsets = [];
        foreach ($objects as $i => $obj) {
            $offsets[] = strlen($pdf);
            $pdf .= ($i + 1)." 0 obj\n{$obj}\nendobj\n";
        }
        $xref = strlen($pdf);
        $pdf .= 'xref'."\n0 ".(count($objects) + 1)."\n0000000000 65535 f \n";
        foreach ($offsets as $o) {
            $pdf .= sprintf("%010d 00000 n \n", $o);
        }
        $pdf .= 'trailer << /Size '.(count($objects) + 1)." /Root 1 0 R >>\nstartxref\n{$xref}\n%%EOF";

        return $pdf;
    }
}
