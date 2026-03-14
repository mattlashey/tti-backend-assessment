<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;
use Tests\Traits\AuthenticatesApi;

class InstrumentApiTest extends TestCase
{
    use RefreshDatabase, AuthenticatesApi;

    public function test_can_create_instrument_with_questions(): void
    {
        $response = $this->postJson('/api/instruments', [
            'title' => 'Quality of Life Survey',
            'description' => 'Assessment questionnaire',
            'questions' => [
                ['prompt' => 'Rate your health', 'response_type' => 'scale_1_5', 'order' => 1],
                ['prompt' => 'Had fatigue?', 'response_type' => 'yes_no', 'order' => 2],
                ['prompt' => 'Comments', 'response_type' => 'free_text', 'order' => 3],
            ],
        ], $this->authHeaders());

        $response->assertStatus(201)
            ->assertJson([
                'title' => 'Quality of Life Survey',
                'description' => 'Assessment questionnaire',
            ])
            ->assertJsonStructure([
                'id',
                'title',
                'description',
                'questions' => [
                    '*' => ['id', 'prompt', 'response_type', 'order'],
                ],
            ]);

        $this->assertDatabaseHas('instruments', ['title' => 'Quality of Life Survey']);
        $this->assertDatabaseCount('questions', 3);
    }

    public function test_create_instrument_validation_fails_without_required_fields(): void
    {
        $response = $this->postJson('/api/instruments', [
            'title' => 'Test',
            'questions' => [],
        ], $this->authHeaders());

        $response->assertStatus(422)
            ->assertJsonValidationErrors(['questions']);
    }

    public function test_create_instrument_rejects_invalid_response_type(): void
    {
        $response = $this->postJson('/api/instruments', [
            'title' => 'Test',
            'questions' => [
                ['prompt' => 'Q1', 'response_type' => 'invalid_type', 'order' => 1],
            ],
        ], $this->authHeaders());

        $response->assertStatus(422)
            ->assertJsonValidationErrors(['questions.0.response_type']);
    }
}
