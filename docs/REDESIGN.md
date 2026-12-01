# Redesign INKLUSIA — Inclusive Adaptive Learning Platform

> Lanjutan: audit & penyempurnaan 30 November 2026 (bug B1–B14, Jalur belajarku, Ringkasan hari ini, Analisis kompetensi, `inklusia:db-check`) ada di [`AUDIT_PENYEMPURNAAN.md`](AUDIT_PENYEMPURNAAN.md). Angka tes di dokumen ini adalah angka saat redesign.

Dokumen ini mencatat audit awal, keputusan arsitektur, perubahan database, dan hasil pengujian dari perombakan
INKLUSIA (Desember 2026). Stack tetap: Laravel 10.50 · PHP 8.1 (platform Composer dikunci 8.1.10) · MySQL ·
Blade · Bootstrap 5.3 · Vite 4.5 · Node 18 / npm 8 · Laragon 6.

---

## 1. Hasil audit project awal

### Masalah pemblokir (sudah diperbaiki)

| # | Masalah | Dampak | Perbaikan |
|---|---|---|---|
| 1 | Migration `2026_11_30_104704_make_school_coordinates_nullable` memakai `->change()` tanpa `doctrine/dbal` | `php artisan migrate` gagal; 43/45 tes gagal | Ditulis ulang dengan SQL native per driver (`ALTER TABLE … MODIFY`), tanpa dependency baru |
| 2 | Class `App\Support\Illustration` dan folder `resources/svg/` tidak ada | Error 500 di landing, dashboard, kartu materi, sidebar, dan halaman error | `Illustration` dibuat ulang (tone, `toneFor`, `nextTone`, `render`) memakai komponen `<x-illus>` yang ada |
| 3 | Nama indeks unik otomatis > 64 karakter di 6 tabel (mis. `student_learning_needs_student_profile_id_learning_need_id_unique`) | **Migration gagal di MySQL/MariaDB** (SQLite tidak membatasi, sehingga tes lama tidak menangkapnya) | Nama indeks eksplisit pendek (`sln_student_need_unique`, dst.). Aman karena migration ini tidak pernah berhasil dijalankan di MySQL |
| 4 | `.env` (berisi `APP_KEY`), `vendor/`, `node_modules/` ikut di ZIP | Kebocoran kunci, ukuran 131 MB | ZIP hasil tidak menyertakan ketiganya. Disarankan membuat `APP_KEY` baru |
| 5 | Satu tes gagal karena relasi model tersimpan di cache antar-request tes | Tes tidak stabil | `$account->refresh()` di tes |

### Kondisi baik yang dipertahankan

Auth & role (middleware + Policy), privasi berbasis izin orang tua, materi multi-format dengan streaming privat,
konsultasi orang tua–guru dengan jadwal, catatan perkembangan skala 1–4 tanpa peringkat, alat aksesibilitas yang
tersimpan di akun, REST API Sanctum, log aktivitas, notifikasi.

---

## 2. Penghapusan fitur Peta Sekolah / GIS

**Audit dependensi:** tabel `schools` direferensikan FK `teacher_profiles.school_id` dan `student_profiles.school_id`
(`nullOnDelete`). Tabel `facilities`, `support_services`, `school_facilities`, `school_services`,
`school_verifications` hanya terhubung ke fitur peta.

**Keputusan:** tabel `schools` dipertahankan sebagai **daftar afiliasi sederhana** (nama, NPSN, jenjang, alamat,
kota, provinsi) yang dikelola admin. Tidak ada tabel atau data yang dihapus.

| Dihapus | Dipertahankan |
|---|---|
| Route publik `/schools`, `SchoolDirectoryController`, view `schools/*`, `school-card` | Tabel & model `School`, CRUD admin sederhana |
| `maps.js`, dependency `leaflet`, CSS peta, konfigurasi `inklusia.map`, `MAP_TILE_URL` | Pilihan sekolah di EduProfile anak & profil guru |
| API `/api/schools` (+ `SchoolResource`, `SchoolStoreRequest`, `SchoolPolicy`) | Kolom koordinat lama (nullable, tidak dipakai) |
| Verifikasi sekolah, fasilitas & layanan (controller, route, menu, seeder) | Tabel fasilitas/layanan/verifikasi + model bertanda `@deprecated` |

Tabel lama yang tidak dipakai dapat dihapus kemudian dengan migration terpisah **setelah** data dicadangkan.

---

## 3. Arsitektur fitur

