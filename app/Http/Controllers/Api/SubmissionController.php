<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreSubmissionRequest;
use App\Http\Resources\SubmissionListResource;
use App\Http\Resources\SubmissionResource;
use App\Models\Patient;
use App\Models\Submission;
use App\Services\SubmissionService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class SubmissionController extends Controller
{
    public function __construct(
        private SubmissionService $service
    ) {}

    public function store(StoreSubmissionRequest $request, Patient $patient): JsonResponse
    {
        $submission = $this->service->create($patient, $request->validated());

        return SubmissionResource::make($submission)
            ->response()
            ->setStatusCode(201);
    }

    public function index(Request $request, Patient $patient): AnonymousResourceCollection
    {
        $perPage = min(max($request->integer('per_page', 15), 1), 100);

        $submissions = $this->service->listForPatient($patient, $perPage);

        return SubmissionListResource::collection($submissions);
    }

    public function show(Patient $patient, Submission $submission): SubmissionResource
    {
        return SubmissionResource::make(
            $submission->load('answers.instrumentQuestion')
        );
    }
}
