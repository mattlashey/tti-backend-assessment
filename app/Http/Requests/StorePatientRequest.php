<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StorePatientRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:255'],
            'date_of_birth' => ['required', 'date', 'before:today'],
            'medical_record_number' => ['required', 'string', 'max:64', 'unique:patients,medical_record_number'],
        ];
    }

    public function messages(): array
    {
        return [
            'medical_record_number.unique' => 'The medical record number must be unique.',
        ];
    }
}
