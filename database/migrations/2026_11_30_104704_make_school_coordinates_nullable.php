<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Koordinat sekolah menjadi opsional (fitur peta/GIS dihapus).
 *
 * Versi sebelumnya memakai ->change() yang di Laravel 10 membutuhkan doctrine/dbal
 * (tidak terpasang) sehingga `migrate` gagal. Versi ini memakai SQL native per driver
 * tanpa dependency tambahan. Tidak ada data yang dihapus di MySQL.
 */
return new class extends Migration
{
    public function up(): void
    {
        $driver = DB::connection()->getDriverName();

        if ($driver === 'mysql' || $driver === 'mariadb') {
            DB::statement('ALTER TABLE `schools` MODIFY `latitude` DECIMAL(10,7) NULL');
            DB::statement('ALTER TABLE `schools` MODIFY `longitude` DECIMAL(10,7) NULL');

            return;
        }

        if ($driver === 'sqlite') {
            // SQLite tidak mendukung MODIFY. Kolom dibuat ulang sebagai nullable
            // (SQLite hanya dipakai untuk pengujian; nilai koordinat lama tidak dipakai lagi).
            foreach (['latitude', 'longitude'] as $column) {
                if (Schema::hasColumn('schools', $column)) {
                    DB::statement("ALTER TABLE schools DROP COLUMN {$column}");
                }
                DB::statement("ALTER TABLE schools ADD COLUMN {$column} NUMERIC NULL");
            }
        }
    }

    public function down(): void
    {
        $driver = DB::connection()->getDriverName();

        if ($driver === 'mysql' || $driver === 'mariadb') {
            DB::statement('UPDATE `schools` SET `latitude` = 0 WHERE `latitude` IS NULL');
            DB::statement('UPDATE `schools` SET `longitude` = 0 WHERE `longitude` IS NULL');
            DB::statement('ALTER TABLE `schools` MODIFY `latitude` DECIMAL(10,7) NOT NULL');
            DB::statement('ALTER TABLE `schools` MODIFY `longitude` DECIMAL(10,7) NOT NULL');
        }
    }
};
