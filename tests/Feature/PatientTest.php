<?php

namespace Tests\Feature;

use App\Models\Patient;
use App\Models\User;

use function clinician;
use function patientUser;

test('update patient->user_id with user->id.', function () {
    $user = User::factory()->patient()->create();
    $patient = Patient::create(['name' => 'patient', 'date_of_birth' => '1990-01-01', 'mrn' => 'MRN-E1']);
    $patient->update(['user_id' => $user->id]);
    expect($patient->user_id)->toBe($user->id);
});

test('unauthenticated cannot access patient routes', function () {
    $patient = Patient::create(['name' => 'X', 'date_of_birth' => '1990-01-01', 'mrn' => 'U-PAT-001']);

    $this->getJson('/api/patients')->assertStatus(401);
    $this->getJson("/api/patients/{$patient->id}")->assertStatus(401);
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

test('clinician lists all patients', function () {
    Patient::create(['name' => 'Alice', 'date_of_birth' => '1990-01-01', 'mrn' => 'LST-001']);
    Patient::create(['name' => 'Bob',   'date_of_birth' => '1991-01-01', 'mrn' => 'LST-002']);

    $response = $this->actingAs(clinician())
        ->getJson('/api/patients')
        ->assertStatus(200);

    expect($response->json('data'))->toHaveCount(2);
});

test('patient user cannot list all patients', function () {
    $patient = Patient::create(['name' => 'Me', 'date_of_birth' => '1990-01-01', 'mrn' => 'LST-003']);

    $this->actingAs(patientUser($patient))
        ->getJson('/api/patients')
        ->assertStatus(403);
});


test('clinician can view any patient', function () {
    $patient = Patient::create(['name' => 'Alice', 'date_of_birth' => '1990-01-01', 'mrn' => 'SHW-001']);

    $this->actingAs(clinician())
        ->getJson("/api/patients/{$patient->id}")
        ->assertStatus(200)
        ->assertJsonPath('data.mrn', 'SHW-001');
});

test('patient user can view their own record', function () {
    $patient = Patient::create(['name' => 'Me', 'date_of_birth' => '1990-01-01', 'mrn' => 'SHW-002']);

    $this->actingAs(patientUser($patient))
        ->getJson("/api/patients/{$patient->id}")
        ->assertStatus(200);
});

test('patient user cannot view another patients record', function () {
    $mine  = Patient::create(['name' => 'Mine',  'date_of_birth' => '1990-01-01', 'mrn' => 'SHW-003']);
    $other = Patient::create(['name' => 'Other', 'date_of_birth' => '1990-01-01', 'mrn' => 'SHW-004']);

    $this->actingAs(patientUser($mine))
        ->getJson("/api/patients/{$other->id}")
        ->assertStatus(403);
});
