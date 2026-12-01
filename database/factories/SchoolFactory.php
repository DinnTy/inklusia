<?php

namespace Database\Factories;

use App\Models\School;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * Data sekolah fiktif khusus pengujian otomatis.
 *
 * @extends Factory<School>
 */
class SchoolFactory extends Factory
{
    public function definition(): array
    {
        return [
            'name' => 'Sekolah Uji '.fake()->unique()->numerify('###'),
            'education_level' => fake()->randomElement(['sd', 'smp', 'sma', 'slb']),
            'ownership' => fake()->randomElement(['negeri', 'swasta']),
            'address' => 'Jl. Pengujian No. '.fake()->numberBetween(1, 99),
            'city' => 'Kota Uji',
            'province' => 'Provinsi Uji',
            'latitude' => fake()->latitude(-8, -6),
            'longitude' => fake()->longitude(106, 112),
            'description' => 'Data fiktif untuk pengujian otomatis.',
            'verification_status' => 'verified',
            'verified_at' => now(),
        ];
    }

    public function pending(): static
    {
        return $this->state(fn () => ['verification_status' => 'pending', 'verified_at' => null]);
    }
}
