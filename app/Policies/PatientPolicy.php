<?php

namespace App\Policies;

use App\Models\Patient;
use App\Models\User;

class PatientPolicy
{
    /**
     * Create patient - admin only.
     */
    public function create(User $user): bool
    {
        return $user->isAdmin();
    }

    /**
     * View patient data (submissions, summary) - admin or patient viewing own record.
     */
    public function view(User $user, Patient $patient): bool
    {
        if ($user->isAdmin()) {
            return true;
        }

        return $user->patient_id !== null && (int) $user->patient_id === (int) $patient->id;
    }

    /**
     * Update patient status - admin only.
     */
    public function update(User $user, Patient $patient): bool
    {
        return $user->isAdmin();
    }

    /**
     * Delete/deactivate patient - admin only.
     */
    public function delete(User $user, Patient $patient): bool
    {
        return $user->isAdmin();
    }

    /**
     * Create submission for patient - admin or patient submitting for self.
     */
    public function createSubmission(User $user, Patient $patient): bool
    {
        if ($user->isAdmin()) {
            return true;
        }

        return $user->patient_id !== null && (int) $user->patient_id === (int) $patient->id;
    }
}
