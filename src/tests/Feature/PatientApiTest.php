<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Foundation\Testing\WithFaker;
use Tests\TestCase;

class PatientApiTest extends TestCase
{
    use RefreshDatabase, WithFaker;

    public function test_can_create_patient()
    {
        $payload = [
            'name' => $this->faker->name,
            'date_of_birth' => $this->faker->date('Y-m-d', '2010-01-01'),
            'mrn' => $this->faker->unique()->numerify('MRN-#####'),
        ];

        $response = $this->postJson('/api/patients', $payload);

        $response->assertStatus(201)
                 ->assertJsonStructure([
                     'data' => [
                         'id',
                         'name',
                         'date_of_birth',
                         'mrn',
                     ]
                 ]);

        $this->assertDatabaseHas('patients', [
            'mrn' => $payload['mrn'],
        ]);
    }

    public function test_cannot_create_patient_with_duplicate_mrn()
    {
        $patient = \App\Models\Patient::factory()->create();

        $payload = [
            'name' => $this->faker->name,
            'date_of_birth' => $this->faker->date('Y-m-d', '2010-01-01'),
            'mrn' => $patient->mrn,
        ];

        $response = $this->postJson('/api/patients', $payload);

        $response->assertStatus(422)
                 ->assertJsonValidationErrors(['mrn']);
    }
}
