# Arsitektur Sistem INKLUSIA (Laravel 10 / PHP 8.1)

> **Pembaruan Desember 2026:** tabel & kolom baru untuk adaptive learning serta penghapusan fitur peta sekolah dijelaskan di [`REDESIGN.md`](REDESIGN.md). Isi dokumen di bawah menggambarkan struktur sebelum perombakan.

## 1. Analisis kebutuhan (ringkas)

| Aktor | Kebutuhan utama | Modul |
|---|---|---|
| Orang tua | Menemukan sekolah inklusif, mengelola profil & preferensi anak, berkomunikasi dengan guru, memantau perkembangan | Inclusive Map, EduProfile, Teacher Connect, Progress Tracker |
| Siswa | Mengakses materi dalam format yang nyaman, mengerjakan aktivitas, melihat riwayat & perkembangan (sesuai izin) | Smart Learning, Progress Tracker |
| Guru | Melihat siswa yang ditugaskan & preferensi yang diizinkan, membuat materi multi-format, aktivitas, evaluasi, catatan perkembangan, konsultasi | Smart Learning, Progress Tracker, Teacher Connect |
| Admin | Mengelola pengguna, sekolah & verifikasi, data referensi, materi publik, landing page, statistik & laporan | Admin Dashboard |

Prinsip non-fungsional: aksesibilitas (WCAG 2.1 AA), privasi data anak (tanpa diagnosis, persetujuan orang tua, percakapan privat), keamanan (RBAC + otorisasi kepemilikan), gratis/open-source (OpenStreetMap, Leaflet, Web Speech API, Bunny Fonts).

## 2. Arsitektur aplikasi

```
Browser (Blade + Bootstrap 5 + Vite)          Klien API (Postman / aplikasi lain)
   │  session cookie + CSRF                         │  Bearer token (Sanctum)
   ▼                                                ▼
app/Http/Kernel.php  (grup web / api, alias middleware)  ·  RouteServiceProvider (HOME, rate limiter)
   │
routes/web.php ──────────────┐        routes/api.php (ForceJsonResponse, EnsureFrontendRequestsAreStateful, throttle:api)
   │ middleware: auth, active, verified.optional, role:{role}
   ▼                                                ▼
Controllers per modul (Admin/Teacher/Parent/Student/Api)  ── Form Request (validasi)
   │                                                     ── Policy (otorisasi data)
   ▼
Services (MaterialService, ConsultationService) ── DB::transaction, penyimpanan file privat
   │
   ▼
Eloquent Models ── MySQL 8 (inklusia_db)      Storage disk "local" (storage/app/private)
   │
   ▼
Notifications (database) · ActivityLogger (audit) · API Resources (JSON)
app/Exceptions/Handler.php (JSON 403/404 untuk API) · AuthServiceProvider (pemetaan Policy)
```

### Lapisan keamanan berlapis
1. **Route middleware** `role:admin|teacher|parent|student` — mengganti URL tidak membuka dashboard role lain (403).
2. **Policy** per model — `StudentProfilePolicy`, `LearningMaterialPolicy`, `ConsultationPolicy`, `LearningActivityPolicy`, `LearningSubmissionPolicy`, `SchoolPolicy`.
3. **Penugasan guru–siswa** (`student_teacher_assignments`) sebagai sumber kebenaran hak akses guru.
4. **Persetujuan orang tua** (`share_preferences_with_teacher`, `share_progress_with_student`) diperiksa di policy.
5. **File privat** hanya disajikan oleh `LearningLibraryController@file` / `SubmissionController@file` setelah `authorize()`.
6. Middleware `active` mengeluarkan akun `pending`/`suspended`; `SecurityHeaders` menambah header keamanan.

## 3. Daftar modul & file utama

| Modul | Controller | View |
|---|---|---|
| Landing page | `HomeController` | `home` |
| Auth & role | `Auth/*Controller`, middleware `EnsureUserHasRole`, `EnsureAccountIsActive` | `auth/*` |
| EduProfile | `Parent/ChildController` | `parent/children/*` |
| Inclusive Map (termasuk pencarian sekolah terdekat berdasarkan lokasi, `School::sortByDistance`) | `SchoolDirectoryController`, `Admin/SchoolController`, `Admin/SchoolVerificationController`, `Api/SchoolController` | `schools/*`, `admin/schools/*` |
| Smart Learning (materi dikelompokkan per kebutuhan belajar: `material_learning_needs`) | `LearningLibraryController`, `Teacher/MaterialController`, `Teacher/ActivityController`, `Teacher/SubmissionController`, `Student/ActivityController`, `Admin/MaterialController`, `Api/MaterialController` | `learning/*`, `teacher/materials/*`, `teacher/activities/*`, `student/activities/*` |
| Teacher Connect (pesan, usulan & penetapan jadwal, agenda guru) | `Parent/ConsultationController`, `Teacher/ConsultationController`, `Api/ConsultationController` | `consultations/*`, `parent/consultations/create` |
| Progress Tracker (tabel `learning_progress`) | `Teacher/StudentController`, `Teacher/ProgressNoteController`, `Parent/ChildProgressController`, `Student/ProgressController`, `Api/StudentProgressController` | `teacher/students/*`, `parent/children/progress`, `student/progress` |
| Accessibility Tools | `ProfileController@accessibility`, `resources/js/modules/accessibility.js` | `components/a11y-toolbar`, `profile/edit` |
| Admin Dashboard | `Admin/DashboardController`, `UserController`, `AssignmentController`, `MasterDataController` (+4 turunan), `SiteContentController`, `ActivityLogController` | `admin/*` |

Rancangan database & ERD: lihat [`ERD.md`](ERD.md) dan [`DATABASE.md`](DATABASE.md).

## 4. Perintah Artisan khusus

| Perintah | Fungsi |
|---|---|
| `php artisan inklusia:create-database` | Membuat database MySQL `inklusia_db` bila belum ada |
| `php artisan inklusia:check` | Memeriksa versi PHP/Laravel, ekstensi, koneksi DB, tabel, folder storage, dan hasil build Vite |

Detail perubahan dari Laravel 12 ke Laravel 10: [`AUDIT_KOMPATIBILITAS.md`](AUDIT_KOMPATIBILITAS.md).
