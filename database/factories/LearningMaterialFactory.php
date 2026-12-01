<?php

namespace Database\Factories;

use App\Models\LearningMaterial;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<LearningMaterial>
 */
class LearningMaterialFactory extends Factory
{
    public function definition(): array
    {
        return [
            'author_id' => User::factory()->teacher(),
            'title' => 'Materi '.fake()->unique()->words(3, true),
            'subject' => 'Bahasa Indonesia',
            'education_level' => 'sd',
            'description' => fake()->sentence(),
            'content' => fake()->paragraphs(2, true),
            'visibility' => 'assigned',
            'is_published' => true,
        ];
    }

    public function public(): static
    {
        return $this->state(fn () => ['visibility' => 'public']);
    }
}
