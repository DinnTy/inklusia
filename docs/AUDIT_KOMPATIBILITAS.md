# Audit Kompatibilitas: Laravel 12 → Laravel 10 (PHP 8.1.10)

Dokumen ini mencatat setiap perubahan yang dilakukan agar INKLUSIA berjalan di **PHP 8.1.10 + Laravel 10.x + Laragon 6.0 + Node.js 18.8.0 / NPM 8.18.0**.

## 1. Dependency Composer

| Paket | Sebelum (L12) | Sesudah (L10) | Syarat PHP versi yang terpilih |
|---|---|---|---|
| php | ^8.2 | **^8.1** | — |
| laravel/framework | ^12.0 | **^10.10** | ^8.1 |
| laravel/sanctum | ^4.0 | **^3.3** | ^8.0.2 |
| laravel/tinker | ^2.10.1 | ^2.8 | ^7.2.5 \| ^8.0 |
| guzzlehttp/guzzle | (transitif) | ^7.2 | ^7.2.5 \| ^8.0 |
| phpunit/phpunit | ^11.5 | **^10.1** | >= 8.1 |
| nunomaduro/collision | ^8.6 | **^7.0** | ^8.1 |
| spatie/laravel-ignition | — | ^2.0 | ^8.1 (seri 2.x) |
| mockery/mockery, fakerphp/faker, laravel/pint | — | versi seri yang mendukung 8.1 | — |

**Pengaman utama:** `composer.json` memuat

```json
"config": { "platform": { "php": "8.1.10" } }
```

Dengan ini Composer **selalu** memilih versi paket (termasuk dependensi turunan seperti Symfony 6.x, Carbon 2.x, Pint) yang mendukung PHP 8.1.10, walaupun dijalankan di komputer dengan PHP lebih baru. Paket yang hanya mendukung PHP 8.2+ tidak akan bisa terpasang.

`laravel/pail` dan `laravel/sail` tidak dipakai (Pail butuh ekstensi `pcntl` yang tidak ada di Windows).

## 2. Struktur framework

| Bagian | Laravel 12 (sebelumnya) | Laravel 10 (sekarang) |
|---|---|---|
| Bootstrap | `bootstrap/app.php` dengan `Application::configure()->withRouting()->withMiddleware()->withExceptions()` | `bootstrap/app.php` klasik: binding `Http\Kernel`, `Console\Kernel`, `Exceptions\Handler` |
| Provider | `bootstrap/providers.php` | Daftar provider di `config/app.php` (`ServiceProvider::defaultProviders()->merge([...])`) + `AuthServiceProvider`, `EventServiceProvider`, `RouteServiceProvider`, `BroadcastServiceProvider` |
| Middleware | `$middleware->alias()`, `statefulApi()`, `append()` | `app/Http/Kernel.php` (`$middleware`, `$middlewareGroups`, `$middlewareAliases`) + middleware standar L10: `Authenticate`, `RedirectIfAuthenticated`, `EncryptCookies`, `VerifyCsrfToken`, `TrimStrings`, `TrustProxies`, `TrustHosts`, `PreventRequestsDuringMaintenance`, `ValidateSignature` |
| Sanctum SPA | `statefulApi()` | `EnsureFrontendRequestsAreStateful` di grup `api` |
| Routing | `withRouting(web:, api:, health: '/up')` | `RouteServiceProvider::boot()` + konstanta `HOME = '/dashboard'`; route `/up` dihapus |
| Rate limiter `api` | `AppServiceProvider` | `RouteServiceProvider` |
| Exception | `withExceptions()->render()` | `app/Exceptions/Handler.php` (`renderable()` untuk JSON 403/404 API) |
| Console | `routes/console.php` saja | `app/Console/Kernel.php` (+ jadwal `sanctum:prune-expired`) |
| Policy | auto-discovery | dipetakan eksplisit di `AuthServiceProvider::$policies` |
| Event verifikasi email | otomatis (L11+) | `Registered → SendEmailVerificationNotification` di `EventServiceProvider` |
| Config | sebagian file (digabung otomatis dengan bawaan framework) | **lengkap**: app, auth, broadcasting, cache, cors, database, filesystems, hashing, logging, mail, queue, sanctum, services, session, view, inklusia |
| Entry point | `$app->handleRequest()` / `handleCommand()` | `public/index.php` & `artisan` versi L10 (Kernel handle/terminate) |
| Test | `Tests\TestCase` tanpa trait | `Tests\CreatesApplication` + `TestCase` versi L10 |
| Variabel `.env` | `CACHE_STORE`, `DB_URL`, `APP_MAINTENANCE_*` | `CACHE_DRIVER`, `DATABASE_URL`, `BROADCAST_DRIVER`, `MAIL_ENCRYPTION` |

