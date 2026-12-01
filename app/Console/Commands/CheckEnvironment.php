<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Throwable;

/**
 * Memeriksa kesiapan lingkungan INKLUSIA (PHP, ekstensi, database, storage, aset).
 * Contoh: php artisan inklusia:check
 */
class CheckEnvironment extends Command
{
    protected $signature = 'inklusia:check';

    protected $description = 'Memeriksa kesiapan lingkungan INKLUSIA (PHP 8.1, ekstensi, database, storage, aset Vite)';

    public function handle(): int
    {
        $rows = [];
        $ok = true;
        $add = function (string $item, bool $pass, string $detail) use (&$rows, &$ok) {
            $rows[] = [$item, $pass ? 'OK' : 'GAGAL', $detail];
            $ok = $ok && $pass;
        };

        $add('Versi PHP (>= 8.1)', version_compare(PHP_VERSION, '8.1.0', '>='), PHP_VERSION);
        $add('Laravel', str_starts_with(app()->version(), '10.'), app()->version());

        foreach (['pdo_mysql', 'mbstring', 'openssl', 'fileinfo', 'tokenizer', 'ctype', 'xml', 'curl'] as $ext) {
            $add("Ekstensi {$ext}", extension_loaded($ext), extension_loaded($ext) ? 'aktif' : 'aktifkan di Laragon: Menu > PHP > Extensions');
        }
        $add('Ekstensi pdo_sqlite (untuk php artisan test)', extension_loaded('pdo_sqlite'), extension_loaded('pdo_sqlite') ? 'aktif' : 'opsional, dibutuhkan untuk test');

        $add('APP_KEY', filled(config('app.key')), filled(config('app.key')) ? 'terisi' : 'jalankan php artisan key:generate');

        try {
            DB::connection()->getPdo();
            $add('Koneksi database', true, config('database.default').' / '.DB::connection()->getDatabaseName());
            $migrated = Schema::hasTable('users') && Schema::hasTable('learning_progress') && Schema::hasTable('student_enrollments');
            $add('Tabel INKLUSIA', $migrated, $migrated ? 'sudah dimigrasi' : 'jalankan php artisan migrate --seed');
        } catch (Throwable $e) {
            $add('Koneksi database', false, mb_strimwidth($e->getMessage(), 0, 90, '…'));
        }

        foreach (['storage/app/private', 'storage/framework/views', 'storage/logs', 'bootstrap/cache'] as $dir) {
            $add("Dapat ditulis: {$dir}", is_writable(base_path($dir)), base_path($dir));
        }

        $manifest = file_exists(public_path('build/manifest.json')) || file_exists(public_path('build/.vite/manifest.json'));
        $add('Aset frontend (npm run build)', $manifest, $manifest ? 'public/build tersedia' : 'jalankan npm install && npm run build');

        $upload = ini_get('upload_max_filesize');
        $add('upload_max_filesize', true, $upload.' (disarankan 100M untuk video)');

        $this->table(['Pemeriksaan', 'Status', 'Keterangan'], $rows);
        $ok ? $this->info('Lingkungan siap.') : $this->warn('Ada pemeriksaan yang gagal. Lihat kolom keterangan.');

        return $ok ? self::SUCCESS : self::FAILURE;
    }
}
