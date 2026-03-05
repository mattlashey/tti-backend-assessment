<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StoreInstrumentRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'title'                    => ['required', 'string', 'max:255'],
            'description'              => ['nullable', 'string'],
            'questions'                => ['required', 'array', 'min:1'],
            'questions.*.prompt'       => ['required', 'string'],
            'questions.*.response_type' => ['required', 'in:scale_1_5,yes_no,free_text'],
            'questions.*.order'        => ['required', 'integer', 'min:1'],
        ];
    }
}
