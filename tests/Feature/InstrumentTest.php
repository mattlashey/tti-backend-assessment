<?php

namespace Tests\Feature;

use App\Models\Patient;
use Illuminate\Foundation\Testing\RefreshDatabase;

use function clinician;
use function patientUser;

uses(RefreshDatabase::class);

test('unauthenticated cannot create an instrument', function () {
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
