<?php

namespace App\Repositories;

use App\Models\Patient;
use Illuminate\Database\Eloquent\Collection;

class PatientRepository
{
    /**
     * Create a new patient.
     */
    public function create(array $data): Patient
    {
        return Patient::create($data);
    }

    /**
     * Get a patient's submissions for a specific instrument with answers.
     */
    public function getSubmissionsForInstrument(Patient $patient, int $instrumentId): Collection
    {
        return $patient->submissions()
            ->where('instrument_id', $instrumentId)
            ->with(['answers.question'])
            ->get();
    }
}
