# Audit & Penyempurnaan INKLUSIA (30 November 2026)

Basis: `inklusia-redesign.zip`. Catatan: ZIP yang dilampirkan pada permintaan ini (`inklusia_1.zip`) identik byte-per-byte
dengan ZIP sebelum redesign, sehingga atas persetujuan pengguna audit dilakukan pada salinan `inklusia-redesign.zip`.

Prinsip pengerjaan: memperbaiki yang sudah ada, **tanpa migration baru, tanpa perubahan skema, tanpa mengubah `.env` pengguna**,
tetap Laravel 10.50 / PHP 8.1 (platform Composer 8.1.10) / MySQL / Bootstrap 5.3 / Vite 4.5 / Node 18.

## 1. Kondisi fitur saat audit

| Fitur | Status saat audit | Setelah penyempurnaan |
|---|---|---|
| Adaptive Smart Learning | Berfungsi, ada bug (B3–B5) | Diperbaiki; rekomendasi diperbarui setelah latihan; "latihan penguatan" eksplisit |
| Smart EduProfile | Berfungsi; profil anak belum menampilkan gaya belajar | Gaya belajar, penyajian, dan catatan "preferensi bukan label" ditampilkan |
| Materi multi-format | Berfungsi; kartu materi kurang informatif | Kartu menampilkan tingkat kesulitan, versi sederhana, langkah, status siswa |
| Accessibility tools | Berfungsi; 1 masalah kontras | 0 pelanggaran axe WCAG 2.1 AA di 294 halaman |
| Interactive Learning | Berfungsi; bug B2, B6, B7 | Diperbaiki |
| Smart Progress Tracker | Tahap disimpulkan dari 1 bukti (B10) | Minimal 2 bukti; label "Bukti masih sedikit" |
| Tanya Inko | Tanpa konteks percakapan (B9), salah tolak (B8) | Memakai 8 pesan terakhir; filter diagnosis lebih tepat |
| Teacher Connect | Berfungsi; belum ada analisis per kelas | **Analisis kompetensi** (gap analysis + insight) |
| Parent Connect | Laporan error tanpa parameter periode (B12) | Diperbaiki; dashboard menampilkan ringkasan minggu ini |
| Goals / Mastery / Gamification | Bug B1, B2 | Diperbaiki |
| Role & hak akses | Policy teruji; seeder berisiko (B11) | Seeder demo opt-in; admin tanpa kata sandi bawaan di non-lokal |
| Sisa GIS | Teks di seeder, komentar CSS & config | Dibersihkan; tidak ada route/JS/dependency peta |

## 2. Bug yang ditemukan & diperbaiki (semua punya tes regresi)

| # | Bug | Bukti | Perbaikan |
|---|---|---|---|
| B1 | Menambah target dengan "Target (%)" kosong → HTTP 500 | Tes probe | Kosong = target bawaan 80% |
| B2 | Poin dapat "dipanen" (45 poin tanpa belajar) | Tes probe | Poin mengulang materi & poin latihan maksimal sekali per hari per item |
| B3 | Kuis dapat diselesaikan tanpa menjawab | Tes probe | Selesai hanya bila semua soal dijawab |
| B4 | Melewati rekomendasi membuat daftar menyusut (6 → 3) | Tes probe | Penyaringan sebelum pembatasan jumlah |
| B5 | Rekomendasi basi hingga 1 jam setelah latihan | Tes probe | Dihitung ulang setelah latihan selesai / bila tersisa < 3 |
| B6 | Kartu flashcard dapat masuk kuis biasa (tidak dinilai) | Tes probe | Validasi jenis soal per jenis latihan |
| B7 | Petunjuk dapat diminta setelah latihan selesai | Tes probe | HTTP 409 |
| B8 | Inko menolak "fungsi obat nyamuk", "gangguan sinyal", "IQ rata-rata" | Tes probe | Istilah ambigu hanya ditolak bila menyangkut diri seseorang |
| B9 | Inko mengabaikan riwayat percakapan | Kode | Riwayat 8 pesan; pertanyaan lanjutan ("kenapa?") & "contoh lain" berkonteks |
| B10 | Tahap penguasaan disimpulkan dari 1 kuis | Kode | `MIN_EVIDENCE = 2` untuk tahap, target tercapai, lencana, naik tingkat, daftar "butuh dukungan" |
| B11 | Seeder demo aktif default; admin berkata sandi bawaan di mana pun | Kode | Demo hanya bila diminta & tidak di produksi; admin non-lokal mendapat kata sandi acak |
| B12 | Laporan orang tua HTTP 500 bila dibuka tanpa `?days=` (tombol "Laporan") | Crawler | Default 30 hari |
| B13 | Materi yang langsung ditandai selesai tanpa dibuka tidak mendapat poin pertama | Tes regresi | Nilai default kolom dibaca dengan benar |
| B14 | Ringkasan sesi/jalur belajar crash pada koleksi kosong | Tes | Operasi pada koleksi dasar |
| A11y | Kontras `.tape-blue` 2.83:1, tombol petunjuk, `<code>`; log Inko tak bisa difokus; `aria-label` pada ikon | axe | Diperbaiki |
| Akses | Orang tua melihat tautan latihan guru (HTTP 403) | Crawler | Tautan hanya untuk yang berhak |

