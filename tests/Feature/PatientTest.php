<?php

namespace Tests\Feature;

use App\Models\Patient;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

use function clinician;
use function patientUser;

uses(RefreshDatabase::class);

test('update patient->user_id with user->id.', function () {
    $user = User::factory()->patient()->create();
    $patient = Patient::create(['name' => 'patient', 'date_of_birth' => '1990-01-01', 'mrn' => 'MRN-E1']);
    $patient->update(['user_id' => $user->id]);
    expect($patient->user_id)->toBe($user->id);
});


test('unauthenticated cannot create a patient', function () {
    $this->postJson('/api/patients', [])->assertStatus(401);
});


test('clinician creates a patient', function () {
    $response = $this->actingAs(clinician())
        ->postJson('/api/patients', [
            'name'          => 'Jane Doe',
            'date_of_birth' => '1990-06-15',
            'mrn'           => 'MRN-TEST-001',
        ]);

    $response->assertStatus(201)
        ->assertJsonPath('data.name', 'Jane Doe')
        ->assertJsonPath('data.mrn', 'MRN-TEST-001');

    $this->assertDatabaseHas('patients', ['mrn' => 'MRN-TEST-001']);
});

test('patient user cannot create a patient record', function () {
    $existing = Patient::create(['name' => 'Existing', 'date_of_birth' => '1990-01-01', 'mrn' => 'MRN-E1']);
    $user     = patientUser($existing);

    $this->actingAs($user)
        ->postJson('/api/patients', [
            'name'          => 'Sneaky',
            'date_of_birth' => '1990-01-01',
            'mrn'           => 'MRN-SNEAKY',
        ])
        ->assertStatus(403);
});

test('rejects duplicate MRN', function () {
    Patient::create(['name' => 'Existing', 'date_of_birth' => '1980-01-01', 'mrn' => 'DUP-001']);

    $this->actingAs(clinician())
        ->postJson('/api/patients', [
            'name'          => 'New Patient',
            'date_of_birth' => '1990-01-01',
            'mrn'           => 'DUP-001',
        ])
        ->assertStatus(422)
        ->assertJsonValidationErrors('mrn');
});

test('rejects missing required fields', function () {
    $this->actingAs(clinician())
        ->postJson('/api/patients', [])
        ->assertStatus(422)
        ->assertJsonValidationErrors(['name', 'date_of_birth', 'mrn']);
});
