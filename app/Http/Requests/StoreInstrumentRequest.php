<?php

namespace App\Http\Requests;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class StoreInstrumentRequest extends FormRequest
{
    public function rules(): array
    {
        return [
            'title'                      => ['required', 'string', 'max:255'],
            'description'                => ['nullable', 'string'],
            'questions'                  => ['required', 'array', 'min:1'],
            'questions.*.prompt'         => ['required', 'string'],
            'questions.*.response_type'  => ['required', 'string', 'in:scale_1_5,yes_no,free_text'],
            'questions.*.sort_order'     => ['nullable', 'integer', 'min:0'],
        ];
    }
}