## 3. Penyempurnaan (memakai data yang sudah ada — tanpa tabel baru)

- **Jalur belajarku** (`/student/path`) — Personalized Learning Path per kompetensi: target, langkah berurutan menurut tingkat
  kesulitan, status selesai/sedang/coba lagi, dan *langkah berikutnya* yang sesuai penguasaan.
- **Ringkasan belajar hari ini** (`/student/today`) — Learning Session Summary: materi dibuka/selesai, latihan & hasil,
  kompetensi yang dilatih, yang tuntas, yang perlu dilatih lagi, dan rekomendasi berikutnya. Ditautkan dari halaman hasil latihan.
- **Analisis kompetensi** (`/teacher/insight`) — Learning Gap Analysis & Smart Teacher Insight: sebaran Dikuasai / Berkembang /
  Perlu latihan / Bukti belum cukup / Belum ada data per kompetensi (hanya siswa yang ditugaskan), tindak lanjut berbasis data,
  siswa tidak aktif 7 hari, dan siswa yang banyak memakai petunjuk.
- **`php artisan inklusia:db-check`** — pemeriksaan database hanya-baca sebelum `migrate`. Mendeteksi tabel sisa migration
  yang pernah gagal. Opsi `--repair-empty` menghapus **hanya** tabel konflik yang **kosong**, setelah konfirmasi.
- UI: kartu materi, EduProfile anak, dashboard orang tua (ringkasan minggu ini + tombol laporan), dashboard admin
  (latihan & kompetensi), tautan Jalur & Ringkasan di beranda siswa, tautan Analisis di dashboard guru.

### Mengapa `db-check` penting untuk Laragon Anda
Versi project sebelum redesign memiliki nama indeks > 64 karakter. Pada MySQL/MariaDB, `migrate` versi itu berhenti di
`create_profiles_tables` **setelah** enam tabel sempat dibuat. Ini sudah disimulasikan di MariaDB 10.11: `db-check` melaporkan
konflik, `--repair-empty` membersihkan enam tabel kosong, lalu `migrate` selesai penuh. Bila ada tabel konflik yang berisi
data, perintah ini menolak menghapus apa pun.

## 4. Migration
**Tidak ada migration baru** dan tidak ada perubahan pada migration yang sudah ada dalam putaran ini.

## 5. File yang ditambahkan / diubah (tidak ada yang dihapus)

| Status | File |
|---|---|
| Ubah | `.env.example` |
| Tambah | `app/Console/Commands/DatabaseCheck.php` |
| Ubah | `app/Http/Controllers/Admin/DashboardController.php` |
| Ubah | `app/Http/Controllers/GoalController.php` |
| Ubah | `app/Http/Controllers/LearningLibraryController.php` |
| Ubah | `app/Http/Controllers/Parent/ChildReportController.php` |
| Ubah | `app/Http/Controllers/Parent/DashboardController.php` |
| Tambah | `app/Http/Controllers/Student/PathController.php` |
| Ubah | `app/Http/Controllers/Student/PracticeController.php` |
| Tambah | `app/Http/Controllers/Student/SessionController.php` |
| Ubah | `app/Http/Controllers/Teacher/DashboardController.php` |
| Tambah | `app/Http/Controllers/Teacher/InsightController.php` |
| Ubah | `app/Http/Requests/Teacher/QuizQuestionRequest.php` |
| Ubah | `app/Models/CompetencyMastery.php` |
| Ubah | `app/Services/Ai/AiAssistant.php` |
| Ubah | `app/Services/Ai/Drivers/LocalTutorDriver.php` |
| Ubah | `app/Services/Ai/Drivers/OpenAiCompatibleDriver.php` |
| Ubah | `app/Services/Ai/SafetyGuard.php` |
| Ubah | `app/Services/Learning/GamificationService.php` |
| Ubah | `app/Services/Learning/HomeSupportAdvisor.php` |
| Tambah | `app/Services/Learning/LearningPathService.php` |
| Ubah | `app/Services/Learning/MasteryService.php` |
| Ubah | `app/Services/Learning/MaterialProgressService.php` |
| Ubah | `app/Services/Learning/ProgressSummary.php` |
| Ubah | `app/Services/Learning/QuizService.php` |
| Ubah | `app/Services/Learning/RecommendationService.php` |
| Tambah | `app/Services/Learning/TeacherInsightService.php` |
| Ubah | `config/services.php` |
| Ubah | `database/seeders/AdminSeeder.php` |
| Ubah | `database/seeders/DatabaseSeeder.php` |
| Ubah | `database/seeders/DemoSeeder.php` |
| Ubah | `database/seeders/SiteContentSeeder.php` |
| Ubah | `resources/css/app.css` |
| Ubah | `resources/views/admin/dashboard.blade.php` |
| Ubah | `resources/views/auth/login.blade.php` |
| Ubah | `resources/views/components/mastery-bar.blade.php` |
| Ubah | `resources/views/components/material-card.blade.php` |
| Ubah | `resources/views/layouts/partials/sidebar.blade.php` |
| Ubah | `resources/views/learning/index.blade.php` |
| Ubah | `resources/views/learning/show.blade.php` |
| Ubah | `resources/views/parent/children/show.blade.php` |
| Ubah | `resources/views/parent/dashboard.blade.php` |
| Ubah | `resources/views/partials/assistant-widget.blade.php` |
| Ubah | `resources/views/partials/progress-summary.blade.php` |
| Ubah | `resources/views/student/assistant.blade.php` |
| Ubah | `resources/views/student/dashboard.blade.php` |
| Tambah | `resources/views/student/path.blade.php` |
| Ubah | `resources/views/student/practice/play.blade.php` |
| Ubah | `resources/views/student/practice/result.blade.php` |
| Tambah | `resources/views/student/today.blade.php` |
| Ubah | `resources/views/teacher/dashboard.blade.php` |
| Tambah | `resources/views/teacher/insight.blade.php` |
| Ubah | `resources/views/teacher/quizzes/show.blade.php` |
| Ubah | `routes/web.php` |
| Ubah | `setup-laragon.bat` |
| Ubah | `tests/Feature/AdaptiveLearningTest.php` |
| Tambah | `tests/Feature/AuditFixesTest.php` |
| Tambah | `tests/Feature/LearningPathInsightTest.php` |
| Ubah | `tests/Feature/ProgressConnectTest.php` |

