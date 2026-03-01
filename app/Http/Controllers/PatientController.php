<?php

namespace App\Http\Controllers;

use App\Models\Patient;
use App\Http\Requests\StorePatientRequest;
use App\Http\Resources\PatientResource;

class PatientController extends Controller
{
    public function store(StorePatientRequest $request)
    {
        $patient = Patient::create($request->validated());
        
        return (new PatientResource($patient))
            ->response()
            ->setStatusCode(201);
    }
}