<?php

namespace App\Repositories;

use App\Models\Patient;
use App\Models\Submission;
use Illuminate\Support\Facades\DB;
use Illuminate\Pagination\LengthAwarePaginator;

class SubmissionRepository
{
    /**
     * Get a patient's submissions with their instrument, paginated and sorted.
     */
    public function getPaginatedByPatient(Patient $patient, int $perPage = 15): LengthAwarePaginator
    {
        return $patient->submissions()
            ->with('instrument')
            ->orderByDesc('submitted_at')
            ->paginate($perPage);
    }
    /**
     * Create a submission and its associated answers within a transaction.
     */
    public function createWithAnswers(array $submissionData, array $answersData): Submission
    {
        return DB::transaction(function () use ($submissionData, $answersData) {
            $submission = Submission::create($submissionData);

            foreach ($answersData as $answerData) {
                $submission->answers()->create([
                    'question_id' => $answerData['question_id'],
                    'response_value' => $answerData['value'],
                ]);
            }

            return $submission->load('answers');
        });
    }

    /**
     * Get a single submission with its relationships loaded.
     */
    public function getByIdWithRelationships(Submission $submission): Submission
    {
        return $submission->load(['instrument', 'answers.question']);
    }
}
