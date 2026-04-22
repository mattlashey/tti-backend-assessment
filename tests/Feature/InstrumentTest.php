<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class InstrumentTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Sanctum::actingAs(User::factory()->create());
    }

    private function validPayload(): array
    {
        return [
            'title' => 'Cancer Treatment Survey',
            'description' => 'A survey to track treatment experiences.',
            'questions' => [
                [
                    'prompt' => 'How would you rate your pain level?',
                    'response_type' => 'scale_1_5',
                ],
                [
                    'prompt' => 'Did you experience nausea?',
                    'response_type' => 'yes_no',
                ],
                [
                    'prompt' => 'Any other symptoms to report?',
                    'response_type' => 'free_text',
                ],
            ],
        ];
    }

    public function test_can_create_instrument_with_valid_data(): void
    {
        $response = $this->postJson('/api/instruments', $this->validPayload());

        $response->assertStatus(201)
            ->assertJsonPath('data.title', 'Cancer Treatment Survey')
            ->assertJsonPath('data.questions.0.response_type', 'scale_1_5')
            ->assertJsonCount(3, 'data.questions');

        $this->assertDatabaseHas('instruments', ['title' => 'Cancer Treatment Survey']);
        $this->assertDatabaseCount('instrument_questions', 3);
    }

    public function test_cannot_create_instrument_without_questions(): void
    {
        $payload = $this->validPayload();
        $payload['questions'] = [];

        $response = $this->postJson('/api/instruments', $payload);

        $response->assertStatus(422)
            ->assertJsonValidationErrors(['questions']);
    }

    public function test_cannot_create_instrument_with_invalid_response_type(): void
    {
        $payload = $this->validPayload();
        $payload['questions'][0]['response_type'] = 'invalid_type';

        $response = $this->postJson('/api/instruments', $payload);

        $response->assertStatus(422)
            ->assertJsonValidationErrors(['questions.0.response_type']);
    }

    public function test_cannot_create_instrument_without_title(): void
    {
        $payload = $this->validPayload();
        unset($payload['title']);

        $response = $this->postJson('/api/instruments', $payload);

        $response->assertStatus(422)
            ->assertJsonValidationErrors(['title']);
    }
}
