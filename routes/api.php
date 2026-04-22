<?php

use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\InstrumentController;
use App\Http\Controllers\Api\PatientController;
use App\Http\Controllers\Api\SubmissionController;
use App\Http\Controllers\Api\SummaryController;
use Illuminate\Support\Facades\Route;

Route::middleware('throttle:api')->group(function () {
    Route::post('/auth/token', [AuthController::class, 'token']);

    Route::middleware('auth:sanctum')->group(function () {

        Route::post('/auth/logout', [AuthController::class, 'logout']);

        Route::post('/patients', [PatientController::class, 'store']);

        Route::post('/instruments', [InstrumentController::class, 'store']);

        // Scoped nested binding ensures the resolved submission belongs to the
        // resolved patient for nested patient submission routes.
        Route::scopeBindings()->prefix('/patients/{patient}')->group(function () {
            Route::post('/submissions', [SubmissionController::class, 'store']);
            Route::get('/submissions', [SubmissionController::class, 'index']);
            Route::get('/submissions/{submission}', [SubmissionController::class, 'show']);

            Route::get('/summary', SummaryController::class);
        });

    });
});
