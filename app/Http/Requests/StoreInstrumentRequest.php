<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Contracts\Validation\Validator;
use Illuminate\Http\Exceptions\HttpResponseException;

class StoreInstrumentRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'title' => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string'],
            'questions' => ['required', 'array', 'min:1'],

            'questions.*.position' => ['required', 'integer', 'min:1'],
            'questions.*.prompt' => ['required', 'string'],
            'questions.*.response_type' => ['required', 'in:scale_1_5,yes_no,free_text'],
        ];
    }

    public function messages(): array
    {
        return [
            'questions.required' => 'At least one question is required.',
            'questions.*.response_type.in' => 'Question response_type must be one of: scale_1_5, yes_no, free_text.',
        ];
    }

    public function after(): array
    {
        return [
            function ($validator) {
                $questions = $this->input('questions', []);
                $positions = collect($questions)->pluck('position');

                if ($positions->count() !== $positions->unique()->count()) {
                    $validator->errors()->add('questions', 'Question positions must be unique within the instrument.');
                }
            },
        ];
    }

    protected function failedValidation(Validator $validator): void
    {
        throw new HttpResponseException(
            response()->json([
                'message' => 'Validation failed.',
                'errors' => $validator->errors(),
            ], 422)
        );
    }
}
