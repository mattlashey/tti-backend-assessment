<?php

namespace Database\Factories;

use App\Models\Answer;
use App\Models\Question;
use App\Models\Submission;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Answer>
 */
class AnswerFactory extends Factory
{
    public function definition(): array
    {
        return [
            'submission_id'  => Submission::factory(),
            'question_id'    => Question::factory(),
            'value_integer'  => null,
            'value_boolean'  => null,
            'value_text'     => null,
        ];
    }

    public function forQuestion(Question $question): static
    {
        return $this->state(function (array $attributes) use ($question) {
            return match ($question->response_type) {
                'scale_1_5' => ['question_id' => $question->id, 'value_integer' => fake()->numberBetween(1, 5)],
                'yes_no'    => ['question_id' => $question->id, 'value_boolean' => fake()->boolean()],
                'free_text' => ['question_id' => $question->id, 'value_text' => fake()->sentence()],
            };
        });
    }
}
