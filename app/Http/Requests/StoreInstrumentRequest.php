<?php

namespace App\Http\Requests;

use App\Enums\QuestionType;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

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
            'description' => ['nullable', 'string', 'max:1000'],
            'questions' => ['required', 'array', 'min:1'],
            'questions.*' => ['required', 'array'],
            'questions.*.prompt' => ['required', 'string', 'max:1000'],
            'questions.*.response_type' => ['required', Rule::enum(QuestionType::class)],
        ];
    }

    public function messages(): array
    {
        return [
            'title.required' => 'Instrument title is required.',
            'questions.required' => 'At least one question is required.',
            'questions.min' => 'At least one question is required.',
            'questions.*.prompt.required' => 'Each question must have a prompt.',
            'questions.*.response_type.required' => 'Each question must have a response type.',
            'questions.*.response_type.enum' => 'Response type must be one of: scale_1_5, yes_no, free_text.',
        ];
    }
}
