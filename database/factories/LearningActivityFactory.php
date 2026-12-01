<?php

namespace Database\Factories;

use App\Models\LearningActivity;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<LearningActivity>
 */
class LearningActivityFactory extends Factory
{
    public function definition(): array
    {
        return [
            'teacher_id' => User::factory()->teacher(),
            'title' => 'Aktivitas '.fake()->words(2, true),
            'instructions' => fake()->sentence(12),
            'type' => 'task',
            'response_format' => 'any',
            'due_at' => now()->addWeek(),
            'max_score' => 100,
        ];
    }
}
