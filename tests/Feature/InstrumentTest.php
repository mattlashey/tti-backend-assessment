<?php

namespace Tests\Feature;

use App\Models\Patient;

use function clinician;
use function patientUser;

test('unauthenticated cannot create an instrument', function () {
    $this->getJson('/api/instruments')->assertStatus(401);
    $this->getJson('/api/instruments/1')->assertStatus(401);
    $this->postJson('/api/instruments', [])->assertStatus(401);
});


test('clinician creates an instrument with questions', function () {
    $response = $this->actingAs(clinician())
        ->postJson('/api/instruments', [
            'title'       => 'Pain Scale',
            'description' => 'Tracks daily pain.',
            'questions'   => [
                ['prompt' => 'Rate your pain.', 'response_type' => 'scale_1_5'],
                ['prompt' => 'Did pain affect sleep?', 'response_type' => 'yes_no'],
                ['prompt' => 'Describe the pain.', 'response_type' => 'free_text'],
            ],
        ]);

    $response->assertStatus(201)
        ->assertJsonPath('data.title', 'Pain Scale')
        ->assertJsonCount(3, 'data.questions');
});

test('patient user cannot create an instrument', function () {
    $existing = Patient::create(['name' => 'P', 'date_of_birth' => '1990-01-01', 'mrn' => 'MRN-PI']);

    $this->actingAs(patientUser($existing))
        ->postJson('/api/instruments', [
            'title'     => 'Sneaky',
            'questions' => [['prompt' => 'Q', 'response_type' => 'yes_no']],
        ])
        ->assertStatus(403);
});

test('instrument requires a title', function () {
    $this->actingAs(clinician())
        ->postJson('/api/instruments', [
            'questions' => [['prompt' => 'Q1', 'response_type' => 'yes_no']],
        ])
        ->assertStatus(422)
        ->assertJsonValidationErrors('title');
});

test('rejects instrument with no questions', function () {
    $this->actingAs(clinician())
        ->postJson('/api/instruments', ['title' => 'Empty', 'questions' => []])
        ->assertStatus(422)
        ->assertJsonValidationErrors('questions');
});

test('rejects invalid response_type', function () {
    $this->actingAs(clinician())
        ->postJson('/api/instruments', [
            'title'     => 'Bad',
            'questions' => [['prompt' => 'Q1', 'response_type' => 'invalid']],
        ])
        ->assertStatus(422)
        ->assertJsonValidationErrors('questions.0.response_type');
});
test('lists all instruments with questions', function () {
    makeInstrument([['response_type' => 'scale_1_5'], ['response_type' => 'yes_no']]);
    makeInstrument([['response_type' => 'free_text']]);

    $response = $this->actingAs(clinician())
        ->getJson('/api/instruments')
        ->assertStatus(200);

    expect($response->json('data'))->toHaveCount(2);
    expect($response->json('data.0.questions'))->not->toBeEmpty();
});

test('patient user cannot list instruments', function () {
    $patient = Patient::create(['name' => 'P', 'date_of_birth' => '1990-01-01', 'mrn' => 'MRN-IL']);

    $this->actingAs(patientUser($patient))
        ->getJson('/api/instruments')
        ->assertStatus(403);
});

test('patient user cannot view a single instrument', function () {
    $patient = Patient::create(['name' => 'P', 'date_of_birth' => '1990-01-01', 'mrn' => 'MRN-IS']);
    [$instrument] = makeInstrument([['response_type' => 'yes_no']]);

    $this->actingAs(patientUser($patient))
        ->getJson("/api/instruments/{$instrument->id}")
        ->assertStatus(403);
});


test('returns a single instrument with questions', function () {
    [$instrument] = makeInstrument([
        ['prompt' => 'Rate pain.', 'response_type' => 'scale_1_5'],
        ['prompt' => 'Any notes?', 'response_type' => 'free_text'],
    ]);

    $response = $this->actingAs(clinician())
        ->getJson("/api/instruments/{$instrument->id}")
        ->assertStatus(200);

    expect($response->json('data.id'))->toBe($instrument->id);
    expect($response->json('data.questions'))->toHaveCount(2);
    expect($response->json('data.questions.0.prompt'))->toBe('Rate pain.');
});

test('returns 404 for non-existent instrument', function () {
    $this->actingAs(clinician())
        ->getJson('/api/instruments/99999')
        ->assertStatus(404);
});
