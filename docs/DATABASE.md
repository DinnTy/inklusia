# Kamus Data — `inklusia_db` (Laravel 10)

> **Pembaruan Desember 2026:** tabel & kolom baru untuk adaptive learning serta penghapusan fitur peta sekolah dijelaskan di [`REDESIGN.md`](REDESIGN.md). Isi dokumen di bawah menggambarkan struktur sebelum perombakan.

Dihasilkan dari `docs/database/inklusia_db.sql` (sesuai migration Laravel). PK = Primary Key, FK = Foreign Key, UK = Unique.

## `roles`

Daftar role (admin, guru, orang tua, siswa).

| Kolom | Tipe | Nullable | Default | Kunci / Relasi |
|---|---|---|---|---|
| `id` | BIGINT UNSIGNED | Tidak | — | PK (auto increment) |
| `name` | VARCHAR(50) | Tidak | — | — |
| `slug` | VARCHAR(30) | Tidak | — | UK |
| `description` | VARCHAR(255) | Ya | — | — |
| `created_at` | TIMESTAMP | Ya | — | — |
| `updated_at` | TIMESTAMP | Ya | — | — |

## `users`

Akun pengguna seluruh role.

| Kolom | Tipe | Nullable | Default | Kunci / Relasi |
|---|---|---|---|---|
| `id` | BIGINT UNSIGNED | Tidak | — | PK (auto increment) |
| `role_id` | BIGINT UNSIGNED | Tidak | — | FK → roles.id (ON DELETE RESTRICT) |
| `name` | VARCHAR(120) | Tidak | — | — |
| `email` | VARCHAR(150) | Tidak | — | UK |
| `phone` | VARCHAR(20) | Ya | — | — |
| `email_verified_at` | TIMESTAMP | Ya | — | — |
| `password` | VARCHAR(255) | Tidak | — | — |
| `status` | ENUM('active','pending','suspended') | Tidak | 'active' | — |
| `last_login_at` | TIMESTAMP | Ya | — | — |
| `remember_token` | VARCHAR(100) | Ya | — | — |
| `created_at` | TIMESTAMP | Ya | — | — |
| `updated_at` | TIMESTAMP | Ya | — | — |

Index tambahan: `INDEX(role_id, status)`

## `password_reset_tokens`

Token reset kata sandi (bawaan Laravel 10).

| Kolom | Tipe | Nullable | Default | Kunci / Relasi |
|---|---|---|---|---|
| `email` | VARCHAR(255) | Tidak | — | PK |
| `token` | VARCHAR(255) | Tidak | — | — |
| `created_at` | TIMESTAMP | Ya | — | — |

## `sessions`

Sesi login (dipakai bila SESSION_DRIVER=database).

| Kolom | Tipe | Nullable | Default | Kunci / Relasi |
|---|---|---|---|---|
| `id` | VARCHAR(255) | Tidak | — | PK |
| `user_id` | BIGINT UNSIGNED | Ya | — | — |
| `ip_address` | VARCHAR(45) | Ya | — | — |
| `user_agent` | TEXT | Ya | — | — |
| `payload` | LONGTEXT | Tidak | — | — |
| `last_activity` | INT | Tidak | — | — |

Index tambahan: `INDEX(user_id)`, `INDEX(last_activity)`

## `cache`

Cache (dipakai bila CACHE_DRIVER=database).

| Kolom | Tipe | Nullable | Default | Kunci / Relasi |
|---|---|---|---|---|
| `key` | VARCHAR(255) | Tidak | — | PK |
| `value` | MEDIUMTEXT | Tidak | — | — |
| `expiration` | INT | Tidak | — | — |

## `cache_locks`

Lock cache.

| Kolom | Tipe | Nullable | Default | Kunci / Relasi |
|---|---|---|---|---|
| `key` | VARCHAR(255) | Tidak | — | PK |
| `owner` | VARCHAR(255) | Tidak | — | — |
| `expiration` | INT | Tidak | — | — |

## `jobs`

Antrean job.

| Kolom | Tipe | Nullable | Default | Kunci / Relasi |
|---|---|---|---|---|
| `id` | BIGINT UNSIGNED | Tidak | — | PK (auto increment) |
| `queue` | VARCHAR(255) | Tidak | — | — |
| `payload` | LONGTEXT | Tidak | — | — |
| `attempts` | TINYINT UNSIGNED | Tidak | — | — |
| `reserved_at` | INT UNSIGNED | Ya | — | — |
| `available_at` | INT UNSIGNED | Tidak | — | — |
| `created_at` | INT UNSIGNED | Tidak | — | — |

