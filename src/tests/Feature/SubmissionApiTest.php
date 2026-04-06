<?php

namespace Tests\Feature;

use App\Models\Instrument;
use App\Models\Patient;
use App\Models\Question;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Foundation\Testing\WithFaker;
use Tests\TestCase;

class SubmissionApiTest extends TestCase
{
    use RefreshDatabase, WithFaker;

    protected function setUp(): void
    {
        parent::setUp();
        
        $this->patient = Patient::factory()->create();
        
        $this->instrument = Instrument::create([
            'title' => 'Test Instrument'
        ]);

        $this->question1 = $this->instrument->questions()->create([
            'prompt' => 'Rate your pain',
            'response_type' => 'scale_1_5',
            'order' => 1
        ]);
        
        $this->question2 = $this->instrument->questions()->create([
            'prompt' => 'Do you smoke?',
            'response_type' => 'yes_no',
            'order' => 2
        ]);
        
        $this->question3 = $this->instrument->questions()->create([
            'prompt' => 'Additional comments',
            'response_type' => 'free_text',
            'order' => 3
        ]);
    }

    public function test_can_submit_valid_answers()
    {
        $payload = [
            'instrument_id' => $this->instrument->id,
            'answers' => [
                [
                    'question_id' => $this->question1->id,
                    'value' => '4'
                ],
                [
                    'question_id' => $this->question2->id,
                    'value' => '0' // false/no
                ],
                [
                    'question_id' => $this->question3->id,
                    'value' => 'Some comments'
                ]
            ]
        ];

        $response = $this->postJson("/api/patients/{$this->patient->id}/submissions", $payload);

        $response->assertStatus(201)
                 ->assertJsonStructure([
                     'data' => [
                         'id',
                         'instrument_id',
                         'submitted_at',
                         'answers'
                     ]
                 ]);

        $this->assertDatabaseHas('submissions', [
            'patient_id' => $this->patient->id,
            'instrument_id' => $this->instrument->id,
        ]);
        
        $this->assertDatabaseCount('answers', 3);
    }

    public function test_cannot_submit_incomplete_answers()
    {
        $payload = [
            'instrument_id' => $this->instrument->id,
            'answers' => [
                [
                    'question_id' => $this->question1->id,
                    'value' => '4'
                ]
                // Missing answers for question2 and question3
            ]
        ];

        $response = $this->postJson("/api/patients/{$this->patient->id}/submissions", $payload);

        $response->assertStatus(422)
                 ->assertJsonValidationErrors(['answers']);
    }

    public function test_cannot_submit_invalid_answer_types()
    {
        $payload = [
            'instrument_id' => $this->instrument->id,
            'answers' => [
                [
                    'question_id' => $this->question1->id,
                    'value' => '6' // Invalid scale value
                ],
                [
                    'question_id' => $this->question2->id,
                    'value' => 'not_boolean' // Invalid yes_no value
                ],
                [
                    'question_id' => $this->question3->id,
                    'value' => 123 // Invalid free_text value, though might be cast to string. Will fail scale and boolean anyway.
                ]
            ]
        ];

        $response = $this->postJson("/api/patients/{$this->patient->id}/submissions", $payload);

        $response->assertStatus(422);
    }

    public function test_can_get_paginated_submissions_for_patient()
    {
        \App\Models\Submission::create([
            'patient_id' => $this->patient->id,
            'instrument_id' => $this->instrument->id,
            'submitted_at' => now(),
        ]);

        $response = $this->getJson("/api/patients/{$this->patient->id}/submissions");

        $response->assertStatus(200)
                 ->assertJsonStructure([
                     'data' => [
                         '*' => [
                             'id',
                             'instrument_id',
                             'submitted_at',
                         ]
                     ],
                     'meta' => [
                         'current_page',
                         'per_page',
                         'total'
                     ]
                 ]);
    }
}
