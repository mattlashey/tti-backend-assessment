<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class InstrumentTest extends TestCase
{
    use RefreshDatabase;

    public function test_can_create_instrument_with_questions(): void
    {
        $this->postJson('/api/instruments', [
            'title'       => 'Pain Scale',
            'description' => 'Weekly check',
            'questions'   => [
                ['prompt' => 'Rate your pain.',  'response_type' => 'scale_1_5'],
                ['prompt' => 'Any nausea?',      'response_type' => 'yes_no'],
                ['prompt' => 'Other comments.',  'response_type' => 'free_text'],
            ],
        ])
        ->assertStatus(201)
        ->assertJsonCount(3, 'data.questions')
        ->assertJsonPath('data.questions.0.response_type', 'scale_1_5');
    }
}
