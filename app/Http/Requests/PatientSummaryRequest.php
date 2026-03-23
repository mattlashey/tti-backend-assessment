<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class PatientSummaryRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'instrument_id' => ['required', 'integer', Rule::exists('instruments', 'id')],
        ];
    }

    public function messages(): array
    {
        return [
            'instrument_id.required' => 'Instrument id is required.',
            'instrument_id.integer' => 'Instrument id must be an integer.',
            'instrument_id.exists' => 'Instrument not found.',
        ];
    }
}