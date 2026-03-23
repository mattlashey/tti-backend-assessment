<?php

namespace Database\Factories;

use App\Models\InstrumentQuestion;
use App\Models\Submission;
use App\Models\SubmissionAnswer;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<SubmissionAnswer>
 */
class SubmissionAnswerFactory extends Factory
{
    protected $model = SubmissionAnswer::class;

    public function definition(): array
    {
        return [
            'submission_id' => Submission::factory(),
            'instrument_question_id' => InstrumentQuestion::factory(),
            'answer_integer' => null,
            'answer_boolean' => null,
            'answer_text' => null,
        ];
    }

    public function scale(int $value = 3): static
    {
        return $this->state(fn () => [
            'answer_integer' => $value,
            'answer_boolean' => null,
            'answer_text' => null,
        ]);
    }

    public function yesNo(bool $value): static
    {
        return $this->state(fn () => [
            'answer_integer' => null,
            'answer_boolean' => $value,
            'answer_text' => null,
        ]);
    }

    public function freeText(string $value): static
    {
        return $this->state(fn () => [
            'answer_integer' => null,
            'answer_boolean' => null,
            'answer_text' => $value,
        ]);
    }
}