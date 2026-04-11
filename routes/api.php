<?php

use App\Http\Controllers\Api\InstrumentController;
use App\Http\Controllers\Api\PatientSubmissionController;
use Illuminate\Support\Facades\Route;

// 1. Create a new instrument with questions
Route::post('/instruments', [InstrumentController::class, 'store']);

// Patient-specific endpoints
Route::prefix('patients/{patientId}')->group(function () {

    // 2. List all submissions for a patient (paginated, newest first)
    Route::get('/submissions', [PatientSubmissionController::class, 'index']);

    // 3. Submit a completed instrument for a patient
    Route::post('/submissions', [PatientSubmissionController::class, 'store']);

    // 4. Get a single submission with all answers
    Route::get('/submissions/{submissionId}', [PatientSubmissionController::class, 'show']);

    // 5. Aggregate summary
    Route::get('/summary', [PatientSubmissionController::class, 'summary']);

});
