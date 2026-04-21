<?php

namespace Database\Factories;

use App\Enums\QuestionType;
use App\Models\InstrumentQuestion;
use App\Models\Submission;
use Illuminate\Database\Eloquent\Factories\Factory;

class SubmissionAnswerFactory extends Factory
{
    public function definition(): array
    {
        return [
            'submission_id' => Submission::factory(),
            'instrument_question_id' => InstrumentQuestion::factory(),
            'value_int' => null,
            'value_bool' => null,
            'value_text' => null,
        ];
    }

    public function forQuestion(InstrumentQuestion $question): static
    {
        return $this->state(function () use ($question) {
            return match ($question->response_type) {
                QuestionType::Scale => [
                    'instrument_question_id' => $question->id,
                    'value_int' => fake()->numberBetween(1, 5),
                    'value_bool' => null,
                    'value_text' => null,
                ],
                QuestionType::YesNo => [
                    'instrument_question_id' => $question->id,
                    'value_int' => null,
                    'value_bool' => fake()->boolean(),
                    'value_text' => null,
                ],
                QuestionType::Text => [
                    'instrument_question_id' => $question->id,
                    'value_int' => null,
                    'value_bool' => null,
                    'value_text' => fake()->sentence(),
                ],
            };
        });
    }
}
