<?php

namespace Tests\Feature;

use App\Models\Patient;
use App\Models\Submission;

use function answer;
use function clinician;
use function makeInstrument;
use function patientUser;

test('unauthenticated cannot access submission routes', function () {
    $patient = Patient::create(['name' => 'X', 'date_of_birth' => '1990-01-01', 'mrn' => 'U-SUB-001']);

    $this->postJson("/api/patients/{$patient->id}/submissions", [])->assertStatus(401);
    $this->getJson("/api/patients/{$patient->id}/submissions")->assertStatus(401);
    $this->getJson("/api/patients/{$patient->id}/submissions/1")->assertStatus(401);
});


test('clinician creates a valid submission', function () {
    $patient = Patient::create(['name' => 'Test', 'date_of_birth' => '1990-01-01', 'mrn' => 'T-001']);
    [$instrument, [$q1, $q2, $q3]] = makeInstrument([
        ['response_type' => 'scale_1_5'],
        ['response_type' => 'yes_no'],
        ['response_type' => 'free_text'],
    ]);

    $this->actingAs(clinician())
        ->postJson("/api/patients/{$patient->id}/submissions", [
            'instrument_id' => $instrument->id,
            'answers'       => [
                ['question_id' => $q1->id, 'value' => 3],
                ['question_id' => $q2->id, 'value' => true],
                ['question_id' => $q3->id, 'value' => 'Mild ache.'],
            ],
        ])
        ->assertStatus(201)
        ->assertJsonPath('data.patient_id', $patient->id)
        ->assertJsonCount(3, 'data.answers');
});

test('patient user can submit for their own record', function () {
    $patient = Patient::create(['name' => 'Me', 'date_of_birth' => '1990-01-01', 'mrn' => 'T-002']);
    [$instrument, [$q1]] = makeInstrument([['response_type' => 'scale_1_5']]);

    $this->actingAs(patientUser($patient))
        ->postJson("/api/patients/{$patient->id}/submissions", [
            'instrument_id' => $instrument->id,
            'answers'       => [['question_id' => $q1->id, 'value' => 4]],
        ])
        ->assertStatus(201);
});

test('patient user cannot submit for a different patient', function () {
    $mine  = Patient::create(['name' => 'Mine', 'date_of_birth' => '1990-01-01', 'mrn' => 'T-003']);
    $other = Patient::create(['name' => 'Other', 'date_of_birth' => '1990-01-01', 'mrn' => 'T-004']);
    [$instrument, [$q1]] = makeInstrument([['response_type' => 'scale_1_5']]);

    $this->actingAs(patientUser($mine))
        ->postJson("/api/patients/{$other->id}/submissions", [
            'instrument_id' => $instrument->id,
            'answers'       => [['question_id' => $q1->id, 'value' => 2]],
        ])
        ->assertStatus(403);
});

test('rejects submission with missing questions', function () {
    $patient = Patient::create(['name' => 'Test', 'date_of_birth' => '1990-01-01', 'mrn' => 'T-005']);
    [$instrument, [$q1]] = makeInstrument([
        ['response_type' => 'scale_1_5'],
        ['response_type' => 'yes_no'],
    ]);

    $this->actingAs(clinician())
        ->postJson("/api/patients/{$patient->id}/submissions", [
            'instrument_id' => $instrument->id,
            'answers'       => [['question_id' => $q1->id, 'value' => 3]],
        ])
        ->assertStatus(422)
        ->assertJsonValidationErrors('answers');
});

test('rejects scale_1_5 answer out of range', function () {
    $patient = Patient::create(['name' => 'Test', 'date_of_birth' => '1990-01-01', 'mrn' => 'T-006']);
    [$instrument, [$q1]] = makeInstrument([['response_type' => 'scale_1_5']]);

    $this->actingAs(clinician())
        ->postJson("/api/patients/{$patient->id}/submissions", [
            'instrument_id' => $instrument->id,
            'answers'       => [['question_id' => $q1->id, 'value' => 9]],
        ])
        ->assertStatus(422)
        ->assertJsonValidationErrors('answers.0.value');
});

