<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        // Data referensi (wajib).
        $this->call([
            RoleSeeder::class,
            LearningFormatSeeder::class,
            ReferenceDataSeeder::class,
            AchievementSeeder::class,
            SiteContentSeeder::class,
            AdminSeeder::class,
        ]);

        // Data CONTOH hanya dibuat bila diminta secara eksplisit (SEED_DEMO_DATA=true) dan bukan di produksi.
        // Untuk demo tanpa mengubah .env: php artisan db:seed --class=DemoSeeder
        if (filter_var(env('SEED_DEMO_DATA', false), FILTER_VALIDATE_BOOLEAN)) {
            $this->call(DemoSeeder::class);
        }
    }
}
