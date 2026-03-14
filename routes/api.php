<?php

use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\InstrumentController;
use App\Http\Controllers\Api\PatientController;
use App\Http\Controllers\Api\SubmissionController;
use Illuminate\Support\Facades\Route;

Route::get('/auth/google/redirect', [AuthController::class, 'googleRedirect'])->middleware('throttle:api');
Route::get('/auth/google/callback', [AuthController::class, 'googleCallback'])->middleware('throttle:api');

Route::middleware(['auth:sanctum', 'throttle:api'])->group(function () {
    Route::post('/auth/logout', [AuthController::class, 'logout']);
    Route::get('/auth/me', [AuthController::class, 'me']);
});

// Public PRO API routes for local verification
Route::middleware(['auth:sanctum', 'throttle:api'])->group(function () {
    // POST
    Route::post('/patients', [PatientController::class, 'createPatient']);
    Route::post('/patients/complete-profile', [PatientController::class, 'completeProfile']);
    Route::post('/instruments', [InstrumentController::class, 'createInstrument']);
    Route::post('/patients/{id}/submissions', [SubmissionController::class, 'createSubmission']);

    // PATCH
    Route::patch('/patients/{id}/status', [PatientController::class, 'updatePatientStatus']);

    // DELETE (safe delete)
    Route::delete('/patients/{id}', [PatientController::class, 'safeDeletePatient']);

    // GET
    Route::get('/patients/{id}/submissions', [SubmissionController::class, 'listPatientSubmissions']);
    Route::get('/patients/{id}/submissions/{submissionId}', [SubmissionController::class, 'getPatientSubmission']);
    Route::get('/patients/{id}/summary', [PatientController::class, 'getPatientSummary']);
});
