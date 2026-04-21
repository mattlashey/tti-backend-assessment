<?php

namespace App\Services;

use App\Models\Patient;
use App\Repositories\Contracts\PatientRepositoryInterface;

class PatientService
{
    public function __construct(
        private PatientRepositoryInterface $repository
    ) {}

    public function create(array $data): Patient
    {
        return $this->repository->create($data);
    }
}
