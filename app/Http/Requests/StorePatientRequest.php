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
            'date_of_birth' => ['required', 'date', 'before:today', 'after:1900-01-01'],
            'mrn' => ['required', 'string', 'max:255', 'unique:patients,mrn'],
        ];
    }

    public function messages(): array
    {
        return [
            'name.required' => 'Patient name is required.',
            'name.max' => 'Patient name may not be greater than 255 characters.',
            'date_of_birth.required' => 'Date of birth is required.',
            'date_of_birth.before' => 'Date of birth must be in the past.',
            'date_of_birth.after' => 'Date of birth must be after 1900-01-01.',
            'mrn.required' => 'Medical record number is required.',
            'mrn.unique' => 'This medical record number is already registered.',
            'mrn.max' => 'Medical record number may not be greater than 255 characters.',
        ];
    }
}
