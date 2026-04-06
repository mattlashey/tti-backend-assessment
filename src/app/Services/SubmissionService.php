<?php

namespace App\Services;

use App\Models\Patient;
use App\Models\Submission;
use App\Repositories\SubmissionRepository;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

class SubmissionService
{
    protected $submissionRepository;

    public function __construct(SubmissionRepository $submissionRepository)
    {
        $this->submissionRepository = $submissionRepository;
    }

    /**
     * Get patient submissions paginated.
     */
    public function getPatientSubmissions(Patient $patient, int $perPage = 10): LengthAwarePaginator
    {
        try {
            return $this->submissionRepository->getPaginatedByPatient($patient, $perPage);
        } catch (\Exception $e) {
            \Log::error('Fetching patient submissions failed: ' . $e->getMessage());
            throw $e;
        }
    }

    /**
     * Store a new submission for a patient.
     */
    public function storeSubmission(Patient $patient, array $data): Submission
    {
        try {
            $submissionData = [
                'patient_id' => $patient->id,
                'instrument_id' => $data['instrument_id'],
                'submitted_at' => $data['submitted_at'] ?? now(),
            ];

            return $this->submissionRepository->createWithAnswers($submissionData, $data['answers']);
        } catch (\Exception $e) {
            \Log::error('Submission failed: ' . $e->getMessage());
            throw $e;
        }
    }

    /**
     * Get details for a specific submission, ensuring it belongs to the patient.
     */
    public function getSubmissionDetails(Patient $patient, Submission $submission): Submission
    {
        try {
            if ($submission->patient_id !== $patient->id) {
                abort(404, 'Submission not found for this patient.');
            }

            return $this->submissionRepository->getByIdWithRelationships($submission);
        } catch (\Exception $e) {
            \Log::error('Fetching submission details failed: ' . $e->getMessage());
            throw $e;
        }
    }
}
