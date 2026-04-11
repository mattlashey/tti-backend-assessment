<?php

namespace App\Repositories\Contracts;

use App\Models\Submission;
use Illuminate\Support\Collection;

interface SubmissionRepositoryInterface
{
    public function createWithAnswers(int $patientId, array $data): Submission;

    public function getSubmissionById(int $patientId, int $submissionId): ?Submission;

    public function getMetrics(int $patientId, int $instrumentId): ?object;

    public function getAggregatedSummaries(int $patientId, int $instrumentId): Collection;

    public function getPaginatedSubmissions(int $patientId, int $perPage = 15);
}
