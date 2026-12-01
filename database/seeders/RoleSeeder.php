<?php

namespace Database\Seeders;

use App\Models\Role;
use Illuminate\Database\Seeder;

class RoleSeeder extends Seeder
{
    public function run(): void
    {
        $roles = [
            ['slug' => Role::ADMIN, 'name' => 'Administrator', 'description' => 'Mengelola platform, data sekolah, dan pengguna.'],
            ['slug' => Role::TEACHER, 'name' => 'Guru', 'description' => 'Membuat materi, aktivitas, dan mendampingi siswa yang ditugaskan.'],
            ['slug' => Role::PARENT, 'name' => 'Orang Tua', 'description' => 'Mengelola profil anak dan berkomunikasi dengan guru.'],
            ['slug' => Role::STUDENT, 'name' => 'Siswa', 'description' => 'Mengakses materi dan aktivitas pembelajaran.'],
        ];

        foreach ($roles as $role) {
            Role::updateOrCreate(['slug' => $role['slug']], $role);
        }
    }
}
