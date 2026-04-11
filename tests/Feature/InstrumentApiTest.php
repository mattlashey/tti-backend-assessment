<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class InstrumentApiTest extends TestCase
{
    use RefreshDatabase;

    public function test_can_create_instrument_with_questions(): void
    {
        $payload = [
            'title' => 'Daily Asthma Check',
            'description' => 'Monitoring lung capacity.',
            'questions' => [
                ['prompt' => 'How is your breathing?', 'response_type' => 'scale_1_5', 'order_index' => 1],
                ['prompt' => 'Did you take meds?', 'response_type' => 'yes_no', 'order_index' => 2],
            ],
        ];

        $response = $this->postJson('/api/instruments', $payload);

        $response->assertStatus(201)
            ->assertJsonPath('data.title', 'Daily Asthma Check');

        $this->assertDatabaseHas('instruments', ['title' => 'Daily Asthma Check']);
        $this->assertDatabaseCount('questions', 2);
    }
}
