<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Patient;
use App\Http\Requests\CompletePatientProfileRequest;
use App\Http\Requests\StorePatientRequest;
use App\Http\Requests\UpdatePatientStatusRequest;
use App\Http\Resources\PatientResource;
use App\Services\PatientService;
use App\Services\SummaryService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class PatientController extends Controller
{
    public function __construct(
        private PatientService $patientService,
        private SummaryService $summaryService
    ) {}

    /**
     * @OA\Post(
     *     path="/patients",
     *     summary="Create a new patient",
     *     tags={"Patients"},
     *     @OA\RequestBody(required=true, @OA\JsonContent(
     *         required={"name","date_of_birth","mrn"},
     *         @OA\Property(property="name", type="string", example="John Doe"),
     *         @OA\Property(property="date_of_birth", type="string", format="date", example="1985-03-15"),
     *         @OA\Property(property="mrn", type="string", example="MRN001")
     *     )),
     *     @OA\Response(response=201, description="Patient created"),
     *     @OA\Response(response=422, description="Validation error")
     * )
     */
    public function createPatient(StorePatientRequest $request): JsonResponse
    {
        $this->authorize('create', Patient::class);

        $patient = $this->patientService->createPatient($request->validated());

        return response()->json(new PatientResource($patient), 201);
    }

    /**
     * @OA\Post(
     *     path="/patients/complete-profile",
     *     summary="Complete patient profile (submit name, date_of_birth, email)",
     *     tags={"Patients"},
     *     security={{"sanctum":{}}},
     *     @OA\RequestBody(required=true, @OA\JsonContent(
     *         required={"name","date_of_birth","email"},
     *         @OA\Property(property="name", type="string", example="John Doe"),
     *         @OA\Property(property="date_of_birth", type="string", format="date", example="1985-03-15"),
     *         @OA\Property(property="email", type="string", format="email", example="patient@example.com")
     *     )),
     *     @OA\Response(response=200, description="Profile updated, returns MRN"),
     *     @OA\Response(response=403, description="Forbidden"),
     *     @OA\Response(response=404, description="No patient record found for this email")
     * )
     */
    public function completeProfile(CompletePatientProfileRequest $request): JsonResponse
    {
        $data = $request->validated();
        $user = Auth::user();

        if (! $user->isAdmin() && strtolower($data['email']) !== strtolower($user->email)) {
            return response()->json(['message' => 'You can only complete your own profile.'], 403);
        }

        $patient = $this->patientService->completeProfileByEmail($data['email'], $data);

        if (! $patient) {
            return response()->json(['message' => 'No patient record found for this email.'], 404);
        }

        return response()->json([
            'mrn' => $patient->mrn,
            'id' => $patient->id,
            'name' => $patient->name,
            'date_of_birth' => $patient->date_of_birth?->format('Y-m-d'),
        ]);
    }

    public function updatePatientStatus(UpdatePatientStatusRequest $request, int $id): JsonResponse
    {
        $patient = Patient::findOrFail($id);
        $this->authorize('update', $patient);

        $isActive = (bool) $request->validated('is_active');
        $patient = $this->patientService->updatePatientStatus($id, $isActive);

        return response()->json([
            'id' => $patient->id,
            'is_active' => $patient->is_active,
            'message' => $patient->is_active ? 'Patient activated successfully.' : 'Patient deactivated successfully.',
        ]);
    }

    public function safeDeletePatient(int $id): JsonResponse
    {
        $patient = Patient::findOrFail($id);
        $this->authorize('delete', $patient);

        $patient = $this->patientService->safeDeletePatient($id);

        return response()->json([
            'id' => $patient->id,
            'is_active' => $patient->is_active,
            'message' => 'Patient deactivated successfully.',
        ]);
    }

    /**
     * @OA\Get(
     *     path="/patients/{id}/summary",
     *     summary="Get patient summary for an instrument",
     *     tags={"Patients"},
     *     @OA\Parameter(name="id", in="path", required=true, @OA\Schema(type="integer")),
     *     @OA\Parameter(name="instrument_id", in="query", required=true, @OA\Schema(type="integer")),
     *     @OA\Response(response=200, description="Summary data"),
     *     @OA\Response(response=404, description="Not found")
     * )
     */
    public function getPatientSummary(Request $request, int $id): JsonResponse
    {
        $patient = Patient::findOrFail($id);
        $this->authorize('view', $patient);

        $instrumentId = $request->query('instrument_id');
        if (! $instrumentId) {
            return response()->json(['message' => 'instrument_id query parameter is required.'], 422);
        }

        $summary = $this->summaryService->getPatientSummary($id, (int) $instrumentId);

        return response()->json(new \App\Http\Resources\SummaryResource($summary));
    }
}
