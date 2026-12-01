# ERD — Database `inklusia_db` (INKLUSIA, Laravel 10)

> **Pembaruan Desember 2026:** tabel & kolom baru untuk adaptive learning serta penghapusan fitur peta sekolah dijelaskan di [`REDESIGN.md`](REDESIGN.md). Isi dokumen di bawah menggambarkan struktur sebelum perombakan.

Diagram di bawah menggunakan **Mermaid** (tampil otomatis di GitHub, GitLab, dan VS Code dengan ekstensi *Markdown Preview Mermaid Support*).
Versi interaktif: buka `docs/erd.html` di browser (memerlukan internet untuk memuat Mermaid dari CDN).

```mermaid
erDiagram
    roles ||--o{ users : "memiliki"
    users ||--o| parent_profiles : "profil orang tua"
    users ||--o| teacher_profiles : "profil guru"
    users ||--o| accessibility_preferences : "preferensi a11y"
    schools ||--o{ teacher_profiles : "tempat mengajar"

    users ||--o{ student_profiles : "orang tua (parent_id)"
    users |o--o| student_profiles : "akun login siswa (user_id)"
    schools |o--o{ student_profiles : "sekolah siswa"
    learning_formats |o--o{ student_profiles : "format favorit"

    student_profiles ||--o{ student_learning_needs : ""
    learning_needs ||--o{ student_learning_needs : ""

    student_profiles ||--o{ student_teacher_assignments : ""
    users ||--o{ student_teacher_assignments : "guru (teacher_id)"

    schools ||--o{ school_facilities : ""
    facilities ||--o{ school_facilities : ""
    schools ||--o{ school_services : ""
    support_services ||--o{ school_services : ""
    schools ||--o{ school_verifications : "riwayat verifikasi"
    users |o--o{ school_verifications : "admin"

    learning_categories |o--o{ learning_materials : ""
    users |o--o{ learning_materials : "pembuat (author_id)"
    learning_materials ||--o{ material_learning_needs : "dikelompokkan"
    learning_needs ||--o{ material_learning_needs : ""
    learning_materials ||--o{ material_formats : "representasi format"
    learning_formats ||--o{ material_formats : ""
    learning_materials ||--o{ student_enrollments : ""
    student_profiles ||--o{ student_enrollments : ""
    learning_materials ||--o{ material_access_logs : ""
    student_profiles ||--o{ material_access_logs : ""

    users ||--o{ learning_activities : "guru"
    learning_materials |o--o{ learning_activities : "materi terkait"
    learning_activities ||--o{ activity_assignments : ""
    student_profiles ||--o{ activity_assignments : ""
    learning_activities ||--o{ learning_submissions : ""
    student_profiles ||--o{ learning_submissions : ""

    student_profiles ||--o{ learning_progress : ""
    users |o--o{ learning_progress : "guru"

    users ||--o{ consultations : "orang tua / guru"
    student_profiles ||--o{ consultations : ""
    consultations ||--o{ consultation_messages : ""
    users ||--o{ consultation_messages : "pengirim"

    users ||--o{ notifications : "notifiable (morph)"
    users |o--o{ activity_logs : ""
    users |o--o{ site_contents : "diubah oleh"

    roles {
        bigint id PK
        varchar slug UK
        varchar name
    }
    users {
        bigint id PK
        bigint role_id FK
        varchar email UK
        varchar password
        enum status
    }
    student_profiles {
        bigint id PK
        bigint parent_id FK
        bigint user_id FK "nullable, unique"
        bigint school_id FK
        bigint preferred_format_id FK
        bool share_preferences_with_teacher
        bool share_progress_with_student
    }
    schools {
        bigint id PK
        varchar slug UK
        char npsn UK
        enum education_level
        decimal latitude
        decimal longitude
        enum verification_status
    }
    learning_materials {
        bigint id PK
        bigint author_id FK
        bigint learning_category_id FK
        enum visibility
        bool is_published
    }
    material_formats {
        bigint id PK
        bigint learning_material_id FK
        bigint learning_format_id FK
        varchar file_path
        varchar external_url
        varchar caption_path
    }
    consultations {
        bigint id PK
        bigint parent_id FK
        bigint teacher_id FK
        bigint student_profile_id FK
        enum status
        datetime preferred_at "usulan orang tua"
        datetime scheduled_at "jadwal dari guru"
        enum meeting_mode
        varchar meeting_location
    }
    learning_progress {
        bigint id PK
        bigint student_profile_id FK
        bigint teacher_id FK
        tinyint achievement_level
        date observed_on
    }
```

