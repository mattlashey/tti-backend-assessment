<?php

use App\Http\Controllers\AuthController;
use App\Http\Controllers\InstrumentController;
use App\Http\Controllers\PatientController;
use App\Http\Controllers\SubmissionController;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

Route::get('/user', function (Request $request) {
    return $request->user();
})->middleware('auth:sanctum');

Route::prefix('auth')->group(function () {
    Route::post('/register', [AuthController::class, 'register']);
    Route::post('/login', [AuthController::class, 'login']);

    Route::middleware('auth:sanctum')->group(function () {
        Route::post('/logout', [AuthController::class, 'logout']);
        Route::get('/me', [AuthController::class, 'me']);
    });
});

Route::middleware('auth:sanctum')->group(function () {
    Route::get('/instruments', [InstrumentController::class, 'index']);
    Route::post('/instruments', [InstrumentController::class, 'store']);
    Route::get('/instruments/{instrument}', [InstrumentController::class, 'show']);

    Route::post('/patients', [PatientController::class, 'store']);
    Route::get('/patients/{patient}', [PatientController::class,    'show']);
    Route::get('/patients', [PatientController::class,    'index']);
    Route::prefix('/patients/{patient}')->group(function () {
        Route::post('/submissions', [SubmissionController::class, 'store']);
        Route::get('/submissions', [SubmissionController::class, 'index']);
        Route::get('/submissions/{submission}', [SubmissionController::class, 'show']);
        Route::get('/summary', [PatientController::class,    'summary']);
    });
});
