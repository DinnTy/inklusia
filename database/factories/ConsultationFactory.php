<?php

namespace Database\Factories;

use App\Models\Consultation;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Consultation>
 */
class ConsultationFactory extends Factory
{
    public function definition(): array
    {
        return [
            'subject' => 'Konsultasi '.fake()->words(3, true),
            'status' => 'pending',
            'last_message_at' => now(),
        ];
    }
}
