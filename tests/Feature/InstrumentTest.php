<?php

namespace Tests\Feature;

use App\Models\Instrument;
use App\Models\InstrumentQuestion;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class InstrumentTest extends TestCase
{
    use RefreshDatabase;

    /**
     * Test successful instrument creation with questions returns 201 with correct JSON structure.
     */
    public function test_instrument_creation_success(): void
    {
        $instrumentData = [
            'title' => 'Pain Intake',
            'description' => 'Initial questionnaire',
            'questions' => [
                [
                    'prompt' => 'Rate your pain',
                    'question_order' => 1,
                    'response_type' => 'scale_1_5',
                ],
                [
                    'prompt' => 'Did you sleep well?',
                    'question_order' => 2,
                    'response_type' => 'yes_no',
                ],
            ],
        ];

        $response = $this->postJson('/api/instruments', $instrumentData);

        $response->assertStatus(201)
            ->assertJsonStructure([
                'data' => [
                    'id',
                    'title',
                    'description',
                    'questions' => [
                        '*' => [
                            'id',
                            'prompt',
                            'question_order',
                            'response_type',
                        ],
                    ],
                    'created_at',
                    'updated_at',
                ],
            ])
            ->assertJson([
                'data' => [
                    'title' => 'Pain Intake',
                    'description' => 'Initial questionnaire',
                    'questions' => [
                        [
                            'prompt' => 'Rate your pain',
                            'question_order' => 1,
                            'response_type' => 'scale_1_5',
                        ],
                        [
                            'prompt' => 'Did you sleep well?',
                            'question_order' => 2,
                            'response_type' => 'yes_no',
                        ],
                    ],
                ],
            ]);

        // Verify instrument and questions were created in database
        $this->assertDatabaseHas('instruments', [
            'title' => 'Pain Intake',
            'description' => 'Initial questionnaire',
        ]);

        $this->assertDatabaseHas('instrument_questions', [
            'prompt' => 'Rate your pain',
            'question_order' => 1,
            'response_type' => 'scale_1_5',
        ]);

        $this->assertDatabaseHas('instrument_questions', [
            'prompt' => 'Did you sleep well?',
            'question_order' => 2,
            'response_type' => 'yes_no',
        ]);

        // Verify questions are ordered correctly
        $instrument = Instrument::first();
        $questions = $instrument->questions;
        $this->assertEquals(1, $questions[0]->question_order);
        $this->assertEquals(2, $questions[1]->question_order);
    }

    /**
     * Test duplicate question_order validation returns 422 with appropriate error message.
     */
    public function test_duplicate_question_order_validation_failure(): void
    {
        $duplicateData = [
            'title' => 'Test Instrument',
            'questions' => [
                [
                    'prompt' => 'Question 1',
                    'question_order' => 1,
                    'response_type' => 'scale_1_5',
                ],
                [
                    'prompt' => 'Question 2',
                    'question_order' => 1, // Duplicate order
                    'response_type' => 'yes_no',
                ],
            ],
        ];

        $response = $this->postJson('/api/instruments', $duplicateData);

        $response->assertStatus(422)
            ->assertJsonValidationErrors(['questions'])
            ->assertJson([
                'message' => 'Question order values must be unique.',
                'errors' => [
                    'questions' => ['Question order values must be unique.'],
                ],
            ]);

        // Verify nothing was created
        $this->assertDatabaseCount('instruments', 0);
        $this->assertDatabaseCount('instrument_questions', 0);
    }

    /**
     * Test missing questions validation.
     */
    public function test_missing_questions_validation_failure(): void
    {
        $data = [
            'title' => 'Test Instrument',
        ];

        $response = $this->postJson('/api/instruments', $data);

        $response->assertStatus(422)
            ->assertJsonValidationErrors(['questions'])
            ->assertJson([
                'message' => 'At least one question is required.',
                'errors' => [
                    'questions' => ['At least one question is required.'],
                ],
            ]);
    }

    /**
     * Test invalid response_type validation.
     */
    public function test_invalid_response_type_validation_failure(): void
    {
        $data = [
            'title' => 'Test Instrument',
            'questions' => [
                [
                    'prompt' => 'Test question',
                    'question_order' => 1,
                    'response_type' => 'invalid_type',
                ],
            ],
        ];

        $response = $this->postJson('/api/instruments', $data);

        $response->assertStatus(422)
            ->assertJsonValidationErrors(['questions.0.response_type'])
            ->assertJson([
                'message' => 'Response type must be one of: scale_1_5, yes_no, free_text.',
                'errors' => [
                    'questions.0.response_type' => [
                        'Response type must be one of: scale_1_5, yes_no, free_text.',
                    ],
                ],
            ]);
    }
}