<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class GetSummaryRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'instrument_id' => ['required', 'integer', 'exists:instruments,id'],
        ];
    }

    public function messages(): array
    {
        return [
            'instrument_id.required' => 'Instrument ID is required.',
            'instrument_id.integer' => 'Instrument ID must be an integer.',
            'instrument_id.exists' => 'The selected instrument does not exist.',
        ];
    }
}
