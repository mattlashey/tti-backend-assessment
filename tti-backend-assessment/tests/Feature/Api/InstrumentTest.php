<?php

namespace Tests\Feature\Api;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Foundation\Testing\WithFaker;
use Tests\TestCase;
use App\Models\User;

class InstrumentTest extends TestCase
{
    use RefreshDatabase;

    /**
     * A basic feature test example.
     */

    //Route::post('/instruments', [InstrumentController::class, 'create']);

    public function test_instrument_success(): void
    {
        $user = User::factory()->create();
        $response = $this->actingAs($user, 'sanctum')->postJson('/api/instruments', [
            'name' => 'Test Instrument',
            'description' => 'This is a test instrument.',
            'questions' => [
                ['question_text' => 'How are you feeling?', 'response_type' => 'scale_1_5'],
                ['question_text' => 'Did you sleep well?', 'response_type' => 'yes_no'],
                ['question_text' => 'Any additional comments?', 'response_type' => 'free_text'],
            ],
        ]);

        $response->assertStatus(201);
    }

    public function test_instrument_success_no_description(): void
    {
        $user = User::factory()->create();
        $response = $this->actingAs($user, 'sanctum')->postJson('/api/instruments', [
            'name' => 'Test Instrument',
            'description' => '',
            'questions' => [
                ['question_text' => 'How are you feeling?', 'response_type' => 'scale_1_5'],
                ['question_text' => 'Did you sleep well?', 'response_type' => 'yes_no'],
                ['question_text' => 'Any additional comments?', 'response_type' => 'free_text'],
            ],
        ]);

        $response->assertStatus(201);
    }

    public function test_instrument_failure_no_questions(): void
    {
        $user = User::factory()->create();
        $response = $this->actingAs($user, 'sanctum')->postJson('/api/instruments', [
            'name' => 'Test Instrument',
            'description' => 'This is a test instrument.',
            'questions' => [],
        ]);

        $response->assertStatus(422);
    }

    public function test_instrument_failure_no_prompt(): void
    {
        $user = User::factory()->create();
        $response = $this->actingAs($user, 'sanctum')->postJson('/api/instruments', [
            'name' => 'Test Instrument',
            'description' => 'This is a test instrument.',
            'questions' => [
                ['question_text' => 'How are you feeling?', 'response_type' => 'scale_1_5'],
                ['question_text' => 'Did you sleep well?', 'response_type' => 'yes_no'],
                ['question_text' => '', 'response_type' => 'free_text'],
            ],
        ]);

        $response->assertStatus(422);
    }

    public function test_instrument_failure_no_response_type(): void
    {
        $user = User::factory()->create();
        $response = $this->actingAs($user, 'sanctum')->postJson('/api/instruments', [
            'name' => 'Test Instrument',
            'description' => 'This is a test instrument.',
            'questions' => [
                ['question_text' => 'How are you feeling?', 'response_type' => 'scale_1_5'],
                ['question_text' => 'Did you sleep well?', 'response_type' => 'yes_no'],
                ['question_text' => 'Any additional comments?', 'response_type' => ''],
            ],
        ]);

        $response->assertStatus(422);
    }
}
