<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Throwable;

class ProductionAudit extends Command
{
    protected $signature = 'inklusia:production-audit';

    protected $description = 'Audit database INKLUSIA secara hanya-baca';

    public function handle(): int
    {
        try {
            DB::connection()->getPdo();

            $this->info('=== INKLUSIA DATABASE AUDIT ===');
            $this->line('Database: ' . DB::connection()->getDatabaseName());
            $this->line('Driver: ' . DB::connection()->getDriverName());

            $tables = [
                'users',
                'roles',
                'learning_materials',
                'quizzes',
                'learning_activities',
                'schools',
                'student_profiles',
                'migrations',
            ];

            $this->newLine();
            $this->info('--- JUMLAH DATA ---');

            foreach ($tables as $table) {
                if (Schema::hasTable($table)) {
                    $this->line(
                        $table . ': ' . DB::table($table)->count()
                    );
                } else {
                    $this->warn($table . ': TABEL TIDAK DITEMUKAN');
                }
            }

            if (Schema::hasTable('users') && Schema::hasTable('roles')) {
                $this->newLine();
                $this->info('--- AKUN BERDASARKAN ROLE ---');

                $roles = DB::table('roles')
                    ->select('id', 'slug')
                    ->get();

                foreach ($roles as $role) {
                    $count = DB::table('users')
                        ->where('role_id', $role->id)
                        ->count();

                    $this->line($role->slug . ': ' . $count);
                }
            }

            if (Schema::hasTable('learning_materials')) {
                $this->newLine();
                $this->info('--- STATUS MATERI ---');

                $materials = DB::table('learning_materials');

                $this->line(
                    'Materi publik: ' .
                    (clone $materials)->where('visibility', 'public')->count()
                );

                $this->line(
                    'Materi ditugaskan: ' .
                    (clone $materials)->where('visibility', 'assigned')->count()
                );

                $this->line(
                    'Materi diterbitkan: ' .
                    (clone $materials)->where('is_published', true)->count()
                );

                $this->line(
                    'Materi publik dan diterbitkan: ' .
                    (clone $materials)
                        ->where('visibility', 'public')
                        ->where('is_published', true)
                        ->count()
                );
            }

            if (Schema::hasTable('migrations')) {
                $this->newLine();
                $this->info('--- MIGRATION ---');

                $this->line(
                    'Migration tercatat: ' .
                    DB::table('migrations')->count()
                );
            }

            $this->newLine();
            $this->info('Audit selesai. Tidak ada data yang diubah.');

            return self::SUCCESS;

        } catch (Throwable $e) {
            $this->error('Audit gagal: ' . $e->getMessage());

            return self::FAILURE;
        }
    }
}
