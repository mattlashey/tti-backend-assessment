<?php

namespace Tests\Feature;

use App\Enums\QuestionType;
use App\Models\Instrument;
use App\Models\InstrumentQuestion;
use App\Models\Patient;
use App\Models\Submission;
use App\Models\SubmissionAnswer;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class SubmissionTest extends TestCase
{
    use RefreshDatabase;

    private Patient $patient;

    private Instrument $instrument;

    private InstrumentQuestion $scaleQuestion;

    private InstrumentQuestion $yesNoQuestion;

    private InstrumentQuestion $textQuestion;

    protected function setUp(): void
    {
        parent::setUp();

        Sanctum::actingAs(User::factory()->create());

        $this->patient = Patient::factory()->create();

        $this->instrument = Instrument::create([
            'title' => 'Test Survey',
            'description' => 'Test',
        ]);

        $this->scaleQuestion = InstrumentQuestion::create([
            'instrument_id' => $this->instrument->id,
            'prompt' => 'Rate your pain.',
            'response_type' => QuestionType::Scale->value,
            'sort_order' => 0,
        ]);

        $this->yesNoQuestion = InstrumentQuestion::create([
            'instrument_id' => $this->instrument->id,
            'prompt' => 'Did you feel nausea?',
            'response_type' => QuestionType::YesNo->value,
            'sort_order' => 1,
        ]);

        $this->textQuestion = InstrumentQuestion::create([
            'instrument_id' => $this->instrument->id,
            'prompt' => 'Any other comments?',
            'response_type' => QuestionType::Text->value,
            'sort_order' => 2,
        ]);
    }

    private function validPayload(): array
    {
        return [
            'instrument_id' => $this->instrument->id,
            'answers' => [
                ['question_id' => $this->scaleQuestion->id,  'value' => 3],
                ['question_id' => $this->yesNoQuestion->id,  'value' => true],
                ['question_id' => $this->textQuestion->id,   'value' => 'Feeling tired.'],
            ],
        ];
    }

    public function test_can_create_submission_with_valid_data(): void
    {
        $response = $this->postJson(
            "/api/patients/{$this->patient->id}/submissions",
            $this->validPayload()
        );

        $response->assertStatus(201)
            ->assertJsonPath('data.patient_id', $this->patient->id)
            ->assertJsonPath('data.instrument_id', $this->instrument->id)
            ->assertJsonCount(3, 'data.answers');

        $this->assertDatabaseCount('submission_answers', 3);
    }

    public function test_cannot_submit_with_nonexistent_instrument(): void
    {
        $payload = $this->validPayload();
        $payload['instrument_id'] = 99999;

        $response = $this->postJson(
            "/api/patients/{$this->patient->id}/submissions",
            $payload
        );

        $response->assertStatus(422)
            ->assertJsonValidationErrors(['instrument_id']);
    }

    public function test_cannot_submit_with_missing_question(): void
    {
        $payload = $this->validPayload();
        $payload['answers'] = [
            ['question_id' => $this->scaleQuestion->id, 'value' => 3],
        ];

        $response = $this->postJson(
            "/api/patients/{$this->patient->id}/submissions",
            $payload
        );

        $response->assertStatus(422)
            ->assertJsonValidationErrors(['answers']);
    }

    public function test_cannot_submit_with_duplicate_question_ids(): void
    {
        $payload = $this->validPayload();
        $payload['answers'] = [
            ['question_id' => $this->scaleQuestion->id, 'value' => 3],
            ['question_id' => $this->scaleQuestion->id, 'value' => 4],
            ['question_id' => $this->textQuestion->id,  'value' => 'test'],
        ];

        $response = $this->postJson(
            "/api/patients/{$this->patient->id}/submissions",
            $payload
        );

        $response->assertStatus(422)
            ->assertJsonValidationErrors(['answers']);
    }

    public function test_cannot_submit_with_invalid_scale_value(): void
    {
        $payload = $this->validPayload();
        $payload['answers'][0]['value'] = 10;

        $response = $this->postJson(
            "/api/patients/{$this->patient->id}/submissions",
            $payload
        );

        $response->assertStatus(422)
            ->assertJsonValidationErrors(['answers.0.value']);
    }

    public function test_cannot_submit_with_invalid_yes_no_value(): void
    {
        $payload = $this->validPayload();
        $payload['answers'][1]['value'] = 'maybe';

        $response = $this->postJson(
            "/api/patients/{$this->patient->id}/submissions",
            $payload
        );

        $response->assertStatus(422)
            ->assertJsonValidationErrors(['answers.1.value']);
    }

    public function test_can_list_submissions_for_patient(): void
    {
        Submission::create([
            'patient_id' => $this->patient->id,
            'instrument_id' => $this->instrument->id,
            'submitted_at' => now(),
        ]);

        // Another patient's submission - should not appear in results
        $otherPatient = Patient::factory()->create();
        Submission::create([
            'patient_id' => $otherPatient->id,
            'instrument_id' => $this->instrument->id,
            'submitted_at' => now(),
        ]);

        $response = $this->getJson("/api/patients/{$this->patient->id}/submissions");

        $response->assertStatus(200)
            ->assertJsonCount(1, 'data');

        $response->assertJsonPath('data.0.instrument_title', 'Test Survey');
    }

    public function test_returns_404_for_nonexistent_patient(): void
    {
        $response = $this->getJson('/api/patients/99999/submissions');

        $response->assertStatus(404);
    }

    public function test_patient_with_no_submissions_returns_empty_list(): void
    {
        $this->getJson("/api/patients/{$this->patient->id}/submissions")
            ->assertStatus(200)
            ->assertJsonCount(0, 'data');
    }

    public function test_can_view_single_submission_with_answers(): void
    {
        $submission = Submission::create([
            'patient_id' => $this->patient->id,
            'instrument_id' => $this->instrument->id,
            'submitted_at' => now(),
        ]);

        SubmissionAnswer::factory()->forQuestion($this->scaleQuestion)->create([
            'submission_id' => $submission->id,
        ]);

        $response = $this->getJson(
            "/api/patients/{$this->patient->id}/submissions/{$submission->id}"
        );

        $response->assertStatus(200)
            ->assertJsonPath('data.id', $submission->id)
            ->assertJsonPath('data.answers.0.question_id', $this->scaleQuestion->id)
            ->assertJsonStructure([
                'data' => [
                    'id',
                    'patient_id',
                    'instrument_id',
                    'submitted_at',
                    'answers',
                ],
            ]);
    }

    public function test_cannot_view_submission_belonging_to_another_patient(): void
    {
        $otherPatient = Patient::factory()->create();

        $submission = Submission::create([
            'patient_id' => $otherPatient->id,
            'instrument_id' => $this->instrument->id,
            'submitted_at' => now(),
        ]);

        $response = $this->getJson(
            "/api/patients/{$this->patient->id}/submissions/{$submission->id}"
        );

        $response->assertStatus(404);
    }
}
