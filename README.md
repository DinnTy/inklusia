# INKLUSIA — Inclusive Adaptive Learning Platform

> **Pendidikan Inklusif yang Mudah Dijangkau Setiap Anak**
> Tagline: **Education Without Barriers.** · *Every Learner is Different. Every Learning Journey Matters.*

**Stack:** Laravel 10.x · PHP 8.1+ (dikunci ke platform 8.1.10) · MySQL 8 (Laragon) · Bootstrap 5.3 · Vite 4.5 · Node.js 18.8 / NPM 8.18
**Folder project:** `C:\laragon\www\inklusiaTy`

INKLUSIA adalah platform pembelajaran inklusif untuk **anak berkebutuhan khusus, orang tua, guru, dan admin sekolah**. Platform ini menyesuaikan pengalaman belajar dengan setiap siswa: rekomendasi materi adaptif berdasarkan preferensi dan perkembangan, materi multi-format, latihan interaktif, asisten belajar *Tanya Inko*, pelacak perkembangan kompetensi, serta penghubung guru dan orang tua.

INKLUSIA **tidak mendiagnosis** kondisi medis dan **tidak memberi label** kepada siswa. Sistem hanya mengelola preferensi belajar, kebutuhan dukungan pendidikan, dan perkembangan belajar. Data tersebut baru dibagikan ke guru yang ditugaskan setelah orang tua mengizinkan.

---

## Daftar isi

