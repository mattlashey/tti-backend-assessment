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
            'title' => ['required','string','max:255'],
            'description' => ['nullable','string'],
            'questions' => ['required','array','min:1'],
            'questions.*.order' => ['required','integer','min:1','distinct'],
            'questions.*.prompt' => ['required','string'],
            'questions.*.response_type' => ['required','in:scale_1_5,yes_no,free_text'],
        ];
    }
}