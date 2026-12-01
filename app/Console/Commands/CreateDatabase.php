<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use PDO;
use Throwable;

/**
 * Membuat database MySQL (default: inklusia_db) bila belum ada.
 * Contoh: php artisan inklusia:create-database
 */
class CreateDatabase extends Command
{
    protected $signature = 'inklusia:create-database';

    protected $description = 'Membuat database MySQL sesuai DB_DATABASE di .env (bila belum ada)';

    public function handle(): int
    {
        $config = config('database.connections.'.config('database.default'));

        if (($config['driver'] ?? null) !== 'mysql') {
            $this->warn('Perintah ini hanya untuk koneksi MySQL. Driver saat ini: '.($config['driver'] ?? '-'));

            return self::SUCCESS;
        }

        $name = $config['database'];
        if (! preg_match('/^[A-Za-z0-9_]+$/', $name)) {
            $this->error('Nama database hanya boleh berisi huruf, angka, dan garis bawah.');

            return self::FAILURE;
        }

        try {
            $pdo = new PDO(
                sprintf('mysql:host=%s;port=%s', $config['host'], $config['port']),
                $config['username'],
                $config['password'],
                [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]
            );
            $pdo->exec("CREATE DATABASE IF NOT EXISTS `{$name}` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci");
        } catch (Throwable $e) {
            $this->error('Gagal terhubung ke MySQL: '.$e->getMessage());
            $this->line('Pastikan MySQL di Laragon sudah berjalan (Start All) dan DB_USERNAME/DB_PASSWORD di .env benar.');

            return self::FAILURE;
        }

        $this->info("Database `{$name}` siap.");

        return self::SUCCESS;
    }
}