Index tambahan: `INDEX(queue)`

## `job_batches`

Batch job.

| Kolom | Tipe | Nullable | Default | Kunci / Relasi |
|---|---|---|---|---|
| `id` | VARCHAR(255) | Tidak | — | PK |
| `name` | VARCHAR(255) | Tidak | — | — |
| `total_jobs` | INT | Tidak | — | — |
| `pending_jobs` | INT | Tidak | — | — |
| `failed_jobs` | INT | Tidak | — | — |
| `failed_job_ids` | LONGTEXT | Tidak | — | — |
| `options` | MEDIUMTEXT | Ya | — | — |
| `cancelled_at` | INT | Ya | — | — |
| `created_at` | INT | Tidak | — | — |
| `finished_at` | INT | Ya | — | — |

## `failed_jobs`

Job gagal.

| Kolom | Tipe | Nullable | Default | Kunci / Relasi |
|---|---|---|---|---|
| `id` | BIGINT UNSIGNED | Tidak | — | PK (auto increment) |
| `uuid` | VARCHAR(255) | Tidak | — | UK |
| `connection` | TEXT | Tidak | — | — |
| `queue` | TEXT | Tidak | — | — |
| `payload` | LONGTEXT | Tidak | — | — |
| `exception` | LONGTEXT | Tidak | — | — |
| `failed_at` | TIMESTAMP | Tidak | CURRENT_TIMESTAMP | — |

## `personal_access_tokens`

Token API Laravel Sanctum 3.

| Kolom | Tipe | Nullable | Default | Kunci / Relasi |
|---|---|---|---|---|
| `id` | BIGINT UNSIGNED | Tidak | — | PK (auto increment) |
| `tokenable_type` | VARCHAR(255) | Tidak | — | — |
| `tokenable_id` | BIGINT UNSIGNED | Tidak | — | — |
| `name` | TEXT | Tidak | — | — |
| `token` | VARCHAR(64) | Tidak | — | UK |
| `abilities` | TEXT | Ya | — | — |
| `last_used_at` | TIMESTAMP | Ya | — | — |
| `expires_at` | TIMESTAMP | Ya | — | — |
| `created_at` | TIMESTAMP | Ya | — | — |
| `updated_at` | TIMESTAMP | Ya | — | — |

Index tambahan: `INDEX(tokenable_type, tokenable_id)`, `INDEX(expires_at)`

## `schools`

Data sekolah (input & verifikasi admin).

| Kolom | Tipe | Nullable | Default | Kunci / Relasi |
|---|---|---|---|---|
| `id` | BIGINT UNSIGNED | Tidak | — | PK (auto increment) |
| `name` | VARCHAR(150) | Tidak | — | — |
| `slug` | VARCHAR(170) | Tidak | — | UK |
| `npsn` | VARCHAR(8) | Ya | — | UK |
| `education_level` | ENUM('paud','sd','smp','sma','smk','slb') | Tidak | — | — |
| `ownership` | ENUM('negeri','swasta') | Ya | — | — |
| `address` | VARCHAR(255) | Tidak | — | — |
| `district` | VARCHAR(100) | Ya | — | — |
| `city` | VARCHAR(100) | Tidak | — | — |
| `province` | VARCHAR(100) | Tidak | — | — |
| `postal_code` | VARCHAR(10) | Ya | — | — |
| `latitude` | DECIMAL(10,7) | Tidak | — | — |
| `longitude` | DECIMAL(10,7) | Tidak | — | — |
| `phone` | VARCHAR(30) | Ya | — | — |
| `email` | VARCHAR(150) | Ya | — | — |
| `website` | VARCHAR(255) | Ya | — | — |
| `description` | TEXT | Ya | — | — |
| `accessibility_notes` | TEXT | Ya | — | — |
| `verification_status` | ENUM('pending','verified','rejected') | Tidak | 'pending' | — |
| `verified_at` | TIMESTAMP | Ya | — | — |
| `verified_by` | BIGINT UNSIGNED | Ya | — | FK → users.id (ON DELETE SET NULL) |
| `created_by` | BIGINT UNSIGNED | Ya | — | FK → users.id (ON DELETE SET NULL) |
| `created_at` | TIMESTAMP | Ya | — | — |
| `updated_at` | TIMESTAMP | Ya | — | — |

