<?php

namespace App\Services;

use App\Models\Patient;
use Illuminate\Pagination\LengthAwarePaginator;

class PatientService
{
    public function createPatient(array $data): Patient
    {
        return Patient::create([
            'name' => $data['name'],
            'date_of_birth' => $data['date_of_birth'],
            'mrn' => $data['mrn'],
        ]);
    }

    public function getPatientSubmissions(int $patientId, int $perPage = 15): LengthAwarePaginator
    {
        return Patient::findOrFail($patientId)
            ->submissions()
            ->with(['instrument', 'answers.question'])
            ->orderByDesc('submitted_at')
            ->paginate($perPage);
    }

    public function updatePatientStatus(int $patientId, bool $isActive): Patient
    {
        $patient = Patient::findOrFail($patientId);
        $patient->is_active = $isActive;
        $patient->save();

        return $patient->refresh();
    }

    public function safeDeletePatient(int $patientId): Patient
    {
        return $this->updatePatientStatus($patientId, false);
    }

    public function completeProfileByEmail(string $email, array $data): ?Patient
    {
        $patient = Patient::where('email', $email)->first();

        if (! $patient) {
            return null;
        }

        $patient->name = $data['name'];
        $patient->date_of_birth = $data['date_of_birth'];
        $patient->save();

        return $patient->fresh();
    }
}
