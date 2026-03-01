<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\PatientController;
use App\Http\Controllers\InstrumentController;
use App\Http\Controllers\SubmissionController;
use App\Http\Controllers\PatientSummaryController;

Route::middleware('throttle:api')->group(function () {

    Route::post('/patients', [PatientController::class, 'store']);
    Route::post('/instruments', [InstrumentController::class, 'store']);

    Route::post('/patients/{patient}/submissions', [SubmissionController::class, 'store']);
    Route::get('/patients/{patient}/submissions', [SubmissionController::class, 'index']);
    Route::get('/patients/{patient}/submissions/{submission}', [SubmissionController::class, 'show']);

    Route::get('/patients/{patient}/summary', PatientSummaryController::class);
});