<?php

namespace App\Repositories\Contracts;

use App\Models\Submission;
use App\Models\SubmissionAnswer;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

interface SubmissionRepositoryInterface
{
    public function create(array $data): Submission;

    public function createAnswer(array $data): SubmissionAnswer;

    public function findByPatient(int $patientId, int $perPage = 15): LengthAwarePaginator;
}
