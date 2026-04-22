<?php

namespace App\Repositories;

use App\Models\Submission;
use App\Models\SubmissionAnswer;
use App\Repositories\Contracts\SubmissionRepositoryInterface;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

class SubmissionRepository implements SubmissionRepositoryInterface
{
    public function create(array $data): Submission
    {
        return Submission::create($data);
    }

    public function createAnswer(array $data): SubmissionAnswer
    {
        return SubmissionAnswer::create($data);
    }

    public function findByPatient(int $patientId, int $perPage = 15): LengthAwarePaginator
    {
        return Submission::with('instrument:id,title')
            ->where('patient_id', $patientId)
            ->orderBy('submitted_at', 'desc')
            ->paginate($perPage);
    }
}