Index tambahan: `INDEX(province, city)`, `INDEX(education_level)`, `INDEX(verification_status)`, `INDEX(name)`

## `facilities`

Master fasilitas pendukung disabilitas.

| Kolom | Tipe | Nullable | Default | Kunci / Relasi |
|---|---|---|---|---|
| `id` | BIGINT UNSIGNED | Tidak | — | PK (auto increment) |
| `name` | VARCHAR(100) | Tidak | — | UK |
| `slug` | VARCHAR(120) | Tidak | — | UK |
| `icon` | VARCHAR(50) | Ya | — | — |
| `description` | VARCHAR(255) | Ya | — | — |
| `created_at` | TIMESTAMP | Ya | — | — |
| `updated_at` | TIMESTAMP | Ya | — | — |

## `support_services`

Master layanan pendidikan/pendukung.

| Kolom | Tipe | Nullable | Default | Kunci / Relasi |
|---|---|---|---|---|
| `id` | BIGINT UNSIGNED | Tidak | — | PK (auto increment) |
| `name` | VARCHAR(100) | Tidak | — | UK |
| `slug` | VARCHAR(120) | Tidak | — | UK |
| `icon` | VARCHAR(50) | Ya | — | — |
| `description` | VARCHAR(255) | Ya | — | — |
| `created_at` | TIMESTAMP | Ya | — | — |
| `updated_at` | TIMESTAMP | Ya | — | — |

## `school_facilities`

Pivot sekolah ↔ fasilitas.

| Kolom | Tipe | Nullable | Default | Kunci / Relasi |
|---|---|---|---|---|
| `id` | BIGINT UNSIGNED | Tidak | — | PK (auto increment) |
| `school_id` | BIGINT UNSIGNED | Tidak | — | FK → schools.id (ON DELETE CASCADE) |
| `facility_id` | BIGINT UNSIGNED | Tidak | — | FK → facilities.id (ON DELETE CASCADE) |
| `notes` | VARCHAR(255) | Ya | — | — |
| `created_at` | TIMESTAMP | Ya | — | — |
| `updated_at` | TIMESTAMP | Ya | — | — |

Index tambahan: `UNIQUE(school_id, facility_id)`

## `school_services`

Pivot sekolah ↔ layanan.

| Kolom | Tipe | Nullable | Default | Kunci / Relasi |
|---|---|---|---|---|
| `id` | BIGINT UNSIGNED | Tidak | — | PK (auto increment) |
| `school_id` | BIGINT UNSIGNED | Tidak | — | FK → schools.id (ON DELETE CASCADE) |
| `support_service_id` | BIGINT UNSIGNED | Tidak | — | FK → support_services.id (ON DELETE CASCADE) |
| `notes` | VARCHAR(255) | Ya | — | — |
| `created_at` | TIMESTAMP | Ya | — | — |
| `updated_at` | TIMESTAMP | Ya | — | — |

Index tambahan: `UNIQUE(school_id, support_service_id)`

## `school_verifications`

Riwayat verifikasi sekolah (audit).

| Kolom | Tipe | Nullable | Default | Kunci / Relasi |
|---|---|---|---|---|
| `id` | BIGINT UNSIGNED | Tidak | — | PK (auto increment) |
| `school_id` | BIGINT UNSIGNED | Tidak | — | FK → schools.id (ON DELETE CASCADE) |
| `admin_id` | BIGINT UNSIGNED | Ya | — | FK → users.id (ON DELETE SET NULL) |
| `status` | ENUM('pending','verified','rejected') | Tidak | — | — |
| `notes` | TEXT | Ya | — | — |
| `source` | VARCHAR(255) | Ya | — | — |
| `created_at` | TIMESTAMP | Ya | — | — |
| `updated_at` | TIMESTAMP | Ya | — | — |

Index tambahan: `INDEX(school_id, created_at)`

## `parent_profiles`

Profil orang tua (1:1 users).

| Kolom | Tipe | Nullable | Default | Kunci / Relasi |
|---|---|---|---|---|
| `id` | BIGINT UNSIGNED | Tidak | — | PK (auto increment) |
| `user_id` | BIGINT UNSIGNED | Tidak | — | UK; FK → users.id (ON DELETE CASCADE) |
| `address` | VARCHAR(255) | Ya | — | — |
| `city` | VARCHAR(100) | Ya | — | — |
| `preferred_contact` | ENUM('platform','email','phone') | Tidak | 'platform' | — |
| `created_at` | TIMESTAMP | Ya | — | — |
| `updated_at` | TIMESTAMP | Ya | — | — |

