<?php

namespace Database\Factories;

use App\Enums\QuestionType;
use App\Models\Instrument;
use Illuminate\Database\Eloquent\Factories\Factory;

class InstrumentQuestionFactory extends Factory
{
    public function definition(): array
    {
        return [
            'instrument_id' => Instrument::factory(),
            'prompt' => fake()->sentence().'?',
            'response_type' => fake()->randomElement(QuestionType::cases())->value,
            'sort_order' => 0,
        ];
    }
}
