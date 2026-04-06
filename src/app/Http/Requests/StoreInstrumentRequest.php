<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StoreInstrumentRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, \Illuminate\Contracts\Validation\ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'title' => 'required|string|max:255',
            'description' => 'nullable|string',
            'questions' => 'required|array|min:1',
            'questions.*.prompt' => 'required|string',
            'questions.*.response_type' => 'required|in:scale_1_5,yes_no,free_text',
            'questions.*.order' => 'integer|min:0|distinct',
        ];
    }

    /**
     * Get the custom messages for validator errors.
     */
    public function messages(): array
    {
        return [
            'title.required' => 'Instrument title is required.',
            'questions.required' => 'At least one question is required for the instrument.',
            'questions.array' => 'Questions must be an array.',
            'questions.min' => 'At least one question is required.',
            'questions.*.prompt.required' => 'Every question must have a prompt.',
            'questions.*.response_type.required' => 'Every question must have a response type.',
            'questions.*.response_type.in' => 'Response type must be scale_1_5, yes_no, or free_text.',
        ];
    }
}