## `teacher_profiles`

Profil guru & sekolah tempat mengajar (1:1 users).

| Kolom | Tipe | Nullable | Default | Kunci / Relasi |
|---|---|---|---|---|
| `id` | BIGINT UNSIGNED | Tidak | — | PK (auto increment) |
| `user_id` | BIGINT UNSIGNED | Tidak | — | UK; FK → users.id (ON DELETE CASCADE) |
| `school_id` | BIGINT UNSIGNED | Ya | — | FK → schools.id (ON DELETE SET NULL) |
| `nip` | VARCHAR(30) | Ya | — | — |
| `specialization` | VARCHAR(150) | Ya | — | — |
| `bio` | TEXT | Ya | — | — |
| `created_at` | TIMESTAMP | Ya | — | — |
| `updated_at` | TIMESTAMP | Ya | — | — |

## `learning_formats`

Referensi format: teks, PDF, gambar, audio, video.

| Kolom | Tipe | Nullable | Default | Kunci / Relasi |
|---|---|---|---|---|
| `id` | BIGINT UNSIGNED | Tidak | — | PK (auto increment) |
| `code` | VARCHAR(20) | Tidak | — | UK |
| `name` | VARCHAR(50) | Tidak | — | — |
| `icon` | VARCHAR(50) | Ya | — | — |
| `created_at` | TIMESTAMP | Ya | — | — |
| `updated_at` | TIMESTAMP | Ya | — | — |

## `learning_needs`

Master kebutuhan dukungan belajar (non-medis).

| Kolom | Tipe | Nullable | Default | Kunci / Relasi |
|---|---|---|---|---|
| `id` | BIGINT UNSIGNED | Tidak | — | PK (auto increment) |
| `name` | VARCHAR(100) | Tidak | — | UK |
| `slug` | VARCHAR(120) | Tidak | — | UK |
| `icon` | VARCHAR(50) | Ya | — | — |
| `description` | VARCHAR(255) | Ya | — | — |
| `created_at` | TIMESTAMP | Ya | — | — |
| `updated_at` | TIMESTAMP | Ya | — | — |

## `student_profiles`

EduProfile siswa, dikelola orang tua; berisi preferensi & persetujuan data.

| Kolom | Tipe | Nullable | Default | Kunci / Relasi |
|---|---|---|---|---|
| `id` | BIGINT UNSIGNED | Tidak | — | PK (auto increment) |
| `parent_id` | BIGINT UNSIGNED | Tidak | — | FK → users.id (ON DELETE CASCADE) |
| `user_id` | BIGINT UNSIGNED | Ya | — | UK; FK → users.id (ON DELETE SET NULL) |
| `school_id` | BIGINT UNSIGNED | Ya | — | FK → schools.id (ON DELETE SET NULL) |
| `full_name` | VARCHAR(120) | Tidak | — | — |
| `nickname` | VARCHAR(50) | Ya | — | — |
| `birth_date` | DATE | Ya | — | — |
| `education_level` | ENUM('paud','sd','smp','sma','smk','slb') | Tidak | — | — |
| `grade` | VARCHAR(20) | Ya | — | — |
| `preferred_format_id` | BIGINT UNSIGNED | Ya | — | FK → learning_formats.id (ON DELETE SET NULL) |
| `communication_preferences` | TEXT | Ya | — | — |
| `support_notes` | TEXT | Ya | — | — |
| `share_preferences_with_teacher` | TINYINT(1) | Tidak | 0 | — |
| `share_progress_with_student` | TINYINT(1) | Tidak | 1 | — |
| `consent_given_at` | TIMESTAMP | Ya | — | — |
| `created_at` | TIMESTAMP | Ya | — | — |
| `updated_at` | TIMESTAMP | Ya | — | — |

Index tambahan: `INDEX(education_level)`

## `student_learning_needs`

Pivot siswa ↔ kebutuhan belajar (profil kebutuhan belajar).

| Kolom | Tipe | Nullable | Default | Kunci / Relasi |
|---|---|---|---|---|
| `id` | BIGINT UNSIGNED | Tidak | — | PK (auto increment) |
| `student_profile_id` | BIGINT UNSIGNED | Tidak | — | FK → student_profiles.id (ON DELETE CASCADE) |
| `learning_need_id` | BIGINT UNSIGNED | Tidak | — | FK → learning_needs.id (ON DELETE CASCADE) |
| `notes` | VARCHAR(255) | Ya | — | — |
| `created_at` | TIMESTAMP | Ya | — | — |
| `updated_at` | TIMESTAMP | Ya | — | — |

