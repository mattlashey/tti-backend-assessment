<?php

namespace Tests\Feature;

use App\Models\Instrument;
use App\Models\Patient;
use App\Models\Question;
use App\Models\Submission;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PatientSubmissionApiTest extends TestCase
{
    use RefreshDatabase;

    private Patient $patient;

    private Instrument $instrument;

    private Question $question;

    protected function setUp(): void
    {
        parent::setUp();

        $this->patient = Patient::factory()->create();
        $this->instrument = Instrument::create(['title' => 'Vitals']);
        $this->question = Question::create([
            'instrument_id' => $this->instrument->id,
            'prompt' => 'Pain Level',
            'response_type' => 'scale_1_5',
            'order_index' => 1,
        ]);
    }

    public function test_can_post_submission_for_patient(): void
    {
        $payload = [
            'instrument_id' => $this->instrument->id,
            'submitted_at' => now()->toDateTimeString(),
            'answers' => [
                $this->question->id => 4,
            ],
        ];

        $response = $this->postJson("/api/patients/{$this->patient->id}/submissions", $payload);

        $response->assertStatus(201);
        $this->assertDatabaseHas('submissions', ['patient_id' => $this->patient->id]);
    }

    public function test_can_list_patient_submissions_paginated(): void
    {
        Submission::create([
            'patient_id' => $this->patient->id,
            'instrument_id' => $this->instrument->id,
            'submitted_at' => now(),
        ]);

        $response = $this->getJson("/api/patients/{$this->patient->id}/submissions");

        $response->assertStatus(200)
            ->assertJsonStructure(['data', 'meta']);
    }

    public function test_can_view_single_submission_with_answers(): void
    {
        $sub = Submission::create([
            'patient_id' => $this->patient->id,
            'instrument_id' => $this->instrument->id,
            'submitted_at' => now(),
        ]);

        $response = $this->getJson("/api/patients/{$this->patient->id}/submissions/{$sub->id}");

        $response->assertStatus(200)
            ->assertJsonPath('data.id', $sub->id);
    }

    public function test_can_get_summary_analytics(): void
    {
        // Create 2 submissions with different scores (2 and 4)
        foreach ([2, 4] as $score) {
            $sub = Submission::create([
                'patient_id' => $this->patient->id,
                'instrument_id' => $this->instrument->id,
                'submitted_at' => now(),
            ]);
            $sub->answers()->create(['question_id' => $this->question->id, 'value' => $score]);
        }

        $response = $this->getJson("/api/patients/{$this->patient->id}/summary?instrument_id={$this->instrument->id}");

        $response->assertStatus(200);
        $this->assertEquals(3.0, $response->json('data.question_summaries.0.average_score'));
    }
}