test('rejects yes_no answer that is not boolean', function () {
    $patient = Patient::create(['name' => 'Test', 'date_of_birth' => '1990-01-01', 'mrn' => 'T-007']);
    [$instrument, [$q1]] = makeInstrument([['response_type' => 'yes_no']]);

    $this->actingAs(clinician())
        ->postJson("/api/patients/{$patient->id}/submissions", [
            'instrument_id' => $instrument->id,
            'answers'       => [['question_id' => $q1->id, 'value' => 'yes']],
        ])
        ->assertStatus(422)
        ->assertJsonValidationErrors('answers.0.value');
});


test('free_text answer accepts an empty string', function () {
    $patient = Patient::create(['name' => 'Test', 'date_of_birth' => '1990-01-01', 'mrn' => 'T-007e']);
    [$instrument, [$q1]] = makeInstrument([['response_type' => 'free_text']]);

    $this->actingAs(clinician())
        ->postJson("/api/patients/{$patient->id}/submissions", [
            'instrument_id' => $instrument->id,
            'answers'       => [['question_id' => $q1->id, 'value' => '']],
        ])
        ->assertStatus(201);

    $this->assertDatabaseHas('answers', ['question_id' => $q1->id, 'value_text' => '']);
});

test('rejects free_text null answer', function () {
    $patient = Patient::create(['name' => 'Test', 'date_of_birth' => '1990-01-01', 'mrn' => 'T-007f']);
    [$instrument, [$q1]] = makeInstrument([['response_type' => 'free_text']]);

    $this->actingAs(clinician())
        ->postJson("/api/patients/{$patient->id}/submissions", [
            'instrument_id' => $instrument->id,
            'answers'       => [['question_id' => $q1->id, 'value' => null]],
        ])
        ->assertStatus(422)
        ->assertJsonValidationErrors('answers.0.value');
});

test('rejects free_text answer that is not a string', function () {
    $patient = Patient::create(['name' => 'Test', 'date_of_birth' => '1990-01-01', 'mrn' => 'T-007b']);
    [$instrument, [$q1]] = makeInstrument([['response_type' => 'free_text']]);

    $this->actingAs(clinician())
        ->postJson("/api/patients/{$patient->id}/submissions", [
            'instrument_id' => $instrument->id,
            'answers'       => [['question_id' => $q1->id, 'value' => 42]],
        ])
        ->assertStatus(422)
        ->assertJsonValidationErrors('answers.0.value');
});

test('rejects answers referencing questions from a different instrument', function () {
    $patient = Patient::create(['name' => 'Test', 'date_of_birth' => '1990-01-01', 'mrn' => 'T-007c']);
    [$instrument] = makeInstrument([['response_type' => 'scale_1_5']]);
    [, [$qOther]]  = makeInstrument([['response_type' => 'scale_1_5']]);

    $this->actingAs(clinician())
        ->postJson("/api/patients/{$patient->id}/submissions", [
            'instrument_id' => $instrument->id,
            'answers'       => [['question_id' => $qOther->id, 'value' => 3]],
        ])
        ->assertStatus(422)
        ->assertJsonValidationErrors('answers');
});

test('submission stores values in correct typed columns', function () {
    $patient = Patient::create(['name' => 'Test', 'date_of_birth' => '1990-01-01', 'mrn' => 'T-007d']);
    [$instrument, [$qScale, $qYesNo, $qText]] = makeInstrument([
        ['response_type' => 'scale_1_5'],
        ['response_type' => 'yes_no'],
        ['response_type' => 'free_text'],
    ]);

    $this->actingAs(clinician())
        ->postJson("/api/patients/{$patient->id}/submissions", [
            'instrument_id' => $instrument->id,
            'answers'       => [
                ['question_id' => $qScale->id,  'value' => 4],
                ['question_id' => $qYesNo->id,  'value' => true],
                ['question_id' => $qText->id,   'value' => 'Feeling okay.'],
            ],
        ])
        ->assertStatus(201);

    $this->assertDatabaseHas('answers', [
        'question_id' => $qScale->id, 'value_integer' => 4, 'value_boolean' => null, 'value_text' => null,
    ]);
    $this->assertDatabaseHas('answers', [
        'question_id' => $qYesNo->id, 'value_integer' => null, 'value_boolean' => 1, 'value_text' => null,
    ]);
    $this->assertDatabaseHas('answers', [
        'question_id' => $qText->id, 'value_integer' => null, 'value_boolean' => null, 'value_text' => 'Feeling okay.',
    ]);
});