Index tambahan: `UNIQUE(student_profile_id, learning_need_id)`

## `student_teacher_assignments`

Penugasan guru ke siswa — dasar seluruh otorisasi guru.

| Kolom | Tipe | Nullable | Default | Kunci / Relasi |
|---|---|---|---|---|
| `id` | BIGINT UNSIGNED | Tidak | — | PK (auto increment) |
| `student_profile_id` | BIGINT UNSIGNED | Tidak | — | FK → student_profiles.id (ON DELETE CASCADE) |
| `teacher_id` | BIGINT UNSIGNED | Tidak | — | FK → users.id (ON DELETE CASCADE) |
| `subject` | VARCHAR(100) | Ya | — | — |
| `is_active` | TINYINT(1) | Tidak | 1 | — |
| `assigned_by` | BIGINT UNSIGNED | Ya | — | FK → users.id (ON DELETE SET NULL) |
| `created_at` | TIMESTAMP | Ya | — | — |
| `updated_at` | TIMESTAMP | Ya | — | — |

Index tambahan: `UNIQUE(student_profile_id, teacher_id)`, `INDEX(teacher_id, is_active)`

## `accessibility_preferences`

Preferensi aksesibilitas per akun (1:1 users).

| Kolom | Tipe | Nullable | Default | Kunci / Relasi |
|---|---|---|---|---|
| `id` | BIGINT UNSIGNED | Tidak | — | PK (auto increment) |
| `user_id` | BIGINT UNSIGNED | Tidak | — | UK; FK → users.id (ON DELETE CASCADE) |
| `font_scale` | SMALLINT UNSIGNED | Tidak | 100 | — |
| `high_contrast` | TINYINT(1) | Tidak | 0 | — |
| `text_spacing` | ENUM('normal','wide') | Tidak | 'normal' | — |
| `readable_font` | TINYINT(1) | Tidak | 0 | — |
| `underline_links` | TINYINT(1) | Tidak | 0 | — |
| `reduce_motion` | TINYINT(1) | Tidak | 0 | — |
| `created_at` | TIMESTAMP | Ya | — | — |
| `updated_at` | TIMESTAMP | Ya | — | — |

## `learning_categories`

Kategori materi.

| Kolom | Tipe | Nullable | Default | Kunci / Relasi |
|---|---|---|---|---|
| `id` | BIGINT UNSIGNED | Tidak | — | PK (auto increment) |
| `name` | VARCHAR(100) | Tidak | — | UK |
| `slug` | VARCHAR(120) | Tidak | — | UK |
| `icon` | VARCHAR(50) | Ya | — | — |
| `description` | VARCHAR(255) | Ya | — | — |
| `created_at` | TIMESTAMP | Ya | — | — |
| `updated_at` | TIMESTAMP | Ya | — | — |

## `learning_materials`

Materi pembelajaran.

| Kolom | Tipe | Nullable | Default | Kunci / Relasi |
|---|---|---|---|---|
| `id` | BIGINT UNSIGNED | Tidak | — | PK (auto increment) |
| `author_id` | BIGINT UNSIGNED | Ya | — | FK → users.id (ON DELETE SET NULL) |
| `learning_category_id` | BIGINT UNSIGNED | Ya | — | FK → learning_categories.id (ON DELETE SET NULL) |
| `title` | VARCHAR(180) | Tidak | — | — |
| `slug` | VARCHAR(200) | Tidak | — | UK |
| `subject` | VARCHAR(100) | Tidak | — | — |
| `education_level` | ENUM('umum','paud','sd','smp','sma','smk','slb') | Tidak | 'umum' | — |
| `description` | TEXT | Ya | — | — |
| `content` | LONGTEXT | Ya | — | — |
| `visibility` | ENUM('public','assigned') | Tidak | 'assigned' | — |
| `is_published` | TINYINT(1) | Tidak | 0 | — |
| `published_at` | TIMESTAMP | Ya | — | — |
| `created_at` | TIMESTAMP | Ya | — | — |
| `updated_at` | TIMESTAMP | Ya | — | — |

Index tambahan: `INDEX(visibility, is_published)`, `INDEX(subject, education_level)`

## `material_learning_needs`

Pengelompokan materi berdasarkan kebutuhan belajar (pivot materi ↔ learning_needs).

