<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StorePatientRequest extends FormRequest
{
    protected function prepareForValidation(): void
    {
        $this->merge([
            'name' => is_string($this->input('name')) ? trim($this->input('name')) : $this->input('name'),
            'date_of_birth' => is_string($this->input('date_of_birth')) ? trim($this->input('date_of_birth')) : $this->input('date_of_birth'),
            'mrn' => is_string($this->input('mrn')) ? trim($this->input('mrn')) : $this->input('mrn'),
        ]);
    }

    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:255'],
            'date_of_birth' => ['required', 'date'],
            'mrn' => ['required', 'string', 'max:50', 'unique:patients,mrn'],
        ];
    }
}
