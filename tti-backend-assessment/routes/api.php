<?php

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\PatientController;
use App\Http\Controllers\InstrumentController;
use App\Http\Controllers\InstrumentSubmissionController;

Route::get('/user', function (Request $request) {
    return $request->user();
})->middleware('auth:sanctum');

//
// | Method | Endpoint | Description |
// |--------|----------|-------------|
// | `POST` | `/api/patients` | Create a new patient |
// | `POST` | `/api/instruments` | Create a new instrument with questions |
// | `POST` | `/api/patients/{id}/submissions` | Submit a completed instrument for a patient |
// | `GET` | `/api/patients/{id}/submissions` | List all submissions for a patient (paginated, newest first) |
// | `GET` | `/api/patients/{id}/submissions/{id}` | Get a single submission with all answers |
// | `GET` | `/api/patients/{id}/summary` | Aggregate summary (see below) |

Route::middleware('auth:sanctum')->group(function () {
    Route::post('/patients', [PatientController::class, 'create']);
    Route::post('/instruments', [InstrumentController::class, 'create']);
    Route::post('/patients/{patientId}/submissions', [InstrumentSubmissionController::class, 'submit']);
    Route::get('/patients/{patientId}/submissions', [InstrumentSubmissionController::class, 'getUserSubmissions']);
    Route::get('/patients/{patientId}/submissions/{submissionId}', [InstrumentSubmissionController::class, 'getUserSubmission']);
    Route::get('/patients/{patientId}/summary', [PatientController::class, 'summary']);
});
                    