| Kolom | Tipe | Nullable | Default | Kunci / Relasi |
|---|---|---|---|---|
| `id` | BIGINT UNSIGNED | Tidak | — | PK (auto increment) |
| `learning_material_id` | BIGINT UNSIGNED | Tidak | — | FK → learning_materials.id (ON DELETE CASCADE) |
| `learning_need_id` | BIGINT UNSIGNED | Tidak | — | FK → learning_needs.id (ON DELETE CASCADE) |
| `created_at` | TIMESTAMP | Ya | — | — |
| `updated_at` | TIMESTAMP | Ya | — | — |

Index tambahan: `UNIQUE(learning_material_id, learning_need_id)`

## `material_formats`

Representasi format per materi (file/URL/caption/alt text/transkrip).

| Kolom | Tipe | Nullable | Default | Kunci / Relasi |
|---|---|---|---|---|
| `id` | BIGINT UNSIGNED | Tidak | — | PK (auto increment) |
| `learning_material_id` | BIGINT UNSIGNED | Tidak | — | FK → learning_materials.id (ON DELETE CASCADE) |
| `learning_format_id` | BIGINT UNSIGNED | Tidak | — | FK → learning_formats.id (ON DELETE RESTRICT) |
| `file_path` | VARCHAR(255) | Ya | — | — |
| `original_name` | VARCHAR(255) | Ya | — | — |
| `mime_type` | VARCHAR(100) | Ya | — | — |
| `file_size` | BIGINT UNSIGNED | Ya | — | — |
| `external_url` | VARCHAR(255) | Ya | — | — |
| `caption_path` | VARCHAR(255) | Ya | — | — |
| `alt_text` | VARCHAR(255) | Ya | — | — |
| `transcript` | TEXT | Ya | — | — |
| `created_at` | TIMESTAMP | Ya | — | — |
| `updated_at` | TIMESTAMP | Ya | — | — |

Index tambahan: `UNIQUE(learning_material_id, learning_format_id)`

## `student_enrollments`

Pendaftaran siswa pada materi (materi khusus siswa tertentu).

| Kolom | Tipe | Nullable | Default | Kunci / Relasi |
|---|---|---|---|---|
| `id` | BIGINT UNSIGNED | Tidak | — | PK (auto increment) |
| `learning_material_id` | BIGINT UNSIGNED | Tidak | — | FK → learning_materials.id (ON DELETE CASCADE) |
| `student_profile_id` | BIGINT UNSIGNED | Tidak | — | FK → student_profiles.id (ON DELETE CASCADE) |
| `created_at` | TIMESTAMP | Ya | — | — |
| `updated_at` | TIMESTAMP | Ya | — | — |

Index tambahan: `UNIQUE(learning_material_id, student_profile_id)`

## `material_access_logs`

Riwayat akses materi oleh siswa.

| Kolom | Tipe | Nullable | Default | Kunci / Relasi |
|---|---|---|---|---|
| `id` | BIGINT UNSIGNED | Tidak | — | PK (auto increment) |
| `learning_material_id` | BIGINT UNSIGNED | Tidak | — | FK → learning_materials.id (ON DELETE CASCADE) |
| `student_profile_id` | BIGINT UNSIGNED | Tidak | — | FK → student_profiles.id (ON DELETE CASCADE) |
| `learning_format_id` | BIGINT UNSIGNED | Ya | — | FK → learning_formats.id (ON DELETE SET NULL) |
| `accessed_at` | TIMESTAMP | Tidak | CURRENT_TIMESTAMP | — |

Index tambahan: `INDEX(student_profile_id, accessed_at)`, `INDEX(accessed_at)`

## `learning_activities`

Aktivitas/tugas dari guru.

| Kolom | Tipe | Nullable | Default | Kunci / Relasi |
|---|---|---|---|---|
| `id` | BIGINT UNSIGNED | Tidak | — | PK (auto increment) |
| `teacher_id` | BIGINT UNSIGNED | Tidak | — | FK → users.id (ON DELETE CASCADE) |
| `learning_material_id` | BIGINT UNSIGNED | Ya | — | FK → learning_materials.id (ON DELETE SET NULL) |
| `title` | VARCHAR(180) | Tidak | — | — |
| `instructions` | TEXT | Tidak | — | — |
| `type` | ENUM('task','reflection','practice') | Tidak | 'task' | — |
| `response_format` | ENUM('any','text','file') | Tidak | 'any' | — |
| `due_at` | DATETIME | Ya | — | — |
| `max_score` | SMALLINT UNSIGNED | Tidak | 100 | — |
| `created_at` | TIMESTAMP | Ya | — | — |
| `updated_at` | TIMESTAMP | Ya | — | — |

