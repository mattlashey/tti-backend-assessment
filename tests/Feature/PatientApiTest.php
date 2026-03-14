<?php

namespace Tests\Feature;

use App\Models\Instrument;
use App\Models\Patient;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;
use Tests\Traits\AuthenticatesApi;

class PatientApiTest extends TestCase
{
    use RefreshDatabase, AuthenticatesApi;

    public function test_can_create_patient(): void
    {
        $response = $this->postJson('/api/patients', [
            'name' => 'Jane Doe',
            'date_of_birth' => '1990-05-15',
            'mrn' => 'MRN999',
        ], $this->authHeaders());

        $response->assertStatus(201)
            ->assertJson([
                'name' => 'Jane Doe',
                'date_of_birth' => '1990-05-15',
                'mrn' => 'MRN999',
            ])
            ->assertJsonStructure(['id', 'name', 'date_of_birth', 'mrn']);

        $this->assertDatabaseHas('patients', ['mrn' => 'MRN999']);
    }

    public function test_create_patient_ignores_is_active_payload(): void
    {
        $response = $this->postJson('/api/patients', [
            'name' => 'Jane Doe',
            'date_of_birth' => '1990-05-15',
            'mrn' => 'MRN777',
            'is_active' => false,
        ], $this->authHeaders());

        $response->assertStatus(201);
        $this->assertDatabaseHas('patients', ['mrn' => 'MRN777', 'is_active' => true]);
    }

    public function test_create_patient_trims_whitespace_fields(): void
    {
        $response = $this->postJson('/api/patients', [
            'name' => '  Jane Doe  ',
            'date_of_birth' => ' 1990-05-15 ',
            'mrn' => '  MRNTRIM  ',
        ], $this->authHeaders());

        $response->assertStatus(201)
            ->assertJson([
                'name' => 'Jane Doe',
                'date_of_birth' => '1990-05-15',
                'mrn' => 'MRNTRIM',
            ]);

        $this->assertDatabaseHas('patients', [
            'name' => 'Jane Doe',
            'mrn' => 'MRNTRIM',
        ]);
    }

    public function test_create_patient_validation_fails_without_required_fields(): void
    {
        $response = $this->postJson('/api/patients', [], $this->authHeaders());

        $response->assertStatus(422)
            ->assertJsonValidationErrors(['name', 'date_of_birth', 'mrn']);
    }

    public function test_create_patient_rejects_duplicate_mrn(): void
    {
        Patient::create([
            'name' => 'Existing',
            'date_of_birth' => '1980-01-01',
            'mrn' => 'MRN001',
        ]);

        $response = $this->postJson('/api/patients', [
            'name' => 'Another Patient',
            'date_of_birth' => '1980-01-01',
            'mrn' => 'MRN001',
        ], $this->authHeaders());

        $response->assertStatus(422)
            ->assertJsonValidationErrors(['mrn']);
    }

    public function test_can_update_patient_status(): void
    {
        $patient = Patient::create([
            'name' => 'Status Patient',
            'date_of_birth' => '1985-01-01',
            'mrn' => 'MRNSTAT',
        ]);

        $response = $this->patchJson("/api/patients/{$patient->id}/status", [
            'is_active' => false,
        ], $this->authHeaders());

        $response->assertStatus(200)
            ->assertJson([
                'id' => $patient->id,
                'is_active' => false,
                'message' => 'Patient deactivated successfully.',
            ]);

        $this->assertDatabaseHas('patients', [
            'id' => $patient->id,
            'is_active' => false,
        ]);
    }

    public function test_safe_delete_marks_patient_as_inactive(): void
    {
        $patient = Patient::create([
            'name' => 'Inactive Patient',
            'date_of_birth' => '1985-01-01',
            'mrn' => 'MRNDEL',
        ]);

        $response = $this->deleteJson("/api/patients/{$patient->id}", [], $this->authHeaders());

        $response->assertStatus(200)
            ->assertJson([
                'id' => $patient->id,
                'is_active' => false,
                'message' => 'Patient deactivated successfully.',
            ]);

        $this->assertDatabaseHas('patients', [
            'id' => $patient->id,
            'is_active' => false,
        ]);
    }

    public function test_can_get_patient_summary(): void
    {
        $patient = Patient::create([
            'name' => 'Test',
            'date_of_birth' => '1985-01-01',
            'mrn' => 'MRN001',
        ]);

        $instrument = Instrument::create([
            'title' => 'Test Instrument',
            'description' => 'Test',
        ]);

        $instrument->questions()->create([
            'prompt' => 'How do you feel?',
            'response_type' => 'scale_1_5',
            'order' => 1,
        ]);

        $response = $this->getJson("/api/patients/{$patient->id}/summary?instrument_id={$instrument->id}", $this->authHeaders());

        $response->assertStatus(200)
            ->assertJsonStructure([
                'patient_id',
                'instrument_id',
                'instrument_title',
                'total_submissions',
                'date_range',
                'question_summaries',
            ]);
    }

    public function test_summary_requires_instrument_id(): void
    {
        $patient = Patient::create([
            'name' => 'Test',
            'date_of_birth' => '1985-01-01',
            'mrn' => 'MRN001',
        ]);

        $response = $this->getJson("/api/patients/{$patient->id}/summary", $this->authHeaders());

        $response->assertStatus(422)
            ->assertJson(['message' => 'instrument_id query parameter is required.']);
    }
}
