<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\SubmissionController;
use App\Http\Controllers\PatientController;
use App\Http\Controllers\InstrumentController;




Route::get('/health', function () {
    return response()->json(['ok' => true]);
});

Route::scopeBindings()
    ->controller(SubmissionController::class)
    ->prefix('patients/{patient}')
    ->group(function () {
        Route::get('/submissions', 'index');
        Route::get('/submissions/{submission}', 'show');
        Route::post('/submissions', 'store');
        Route::get('/summary', 'summary');
    });

Route::post('/patients', [PatientController::class, 'store']);
Route::post('/instruments', [InstrumentController::class, 'store']);