Index tambahan: `INDEX(teacher_id, due_at)`

## `activity_assignments`

Siswa penerima aktivitas.

| Kolom | Tipe | Nullable | Default | Kunci / Relasi |
|---|---|---|---|---|
| `id` | BIGINT UNSIGNED | Tidak | — | PK (auto increment) |
| `learning_activity_id` | BIGINT UNSIGNED | Tidak | — | FK → learning_activities.id (ON DELETE CASCADE) |
| `student_profile_id` | BIGINT UNSIGNED | Tidak | — | FK → student_profiles.id (ON DELETE CASCADE) |
| `created_at` | TIMESTAMP | Ya | — | — |
| `updated_at` | TIMESTAMP | Ya | — | — |

Index tambahan: `UNIQUE(learning_activity_id, student_profile_id)`

## `learning_submissions`

Jawaban siswa + evaluasi guru.

| Kolom | Tipe | Nullable | Default | Kunci / Relasi |
|---|---|---|---|---|
| `id` | BIGINT UNSIGNED | Tidak | — | PK (auto increment) |
| `learning_activity_id` | BIGINT UNSIGNED | Tidak | — | FK → learning_activities.id (ON DELETE CASCADE) |
| `student_profile_id` | BIGINT UNSIGNED | Tidak | — | FK → student_profiles.id (ON DELETE CASCADE) |
| `answer` | TEXT | Ya | — | — |
| `file_path` | VARCHAR(255) | Ya | — | — |
| `original_name` | VARCHAR(255) | Ya | — | — |
| `status` | ENUM('submitted','needs_revision','completed') | Tidak | 'submitted' | — |
| `score` | SMALLINT UNSIGNED | Ya | — | — |
| `feedback` | TEXT | Ya | — | — |
| `submitted_at` | TIMESTAMP | Tidak | CURRENT_TIMESTAMP | — |
| `reviewed_at` | TIMESTAMP | Ya | — | — |
| `reviewed_by` | BIGINT UNSIGNED | Ya | — | FK → users.id (ON DELETE SET NULL) |
| `created_at` | TIMESTAMP | Ya | — | — |
| `updated_at` | TIMESTAMP | Ya | — | — |

Index tambahan: `UNIQUE(learning_activity_id, student_profile_id)`, `INDEX(student_profile_id, status)`

## `learning_progress`

Catatan progres pembelajaran (skala 1–4 individual, tanpa peringkat).

| Kolom | Tipe | Nullable | Default | Kunci / Relasi |
|---|---|---|---|---|
| `id` | BIGINT UNSIGNED | Tidak | — | PK (auto increment) |
| `student_profile_id` | BIGINT UNSIGNED | Tidak | — | FK → student_profiles.id (ON DELETE CASCADE) |
| `teacher_id` | BIGINT UNSIGNED | Ya | — | FK → users.id (ON DELETE SET NULL) |
| `subject` | VARCHAR(100) | Tidak | — | — |
| `title` | VARCHAR(180) | Tidak | — | — |
| `note` | TEXT | Tidak | — | — |
| `achievement_level` | TINYINT UNSIGNED | Tidak | 2 | — |
| `observed_on` | DATE | Tidak | — | — |
| `visible_to_parent` | TINYINT(1) | Tidak | 1 | — |
| `visible_to_student` | TINYINT(1) | Tidak | 0 | — |
| `created_at` | TIMESTAMP | Ya | — | — |
| `updated_at` | TIMESTAMP | Ya | — | — |

Index tambahan: `INDEX(student_profile_id, observed_on)`

## `consultations`

Konsultasi orang tua–guru, termasuk usulan & jadwal pertemuan.

