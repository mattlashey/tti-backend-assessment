<?php

namespace App\Observers;

use App\Models\Patient;
use App\Services\AuditLogger;

class PatientObserver
{
    public function created(Patient $patient): void
    {
        app(AuditLogger::class)->logModelEvent(
            'patient.created',
            $patient,
            null,
            $patient->getAttributes()
        );
    }

    public function updated(Patient $patient): void
    {
        $changes = $patient->getChanges();
        unset($changes['updated_at']);

        if (empty($changes)) {
            return;
        }

        $original = $patient->getOriginal();
        $oldValues = array_intersect_key($original, $changes);

        app(AuditLogger::class)->logModelEvent(
            'patient.updated',
            $patient,
            $oldValues,
            $changes
        );
    }
}