## Kardinalitas utama

| Relasi | Jenis | Implementasi |
|---|---|---|
| roles → users | one-to-many | `users.role_id` |
| users → parent_profiles / teacher_profiles / accessibility_preferences | one-to-one | kolom `user_id` UNIQUE |
| orang tua → student_profiles | one-to-many | `student_profiles.parent_id` |
| akun siswa → student_profiles | one-to-one (opsional) | `student_profiles.user_id` UNIQUE NULL |
| schools → teacher_profiles | one-to-many | `teacher_profiles.school_id` (menggantikan `school_teacher_assignments`) |
| student_profiles ↔ guru | many-to-many | `student_teacher_assignments` (+ `subject`, `is_active`, `assigned_by`) |
| schools ↔ facilities | many-to-many | `school_facilities` (+ `notes`) |
| schools ↔ support_services | many-to-many | `school_services` (+ `notes`) |
| student_profiles ↔ learning_needs | many-to-many | `student_learning_needs` |
| learning_materials ↔ learning_formats | many-to-many | `material_formats` (+ file/URL/caption/alt text) |
| learning_materials ↔ student_profiles | many-to-many | `student_enrollments` |
| learning_materials ↔ learning_needs | many-to-many | `material_learning_needs` (pengelompokan materi per kebutuhan belajar) |
| learning_activities ↔ student_profiles | many-to-many | `activity_assignments` |
| learning_activities ↔ student_profiles (jawaban) | many-to-many | `learning_submissions` UNIQUE(activity, student) |
| consultations → consultation_messages | one-to-many | `consultation_messages.consultation_id` |

## Pemetaan entitas wajib (brief revisi)

| Entitas wajib | Tabel di INKLUSIA | Keterangan |
|---|---|---|
| users, roles | `users`, `roles` | Role: admin, teacher, parent, student |
| student_profiles, parent_profiles, teacher_profiles | sama | 1 orang tua → banyak anak; profil guru menyimpan sekolah |
| schools, school_facilities | `schools`, `facilities` + `school_facilities` | Fasilitas sebagai master + pivot agar bisa difilter di peta |
| learning_needs | `learning_needs` + `student_learning_needs` + `material_learning_needs` | Profil kebutuhan belajar siswa & pengelompokan materi |
| learning_materials, learning_formats | sama + `material_formats` | Satu materi dapat punya beberapa format |
| student_enrollments | `student_enrollments` | Siswa terdaftar pada materi khusus |
| learning_progress | `learning_progress` (model `LearningProgress`) | Catatan progres oleh guru |
| consultations, consultation_messages | sama | Termasuk usulan & jadwal pertemuan |

Tabel tambahan pendukung: `support_services`, `school_services`, `school_verifications`, `student_teacher_assignments`, `learning_categories`, `material_access_logs`, `learning_activities`, `activity_assignments`, `learning_submissions`, `accessibility_preferences`, `notifications`, `site_contents`, `activity_logs`, dan tabel bawaan Laravel.

## Integritas penghapusan

- Menghapus **orang tua** → `student_profiles` anak terhapus (CASCADE) beserta penugasan, tugas, catatan, log, dan konsultasi.
- Menghapus **akun login siswa** → profil siswa tetap ada (`user_id` SET NULL).
- Menghapus **guru** → materi tetap ada dengan `author_id` NULL; aktivitas & penugasan guru terhapus; catatan perkembangan tetap ada (`teacher_id` NULL).
- Menghapus **sekolah** → `school_id` pada guru/siswa menjadi NULL; pivot fasilitas/layanan & riwayat verifikasi terhapus.
- Menghapus **format referensi** (`learning_formats`) dibatasi (RESTRICT) bila masih dipakai materi.
- Menghapus **role** dibatasi (RESTRICT) bila masih dipakai pengguna.
