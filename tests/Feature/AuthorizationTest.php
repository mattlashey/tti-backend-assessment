<?php

namespace Tests\Feature;

use App\Models\Instrument;
use App\Models\Patient;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;
use Tests\Traits\AuthenticatesApi;

class AuthorizationTest extends TestCase
{
    use RefreshDatabase, AuthenticatesApi;

    public function test_patient_cannot_create_patient(): void
    {
        $patient = Patient::factory()->create();
        $response = $this->postJson('/api/patients', [
            'name' => 'Jane Doe',
            'date_of_birth' => '1990-05-15',
            'mrn' => 'MRN999',
        ], $this->patientAuthHeaders($patient));

        $response->assertStatus(403);
    }

    public function test_patient_cannot_create_instrument(): void
    {
        $patient = Patient::factory()->create();
        $response = $this->postJson('/api/instruments', [
            'title' => 'Test Instrument',
            'questions' => [
                ['prompt' => 'Q1?', 'response_type' => 'scale_1_5', 'order' => 1],
            ],
        ], $this->patientAuthHeaders($patient));

        $response->assertStatus(403);
    }

    public function test_patient_cannot_update_another_patient_status(): void
    {
        $ownPatient = Patient::factory()->create();
        $otherPatient = Patient::factory()->create();

        $response = $this->patchJson("/api/patients/{$otherPatient->id}/status", [
            'is_active' => false,
        ], $this->patientAuthHeaders($ownPatient));

        $response->assertStatus(403);
    }

    public function test_patient_cannot_delete_another_patient(): void
    {
        $ownPatient = Patient::factory()->create();
        $otherPatient = Patient::factory()->create();

        $response = $this->deleteJson("/api/patients/{$otherPatient->id}", [], $this->patientAuthHeaders($ownPatient));

        $response->assertStatus(403);
    }

    public function test_patient_cannot_view_another_patient_summary(): void
    {
        $ownPatient = Patient::factory()->create();
        $otherPatient = Patient::factory()->create();
        $instrument = Instrument::create(['title' => 'Test', 'description' => null]);
        $instrument->questions()->create(['prompt' => 'Q?', 'response_type' => 'scale_1_5', 'order' => 1]);

        $response = $this->getJson(
            "/api/patients/{$otherPatient->id}/summary?instrument_id={$instrument->id}",
            $this->patientAuthHeaders($ownPatient)
        );

        $response->assertStatus(403);
    }

    public function test_patient_can_view_own_submissions(): void
    {
        $patient = Patient::factory()->create();
        $response = $this->getJson(
            "/api/patients/{$patient->id}/submissions",
            $this->patientAuthHeaders($patient)
        );

        $response->assertStatus(200);
    }

    public function test_patient_can_create_submission_for_self(): void
    {
        $patient = Patient::factory()->create();
        $instrument = Instrument::create(['title' => 'Test', 'description' => null]);
        $instrument->questions()->create(['prompt' => 'How do you feel?', 'response_type' => 'scale_1_5', 'order' => 1]);

        $response = $this->postJson("/api/patients/{$patient->id}/submissions", [
            'instrument_id' => $instrument->id,
            'answers' => [
                ['question_id' => $instrument->questions->first()->id, 'value' => 3],
            ],
        ], $this->patientAuthHeaders($patient));

        $response->assertStatus(201);
    }

    public function test_patient_cannot_create_submission_for_another_patient(): void
    {
        $ownPatient = Patient::factory()->create();
        $otherPatient = Patient::factory()->create();
        $instrument = Instrument::create(['title' => 'Test', 'description' => null]);
        $instrument->questions()->create(['prompt' => 'Q?', 'response_type' => 'scale_1_5', 'order' => 1]);

        $response = $this->postJson("/api/patients/{$otherPatient->id}/submissions", [
            'instrument_id' => $instrument->id,
            'answers' => [
                ['question_id' => $instrument->questions->first()->id, 'value' => 3],
            ],
        ], $this->patientAuthHeaders($ownPatient));

        $response->assertStatus(403);
    }
}
