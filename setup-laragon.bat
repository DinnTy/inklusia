@echo off
REM =====================================================================
REM  INKLUSIA - Instalasi otomatis untuk Laragon 6 (PHP 8.1.10, Laravel 10)
REM  Jalankan dari Terminal Laragon:  setup-laragon.bat
REM  Opsi:  setup-laragon.bat demo    (tambahkan akun & data CONTOH untuk demo)
REM         setup-laragon.bat fresh   (PERINGATAN: menghapus SELURUH tabel & data, lalu membuat ulang + data contoh)
REM  Tanpa opsi, data yang sudah ada TIDAK dihapus (hanya menjalankan migration yang belum dijalankan).
REM =====================================================================
setlocal
cd /d "%~dp0"

echo.
echo [1/9] Memeriksa PHP, Composer, Node.js, NPM...
php -r "exit(version_compare(PHP_VERSION,'8.1.0','>=')?0:1);"
if errorlevel 1 (
    echo PHP 8.1 atau lebih baru tidak ditemukan di PATH. Buka Terminal dari Laragon.
    goto :fail
)
php -v | findstr /B "PHP"
call composer --version || goto :fail
call node -v || goto :fail
call npm -v || goto :fail

echo.
echo [2/9] Menyiapkan file .env...
if not exist .env (
    copy .env.example .env >nul
    echo .env dibuat dari .env.example
) else (
    echo .env sudah ada, tidak diubah.
)

echo.
echo [3/9] composer install (membuat vendor\ dan composer.lock untuk PHP 8.1.10)...
call composer install --no-interaction --prefer-dist
if errorlevel 1 goto :fail

echo.
echo [4/9] Membuat APP_KEY...
findstr /R /C:"^APP_KEY=base64:" .env >nul
if errorlevel 1 (
    php artisan key:generate --ansi
    if errorlevel 1 goto :fail
) else (
    echo APP_KEY sudah ada, dilewati.
)

echo.
echo [5/9] Membuat database MySQL (bila belum ada)...
php artisan inklusia:create-database
if errorlevel 1 goto :fail

echo.
echo [6/9] Migrasi dan seeder...
php artisan inklusia:db-check
if /I "%1"=="fresh" (
    echo PERINGATAN: opsi "fresh" akan MENGHAPUS SELURUH TABEL DAN DATA di database ini.
    choice /M "Lanjutkan menghapus semua data"
    if errorlevel 2 goto :fail
    php artisan migrate:fresh --seed --force
    if errorlevel 1 goto :fail
    php artisan db:seed --class=DemoSeeder --force
) else (
    php artisan migrate --seed --force
    if errorlevel 1 goto :fail
    if /I "%1"=="demo" php artisan db:seed --class=DemoSeeder --force
)
if errorlevel 1 goto :fail

echo.
echo [7/9] npm install (membuat node_modules\ dan package-lock.json)...
call npm install
if errorlevel 1 goto :fail

echo.
echo [8/9] Build aset frontend (Vite 4)...
call npm run build
if errorlevel 1 goto :fail

echo.
echo [9/9] Pemeriksaan lingkungan dan pengujian otomatis...
php artisan optimize:clear
php artisan inklusia:check
php artisan test

echo.
echo =====================================================================
echo  Selesai. Buka http://inklusia.test (Laragon: Menu ^> Apache ^> Reload)
echo  atau jalankan: php artisan serve  lalu buka http://127.0.0.1:8000
echo  Akun demo: admin@inklusia.test / Password123!
echo =====================================================================
endlocal
exit /b 0

:fail
echo.
echo *** Instalasi berhenti karena ada langkah yang gagal. Baca pesan error di atas. ***
endlocal
exit /b 1
