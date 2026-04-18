<?php

declare(strict_types=1);

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rules\Password;

class RegisterRequest extends FormRequest
{
    public function rules(): array
    {
        return [
            'name'                  => ['required', 'string', 'max:255'],
            'email'                 => ['required', 'email', 'unique:users,email'],
            'password'              => ['required', 'confirmed', Password::min(8)],
            'role'                  => ['required', 'in:clinician,patient'],
            // patient users must supply their MRN to link to an existing patient record
            'mrn'                   => ['required_if:role,patient', 'nullable', 'exists:patients,mrn'],
        ];
    }
}