test('clinician lists submissions newest first', function () {
    $patient = Patient::create(['name' => 'Test', 'date_of_birth' => '1990-01-01', 'mrn' => 'T-008']);
    [$instrument] = makeInstrument([['response_type' => 'scale_1_5']]);

    $older = Submission::create([
        'patient_id' => $patient->id, 'instrument_id' => $instrument->id, 'submitted_at' => '2024-01-01',
    ]);
    $newer = Submission::create([
        'patient_id' => $patient->id, 'instrument_id' => $instrument->id, 'submitted_at' => '2024-02-01',
    ]);

    $response = $this->actingAs(clinician())
        ->getJson("/api/patients/{$patient->id}/submissions")
        ->assertStatus(200);

    $ids = collect($response->json('data'))->pluck('id')->toArray();
    expect($ids[0])->toBe($newer->id);
    expect($ids[1])->toBe($older->id);
});

test('patient user can list their own submissions', function () {
    $patient = Patient::create(['name' => 'Me', 'date_of_birth' => '1990-01-01', 'mrn' => 'T-009']);
    [$instrument] = makeInstrument([['response_type' => 'scale_1_5']]);
    Submission::create(['patient_id' => $patient->id, 'instrument_id' => $instrument->id, 'submitted_at' => now()]);

    $this->actingAs(patientUser($patient))
        ->getJson("/api/patients/{$patient->id}/submissions")
        ->assertStatus(200)
        ->assertJsonCount(1, 'data');
});

test('patient user cannot list another patients submissions', function () {
    $mine  = Patient::create(['name' => 'Mine', 'date_of_birth' => '1990-01-01', 'mrn' => 'T-010']);
    $other = Patient::create(['name' => 'Other', 'date_of_birth' => '1990-01-01', 'mrn' => 'T-011']);

    $this->actingAs(patientUser($mine))
        ->getJson("/api/patients/{$other->id}/submissions")
        ->assertStatus(403);
});


test('returns a single submission with answers', function () {
    $patient    = Patient::create(['name' => 'Test', 'date_of_birth' => '1990-01-01', 'mrn' => 'T-012']);
    [$instrument, [$q]] = makeInstrument([['response_type' => 'scale_1_5']]);
    $submission = Submission::create([
        'patient_id' => $patient->id, 'instrument_id' => $instrument->id, 'submitted_at' => now(),
    ]);
    answer($submission, $q, 4);

    $this->actingAs(clinician())
        ->getJson("/api/patients/{$patient->id}/submissions/{$submission->id}")
        ->assertStatus(200)
        ->assertJsonPath('data.id', $submission->id)
        ->assertJsonCount(1, 'data.answers');
});

test('submission detail response includes answer values', function () {
    $patient = Patient::create(['name' => 'Test', 'date_of_birth' => '1990-01-01', 'mrn' => 'T-012b']);
    [$instrument, [$qScale, $qYesNo, $qText]] = makeInstrument([
        ['response_type' => 'scale_1_5'],
        ['response_type' => 'yes_no'],
        ['response_type' => 'free_text'],
    ]);
    $submission = Submission::create([
        'patient_id' => $patient->id, 'instrument_id' => $instrument->id, 'submitted_at' => now(),
    ]);
    answer($submission, $qScale, 3);
    answer($submission, $qYesNo, true);
    answer($submission, $qText, 'Some text.');

    $response = $this->actingAs(clinician())
        ->getJson("/api/patients/{$patient->id}/submissions/{$submission->id}")
        ->assertStatus(200);

    $answers = collect($response->json('data.answers'));
    expect($answers->firstWhere('question_id', $qScale->id)['value'])->toBe(3);
    expect($answers->firstWhere('question_id', $qYesNo->id)['value'])->toBeTrue();
    expect($answers->firstWhere('question_id', $qText->id)['value'])->toBe('Some text.');
});

test('returns 404 for submission belonging to different patient', function () {
    $p1 = Patient::create(['name' => 'P1', 'date_of_birth' => '1990-01-01', 'mrn' => 'T-013']);
    $p2 = Patient::create(['name' => 'P2', 'date_of_birth' => '1990-01-01', 'mrn' => 'T-014']);
    [$instrument] = makeInstrument([['response_type' => 'scale_1_5']]);
    $submission = Submission::create([
        'patient_id' => $p2->id, 'instrument_id' => $instrument->id, 'submitted_at' => now(),
    ]);

    $this->actingAs(clinician())
        ->getJson("/api/patients/{$p1->id}/submissions/{$submission->id}")
        ->assertStatus(404);
});
