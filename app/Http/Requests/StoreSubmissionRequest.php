<?php

declare(strict_types=1);

namespace App\Http\Requests;

use App\Models\Instrument;
use Illuminate\Contracts\Validation\Validator;
use Illuminate\Foundation\Http\FormRequest;

class StoreSubmissionRequest extends FormRequest
{
    public function rules(): array
    {
        return [
            'instrument_id' => ['required', 'integer', 'exists:instruments,id'],
            'submitted_at'  => ['nullable', 'date'],
            'answers'       => ['required', 'array'],
            'answers.*.question_id' => ['required', 'integer'],
            'answers.*.value'       => ['present'],
        ];
    }

    public function after(): array
    {
        return [
            function (Validator $validator) {
                if ($validator->errors()->isNotEmpty()) {
                    return;
                }

                $instrument = Instrument::with('questions')->find($this->integer('instrument_id'));

                if (! $instrument) {
                    return;
                }

                $answers = collect($this->input('answers', []));
                $submittedQuestionIds = $answers->pluck('question_id')->map(fn($id) => (int) $id);
                $requiredQuestionIds = $instrument->questions->pluck('id');

                $missing = $requiredQuestionIds->diff($submittedQuestionIds);
                if ($missing->isNotEmpty()) {
                    $validator->errors()->add(
                        'answers',
                        'Missing answers for question IDs: ' . $missing->join(', ') . '.'
                    );
                }

                $extra = $submittedQuestionIds->diff($requiredQuestionIds);
                if ($extra->isNotEmpty()) {
                    $validator->errors()->add(
                        'answers',
                        'Answers reference question IDs not in this instrument: ' . $extra->join(', ') . '.'
                    );
                }

                $questionMap = $instrument->questions->keyBy('id');
                foreach ($answers as $index => $answerData) {
                    $questionId = (int) ($answerData['question_id'] ?? 0);
                    $value = $answerData['value'] ?? null;
                    $question = $questionMap->get($questionId);

                    if (! $question) {
                        continue;
                    }

                    $error = $this->validateAnswerValue($question->response_type, $value);
                    if ($error) {
                        $validator->errors()->add("answers.{$index}.value", $error);
                    }
                }
            },
        ];
    }

    private function validateAnswerValue(string $responseType, mixed $value): ?string
    {
        return match ($responseType) {
            'scale_1_5' => (is_int($value) || (is_string($value) && ctype_digit($value)))
                && (int) $value >= 1
                && (int) $value <= 5
                ? null
                : 'Must be an integer between 1 and 5.',

            'yes_no' => is_bool($value)
                ? null
                : 'Must be a boolean (true or false).',

            'free_text' => is_string($value)
                ? null
                : 'Must be a string.',

            default => 'Unknown response type.',
        };
    }
}