## 3. Kode aplikasi

| Temuan (fitur L11/L12) | Perbaikan untuk L10 |
|---|---|
| Method `casts(): array` pada 15 model | Diganti properti `protected $casts = [...]` |
| `FormRequest::after(): array` (3 request) | Diganti `withValidator(Validator $v)` + `$v->after(...)` |
| Aturan validasi `url:http,https` | `url` + `starts_with:http://,https://` |
| Aturan validasi `extensions:vtt` | Closure validasi ekstensi `.vtt` |
| Base `Controller` tanpa parent | `extends Illuminate\Routing\Controller` + `AuthorizesRequests`, `ValidatesRequests` |
| Migration token Sanctum bernama `2026_..._create_personal_access_tokens_table` | Diganti nama `2019_12_14_000001_...` + `Sanctum::ignoreMigrations()` agar tidak bentrok dengan migration bawaan Sanctum 3 |
| Konfigurasi Sanctum memakai `ValidateCsrfToken` (L11) | `App\Http\Middleware\VerifyCsrfToken` & `EncryptCookies` |
| `config/database.php` memakai `Pdo\Mysql` (PHP 8.4) | Konfigurasi L10 (`PDO::MYSQL_ATTR_SSL_CA`) |

Cast `hashed`, komponen Blade (`<x-slot:...>`, `@checked`, `@selected`, `@disabled`), `Request::integer()/string()/boolean()`, `withoutVite()`, dan `latestOfMany()` sudah tersedia di Laravel 10 sehingga dipertahankan.

## 4. Fitur bahasa PHP

Seluruh kode dipindai untuk fitur PHP 8.2+ (readonly class, DNF type, tipe `true`/`null`/`false` mandiri, konstanta di trait, `#[\SensitiveParameter]`, `#[\Override]`, typed class constant, `json_validate`, `mb_str_pad`, `str_increment`, `array_find`, property hooks, `new Foo()->bar()`). **Tidak ditemukan.** Fitur yang dipakai (match, nullsafe `?->`, arrow function, named argument, spread) tersedia sejak PHP 8.0/8.1.

## 5. Frontend (Node.js 18.8.0 / NPM 8.18.0)

| Paket | Sebelum | Sesudah | Alasan |
|---|---|---|---|
| vite | ^6.2 | **~4.5.5** | Vite 4 mendukung Node ≥ 14.18 / 16; aman untuk Node 18.8 |
| laravel-vite-plugin | ^1.2 | **~0.8.1** | Seri yang dipakai Laravel 10, kompatibel dengan Vite 4 |
| axios | ^1.8 | ~1.7.9 | — |
| bootstrap, bootstrap-icons, chart.js, leaflet, @popperjs/core | caret | tilde (minor terkunci) | Menghindari loncatan versi tak terduga |

`.npmrc` menonaktifkan `engine-strict` agar peringatan engine dari paket opsional tidak menggagalkan `npm install`.

## 6. Penyelarasan entitas database (brief revisi)

- `material_assignments` → **`student_enrollments`**
- `progress_notes` → **`learning_progress`** (model `LearningProgress`)
- Baru: **`material_learning_needs`** (pengelompokan materi berdasarkan kebutuhan belajar)
- Baru di `consultations`: `scheduled_at`, `meeting_mode`, `meeting_location` (pengelolaan jadwal konsultasi)

## 7. Status pengujian (jujur)

Lingkungan tempat revisi dibuat **tidak memiliki akses internet**, sehingga `composer install`, `npm install`, migration, dan PHPUnit **tidak dapat dijalankan di sana**. Pemeriksaan yang benar-benar dijalankan:

| Pemeriksaan | Hasil |
|---|---|
| `php -l` seluruh file PHP | 0 error |
| Lint 1.500+ ekspresi PHP di dalam Blade | 0 error |
| Keseimbangan direktif Blade & keberadaan komponen | 0 masalah |
| Setiap nama `route()` yang dipakai tersedia di routes | lengkap |
| Setiap `view()` yang dirender tersedia | lengkap |
| Setiap kelas `App\…` yang dirujuk tersedia | lengkap |
| `node --check` seluruh modul JavaScript | 0 error |
| Pemindaian fitur PHP 8.2+ | tidak ditemukan |

**Belum diuji (harus dijalankan di laptop Anda):** resolusi & instalasi Composer, Artisan, migration, routing saat runtime, autentikasi, hak akses role, CRUD, tampilan, dan integrasi frontend–backend. Seluruhnya tercakup oleh `setup-laragon.bat` dan 9 berkas feature test (`php artisan test`).
