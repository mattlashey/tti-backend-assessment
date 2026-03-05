<?php

use App\Http\Controllers\InstrumentController;
use App\Http\Controllers\PatientController;
use App\Http\Controllers\SubmissionController;
use App\Http\Controllers\SummaryController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| API Routes
|--------------------------------------------------------------------------
*/

Route::post('/patients', [PatientController::class, 'store']);
Route::post('/instruments', [InstrumentController::class, 'store']);

Route::prefix('/patients/{patient}')->group(function () {
    Route::post('/submissions', [SubmissionController::class, 'store']);
    Route::get('/submissions', [SubmissionController::class, 'index']);
    Route::get('/submissions/{submission}', [SubmissionController::class, 'show']);
    Route::get('/summary', [SummaryController::class, 'show']);
});
