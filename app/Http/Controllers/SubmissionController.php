<?php

namespace App\Http\Controllers;

use App\Http\Requests\SubmissionSummaryRequest;
use App\Http\Requests\StoreSubmissionRequest;
use App\Http\Resources\SubmissionResource;
use App\Http\Resources\SubmissionSummaryResource;
use App\Models\Patient;
use App\Models\Submission;
use App\Repositories\SubmissionRepository;
use App\Services\SubmissionService;
use Illuminate\Http\Request;

class SubmissionController extends Controller
{
    public function __construct(
        private SubmissionRepository $repository,
        private SubmissionService $service
    ) {
    }

    public function index(Request $request, Patient $patient)
    {
        $perPage = (int) $request->query('per_page', 15);
        $perPage = max(1, min($perPage, 100));

        $submissions = $this->repository->listByPatient($patient, $perPage);

        return SubmissionResource::collection($submissions);
    }

    public function show(Patient $patient, Submission $submission)
    {
        $submission = $this->repository->findForPatientWithAnswers($patient, $submission);

        return new SubmissionResource($submission);
    }

    public function summary(SubmissionSummaryRequest $request, Patient $patient)
    {
        $instrumentId = (int) $request->validated('instrument_id');

        $summary = $this->service->summarizeForPatientAndInstrument($patient, $instrumentId);

        return new SubmissionSummaryResource((object) $summary);
    }

    public function store(StoreSubmissionRequest $request, Patient $patient)
    {
        $submission = $this->service->createForPatient($patient, $request->validated());

        return (new SubmissionResource($submission))
            ->additional(['message' => 'Submission created successfully.'])
            ->response()
            ->setStatusCode(201);
    }
}
