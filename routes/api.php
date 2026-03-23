<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\PatientController;
use App\Http\Controllers\InstrumentController;
use App\Http\Controllers\SubmissionController;

// Patient routes
Route::post('/patients', [PatientController::class, 'store']);
Route::get('/patients/{patient}/submissions', [PatientController::class, 'getSubmissions']);
Route::get('/patients/{patient}/summary', [PatientController::class, 'getSummary']);

// Instrument routes
Route::post('/instruments', [InstrumentController::class, 'store']);

// Submission routes
Route::post('/patients/{patient}/submissions', [SubmissionController::class, 'store']);
Route::get('/patients/{patient}/submissions/{submission}', [SubmissionController::class, 'show']);