<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StorePatientRequest extends FormRequest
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
            'name' => 'required|string|max:255',
            'date_of_birth' => 'required|date',
            'mrn' => 'required|string|max:255|unique:patients,mrn',
        ];
    }

    /**
     * Get custom messages for validator errors.
     *
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'name.required' => 'Patient name is required.',
            'name.string' => 'Patient name must be a string.',
            'name.max' => 'Patient name cannot exceed 255 characters.',
            'date_of_birth.required' => 'Date of birth is required.',
            'date_of_birth.date' => 'Date of birth must be a valid date.',
            'mrn.required' => 'MRN is required.',
            'mrn.string' => 'MRN must be a string.',
            'mrn.max' => 'MRN cannot exceed 255 characters.',
            'mrn.unique' => 'This MRN is already in use.',
        ];
    }
}