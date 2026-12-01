<?php

namespace Database\Seeders;

use App\Models\AccessibilityPreference;
use App\Models\Role;
use App\Models\User;
use Illuminate\Database\Seeder;

class AdminSeeder extends Seeder
{
    public function run(): void
    {
        $email = env('INKLUSIA_ADMIN_EMAIL', 'admin@inklusia.test');
        $password = env('INKLUSIA_ADMIN_PASSWORD');

        if (blank($password) && ! User::where('email', $email)->exists()) {
            if (app()->environment('local', 'testing')) {
                // Hanya untuk pengembangan lokal. Segera ganti setelah login pertama.
                $password = 'Password123!';
                $this->command?->warn("Admin {$email} dibuat dengan kata sandi bawaan pengembangan. Atur INKLUSIA_ADMIN_PASSWORD untuk lingkungan lain.");
            } else {
                $password = \Illuminate\Support\Str::password(16);
                $this->command?->warn("Admin {$email} dibuat dengan kata sandi acak: {$password} — simpan sekarang, lalu ganti setelah login.");
            }
        }

        $admin = User::firstOrCreate(
            ['email' => $email],
            [
                'role_id' => Role::idFor(Role::ADMIN),
                'name' => 'Administrator INKLUSIA',
                'password' => $password ?? \Illuminate\Support\Str::password(16),
                'status' => 'active',
                'email_verified_at' => now(),
            ]
        );

        AccessibilityPreference::firstOrCreate(['user_id' => $admin->id], AccessibilityPreference::DEFAULTS);
    }
}
