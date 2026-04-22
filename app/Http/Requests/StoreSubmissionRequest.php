<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StoreSubmissionRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'instrument_id' => ['required', 'integer', 'exists:instruments,id'],
            'answers' => ['required', 'array', 'min:1'],
            'answers.*' => ['required', 'array'],
            'answers.*.question_id' => ['required', 'integer', 'exists:instrument_questions,id'],
            'answers.*.value' => ['present'],
        ];
    }

    public function messages(): array
    {
        return [
            'instrument_id.required' => 'Instrument ID is required.',
            'instrument_id.exists' => 'The selected instrument does not exist.',
            'answers.required' => 'Answers are required.',
            'answers.min' => 'At least one answer is required.',
            'answers.*.question_id.required' => 'Each answer must include a question ID.',
            'answers.*.question_id.exists' => 'One or more question IDs do not exist.',
            'answers.*.value.present' => 'Each answer must include a value field.',
        ];
    }
}
