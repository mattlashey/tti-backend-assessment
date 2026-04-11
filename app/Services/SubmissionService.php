<?php

namespace App\Services;

use App\Models\Submission;
use App\Repositories\Contracts\SubmissionRepositoryInterface;

readonly class SubmissionService
{
    public function __construct(
        private SubmissionRepositoryInterface $repository
    ) {}

    public function processNewSubmission(int $patientId, array $validatedData): Submission
    {
        return $this->repository->createWithAnswers($patientId, $validatedData);
    }
}
