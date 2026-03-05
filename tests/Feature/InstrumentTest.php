<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class InstrumentTest extends TestCase
{
    use RefreshDatabase;

    private function validPayload(): array
    {
        return [
            'title'       => 'Test Questionnaire',
            'description' => 'A test instrument.',
            'questions'   => [
                ['prompt' => 'Rate your pain.', 'response_type' => 'scale_1_5', 'order' => 1],
                ['prompt' => 'Any side effects?', 'response_type' => 'yes_no', 'order' => 2],
                ['prompt' => 'Additional notes.', 'response_type' => 'free_text', 'order' => 3],
            ],
        ];
    }

    public function test_can_create_an_instrument_with_questions(): void
    {
        $response = $this->postJson('/api/instruments', $this->validPayload());

        $response->assertStatus(201)
                 ->assertJsonPath('data.title', 'Test Questionnaire')
                 ->assertJsonCount(3, 'data.questions');

        $this->assertDatabaseHas('instruments', ['title' => 'Test Questionnaire']);
        $this->assertDatabaseCount('questions', 3);
    }

    public function test_questions_are_required(): void
    {
        $this->postJson('/api/instruments', ['title' => 'No Questions'])
             ->assertStatus(422)
             ->assertJsonValidationErrors('questions');
    }

    public function test_response_type_must_be_valid(): void
    {
        $payload = $this->validPayload();
        $payload['questions'][0]['response_type'] = 'invalid_type';

        $this->postJson('/api/instruments', $payload)
             ->assertStatus(422)
             ->assertJsonValidationErrors('questions.0.response_type');
    }
}
