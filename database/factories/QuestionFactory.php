<?php

namespace Database\Factories;

use App\Models\Instrument;
use App\Models\Question;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Question>
 */
class QuestionFactory extends Factory
{
    public function definition(): array
    {
        return [
            'instrument_id' => Instrument::factory(),
            'prompt'        => fake()->sentence() . '?',
            'response_type' => fake()->randomElement(['scale_1_5', 'yes_no', 'free_text']),
            'sort_order'    => 0,
        ];
    }

    public function scale(): static
    {
        return $this->state(fn(array $attributes) => ['response_type' => 'scale_1_5']);
    }

    public function yesNo(): static
    {
        return $this->state(fn(array $attributes) => ['response_type' => 'yes_no']);
    }

    public function freeText(): static
    {
        return $this->state(fn(array $attributes) => ['response_type' => 'free_text']);
    }
}