| Kolom | Tipe | Nullable | Default | Kunci / Relasi |
|---|---|---|---|---|
| `id` | BIGINT UNSIGNED | Tidak | — | PK (auto increment) |
| `parent_id` | BIGINT UNSIGNED | Tidak | — | FK → users.id (ON DELETE CASCADE) |
| `teacher_id` | BIGINT UNSIGNED | Tidak | — | FK → users.id (ON DELETE CASCADE) |
| `student_profile_id` | BIGINT UNSIGNED | Tidak | — | FK → student_profiles.id (ON DELETE CASCADE) |
| `subject` | VARCHAR(180) | Tidak | — | — |
| `status` | ENUM('pending','active','closed') | Tidak | 'pending' | — |
| `preferred_at` | DATETIME | Ya | — | — |
| `scheduled_at` | DATETIME | Ya | — | — |
| `meeting_mode` | ENUM('online','offline','chat') | Ya | — | — |
| `meeting_location` | VARCHAR(255) | Ya | — | — |
| `last_message_at` | TIMESTAMP | Ya | — | — |
| `created_at` | TIMESTAMP | Ya | — | — |
| `updated_at` | TIMESTAMP | Ya | — | — |

Index tambahan: `INDEX(parent_id, status)`, `INDEX(teacher_id, status)`, `INDEX(scheduled_at)`

## `consultation_messages`

Pesan dalam konsultasi.

| Kolom | Tipe | Nullable | Default | Kunci / Relasi |
|---|---|---|---|---|
| `id` | BIGINT UNSIGNED | Tidak | — | PK (auto increment) |
| `consultation_id` | BIGINT UNSIGNED | Tidak | — | FK → consultations.id (ON DELETE CASCADE) |
| `sender_id` | BIGINT UNSIGNED | Tidak | — | FK → users.id (ON DELETE CASCADE) |
| `body` | TEXT | Tidak | — | — |
| `read_at` | TIMESTAMP | Ya | — | — |
| `created_at` | TIMESTAMP | Ya | — | — |
| `updated_at` | TIMESTAMP | Ya | — | — |

Index tambahan: `INDEX(consultation_id, created_at)`

## `notifications`

Notifikasi database (bawaan Laravel).

| Kolom | Tipe | Nullable | Default | Kunci / Relasi |
|---|---|---|---|---|
| `id` | CHAR(36) | Tidak | — | PK |
| `type` | VARCHAR(255) | Tidak | — | — |
| `notifiable_type` | VARCHAR(255) | Tidak | — | — |
| `notifiable_id` | BIGINT UNSIGNED | Tidak | — | — |
| `data` | TEXT | Tidak | — | — |
| `read_at` | TIMESTAMP | Ya | — | — |
| `created_at` | TIMESTAMP | Ya | — | — |
| `updated_at` | TIMESTAMP | Ya | — | — |

Index tambahan: `INDEX(notifiable_type, notifiable_id)`

## `site_contents`

Konten landing page yang dapat diubah admin.

| Kolom | Tipe | Nullable | Default | Kunci / Relasi |
|---|---|---|---|---|
| `id` | BIGINT UNSIGNED | Tidak | — | PK (auto increment) |
| `key` | VARCHAR(60) | Tidak | — | UK |
| `label` | VARCHAR(100) | Tidak | — | — |
| `title` | VARCHAR(255) | Ya | — | — |
| `body` | TEXT | Ya | — | — |
| `is_active` | TINYINT(1) | Tidak | 1 | — |
| `updated_by` | BIGINT UNSIGNED | Ya | — | FK → users.id (ON DELETE SET NULL) |
| `created_at` | TIMESTAMP | Ya | — | — |
| `updated_at` | TIMESTAMP | Ya | — | — |

## `activity_logs`

Log aktivitas sistem untuk laporan admin.

| Kolom | Tipe | Nullable | Default | Kunci / Relasi |
|---|---|---|---|---|
| `id` | BIGINT UNSIGNED | Tidak | — | PK (auto increment) |
| `user_id` | BIGINT UNSIGNED | Ya | — | FK → users.id (ON DELETE SET NULL) |
| `action` | VARCHAR(60) | Tidak | — | — |
| `subject_type` | VARCHAR(100) | Ya | — | — |
| `subject_id` | BIGINT UNSIGNED | Ya | — | — |
| `description` | VARCHAR(255) | Tidak | — | — |
| `ip_address` | VARCHAR(45) | Ya | — | — |
| `created_at` | TIMESTAMP | Tidak | CURRENT_TIMESTAMP | — |

Index tambahan: `INDEX(action)`, `INDEX(created_at)`, `INDEX(subject_type, subject_id)`

## `migrations`

Riwayat migration Laravel.

| Kolom | Tipe | Nullable | Default | Kunci / Relasi |
|---|---|---|---|---|
| `id` | INT UNSIGNED | Tidak | — | PK (auto increment) |
| `migration` | VARCHAR(255) | Tidak | — | — |
| `batch` | INT | Tidak | — | — |
