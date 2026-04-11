<?php

namespace Database\Factories;

use App\Models\Patient;
use Illuminate\Database\Eloquent\Factories\Factory;

class PatientFactory extends Factory
{
    protected $model = Patient::class;

    public function definition(): array
    {
        return [
            'name' => fake()->name(),
            'dob' => fake()->dateTimeBetween('-80 years', '-18 years')->format('Y-m-d'),
            // Generates a random Medical Record Number
            'mrn' => fake()->unique()->bothify('MRN-########'),
        ];
    }
}
