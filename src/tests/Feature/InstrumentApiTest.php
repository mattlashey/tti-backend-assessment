<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Foundation\Testing\WithFaker;
use Tests\TestCase;

class InstrumentApiTest extends TestCase
{
    use RefreshDatabase, WithFaker;

    public function test_can_create_instrument_with_questions()
    {
        $payload = [
            'title' => 'Depression Screening',
            'description' => 'A basic depression screening tool.',
            'questions' => [
                [
                    'prompt' => 'How often have you felt down?',
                    'response_type' => 'scale_1_5',
                    'order' => 1
                ],
                [
                    'prompt' => 'Do you feel tired?',
                    'response_type' => 'yes_no',
                    'order' => 2
                ]
            ]
        ];

        $response = $this->postJson('/api/instruments', $payload);

        $response->assertStatus(201)
                 ->assertJsonStructure([
                     'data' => [
                         'id',
                         'title',
                         'description',
                         'questions' => [
                             '*' => ['id', 'prompt', 'response_type', 'order']
                         ]
                     ]
                 ]);

        $this->assertDatabaseHas('instruments', [
            'title' => 'Depression Screening',
        ]);

        $this->assertDatabaseCount('questions', 2);
    }
}
