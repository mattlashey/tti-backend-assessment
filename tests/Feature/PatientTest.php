<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PatientTest extends TestCase
{
    use RefreshDatabase;

    public function test_can_create_a_patient(): void
    {
        $response = $this->postJson('/api/patients', [
            'name'          => 'Alice Ramírez',
            'date_of_birth' => '1990-06-15',
            'mrn'           => 'MRN-99001',
        ]);

        $response->assertStatus(201)
                 ->assertJsonPath('data.name', 'Alice Ramírez')
                 ->assertJsonPath('data.mrn', 'MRN-99001');

        $this->assertDatabaseHas('patients', ['mrn' => 'MRN-99001']);
    }

    public function test_mrn_must_be_unique(): void
    {
        $payload = [
            'name'          => 'Bob Lee',
            'date_of_birth' => '1985-01-10',
            'mrn'           => 'MRN-DUPE',
        ];

        $this->postJson('/api/patients', $payload)->assertStatus(201);
        $this->postJson('/api/patients', $payload)->assertStatus(422)
             ->assertJsonValidationErrors('mrn');
    }

    public function test_date_of_birth_must_be_in_the_past(): void
    {
        $this->postJson('/api/patients', [
            'name'          => 'Future Person',
            'date_of_birth' => now()->addYear()->toDateString(),
            'mrn'           => 'MRN-FUT',
        ])->assertStatus(422)
          ->assertJsonValidationErrors('date_of_birth');
    }

    public function test_required_fields_are_validated(): void
    {
        $this->postJson('/api/patients', [])
             ->assertStatus(422)
             ->assertJsonValidationErrors(['name', 'date_of_birth', 'mrn']);
    }
}
