<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;
// use Illuminate\Foundation\Testing\WithFaker;
use App\Models\Patient;
use App\Models\Instrument;
use App\Models\Submission;

class PatientSummaryApiTest extends TestCase
{
    use RefreshDatabase;

    public function test_it_calculates_summary_math_correctly()
    {
        // 1. Arrange: Create fake data
        $patient = Patient::factory()->create();
        $instrument = Instrument::create(['title' => 'Math Test Instrument']);
        
        $q1 = $instrument->questions()->create(['order' => 1, 'prompt' => 'Scale Question', 'response_type' => 'scale_1_5']);
        $q2 = $instrument->questions()->create(['order' => 2, 'prompt' => 'Yes/No Question', 'response_type' => 'yes_no']);

        // Submission 1: Scale is 2, Yes/No is True (1)
        $sub1 = Submission::create(['patient_id' => $patient->id, 'instrument_id' => $instrument->id, 'submitted_at' => now()]);
        $sub1->answers()->create(['question_id' => $q1->id, 'value_int' => 2]);
        $sub1->answers()->create(['question_id' => $q2->id, 'value_bool' => true]);

        // Submission 2: Scale is 4, Yes/No is False (0)
        $sub2 = Submission::create(['patient_id' => $patient->id, 'instrument_id' => $instrument->id, 'submitted_at' => now()]);
        $sub2->answers()->create(['question_id' => $q1->id, 'value_int' => 4]);
        $sub2->answers()->create(['question_id' => $q2->id, 'value_bool' => false]);

        // 2. Act: Hit the summary endpoint
        $response = $this->getJson("/api/patients/{$patient->id}/summary?instrument_id={$instrument->id}");

        // 3. Assert: Verify the SQL math is working
        $response->assertStatus(200)
                 ->assertJsonFragment(['total_submissions' => 2])
                 // Math Check: (2 + 4) / 2 = 3
                 ->assertJsonPath('questions.0.metric.average', 3) 
                 // Math Check: 1 True out of 2 = 50%
                 ->assertJsonPath('questions.1.metric.yes_percentage', 50); 
    }

    public function test_it_requires_instrument_id_query_parameter()
    {
        $patient = Patient::factory()->create();

        // Hit the endpoint WITHOUT the ?instrument_id=X parameter
        $response = $this->getJson("/api/patients/{$patient->id}/summary");

        // Assert it throws our validation error
        $response->assertStatus(422)
                 ->assertJsonValidationErrors(['instrument_id']);
    }
}