<?php

namespace Tests\Feature;

use App\Models\Patient;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class PatientTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Sanctum::actingAs(User::factory()->create());
    }

    public function test_can_create_patient_with_valid_data(): void
    {
        $response = $this->postJson('/api/patients', [
            'name' => 'Walter White',
            'date_of_birth' => '1985-06-15',
            'mrn' => 'MRN-001',
        ]);

        $response->assertStatus(201)
            ->assertJsonPath('data.name', 'Walter White')
            ->assertJsonPath('data.mrn', 'MRN-001');

        $this->assertDatabaseHas('patients', ['mrn' => 'MRN-001']);
    }

    public function test_cannot_create_patient_with_duplicate_mrn(): void
    {
        Patient::factory()->create(['mrn' => 'MRN-001']);

        $response = $this->postJson('/api/patients', [
            'name' => 'Jesse Pinkman',
            'date_of_birth' => '1990-01-01',
            'mrn' => 'MRN-001',
        ]);

        $response->assertStatus(422)
            ->assertJsonValidationErrors(['mrn']);
    }

    public function test_cannot_create_patient_with_missing_fields(): void
    {
        $response = $this->postJson('/api/patients', []);

        $response->assertStatus(422)
            ->assertJsonValidationErrors(['name', 'date_of_birth', 'mrn']);
    }
}
