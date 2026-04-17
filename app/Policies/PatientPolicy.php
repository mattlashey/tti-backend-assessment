<?php

namespace App\Policies;

use App\Models\Patient;
use App\Models\User;
use Illuminate\Auth\Access\Response;

class PatientPolicy
{
    /** Only clinicians may create patient records. */
    public function create(User $user): bool
    {
        return $user->isClinician();
    }

    /** Clinicians see any patient; a patient user sees only their own record. */
    public function view(User $user, Patient $patient): bool
    {
        return $user->isClinician() || $patient->user_id === $user->id;
    }
}