```
                ┌──────────────── Smart EduProfile ────────────────┐
                │ preferensi format berperingkat · bahasa sederhana │
                │ langkah bertahap · kecepatan · kebutuhan dukungan │
                └───────────────┬──────────────────────────────────┘
Materi (multi-format,           │                  Kompetensi ◄── catatan guru (30%)
versi sederhana, langkah,  ───► RecommendationService ◄── CompetencyMastery ◄── hasil kuis (70%)
tingkat kesulitan, kompetensi)  │   (aturan terjelaskan,         │
Kuis / flashcard ─────────────► │    deterministik, + alasan)    └──► Target belajar (otomatis tercapai)
                                ▼
                 Untukku (siswa) · Laporan (orang tua) · Siswa butuh dukungan (guru)
```

### Service (`app/Services/Learning`)

| Service | Tugas |
|---|---|
| `RecommendationService` | Skor kandidat materi & latihan dari: penugasan guru, peringkat format, bahasa sederhana, langkah bertahap, kebutuhan dukungan, jenjang, kompetensi lemah, target aktif, tingkat kesulitan sesuai penguasaan, status belajar, dan hasil latihan sebelumnya. Tanpa unsur acak; maks. 3 alasan per rekomendasi; disimpan di `learning_recommendations`. |
| `MasteryService` | Penguasaan 0–100 = 70% rata-rata berbobot 5 latihan terakhir + 30% catatan guru (skala 1–4). Tidak membuat nilai bila belum ada bukti. Menandai target tercapai. Menentukan tingkat kesulitan berikutnya (< 50 → Dasar, 50–79 → Menengah, ≥ 80 → Lanjutan). |
| `QuizService` | Mulai/lanjut percobaan, menyajikan soal tanpa kunci jawaban (urutan diacak deterministik per percobaan), menilai di server, 2 kesempatan per soal dengan petunjuk, umpan balik membangun, poin & penguasaan saat selesai. |
| `MaterialProgressService` | Status per materi (dimulai/selesai/diulang), durasi belajar dari heartbeat (maks. 60 detik per panggilan). |
| `GamificationService` | Poin usaha (sekali per sumber), lencana berbasis aturan, hari aktif & streak. Tidak ada papan peringkat. |
| `ProgressSummary` | Ringkasan Smart Progress Tracker (statistik, kompetensi, menit per minggu, hari aktif, hasil latihan, target, grafik). |
| `HomeSupportAdvisor` | Saran dukungan di rumah: saran guru lebih dulu, lalu saran yang diturunkan dari data nyata. |
| `LearningStyleService` | Menyimpan gaya belajar (dipakai orang tua & siswa); mengisi kolom lama `preferred_format_id` agar kompatibel. |

### AI Learning Assistant (`app/Services/Ai`)

- `AiAssistant` menerapkan `SafetyGuard` **sebelum** memanggil driver: permintaan diagnosis → penolakan sopan;
  permintaan kunci jawaban → diubah menjadi petunjuk.
- `AiContext` hanya berisi teks materi, pertanyaan, dan petunjuk — **kunci jawaban tidak pernah masuk konteks**,
  sehingga driver eksternal pun tidak bisa membocorkannya (diuji di `AssistantTest`).
- `LocalTutorDriver` (default, tanpa API key): mengenali maksud (sederhanakan, contoh, petunjuk, maksud soal,
  rekomendasi, tanya jawab) dan menyusun jawaban hanya dari materi guru; jujur bila jawabannya tidak ada.
- `OpenAiCompatibleDriver` (opsional): `AI_DRIVER=openai` + `AI_BASE_URL`/`AI_API_KEY`/`AI_MODEL`. Gagal → otomatis
  kembali ke driver lokal.
- Konteks soal hanya diterima dari percobaan milik siswa itu sendiri yang masih berjalan. Rate limit per pengguna.

---

## 4. Perubahan database

Semua migration baru **hanya menambah**. Tidak ada kolom yang diubah tipenya atau dihapus.

**`2026_12_01_000001_create_adaptive_learning_tables`** — tabel baru:
`competencies`, `material_competencies`, `student_format_preferences`, `student_material_progress`, `quizzes`,
`quiz_students`, `quiz_questions`, `quiz_options`, `quiz_attempts`, `quiz_answers`, `competency_mastery`,
`learning_goals`, `achievements`, `student_achievements`, `point_transactions`, `learning_recommendations`,
`ai_conversations`, `ai_messages`.

**`2026_12_01_000002_extend_tables_for_adaptive_learning`** — kolom baru (nullable/default):

