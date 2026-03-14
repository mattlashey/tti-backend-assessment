<?php

namespace Tests\Traits;

use App\Models\Patient;
use App\Models\User;

trait AuthenticatesApi
{
    /**
     * Get auth headers for an admin user (full access).
     */
    protected function authHeaders(): array
    {
        return $this->authHeadersForUser(User::factory()->create([
            'email' => 'admin@example.com',
            'role' => 'admin',
        ]));
    }

    /**
     * Get auth headers for a patient user (can only access own patient record).
     */
    protected function patientAuthHeaders(?Patient $patient = null): array
    {
        $patient = $patient ?? Patient::factory()->create();
        $user = User::factory()->create([
            'email' => 'patient@example.com',
            'role' => 'patient',
            'patient_id' => $patient->id,
        ]);

        return $this->authHeadersForUser($user);
    }

    protected function authHeadersForUser(User $user): array
    {
        $token = $user->createToken('api-token')->plainTextToken;

        return ['Authorization' => 'Bearer ' . $token];
    }
}