1. [Fitur](#1-fitur)
2. [Peran pengguna & inventaris halaman](#2-peran-pengguna--inventaris-halaman)
3. [Desain UI/UX (Design System v3 "Mint Ceria")](#3-desain-uiux-design-system-v3-mint-ceria)
4. [Animasi & interaksi](#4-animasi--interaksi)
5. [Aksesibilitas](#5-aksesibilitas)
6. [Teknologi & versi](#6-teknologi--versi)
7. [Struktur folder](#7-struktur-folder)
8. [Instalasi baru](#8-instalasi-baru)
9. [Menerapkan paket redesign ke project yang sudah berjalan](#9-menerapkan-paket-redesign-ke-project-yang-sudah-berjalan)
10. [Menjalankan aplikasi](#10-menjalankan-aplikasi)
11. [Akun demo](#11-akun-demo)
12. [Konfigurasi `.env`](#12-konfigurasi-env)
13. [Pustaka animasi: CDN atau offline](#13-pustaka-animasi-cdn-atau-offline)
14. [Pengujian](#14-pengujian)
15. [Keamanan & privasi](#15-keamanan--privasi)
16. [File yang diubah & ditambahkan oleh redesign](#16-file-yang-diubah--ditambahkan-oleh-redesign)
17. [Audit branding INKLUSIA](#17-audit-branding-inklusia)
18. [Temuan & catatan](#18-temuan--catatan)
19. [Pemecahan masalah (troubleshooting)](#19-pemecahan-masalah-troubleshooting)
20. [Riwayat perubahan](#20-riwayat-perubahan)
21. [Dokumentasi lain](#21-dokumentasi-lain)

---

## 1. Fitur

| Modul | Ringkasan |
|---|---|
| **Adaptive Smart Learning** | Halaman *Untukku* menampilkan rekomendasi materi dan latihan. Dasarnya: preferensi format berperingkat, bahasa sederhana, langkah bertahap, kebutuhan dukungan, jenjang, kompetensi yang masih dilatih, target aktif, tingkat kesulitan bertahap, dan riwayat belajar. Rekomendasi tidak acak, dan setiap rekomendasi menampilkan alasannya. |
| **Jalur belajarku & Ringkasan hari ini** | Jalur belajar per kompetensi dengan *langkah berikutnya* sesuai tingkat penguasaan. Ringkasan sesi harian berisi materi, latihan, kompetensi yang dilatih atau tuntas, dan rekomendasi berikutnya. |
| **Smart EduProfile** | Identitas & jenjang, gaya belajar (urutan format, bahasa sederhana, langkah bertahap, kecepatan), kebutuhan dukungan non-medis, kompetensi, target belajar, dan riwayat. Orang tua mengelola profil, siswa mengatur gaya belajarnya, dan guru menambah target untuk siswanya. |
| **Materi multi-format** | Teks, versi bahasa sederhana, langkah demi langkah, PDF, gambar (alt text wajib), audio (+ transkrip), dan video (+ caption/YouTube). Satu materi bisa punya beberapa format alternatif. Durasi belajar dan status selesai tercatat. |
| **Interactive Learning** | Pilihan ganda, benar/salah, mencocokkan (dropdown), mengurutkan (geser **atau** tombol naik/turun), dan flashcard. Tersedia petunjuk, kesempatan kedua, umpan balik yang membangun, pembahasan, poin usaha, dan lencana. Penilaian dilakukan di server; kunci jawaban tidak pernah dikirim ke browser. |
| **Smart Progress Tracker** | Penguasaan kompetensi (70% latihan + 30% catatan guru), materi selesai, hasil latihan, menit belajar per minggu, hari aktif, konsistensi, dan target. Grafik selalu disertai tabel. Tidak ada peringkat antarsiswa. |
| **Tanya Inko (AI Learning Assistant)** | Menjelaskan ulang dengan bahasa sederhana, memberi contoh dan petunjuk, menjelaskan maksud soal, dan menyarankan latihan, semuanya berdasarkan materi. Tidak memberi diagnosis atau kunci jawaban. Berjalan tanpa API key, dan dapat dihubungkan ke layanan AI kompatibel OpenAI. |
| **Teacher Connect** | Analisis kompetensi (minimal 2 bukti + tindak lanjut), materi & latihan, kompetensi, penugasan, analisis hasil per soal, dan catatan perkembangan dengan saran untuk di rumah. Ada juga daftar "siswa yang mungkin butuh dukungan", konsultasi, dan jadwal. |
| **Parent Connect** | Perkembangan anak, laporan siap cetak/PDF (7/30/90 hari), saran dukungan belajar di rumah, target, dan konsultasi dengan guru. |
| **Accessibility Tools** | Ukuran teks, kontras tinggi, jarak teks, font mudah dibaca, mode ramah disleksia, penggaris baca, garis bawah tautan, kurangi animasi, kecepatan suara, *text-to-speech*, *speech-to-text*, navigasi keyboard, skip link, dan landmark/ARIA. |
| **Admin** | Pengguna, penugasan guru–siswa, daftar sekolah, materi & latihan publik, kompetensi, kategori, kebutuhan dukungan, konten landing page, dan laporan aktivitas. |
| **REST API** | Token Sanctum untuk materi, progres, konsultasi, dan notifikasi (lihat [`docs/API.md`](docs/API.md)). |

> Fitur **Peta Sekolah / GIS sudah dihapus** pada versi sebelumnya. Tabel `schools` dipertahankan sebagai daftar afiliasi sederhana.

---

## 2. Peran pengguna & inventaris halaman

Semua halaman di bawah sudah diperiksa dan memakai desain v3. Hak akses diatur oleh middleware `role` dan Policy (mengganti ID di URL menghasilkan 403/404).

### Tamu (publik & autentikasi)
| URL | Halaman |
|---|---|
| `/` | Landing page (hero, komitmen, Mengapa INKLUSIA, fitur, statistik, materi pilihan, 4 kartu peran, ajakan) |
| `/accessibility` | Pernyataan Aksesibilitas |
| `/privacy` | Privasi & Penggunaan Data |
| `/login` · `/register` | Masuk · Daftar (orang tua / guru) |
| `/forgot-password` · `/reset-password/{token}` | Lupa kata sandi · Atur ulang kata sandi |
| `/email/verify` | Verifikasi email (bila diwajibkan) |
| (halaman error) | 403, 404, 419, 429, 500, 503 |

### Siswa
| URL | Halaman |
|---|---|
| `/student` | Beranda Belajar |
| `/student/for-you` · `/student/today` · `/student/path` | Untukku · Ringkasan hari ini · Jalur belajarku |
| `/student/practice` · `/student/practice/{quiz}` · `/student/attempts/{attempt}` · `/student/attempts/{attempt}/result` | Latihan · Persiapan · Pengerjaan kuis/flashcard · Hasil evaluasi |
| `/student/progress` · `/student/goals` · `/student/achievements` · `/student/history` | Perkembanganku · Targetku · Pencapaianku · Riwayat |
| `/student/learning-style` | Gaya belajarku |
| `/student/activities` · `/student/activities/{activity}` | Aktivitas/tugas & pengumpulan |
| `/student/assistant` | Tanya Inko |
| `/learning` · `/learning/{slug}` | Perpustakaan materi · Detail materi |
| `/notifications` · `/profile` | Notifikasi · Profil & preferensi aksesibilitas |

### Orang tua
| URL | Halaman |
|---|---|
| `/parent` | Dashboard orang tua |
| `/parent/children` · `/create` · `/{child}` · `/{child}/edit` | EduProfile anak (daftar, tambah, detail, edit + izin data) |
| `/parent/children/{child}/progress` · `/{child}/report` | Perkembangan · Laporan perkembangan (cetak/PDF) |
| `/parent/consultations` · `/create` · `/{consultation}` | Konsultasi guru |
| `/parent/teachers` | Guru yang terhubung |
| `/learning` · `/notifications` · `/profile` | Materi · Notifikasi · Profil |

### Guru
| URL | Halaman |
|---|---|
| `/teacher` | Dashboard guru |
| `/teacher/students` · `/{student}` · `/{student}/notes/create` · `/notes/{note}/edit` | Siswa saya · Detail siswa · Catatan perkembangan |
| `/teacher/insight` | Analisis kompetensi |
| `/teacher/materials` · `/create` · `/{material}/edit` | Materi saya |
| `/quizzes` · `/create` · `/{quiz}` · `/{quiz}/edit` · `/{quiz}/questions/...` · `/{quiz}/results` | Latihan interaktif, soal, hasil |
| `/competencies` | Kompetensi |
| `/teacher/activities` · `/create` · `/{activity}` · `/{activity}/edit` | Tugas/aktivitas |
| `/teacher/submissions` · `/{submission}/review` | Pengumpulan tugas & penilaian |
| `/teacher/consultations` · `/agenda` · `/{consultation}` | Konsultasi · Jadwal |
| `/learning` · `/notifications` · `/profile` | Perpustakaan · Notifikasi · Profil |

### Admin sekolah
| URL | Halaman |
|---|---|
| `/admin` | Dashboard admin (statistik, grafik aktivitas 30 hari) |
| `/admin/users` · `/create` · `/{user}/edit` | Manajemen pengguna (termasuk aktivasi/verifikasi akun guru) |
| `/admin/assignments` | Penugasan guru–siswa |
| `/admin/schools` · `/create` · `/{slug}/edit` | Daftar sekolah |
| `/admin/materials` · `/create` · `/{material}/edit` | Materi publik |
| `/quizzes` · `/competencies` | Latihan publik · Kompetensi |
| `/admin/categories` · `/admin/learning-needs` | Kategori · Kebutuhan dukungan |
| `/admin/contents` · `/{content}/edit` | Konten landing page (judul/deskripsi hero, Mengapa, prinsip, ajakan) |
| `/admin/logs` | Laporan aktivitas sistem |
| `/learning` · `/notifications` · `/profile` | Perpustakaan · Notifikasi · Profil |

> Halaman **"Tentang INKLUSIA"** terpisah, **pengaturan platform**, serta manajemen guru/siswa terpisah **tidak ada di backend**. Konten "Tentang" dikelola lewat *Konten landing page* (bagian "Mengapa INKLUSIA?"), sedangkan guru & siswa dikelola lewat *Manajemen pengguna*. Fitur baru tidak dibuat demi desain.

---

## 3. Desain UI/UX (Design System v3 "Mint Ceria")

Konsep: **modern educational SaaS** yang ramah anak, tenang, dan nyaman dipakai lama. Aksen *neo* berupa garis tinta navy dan bayangan keras tipis hanya dipakai pada elemen penting (tombol, banner sapaan, kartu yang bisa diklik saat hover). Kartu biasa memakai garis lembut dan bayangan halus agar dashboard tidak ramai.

### Palet warna
| Token | Warna | Kegunaan |
|---|---|---|
| `--mint` | `#34D399` | **Warna utama**: tombol utama, menu aktif, sorotan judul. Teks navy di atasnya kontras 7.4:1. |
| `--mint-ink` | `#0A7A55` | Tautan & teks mint di latar putih (5.4:1) |
| `--mint-soft` | `#E3F9EF` | Latar lembut |
| `--sky` / `--sky-soft` | `#7CC8FF` / `#E3F2FF` | Aksen biru langit |
| `--sun` / `--sun-soft` | `#FFD23F` / `#FFF4CC` | Kuning hangat (tombol aksen, cincin fokus) |
| `--peach` / `--peach-soft` | `#FFA67A` / `#FFE9DC` | Aksen orang tua |
| `--lilac` / `--lilac-soft` | `#B9A2FF` / `#EFE8FF` | Aksen guru |
| `--ink` | `#1B2A4A` | Navy: teks utama & garis aksen |
| `--muted` | `#4A5874` | Teks sekunder (7:1) |
| Latar | `#FFFFFF` (halaman publik) · `#F6F9FC` (dashboard) | Putih bersih |

Kelas `tone-sky / tone-sun / tone-mint / tone-pink / tone-lilac / tone-peach` (dipakai komponen lama) otomatis mengikuti palet ini.

### Tipografi
- **Judul:** *Bricolage Grotesque* (700–800), fallback Fredoka/system-ui.
- **Aksen judul landing:** *Instrument Serif* italic (misalnya "*setiap anak*", "*Fitur*").
- **Isi:** *Nunito*. **Mode mudah dibaca/disleksia:** *Atkinson Hyperlegible*.
- Font dimuat dari Bunny Fonts. Bila offline, otomatis memakai font sistem.

### Gambar karakter (aset yang sudah ada)
Lokasi: `public/assets/inklusia/img/`. Latar putihnya sudah dibuat transparan dan dikompres ke WebP (sekitar 50–95 KB per file).

| File | Konteks | Dipakai di |
|---|---|---|
| `keluarga.webp` | Orang tua & dukungan keluarga | Hero landing, kartu "Orang tua", halaman Daftar, Lupa/Reset sandi, Verifikasi email, Privasi, dashboard orang tua, profil & avatar orang tua, fallback untuk tamu |
| `anak-sd.webp` | Siswa | Halaman Masuk, kartu "Siswa", dashboard & halaman siswa, Aksesibilitas, profil & avatar siswa |
| `guru.webp` | Guru | Kartu "Guru", dashboard & halaman guru, profil & avatar guru |
| `admin.webp` | Admin sekolah | Kartu "Admin sekolah", dashboard admin, profil & avatar admin |

Aturan tampilan: `object-fit: contain` (tidak terpotong, tidak gepeng). Satu-satunya pengecualian yang disengaja adalah **avatar bulat kecil** di topbar dan tumpukan avatar di hero, yang memotong ke area wajah.

**Ilustrasi sesuai role:** komponen `<x-illus>` dengan nama apa pun yang tidak punya gambar khusus (`topic-book`, `topic-growth`, `clock`, dan lain-lain) otomatis menampilkan gambar role pengguna yang sedang masuk (tamu melihat `keluarga.webp`). Maskot **Inko** tetap dipakai sebagai identitas asisten (tips, sidebar, notifikasi kosong, halaman error).

### Landing page (`/`)
1. **Hero:** judul & deskripsi **tetap dari konten admin**. Dua kata terakhir judul disorot mint (serif italic). Tombol *Mulai sekarang / Buka dashboard* dan *Lihat fitur* dipertahankan. Ilustrasinya `keluarga.webp` (menggantikan awan, pesawat, anak-anak, dan maskot lama), dengan kartu kecil berisi **angka asli dari database** (siswa belajar, materi terbit), tumpukan avatar Siswa • Guru • Admin, dan label *Mode disleksia*.
2. **Pita komitmen** (satu baris, bergerak pelan, berhenti saat disentuh/difokus).
3. **Mengapa INKLUSIA?** Paragrafnya menebal per kata mengikuti scroll, ditambah kartu prinsip dan 5 tips Inko.
4. **Jelajahi Fitur:** bento 6 kartu dengan tautan yang sama seperti sebelumnya.
5. **INKLUSIA dalam Angka:** 4 statistik dari database dengan animasi hitung naik.
6. **Materi Pilihan:** chip kebutuhan belajar + karusel materi publik (data asli).
7. **Untuk Semua yang Peduli:** **4 kartu peran** berbentuk "jendela dashboard mini" yang meniru tampilan setelah login. Isinya menu asli tiap role, banner sapaan dengan gambar role, statistik asli, dan baris skeleton. Kartu bertumpuk (sticky) saat digulir.
8. **Ajakan:** tiga kartu foto (guru, keluarga, admin) dengan tombol Daftar/Masuk.

### Komponen bersama
| Komponen | Fungsi |
|---|---|
| `x-hello-banner` | Banner sapaan dashboard (warna lewat `tone-*`, gambar lewat `illus`) |
| `x-role-photo` | **Baru.** Gambar karakter sesuai role (`admin`/`teacher`/`parent`/`student`) |
| `x-hero-scene` | **Baru.** Ilustrasi hero landing (keluarga.webp, contain) |
| `x-illus` | Ilustrasi SVG; nama karakter sekarang memakai 4 gambar di atas |
| `x-mascot-tip` | Tips dari Inko (daftar bernomor; props tidak berubah) |
| `x-page-header`, `x-stat-card`, `x-material-card`, `x-recommendation-card`, `x-empty-state`, `x-flash`, `x-status-badge`, `x-carousel`, `x-form.*`, `x-a11y-toolbar` | Komponen lama, tetap dipakai dan ikut bergaya v3 lewat CSS |

Elemen yang distandarkan: navbar, sidebar (menu aktif mint), topbar (avatar bergambar), footer navy, breadcrumb, judul halaman, kartu statistik, kartu, tabel, form, modal, dropdown, empty state, pagination, notifikasi, badge status, alert, dan loading/skeleton.

---

## 4. Animasi & interaksi

| Pustaka | Dipakai untuk |
|---|---|
| **GSAP 3.12.5 + ScrollTrigger** | Judul muncul **per kata** saat digulir (semua judul halaman & seksi), paragraf "Mengapa" yang menebal per kata, gerak lembut hero, kartu peran bertumpuk, dan munculnya kartu ajakan |
| **Lenis 1.1.18** | Smooth scroll (otomatis jeda saat modal/offcanvas terbuka; area gulir dalam seperti tabel, karusel, chat, dan textarea tidak terganggu) |
| **Motion 11.18.2** (motion.dev) | Animasi masuk kartu (memudar + naik) dan efek pegas halus saat hover |
| CSS | Tombol (terangkat saat hover, "tertekan" saat diklik, kilau, riak), label tombol yang berguling di landing, dan skeleton shimmer |

**Skeleton shimmer:**
- Saat berpindah halaman di dashboard, area konten menampilkan kerangka halaman berkilau dan garis progres di atas.
- Gambar yang sedang dimuat tampil sebagai shimmer.
- Utilitas `.ik-skel` / `.ik-skeleton` bisa dipakai ulang.

**Prinsip v3:** gerak secukupnya. Efek magnet tombol, kemiringan kartu, pita ganda, dan stiker melayang dihapus. Semua animasi **mati** saat opsi *Kurangi animasi* aktif atau saat sistem operasi meminta *reduced motion*.

**Progressive enhancement:** tanpa internet (CDN tidak termuat), semua konten tetap tampil. Judul, kartu, dan statistik tetap beranimasi ringan lewat CSS + IntersectionObserver. Ada pengaman: judul tidak pernah tersembunyi lebih dari 2,5 detik.

---

## 5. Aksesibilitas

Semua fitur aksesibilitas lama **dipertahankan**:
- Skip link "Lewati ke konten utama".
- Toolbar aksesibilitas (tombol ♿ di kanan bawah): ukuran teks 100–150%, kontras tinggi, jarak teks, font mudah dibaca, garis bawah tautan, kurangi animasi, mode ramah disleksia, penggaris baca, dan kecepatan suara. Preferensi tersimpan di akun.
- Fitur suara: *Dengarkan* (text-to-speech) dan *Bicara* (speech-to-text) bila browser mendukung.
- Navigasi keyboard penuh, dengan indikator fokus tebal (garis navy + cincin kuning).
- Landmark, label form, ARIA, dan alt text. Judul yang dipecah per kata tetap terbaca utuh oleh pembaca layar (lewat `aria-label`).
- Target sentuh minimal 44 px.
- Kontras teks utama memenuhi WCAG 2.1 AA.
- Mode kontras tinggi juga mencakup semua elemen baru (landing, jendela dashboard, kartu profil, halaman info, skeleton).

---

## 6. Teknologi & versi

| Komponen | Versi | Catatan |
|---|---|---|
| PHP | 8.1+ (dikunci ke platform 8.1.10) | Tidak memakai fitur PHP 8.2+ |
| Laravel | 10.x | Struktur Laravel 10 (Kernel, Handler, Provider di `config/app.php`) |
| Laravel Sanctum | 3.3.x | Token API |
| PHPUnit | 10.x | `php artisan test` |
| Database | MySQL 8 (Laragon) | Nama database diatur di `.env` (`DB_DATABASE`, misalnya `inklusia_ty_db`) |
| Frontend | Blade, Bootstrap 5.3, Bootstrap Icons 1.11, Chart.js 4, JavaScript ES module | `resources/css/app.css`, `resources/js/*` |
| Build | Vite 4.5 + laravel-vite-plugin 0.8 | Hasil build sudah ada di `public/build` |
| **Lapisan desain v3** | CSS & JS statis di `public/assets/inklusia/` | **Tidak perlu build ulang** |
| Animasi | GSAP 3.12.5, ScrollTrigger, Lenis 1.1.18, Motion 11.18.2 | Dimuat dari CDN jsDelivr; bisa diganti salinan lokal (bagian 13). Bukan dependensi npm. |
| Font | Bunny Fonts (Bricolage Grotesque, Instrument Serif, Nunito, Fredoka, Patrick Hand, Atkinson Hyperlegible) | Tanpa API key |
| AI (opsional) | Driver lokal / API kompatibel OpenAI | Tanpa API key secara default |

---

## 7. Struktur folder

```
inklusiaTy/
├── app/
│   ├── Console/Commands/        inklusia:create-database, inklusia:check, inklusia:db-check
│   ├── Exceptions/              Handler.php
│   ├── Http/
│   │   ├── Controllers/         Admin/ Teacher/ Parent/ Student/ Auth/ Api/ + controller bersama
│   │   ├── Middleware/          role, active, verified.optional, SecurityHeaders, ForceJsonResponse, ...
│   │   ├── Requests/            Form Request per modul
│   │   └── Resources/           API Resource
│   ├── Models/                  40 model Eloquent
│   ├── Services/Learning/       Recommendation, Mastery, Quiz, LearningPath, Gamification, TeacherInsight, ...
│   ├── Services/Ai/             AiAssistant, SafetyGuard, Drivers/
│   ├── Support/                 Illustration (helper tone & ilustrasi)
│   └── Notifications/ Policies/ Providers/
├── config/                      16 file konfigurasi
├── database/                    migrations/ seeders/ factories/
├── docs/                        API, ARCHITECTURE, AUDIT_*, DATABASE, ERD, REDESIGN, TESTING, Postman, SQL
├── lang/                        Bahasa Indonesia
├── public/
│   ├── build/                   hasil Vite (app.css, app.js, font ikon)
│   ├── assets/
│   │   ├── inklusia/
│   │   │   ├── css/inklusia-neo.css     ← Design System v3 (seluruh tampilan)
│   │   │   ├── js/inklusia-motion.js    ← Lenis, GSAP, Motion, skeleton, tombol
│   │   │   └── img/                     ← admin.webp, anak-sd.webp, guru.webp, keluarga.webp
│   │   └── vendor/              (opsional) salinan lokal pustaka animasi — lihat bagian 13
│   ├── favicon.svg  index.php  .htaccess
├── resources/
│   ├── css/app.css  js/app.js  js/modules/   (accessibility, learning, quiz, assistant, charts, forms, ui, consultation)
│   └── views/
│       ├── layouts/             app (dashboard), guest (publik), partials/ (head, sidebar, footer)
│       ├── components/          illus, role-photo, hero-scene, character, hello-banner, mascot-tip, ...
│       ├── home.blade.php       landing page
│       ├── auth/ pages/ errors/
│       └── admin/ teacher/ parent/ student/ learning/ consultations/ competencies/ notifications/ profile/ partials/
├── routes/                      web.php, api.php, console.php, channels.php
├── storage/                     app/private (file materi), framework, logs
├── tests/                       Feature/ Unit/ (80 tes)
├── setup-laragon.bat            instalasi otomatis (khusus instalasi BARU)
└── .env.example  composer.json  package.json  vite.config.js  phpunit.xml  artisan
```

---

## 8. Instalasi baru

> Bagian ini hanya untuk komputer yang **belum** pernah memasang project. Jika project sudah berjalan, **lewati** dan lihat bagian 9.

### Otomatis (Laragon)
1. Ekstrak project ke `C:\laragon\www\inklusiaTy`.
2. Laragon → **Start All** (Apache + MySQL).
3. Aktifkan ekstensi PHP: `pdo_mysql`, `mbstring`, `openssl`, `fileinfo`, `curl`, dan `pdo_sqlite` (untuk tes).
4. Buka Terminal Laragon:
```bat
cd C:\laragon\www\inklusiaTy
setup-laragon.bat          :: aman untuk data yang sudah ada
setup-laragon.bat demo     :: + akun & data contoh
```
> `setup-laragon.bat fresh` **menghapus seluruh tabel dan data**. Jangan dipakai pada data nyata.

### Manual
```bat
cd C:\laragon\www\inklusiaTy
composer install
copy .env.example .env
php artisan key:generate
php artisan inklusia:create-database
php artisan inklusia:db-check
php artisan migrate --seed
php artisan db:seed --class=DemoSeeder   :: opsional
npm install
npm run build
php artisan inklusia:check
```

**Batas unggahan** (untuk video/audio) di `php.ini`: `upload_max_filesize = 100M`, `post_max_size = 110M`.

---

## 9. Menerapkan paket redesign ke project yang sudah berjalan

Paket redesign **hanya berisi file tampilan**. **Tidak perlu** `composer install/update`, `npm install/update`, `npm run build`, atau migrasi database.

1. (Disarankan) Backup folder project Anda dulu.
2. Ekstrak zip paket redesign ke `C:\laragon\www`, lalu pilih **timpa/replace** jika diminta (isi zip sudah berada di dalam folder `inklusiaTy/`).
3. **Wajib, sekali saja:** bersihkan cache tampilan Laravel.
   ```bat
   cd C:\laragon\www\inklusiaTy
   php artisan view:clear
   ```
   Perintah ini hanya menghapus cache tampilan; data tidak tersentuh. Tanpa langkah ini, Laravel bisa terus menampilkan desain lama. Penyebabnya, Blade hanya mengompilasi ulang file yang tanggalnya lebih baru dari cache, sedangkan file hasil ekstrak membawa tanggal dari dalam zip.
4. Buka situs, lalu tekan **Ctrl + F5** (muat ulang tanpa cache browser).

---

## 10. Menjalankan aplikasi

- **Laragon (Apache):** Menu › Apache › Reload, lalu buka alamat virtual host (misalnya `http://inklusiaty.test`).
- **Server bawaan:** `php artisan serve` → `http://127.0.0.1:8000` (sesuaikan `APP_URL` di `.env`).
- **Mode pengembangan CSS/JS lama (opsional):** `npm run dev`. Lapisan v3 di `public/assets/inklusia` **tidak** memerlukan Vite.

Perintah berguna:
```bat
php artisan route:list        :: daftar route
php artisan view:clear        :: bersihkan cache tampilan (setelah memperbarui file Blade)
php artisan optimize:clear    :: bersihkan cache konfigurasi/route/view
php artisan inklusia:check    :: periksa kesiapan lingkungan
```

---

## 11. Akun demo

Akun demo dibuat lewat `setup-laragon.bat demo` atau `php artisan db:seed --class=DemoSeeder`, dan tidak pernah dibuat saat `APP_ENV=production`. Kata sandi semua akun: **`Password123!`** (ganti untuk penggunaan nyata).

| Role | Email | Isi |
|---|---|---|
| Admin | admin@inklusia.test | Seluruh menu admin |
| Guru | guru@inklusia.test | Mendampingi Raka & Nadia; materi, kuis contoh, kompetensi, konsultasi |
| Guru | guru2@inklusia.test | Mendampingi Ayu & Raka (Sains); flashcard contoh |
| Orang tua | orangtua@inklusia.test | Anak: Raka (punya akun siswa) dan Nadia |
| Orang tua | orangtua2@inklusia.test | Anak: Ayu |
| Siswa | siswa@inklusia.test | Raka: rekomendasi, kuis, flashcard, Tanya Inko |

Data contoh bersifat fiktif. Akun yang Anda buat sendiri (misalnya akun guru atau orang tua nyata) bekerja sama persis dan mendapat gambar sesuai role-nya.

---

## 12. Konfigurasi `.env`

| Variabel | Default | Fungsi |
|---|---|---|
| `DB_DATABASE` / `DB_USERNAME` / `DB_PASSWORD` | sesuai lokal | Koneksi MySQL. **Jangan** membagikan file `.env`. |
| `MAIL_MAILER` | `log` | Email verifikasi/reset ditulis ke `storage/logs/laravel.log`. Isi SMTP untuk email sungguhan. |
| `INKLUSIA_REQUIRE_EMAIL_VERIFICATION` | `false` | `true` = wajib verifikasi email sebelum memakai dashboard |
| `INKLUSIA_TEACHER_REQUIRES_APPROVAL` | `true` | Akun guru hasil pendaftaran menunggu aktivasi admin |
| `SEED_DEMO_DATA` | `false` | `true` = data contoh ikut dibuat saat `migrate --seed` |
| `INKLUSIA_ADMIN_EMAIL` / `INKLUSIA_ADMIN_PASSWORD` | — | Akun admin awal saat seeding |
| `AI_DRIVER` | `local` | `local` = Tanya Inko tanpa API key; `openai` = layanan kompatibel *chat completions* |
| `AI_BASE_URL` / `AI_API_KEY` / `AI_MODEL` | kosong | Diisi bila `AI_DRIVER=openai`. Jika gagal, otomatis kembali ke driver lokal. |
| `AI_MESSAGES_PER_MINUTE` | `15` | Batas pertanyaan ke Inko per siswa per menit |
| `SANCTUM_EXPIRATION` | `10080` | Masa berlaku token API (menit) |

---

## 13. Pustaka animasi: CDN atau offline

Secara default, `resources/views/layouts/partials/head.blade.php` memuat:

| File | CDN |
|---|---|
| `gsap.min.js` | `https://cdn.jsdelivr.net/npm/gsap@3.12.5/dist/gsap.min.js` |
| `ScrollTrigger.min.js` | `https://cdn.jsdelivr.net/npm/gsap@3.12.5/dist/ScrollTrigger.min.js` |
| `lenis.min.js` | `https://cdn.jsdelivr.net/npm/lenis@1.1.18/dist/lenis.min.js` |
| `motion.js` | `https://cdn.jsdelivr.net/npm/motion@11.18.2/dist/motion.js` |

**Agar berjalan tanpa internet:** unduh keempat file dari alamat di atas, lalu simpan dengan nama yang sama di `public/assets/vendor/`. Blade otomatis memakai salinan lokal bila file ada; tidak perlu mengubah kode.

---

## 14. Pengujian

```bat
php artisan test
```
Tes memakai SQLite in-memory dan tidak menyentuh database Anda. Hasil: **80 tes / 430 asersi lulus** (sama seperti sebelum redesign).

**Pengujian redesign** (dilakukan di salinan project dengan database SQLite sementara; `.env` dan database Anda tidak disentuh):
- Semua template Blade terkompilasi (`php artisan view:cache`) dan sintaks `inklusia-motion.js` valid.
- **92 halaman × 2 ukuran layar** (desktop 1440 px & ponsel 390 px) dibuka otomatis untuk 5 peran (tamu, siswa, orang tua, guru, admin) = **184 kunjungan**. Hasilnya:
  - Tidak ada horizontal overflow, gambar rusak, error JavaScript, atau kartu yang tersembunyi.
  - Status 403/404 hanya muncul pada akses yang memang dilarang atau ID contoh yang tidak valid (lihat bagian 18).
- Mode kontras tinggi, kurangi animasi, dan navigasi keyboard (fokus terlihat) sudah diuji.
- **Belum teruji di lingkungan pembuatan:** animasi GSAP, Lenis, dan Motion dari CDN, karena jaringan ke CDN diblokir di sana. Yang teruji adalah versi cadangan CSS. Mohon cek di browser dengan internet menyala.

---

## 15. Keamanan & privasi

- Password di-hash (bcrypt), CSRF di semua form, parameter binding, output Blade di-escape, dan header keamanan aktif.
- Middleware role **dan** Policy berbasis kepemilikan/penugasan.
- File materi & lampiran tersimpan di `storage/app/private`, dengan validasi MIME, ekstensi, dan ukuran.
- Konsultasi hanya bisa diakses orang tua & guru dengan penugasan aktif.
- Preferensi belajar anak hanya terlihat oleh guru yang ditugaskan, dan hanya setelah orang tua mengizinkan.
- Pembatasan laju (rate limit) pada login, registrasi, reset password, dan API.
- Redesign **tidak** mengubah satu pun aturan keamanan. Pustaka CDN dimuat tanpa kredensial, dan tidak ada CSP yang terganggu.

---

## 16. File yang diubah & ditambahkan oleh redesign

**Tidak disentuh sama sekali:**
- Controller, model, middleware, Form Request, Policy, Provider, dan service.
- Route, migration, seeder, config, `.env`.
- `composer.json`, `package.json`, `vite.config.js`, `public/build`, `vendor`, `node_modules`.
- `resources/css/app.css` dan `resources/js/*`.

| File | Status | Isi perubahan |
|---|---|---|
| `public/assets/inklusia/css/inklusia-neo.css` | Baru | Seluruh Design System v3 |
| `public/assets/inklusia/js/inklusia-motion.js` | Baru | Lenis, GSAP/ScrollTrigger, Motion, skeleton, tombol |
| `public/assets/inklusia/img/{admin,anak-sd,guru,keluarga}.webp` | Baru | Gambar karakter (latar transparan) |
| `resources/views/layouts/partials/head.blade.php` | Diubah | Memuat font, CSS & JS v3, serta pustaka animasi (lokal/CDN) |
| `resources/views/layouts/app.blade.php` | Diubah | Avatar topbar bergambar sesuai role (inisial tetap sebagai cadangan) |
| `resources/views/layouts/partials/footer.blade.php` | Diubah | Gelombang & warna inline lama dihapus (teks dan tautan tetap) |
| `resources/views/home.blade.php` | Diubah | Landing page baru (data, teks, dan tautan sama) |
| `resources/views/components/illus.blade.php` | Diubah | Ilustrasi karakter → 4 gambar; fallback sesuai role |
| `resources/views/components/hello-banner.blade.php` | Diubah | Inline style → kelas `tone-*` (props sama) |
| `resources/views/components/mascot-tip.blade.php` | Diubah | Emoji 🐻 → maskot Inko, daftar bernomor (props sama) |
| `resources/views/components/role-photo.blade.php` | Baru | Gambar karakter sesuai role |
| `resources/views/components/hero-scene.blade.php` | Baru | Ilustrasi hero (keluarga.webp) |
| `resources/views/components/character.blade.php` | Baru (cadangan) | Karakter SVG dari versi v1; tidak dipakai lagi, aman dihapus |
| `resources/views/profile/edit.blade.php` | Diubah | Kartu profil bergambar di atas form (form tidak berubah) |
| `resources/views/auth/login.blade.php`, `register.blade.php` | Diubah | Ilustrasi awan lama dihapus |
| `resources/views/auth/forgot-password.blade.php`, `reset-password.blade.php`, `verify-email.blade.php` | Diubah | Ilustrasi keluarga di atas kartu |
| `resources/views/pages/accessibility.blade.php`, `privacy.blade.php` | Diubah | Header bergambar + kartu isi (teks sama persis) |
| `resources/views/errors/layout.blade.php` | Diubah | Gaya halaman error (CSS inline) disesuaikan palet v3 |
| `README.md` | Diubah | Dokumen ini |

---

## 17. Audit branding INKLUSIA

Penelusuran `resources/views` untuk logo "IN", nama INKLUSIA, ilustrasi, navbar, sidebar, header, dan footer menemukan:

| Lokasi | Elemen branding | Status |
|---|---|---|
| `layouts/guest.blade.php` | Navbar publik: logo "IN", nama, tagline | Diperbarui (lewat CSS) |
| `layouts/partials/footer.blade.php` | Footer publik: logo, nama, maskot, tagline | Diperbarui |
| `layouts/app.blade.php` | Topbar dashboard, footer aplikasi | Diperbarui + avatar bergambar |
| `layouts/partials/sidebar.blade.php` | Logo & nama di sidebar, kotak maskot | Diperbarui (lewat CSS) |
| `layouts/partials/head.blade.php` | Judul tab, favicon, meta | Diperbarui (aset v3) |
| `home.blade.php` + `components/hero-scene.blade.php` | Landing page | Didesain ulang |
| `auth/login`, `auth/register` (+ `forgot-password`, `reset-password`, `verify-email`) | Nama INKLUSIA & ilustrasi | Diperbarui |
| `pages/accessibility`, `pages/privacy` | Nama INKLUSIA | Didesain ulang |
| `errors/layout`, `errors/503` | Maskot & nama | Diperbarui |
| `learning/show`, `parent/children/form`, `parent/children/report`, `profile/edit` | Menyebut INKLUSIA dalam teks/laporan | Diperbarui (lewat CSS; profil + kartu bergambar) |
| `components/mascot-tip`, `components/illus` | Maskot & ilustrasi | Diperbarui |
| `public/favicon.svg` | Ikon tab | Tetap (file tidak diubah) |

Semua halaman dashboard lainnya memakai layout dan komponen di atas, sehingga ikut seragam.

---

## 18. Temuan & catatan

| Temuan | Keterangan | Tindakan |
|---|---|---|
| Desain lama tetap muncul setelah file diganti | Cache tampilan Blade lebih baru dari file hasil ekstrak | Jalankan `php artisan view:clear` (bagian 9) |
| Ikon prinsip di landing lama kosong | Ikon `bi-shield-heart` tidak ada di Bootstrap Icons 1.11 | Landing memakai `bi-shield-check`. Footer masih memakai `bi-shield-heart`; ikonnya tidak tampil, tapi teksnya tetap terbaca. |
| `/admin/schools/1/edit` → 404 | Bukan bug: model `School` memakai **slug** sebagai kunci route | Tautan Edit di daftar sekolah sudah benar (misalnya `/admin/schools/sekolah-contoh-inklusi-bandung/edit`) |
| `/competencies` → 403 untuk siswa | Sesuai hak akses (hanya guru/admin) | Tidak perlu tindakan |
| Ilustrasi topik generik (`topic-book`, `clock`, dan lain-lain) | Sebelumnya menampilkan wajah generik lama | Sekarang menampilkan gambar sesuai role |
| `components/character.blade.php` | Karakter SVG v1, tidak dipakai lagi | Dibiarkan; aman dihapus bila ingin |
| Animasi CDN | Belum teruji langsung di lingkungan pembuatan | Cek di browser; gunakan salinan lokal bila offline (bagian 13) |

---

## 19. Pemecahan masalah (troubleshooting)

| Gejala | Solusi |
|---|---|
| Tampilan masih desain lama | `php artisan view:clear`, lalu Ctrl+F5. Pastikan zip diekstrak ke `C:\laragon\www` dan menimpa `inklusiaTy`. |
| Gambar karakter tidak muncul | Pastikan folder `public/assets/inklusia/img/` berisi 4 file `.webp`, dan `APP_URL` sesuai alamat yang dibuka. |
| Animasi tidak berjalan | Periksa koneksi internet (CDN), atau pasang salinan lokal (bagian 13). Pastikan *Kurangi animasi* tidak aktif. |
| Font tampak berbeda | Bunny Fonts butuh internet; tanpa internet font sistem dipakai (fungsi tetap normal). |
| Scroll terasa "berat" di area tertentu | Area dengan gulir sendiri otomatis dikecualikan. Untuk elemen baru, tambahkan atribut `data-lenis-prevent`. |
| Error 419 (sesi kedaluwarsa) | Muat ulang halaman lalu kirim ulang form. |
| Ingin kembali ke tampilan sebelumnya | Pulihkan dari backup (`backup-inklusiaTy-sebelum-v3.zip`, atau zip project asli). |

---

## 20. Riwayat perubahan

| Versi | Tanggal | Ringkasan |
|---|---|---|
| Dasar | Nov 2026 | Platform adaptive learning (Laravel 10/PHP 8.1), desain ilustratif "Langit Ceria", 80 tes |
| Redesign v1 | 1 Des 2026 | Neo-brutalism + modern, landing page baru, GSAP/ScrollTrigger per kata, Motion, Lenis, animasi tombol, skeleton shimmer, karakter SVG semi-realistis |
| Redesign v2 | 1 Des 2026 | 4 gambar pengguna (keluarga, anak SD, guru, admin) di landing, login, dashboard, dan profil; avatar topbar per role; kartu peran berbentuk jendela dashboard mini |
| **Redesign v3** | 1 Des 2026 | **Design System "Mint Ceria"**: mint sebagai warna utama, latar putih, gaya SaaS yang lebih tenang, animasi dikurangi, hero hanya keluarga.webp (contain), ilustrasi fallback sesuai role, halaman info/auth/error/footer diseragamkan, audit 92 halaman × 2 layar |

---

## 21. Dokumentasi lain

| Berkas | Isi |
|---|---|
| [`docs/AUDIT_PENYEMPURNAAN.md`](docs/AUDIT_PENYEMPURNAAN.md) | Audit fitur, bug & perbaikan, hasil uji |
| [`docs/REDESIGN.md`](docs/REDESIGN.md) | Arsitektur adaptive learning, perubahan database, hak akses |
| [`docs/AUDIT_KOMPATIBILITAS.md`](docs/AUDIT_KOMPATIBILITAS.md) | Migrasi Laravel 12 → Laravel 10 / PHP 8.1 / Node 18.8 |
| [`docs/ARCHITECTURE.md`](docs/ARCHITECTURE.md) | Analisis kebutuhan, arsitektur, keamanan, peta modul |
| [`docs/ERD.md`](docs/ERD.md) · `docs/erd.html` | ERD & kardinalitas |
| [`docs/DATABASE.md`](docs/DATABASE.md) · `docs/database/inklusia_db.sql` | Kamus data & skrip struktur MySQL |
| [`docs/API.md`](docs/API.md) · `docs/INKLUSIA.postman_collection.json` | Endpoint API & koleksi Postman |
| [`docs/TESTING.md`](docs/TESTING.md) | Panduan pengujian |

---

Lisensi: MIT. Ilustrasi karakter (`public/assets/inklusia/img/`) disediakan oleh pemilik project.
