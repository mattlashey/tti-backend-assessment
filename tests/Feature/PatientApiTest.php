<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;
// use Illuminate\Foundation\Testing\WithFaker;

class PatientApiTest extends TestCase
{
    use RefreshDatabase;

    public function test_it_can_create_a_patient()
    {
        // 1. Arrange (Payload data for a new test patient)
        $payload = [
            'name' => 'Matt Lashey',
            'date_of_birth' => '1972-04-02',
            'mrn' => 'MRN-TEST-007',
        ];

        // 2. Act (Simulate a POST request to your API)
        $response = $this->postJson('/api/patients', $payload);

        // 3. Assert (Verify the API responded correctly)
        // Check that the status code is 201 Created
        $response->assertStatus(201) 
                 // Check that the JSON response contains our data
                 ->assertJsonFragment(['name' => 'Matt Lashey']); 

        // 4. Assert Database (Verify it actually saved to MySQL)
        $this->assertDatabaseHas('patients', [
            'mrn' => 'MRN-TEST-007'
        ]);
    }

    /**
     * Test the "Sad Path": Does your validation successfully block bad data?
     */
    public function test_it_rejects_missing_patient_data()
    {
        // Act: Send a completely empty JSON payload
        $response = $this->postJson('/api/patients', []);

        // Assert: It should throw a 422 error and tell us those exact fields are required
        $response->assertStatus(422)
                 ->assertJsonValidationErrors(['name', 'date_of_birth', 'mrn']);
    }
}