| Ubah | `public/build/*` (hasil `npm run build`), `README.md`, `docs/*` |

## 6. Hasil pengujian (yang benar-benar dijalankan)

| Pemeriksaan | Hasil |
|---|---|
| `php artisan test` — SQLite | **Lulus: 80 tes, 430 asersi** |
| `php artisan test` — MariaDB 10.11 | **Lulus: 80 tes, 430 asersi** |
| Instalasi baru MariaDB: `migrate --seed` (tanpa demo → 1 akun admin), lalu `db:seed --class=DemoSeeder` (6 akun) | Lulus |
| `migrate` ulang pada database terpasang | Lulus (tidak ada yang dijalankan) |
| Simulasi database Laragon dari versi lama yang gagal di tengah → `db-check` → `--repair-empty` → `migrate` | Lulus |
| `db-check --repair-empty` pada tabel konflik berisi data | Lulus (tidak ada yang dihapus) |
| Crawler semua tautan internal (tamu, siswa, orang tua, guru, admin): 294 halaman | **0 HTTP ≥ 400, 0 error JavaScript** |
| axe-core WCAG 2.0/2.1 A & AA pada 294 halaman tersebut | **0 pelanggaran** |
| Alur end-to-end Chromium: tandai selesai, kuis 4 jenis soal (urutkan dengan keyboard), hasil, Jalur, Ringkasan, Tanya Inko berkonteks, Analisis guru, laporan orang tua, tampilan HP 390px | Lulus |
| `composer validate`, `npm run build` (Vite 4.5), `php -l`, Pint, pemindaian fitur PHP 8.2+ | Lulus |

**Belum dapat diuji di sini / perlu konfigurasi lokal:**
- PHP 8.1 & Node 18 asli (pengujian memakai PHP 8.3 & Node 22; platform Composer tetap 8.1.10, kode tanpa fitur 8.2+).
- MySQL 8 Laragon (diuji dengan MariaDB 10.11 — aturan batas nama indeks dan SQL yang dipakai sama).
- Pembaca layar sungguhan (NVDA/JAWS/VoiceOver) — hanya axe & navigasi keyboard yang diuji otomatis.
- Speech-to-text (butuh mikrofon & browser yang mendukung) dan driver AI eksternal sungguhan (diuji dengan respons tiruan).

## 7. Yang masih perlu Anda lakukan
1. Ekstrak ZIP ke `C:\laragon\www\inklusia` — **jangan menimpa `.env` Anda** (ZIP tidak berisi `.env`).
2. `composer install` dan `npm install && npm run build`.
3. `php artisan inklusia:db-check` — baca hasilnya sebelum migrate. Bila ada konflik dan semua tabelnya kosong:
   `php artisan inklusia:db-check --repair-empty`.
4. `php artisan migrate` (tanpa `fresh`).
5. Untuk demo/kompetisi: `php artisan db:seed --class=DemoSeeder`. Untuk data nyata: jangan jalankan seeder ini.
6. Atur `INKLUSIA_ADMIN_PASSWORD` di `.env` sebelum seeding pada server non-lokal; ganti kata sandi akun demo bila dipakai publik.
7. Opsional: `AI_DRIVER=openai` + `AI_BASE_URL`, `AI_API_KEY`, `AI_MODEL` untuk Tanya Inko dengan layanan AI.