| Tabel | Kolom |
|---|---|
| `learning_materials` | `simplified_content`, `steps` (JSON), `difficulty_level`, `estimated_minutes` |
| `student_profiles` | `prefers_simplified_text`, `prefers_step_by_step`, `learning_pace` |
| `accessibility_preferences` | `dyslexia_mode`, `reading_guide`, `tts_rate` |
| `material_access_logs` | `duration_seconds` |
| `learning_progress` | `competency_id`, `next_steps`, `home_support` |

Data migration: menambah format `interactive` dan memindahkan `preferred_format_id` lama ke
`student_format_preferences` (peringkat 1). Migration idempoten (aman dijalankan ulang).

**Diverifikasi di MariaDB 10.11:** instalasi baru + seeder, upgrade dari database berisi data lama (preferensi
lama terpindah, koordinat sekolah tetap utuh), rollback lalu migrate ulang.

---

## 5. Hak akses

| Data | Siswa | Orang tua | Guru | Admin |
|---|---|---|---|---|
| Rekomendasi, latihan, Tanya Inko | milik sendiri | — | — | — |
| Hasil latihan & progres | milik sendiri (bila diizinkan orang tua) | anak sendiri | siswa yang ditugaskan | — |
| Gaya belajar | ubah sendiri | ubah (EduProfile) | lihat bila diizinkan orang tua | — |
| Target belajar | buat & ubah buatannya sendiri | buat & ubah | buat & ubah (siswa ditugaskan) | — |
| Kuis/latihan | kerjakan yang ditugaskan/publik | — | CRUD buatan sendiri; tugaskan hanya ke siswanya | CRUD latihan publik |
| Kompetensi | — | — | buat; ubah buatan sendiri | semua |
| Isi percakapan konsultasi | — | peserta | peserta | tidak bisa membaca |

---

## 6. UI/UX

- Identitas "Langit Ceria" dipertahankan (maskot Inko, tone pastel, ilustrasi `<x-illus>`).
- Navigasi per role disusun ulang; siswa: Beranda · Untukku · Materi · Latihan · Tanya Inko · Tugas ·
  Perkembangan · Targetku · Pencapaian · Riwayat · Gaya belajarku.
- Halaman materi: pilihan cara membaca (lengkap / bahasa sederhana / langkah demi langkah), format alternatif,
  tombol "Tandai selesai", latihan terkait, panel Tanya Inko.
- Aksesibilitas baru: mode ramah disleksia, penggaris baca, kecepatan suara global, text-to-speech di soal/kartu/
  jawaban Inko, speech-to-text (bila browser mendukung), mengurutkan dengan tombol naik/turun sebagai alternatif
  drag-and-drop, mencocokkan dengan dropdown, flashcard via keyboard, grafik selalu disertai tabel/daftar.

---

## 7. Pengujian

`php artisan test` — **65 tes, 358 asersi lulus** di SQLite dan di MariaDB 10.11.

Tes baru: `QuizFlowTest` (kunci jawaban tidak bocor, retry + petunjuk, skor/penguasaan/poin/lencana, mencocokkan &
mengurutkan, flashcard, otorisasi, pembuat kuis), `AdaptiveLearningTest` (gaya belajar, rekomendasi deterministik
dengan alasan, kompetensi lemah & tingkat kesulitan, materi selesai, durasi), `AssistantTest` (tolak diagnosis,
jawaban dari materi, tidak membocorkan jawaban, fallback driver eksternal, konteks tidak bocor ke siswa lain),
`ProgressConnectTest` (catatan guru → penguasaan → target, laporan orang tua, privasi target, kompetensi,
penghapusan peta, preferensi aksesibilitas baru, render halaman guru/admin).

Juga diuji end-to-end di Chromium (Playwright) dengan data demo: alur kuis lengkap, petunjuk, urutkan dengan
keyboard, Tanya Inko di soal, flashcard dengan keyboard, mode disleksia & penggaris baca, tampilan HP 390 px.

**Lingkungan pengujian:** PHP 8.3 dan Node 22 (Laragon Anda memakai PHP 8.1 & Node 18). Composer tetap dikunci ke
platform PHP 8.1.10, Vite tetap 4.5, dan kode tidak memakai fitur PHP 8.2+. Tetap jalankan `setup-laragon.bat`
untuk verifikasi akhir di komputer Anda.

## 8. Keterbatasan yang disengaja

- Tanya Inko mode lokal bukan model bahasa: jawabannya sebatas isi materi yang ditulis guru.
- Speech-to-text hanya di browser yang mendukung Web Speech API (Chrome/Edge/Safari); tombolnya disembunyikan bila tidak.
- Laporan orang tua dicetak/disimpan PDF lewat fitur cetak browser (tanpa library PDF tambahan).
- Seeder demo tidak membuat hasil latihan, poin, atau penguasaan palsu.
