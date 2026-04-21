<?php

namespace Database\Factories;

use App\Models\Instrument;
use App\Models\Patient;
use Illuminate\Database\Eloquent\Factories\Factory;

class SubmissionFactory extends Factory
{
    public function definition(): array
    {
        return [
            'patient_id' => Patient::factory(),
            'instrument_id' => Instrument::factory(),
            'submitted_at' => fake()->dateTimeBetween('-6 months', 'now'),
        ];
    }
}
