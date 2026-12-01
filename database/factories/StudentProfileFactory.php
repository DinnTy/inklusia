<?php

namespace Database\Factories;

use App\Models\StudentProfile;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<StudentProfile>
 */
class StudentProfileFactory extends Factory
{
    public function definition(): array
    {
        return [
            'parent_id' => User::factory()->parentRole(),
            'full_name' => fake()->name(),
            'nickname' => fake()->firstName(),
            'birth_date' => fake()->dateTimeBetween('-15 years', '-6 years'),
            'education_level' => 'sd',
            'grade' => 'Kelas '.fake()->numberBetween(1, 6),
            'share_preferences_with_teacher' => true,
            'share_progress_with_student' => true,
            'consent_given_at' => now(),
        ];
    }
}
