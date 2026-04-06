<?php

namespace App\Http\Controllers;

use App\Models\Patient;
use App\Http\Requests\StorePatientRequest;
use App\Http\Requests\GetSummaryRequest;
use App\Http\Resources\PatientResource;
use App\Http\Resources\PatientSummaryResource;
use App\Services\PatientService;
use Illuminate\Http\Request;

class PatientController extends Controller
{
    protected $patientService;

    public function __construct(PatientService $patientService)
    {
        $this->patientService = $patientService;
    }

    /**
     * Store a newly created patient.
     */
    public function store(StorePatientRequest $request)
    {
        $patient = $this->patientService->registerPatient($request->validated());
        
        return (new PatientResource($patient))
            ->response()
            ->setStatusCode(201);
    }

    /**
     * Get an aggregated view of a patient's responses to a specific instrument.
     */
    public function getSummary(GetSummaryRequest $request, Patient $patient)
    {
        $summaryData = $this->patientService->getInstrumentSummary(
            $patient, 
            (int) $request->validated('instrument_id')
        );

        if (!$summaryData['has_data']) {
            return response()->json([
                'message' => 'No submissions found for this instrument.',
                'patient' => [
                    'id' => $patient->id,
                    'name' => $patient->name,
                ],
            ], 404);
        }

        $summaryData['patient'] = $patient;

        return (new PatientSummaryResource($summaryData))
            ->response()
            ->setStatusCode(200);
    }
}
