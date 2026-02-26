<?php

namespace App\Http\Controllers;

use App\Http\Requests\StorePatientRequest;
use App\Http\Resources\PatientResource;
use App\Models\Patient;

class PatientController extends Controller
{
    public function store(StorePatientRequest $request)
    {
        $patient = Patient::create($request->validated());

        return (new PatientResource($patient))
            ->additional(['message' => 'Patient created successfully.'])
            ->response()
            ->setStatusCode(201);
    }
}
