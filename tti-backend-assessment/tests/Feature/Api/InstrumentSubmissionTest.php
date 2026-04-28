<?php

namespace Tests\Feature\Api;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Foundation\Testing\WithFaker;
use Tests\TestCase;

class InstrumentSubmissionTest extends TestCase
{

    // Route::post('/patients/{patientId}/submissions', [InstrumentSubmissionController::class, 'submit']);
    // Route::get('/patients/{patientId}/submissions', [InstrumentSubmissionController::class, 'getUserSubmissions']);
    // Route::get('/patients/{patientId}/submissions/{submissionId}', [InstrumentSubmissionController::class, 'getUserSubmission']);

    /**
     * A basic feature test example.
     */
    public function test_example(): void
    {
        $response = $this->get('/');

        $response->assertStatus(200);
    }
}
