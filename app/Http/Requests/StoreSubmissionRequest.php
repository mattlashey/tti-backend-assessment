<?php

namespace App\Http\Requests;

use App\Models\Instrument;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Contracts\Validation\Validator;
use Illuminate\Validation\ValidationException;

class StoreSubmissionRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'instrument_id'      => ['required', 'integer', 'exists:instruments,id'],
            'submitted_at'       => ['nullable', 'date'],
            'answers'            => ['required', 'array'],
            'answers.*.question_id' => ['required', 'integer', 'exists:questions,id'],
            'answers.*.value'    => ['required'],
        ];
    }

    /**
     * After base validation passes, verify that:
     * 1. Every question in the instrument has been answered.
     * 2. Each answer value matches its question's response_type.
     */
    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $validator) {
            if ($validator->errors()->isNotEmpty()) {
                // Base rules failed; no point running deeper checks.
                return;
            }

            $instrumentId = $this->input('instrument_id');
            $instrument   = Instrument::with('questions')->find($instrumentId);

            if (! $instrument) {
                return;
            }

            $questionMap = $instrument->questions->keyBy('id');
            $answeredIds = collect($this->input('answers', []))->pluck('question_id');

            // Ensure every question is covered
            $missingIds = $questionMap->keys()->diff($answeredIds);
            foreach ($missingIds as $id) {
                $validator->errors()->add(
                    'answers',
                    "Question ID {$id} ({$questionMap[$id]->prompt}) is required but was not answered."
                );
            }

            // Ensure answer values match their response_type
            foreach ($this->input('answers', []) as $index => $answer) {
                $questionId = $answer['question_id'] ?? null;
                $value      = $answer['value'] ?? null;

                if (! $questionMap->has($questionId)) {
                    $validator->errors()->add(
                        "answers.{$index}.question_id",
                        "Question ID {$questionId} does not belong to instrument {$instrumentId}."
                    );
                    continue;
                }

                $responseType = $questionMap[$questionId]->response_type;
                $error        = $this->validateAnswerValue($value, $responseType);

                if ($error) {
                    $validator->errors()->add(
                        "answers.{$index}.value",
                        $error
                    );
                }
            }
        });
    }

    private function validateAnswerValue(mixed $value, string $responseType): ?string
    {
        return match ($responseType) {
            'scale_1_5' => $this->validateScale($value),
            'yes_no'    => $this->validateYesNo($value),
            'free_text' => is_string($value) ? null : 'Answer must be a string.',
            default     => null,
        };
    }

    private function validateScale(mixed $value): ?string
    {
        if (! is_numeric($value) || (int) $value != $value) {
            return 'Scale answer must be an integer.';
        }

        $int = (int) $value;

        if ($int < 1 || $int > 5) {
            return 'Scale answer must be between 1 and 5.';
        }

        return null;
    }

    private function validateYesNo(mixed $value): ?string
    {
        // Accept true/false, "true"/"false", 1/0
        $accepted = [true, false, 1, 0, '1', '0', 'true', 'false'];

        if (! in_array($value, $accepted, strict: true)) {
            return 'Yes/No answer must be a boolean (true or false).';
        }

        return null;
    }
}
