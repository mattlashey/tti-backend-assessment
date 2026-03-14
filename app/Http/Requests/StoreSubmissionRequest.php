<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StoreSubmissionRequest extends FormRequest
{
    protected function prepareForValidation(): void
    {
        $answers = $this->input('answers', []);

        if (is_array($answers)) {
            foreach ($answers as $index => $answer) {
                if (! is_array($answer)) {
                    continue;
                }

                if (array_key_exists('value', $answer) && is_string($answer['value'])) {
                    $answers[$index]['value'] = trim($answer['value']);
                }
            }
        }

        $this->merge([
            'submitted_at' => is_string($this->input('submitted_at')) ? trim($this->input('submitted_at')) : $this->input('submitted_at'),
            'answers' => $answers,
        ]);
    }

    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'instrument_id' => ['required', 'integer', 'exists:instruments,id'],
            'submitted_at' => ['nullable', 'date'],
            'answers' => ['required', 'array'],
            'answers.*.question_id' => ['required', 'integer', 'exists:questions,id'],
            'answers.*.value' => ['present'],
        ];
    }
}
