<?php

namespace Database\Factories;

use App\Models\Instrument;
use App\Models\InstrumentQuestion;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<InstrumentQuestion>
 */
class InstrumentQuestionFactory extends Factory
{
    protected $model = InstrumentQuestion::class;

    public function definition(): array
    {
        return [
            'instrument_id' => Instrument::factory(),
            'prompt' => fake()->sentence() . '?',
            'question_order' => fake()->numberBetween(1, 10),
            'response_type' => fake()->randomElement(['scale_1_5', 'yes_no', 'free_text']),
        ];
    }
}