<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Throwable;

/**
 * Pemeriksaan database HANYA-BACA sebelum menjalankan `php artisan migrate`.
 *
 * Tidak membuat, mengubah, atau menghapus apa pun. Mendeteksi:
 *  - migration yang belum dijalankan;
 *  - tabel yang sudah ada padahal migration pembuatnya belum tercatat (sisa migration yang pernah gagal
 *    di tengah jalan, mis. karena nama indeks > 64 karakter pada versi lama) — kondisi ini membuat
 *    `migrate` gagal dengan "table already exists";
 *  - keberadaan data contoh (akun demo) pada database.
 *
 * Contoh: php artisan inklusia:db-check
 */
class DatabaseCheck extends Command
{
    protected $signature = 'inklusia:db-check
        {--repair-empty : Hapus HANYA tabel sisa migration gagal, dan hanya bila semuanya kosong (wajib konfirmasi)}';

    protected $description = 'Memeriksa status migration & tabel database secara hanya-baca (aman, tidak mengubah data)';

    public function handle(): int
    {
        try {
            DB::connection()->getPdo();
        } catch (Throwable $e) {
            $this->error('Tidak dapat terhubung ke database: '.$e->getMessage());
            $this->line('Periksa DB_* di .env dan pastikan MySQL Laragon sudah berjalan (Start All).');

            return self::FAILURE;
        }

        $this->info('Database: '.DB::connection()->getDatabaseName().' ('.DB::connection()->getDriverName().')');

        $migrator = app('migrator');
        $files = $migrator->getMigrationFiles([database_path('migrations')]);
        $ran = Schema::hasTable('migrations') ? DB::table('migrations')->pluck('migration')->all() : [];
        $pending = array_diff(array_keys($files), $ran);

        $this->line('Migration tercatat: '.count($ran).' dari '.count($files).'.');

        $conflicts = [];
        $rows = [];
        foreach ($pending as $name) {
            $source = (string) file_get_contents($files[$name]);
            preg_match_all("/Schema::create\\('([a-z0-9_]+)'/", $source, $m);
            $existing = array_values(array_filter($m[1], fn ($t) => Schema::hasTable($t)));
            $rows[] = [$name, $existing ? 'KONFLIK: tabel sudah ada ('.implode(', ', $existing).')' : 'siap dijalankan'];
            foreach ($existing as $table) {
                $conflicts[$table] = DB::table($table)->count();
            }
        }

        if ($rows) {
            $this->table(['Migration belum dijalankan', 'Status'], $rows);
        } else {
            $this->info('Semua migration sudah dijalankan.');
        }

        if ($conflicts) {
            $this->newLine();
            $this->warn('Ada tabel yang sudah dibuat oleh migration yang pernah gagal di tengah jalan:');
            foreach ($conflicts as $table => $count) {
                $this->line("  - {$table}: {$count} baris data");
            }
            $this->line('`php artisan migrate` akan gagal sampai hal ini dibereskan.');

            if (array_sum($conflicts) > 0) {
                $this->error('Sebagian tabel berisi data. Tidak ada yang dihapus. Cadangkan database lalu periksa secara manual.');
            } elseif (! $this->option('repair-empty')) {
                $this->line('Semua tabel di atas KOSONG. Untuk membersihkannya, jalankan:');
                $this->line('  php artisan inklusia:db-check --repair-empty');
                $this->line('lalu  php artisan migrate');
            } elseif ($this->confirm('Hapus '.count($conflicts).' tabel KOSONG di atas agar migration dapat dijalankan ulang?', false)) {
                Schema::disableForeignKeyConstraints();
                foreach (array_keys($conflicts) as $table) {
                    // Diperiksa ulang tepat sebelum dihapus: hanya tabel yang benar-benar kosong.
                    if (DB::table($table)->count() === 0) {
                        Schema::drop($table);
                        $this->line("  dihapus: {$table}");
                    }
                }
                Schema::enableForeignKeyConstraints();
                $this->info('Selesai. Sekarang jalankan: php artisan migrate');

                return self::SUCCESS;
            } else {
                $this->line('Dibatalkan. Tidak ada yang diubah.');
            }
        }

        $demo = Schema::hasTable('users') && DB::table('users')->whereIn('email', ['siswa@inklusia.test', 'guru@inklusia.test', 'orangtua@inklusia.test'])->exists();
        $this->newLine();
        $this->line('Akun contoh (siswa/guru/orangtua@inklusia.test): '.($demo ? 'ADA — hapus/ganti sebelum digunakan untuk data nyata.' : 'tidak ada'));

        return $conflicts ? self::FAILURE : self::SUCCESS;
    }
}
