<?php

use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\InstrumentController;
use App\Http\Controllers\Api\PatientController;
use Illuminate\Support\Facades\Route;

Route::middleware('throttle:api')->group(function () {
    Route::post('/auth/token', [AuthController::class, 'token']);

    Route::middleware('auth:sanctum')->group(function () {

        Route::post('/auth/logout', [AuthController::class, 'logout']);

        Route::post('/patients', [PatientController::class, 'store']);

        Route::post('/instruments', [InstrumentController::class, 'store']);

    });
});
