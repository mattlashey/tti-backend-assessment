<?php

namespace App\Http\Controllers;

use App\Models\Patient;
use App\Models\Submission;
use App\Http\Requests\StoreSubmissionRequest;
use App\Http\Resources\SubmissionResource;
use App\Services\SubmissionService;
use Illuminate\Http\Request;

class SubmissionController extends Controller
{
    protected $submissionService;

    public function __construct(SubmissionService $submissionService)
    {
        $this->submissionService = $submissionService;
    }

    /**
     * Get all submissions for a patient (paginated, newest first).
     */
    public function index(Request $request, Patient $patient)
    {
        $perPage = (int) $request->query('per_page', 15);
        $submissions = $this->submissionService->getPatientSubmissions($patient, $perPage);

        return SubmissionResource::collection($submissions)
            ->response()
            ->setStatusCode(200);
    }

    /**
     * Store a new submission and its answers.
     */
    public function store(StoreSubmissionRequest $request, Patient $patient)
    {
        $submission = $this->submissionService->storeSubmission($patient, $request->validated());

        return (new SubmissionResource($submission))
            ->response()
            ->setStatusCode(201);
    }

    /**
     * Display a specific submission.
     */
    public function show(Patient $patient, Submission $submission)
    {
        $submission = $this->submissionService->getSubmissionDetails($patient, $submission);

        return (new SubmissionResource($submission))
            ->response()
            ->setStatusCode(200);
    }
}
