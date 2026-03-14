<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreSubmissionRequest;
use App\Http\Resources\SubmissionResource;
use App\Models\Patient;
use App\Services\PatientService;
use App\Services\SubmissionService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class SubmissionController extends Controller
{
    public function __construct(
        private PatientService $patientService,
        private SubmissionService $submissionService
    ) {}

    /**
     * @OA\Post(
     *     path="/patients/{patientId}/submissions",
     *     summary="Submit a completed instrument",
     *     tags={"Submissions"},
     *     @OA\Parameter(name="patientId", in="path", required=true, @OA\Schema(type="integer")),
     *     @OA\RequestBody(required=true, @OA\JsonContent(
     *         required={"instrument_id","answers"},
     *         @OA\Property(property="instrument_id", type="integer"),
     *         @OA\Property(property="submitted_at", type="string", format="date-time"),
     *         @OA\Property(property="answers", type="array", @OA\Items(
     *             @OA\Property(property="question_id", type="integer"),
     *             @OA\Property(property="value")
     *         ))
     *     )),
     *     @OA\Response(response=201, description="Submission created"),
     *     @OA\Response(response=422, description="Validation error")
     * )
     */
    public function createSubmission(StoreSubmissionRequest $request, int $patientId): JsonResponse
    {
        $patient = Patient::findOrFail($patientId);
        $this->authorize('createSubmission', $patient);

        try {
            $submission = $this->submissionService->createSubmission($patientId, $request->validated());
            return response()->json(new SubmissionResource($submission), 201);
        } catch (\InvalidArgumentException $e) {
            return response()->json(['message' => $e->getMessage()], 422);
        }
    }

    /**
     * @OA\Get(
     *     path="/patients/{patientId}/submissions",
     *     summary="List submissions for a patient",
     *     tags={"Submissions"},
     *     @OA\Parameter(name="patientId", in="path", required=true, @OA\Schema(type="integer")),
     *     @OA\Parameter(name="per_page", in="query", @OA\Schema(type="integer")),
     *     @OA\Response(response=200, description="Paginated submissions")
     * )
     */
    public function listPatientSubmissions(Request $request, int $patientId): JsonResponse
    {
        $patient = Patient::findOrFail($patientId);
        $this->authorize('view', $patient);

        $submissions = $this->patientService->getPatientSubmissions($patientId, $request->integer('per_page', 15));
        return response()->json(SubmissionResource::collection($submissions));
    }

    /**
     * @OA\Get(
     *     path="/patients/{patientId}/submissions/{submissionId}",
     *     summary="Get a single submission with answers",
     *     tags={"Submissions"},
     *     @OA\Parameter(name="patientId", in="path", required=true, @OA\Schema(type="integer")),
     *     @OA\Parameter(name="submissionId", in="path", required=true, @OA\Schema(type="integer")),
     *     @OA\Response(response=200, description="Submission details"),
     *     @OA\Response(response=404, description="Not found")
     * )
     */
    public function getPatientSubmission(int $patientId, int $submissionId): JsonResponse
    {
        $patient = Patient::findOrFail($patientId);
        $this->authorize('view', $patient);

        $submission = $this->submissionService->getSubmissionForPatient($patientId, $submissionId);
        return response()->json(new SubmissionResource($submission));
    }
}
