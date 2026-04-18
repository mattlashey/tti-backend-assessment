<?php

namespace Tests\Feature;

use App\Models\Patient;
use App\Models\Submission;

use function answer;
use function clinician;
use function makeInstrument;
use function patientUser;

test('unauthenticated cannot access summary', function () {
    $patient = Patient::create(['name' => 'X', 'date_of_birth' => '1990-01-01', 'mrn' => 'U-SUM-001']);

    $this->getJson("/api/patients/{$patient->id}/summary")->assertStatus(401);
});


test('returns summary aggregations for a patient instrument', function () {
    $patient = Patient::create(['name' => 'Test', 'date_of_birth' => '1990-01-01', 'mrn' => 'T-015']);
    [$instrument, [$q1, $q2, $q3]] = makeInstrument([
        ['response_type' => 'scale_1_5'],
        ['response_type' => 'yes_no'],
        ['response_type' => 'free_text'],
    ]);

    $s1 = Submission::create(['patient_id' => $patient->id, 'instrument_id' => $instrument->id, 'submitted_at' => '2024-01-01']);
    answer($s1, $q1, 4);
    answer($s1, $q2, true);
    answer($s1, $q3, 'Some notes.');

    $s2 = Submission::create(['patient_id' => $patient->id, 'instrument_id' => $instrument->id, 'submitted_at' => '2024-02-01']);
    answer($s2, $q1, 2);
    answer($s2, $q2, false);
    answer($s2, $q3, '');

    $response = $this->actingAs(clinician())
        ->getJson("/api/patients/{$patient->id}/summary?instrument_id={$instrument->id}")
        ->assertStatus(200);

    $data = $response->json('data');
    expect($data['total_submissions'])->toBe(2);

    $questions = collect($data['questions']);
    expect((float) $questions->firstWhere('question_id', $q1->id)['average'])->toBe(3.0);
    expect((float) $questions->firstWhere('question_id', $q2->id)['yes_percentage'])->toBe(50.0);
    expect($questions->firstWhere('question_id', $q3->id)['non_empty_count'])->toBe(1);
});

test('patient user can view their own summary', function () {
    $patient = Patient::create(['name' => 'Me', 'date_of_birth' => '1990-01-01', 'mrn' => 'T-015b']);
    [$instrument, [$q1]] = makeInstrument([['response_type' => 'scale_1_5']]);
    $sub = Submission::create(['patient_id' => $patient->id, 'instrument_id' => $instrument->id, 'submitted_at' => now()]);
    answer($sub, $q1, 3);

    $this->actingAs(patientUser($patient))
        ->getJson("/api/patients/{$patient->id}/summary?instrument_id={$instrument->id}")
        ->assertStatus(200)
        ->assertJsonPath('data.patient_id', $patient->id);
});

test('summary returns null aggregates when patient has no submissions for that instrument', function () {
    $patient = Patient::create(['name' => 'Test', 'date_of_birth' => '1990-01-01', 'mrn' => 'T-015c']);
    [$instrument] = makeInstrument([
        ['response_type' => 'scale_1_5'],
        ['response_type' => 'yes_no'],
        ['response_type' => 'free_text'],
    ]);

    $response = $this->actingAs(clinician())
        ->getJson("/api/patients/{$patient->id}/summary?instrument_id={$instrument->id}")
        ->assertStatus(200);

    expect($response->json('data.total_submissions'))->toBe(0);
    expect($response->json('data.date_range.earliest'))->toBeNull();
    expect($response->json('data.date_range.latest'))->toBeNull();

    $questions = collect($response->json('data.questions'));
    expect($questions->firstWhere('response_type', 'scale_1_5')['average'])->toBeNull();
    expect($questions->firstWhere('response_type', 'yes_no')['yes_percentage'])->toBeNull();
    expect($questions->firstWhere('response_type', 'free_text')['non_empty_count'])->toBe(0);
});

test('returns 422 when instrument_id missing from summary', function () {
    $patient = Patient::create(['name' => 'Test', 'date_of_birth' => '1990-01-01', 'mrn' => 'T-016']);

    $this->actingAs(clinician())
        ->getJson("/api/patients/{$patient->id}/summary")
        ->assertStatus(422)
        ->assertJsonValidationErrors('instrument_id');
});

test('summary aggregates are not polluted by another patients answers', function () {
    $alice = Patient::create(['name' => 'Alice', 'date_of_birth' => '1990-01-01', 'mrn' => 'ISO-001']);
    $bob   = Patient::create(['name' => 'Bob',   'date_of_birth' => '1990-01-01', 'mrn' => 'ISO-002']);

    [$instrument, [$qScale, $qYesNo]] = makeInstrument([
        ['response_type' => 'scale_1_5'],
        ['response_type' => 'yes_no'],
    ]);

    $aliceSub = Submission::create(['patient_id' => $alice->id, 'instrument_id' => $instrument->id, 'submitted_at' => now()]);
    answer($aliceSub, $qScale, 2);
    answer($aliceSub, $qYesNo, false);

    $bobSub = Submission::create(['patient_id' => $bob->id, 'instrument_id' => $instrument->id, 'submitted_at' => now()]);
    answer($bobSub, $qScale, 5);
    answer($bobSub, $qYesNo, true);

    $response = $this->actingAs(clinician())
        ->getJson("/api/patients/{$alice->id}/summary?instrument_id={$instrument->id}")
        ->assertStatus(200);

    $questions = collect($response->json('data.questions'));
    expect($response->json('data.total_submissions'))->toBe(1);
    expect((float) $questions->firstWhere('question_id', $qScale->id)['average'])->toBe(2.0, "Bob's scale answer must not bleed into Alice's average");
    expect((float) $questions->firstWhere('question_id', $qYesNo->id)['yes_percentage'])->toBe(0.0, "Bob's yes answer must not bleed into Alice's yes_percentage");
});
