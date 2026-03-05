<?php

namespace Tests\Feature;

use App\Models\Instrument;
use App\Models\Patient;
use App\Models\Submission;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SubmissionTest extends TestCase
{
    use RefreshDatabase;

    private Patient    $patient;
    private Instrument $instrument;
    private array      $questionIds;

    protected function setUp(): void
    {
        parent::setUp();

        $this->patient = Patient::create([
            'name'          => 'Test Patient',
            'date_of_birth' => '1990-01-01',
            'mrn'           => 'MRN-TEST',
        ]);

        $this->instrument = Instrument::create([
            'title'       => 'Test Instrument',
            'description' => null,
        ]);

        $q1 = $this->instrument->questions()->create(['prompt' => 'Rate pain.', 'response_type' => 'scale_1_5', 'order' => 1]);
        $q2 = $this->instrument->questions()->create(['prompt' => 'Nausea?',   'response_type' => 'yes_no',    'order' => 2]);
        $q3 = $this->instrument->questions()->create(['prompt' => 'Notes.',    'response_type' => 'free_text', 'order' => 3]);

        $this->questionIds = [$q1->id, $q2->id, $q3->id];
    }

    private function validSubmissionPayload(): array
    {
        return [
            'instrument_id' => $this->instrument->id,
            'answers' => [
                ['question_id' => $this->questionIds[0], 'value' => 3],
                ['question_id' => $this->questionIds[1], 'value' => true],
                ['question_id' => $this->questionIds[2], 'value' => 'Mild headache.'],
            ],
        ];
    }

    public function test_can_submit_a_completed_instrument(): void
    {
        $response = $this->postJson(
            "/api/patients/{$this->patient->id}/submissions",
            $this->validSubmissionPayload()
        );

        $response->assertStatus(201)
                 ->assertJsonPath('data.patient_id', $this->patient->id)
                 ->assertJsonPath('data.instrument_id', $this->instrument->id)
                 ->assertJsonCount(3, 'data.answers');

        $this->assertDatabaseCount('submissions', 1);
        $this->assertDatabaseCount('answers', 3);
    }

    public function test_submission_rejected_when_question_is_missing(): void
    {
        $payload = $this->validSubmissionPayload();
        // Remove the last answer — instrument has 3 questions but we send only 2
        array_pop($payload['answers']);

        $this->postJson("/api/patients/{$this->patient->id}/submissions", $payload)
             ->assertStatus(422)
             ->assertJsonValidationErrors('answers');
    }

    public function test_scale_answer_must_be_between_1_and_5(): void
    {
        $payload = $this->validSubmissionPayload();
        $payload['answers'][0]['value'] = 9;

        $this->postJson("/api/patients/{$this->patient->id}/submissions", $payload)
             ->assertStatus(422)
             ->assertJsonValidationErrors('answers.0.value');
    }

    public function test_yes_no_answer_must_be_boolean(): void
    {
        $payload = $this->validSubmissionPayload();
        $payload['answers'][1]['value'] = 'maybe';

        $this->postJson("/api/patients/{$this->patient->id}/submissions", $payload)
             ->assertStatus(422)
             ->assertJsonValidationErrors('answers.1.value');
    }

    public function test_can_list_submissions_for_a_patient(): void
    {
        // Create two submissions
        $this->postJson("/api/patients/{$this->patient->id}/submissions", $this->validSubmissionPayload());
        $this->postJson("/api/patients/{$this->patient->id}/submissions", $this->validSubmissionPayload());

        $this->getJson("/api/patients/{$this->patient->id}/submissions")
             ->assertStatus(200)
             ->assertJsonCount(2, 'data')
             ->assertJsonStructure(['data', 'meta' => ['current_page', 'last_page', 'total']]);
    }

    public function test_can_retrieve_a_single_submission(): void
    {
        $this->postJson("/api/patients/{$this->patient->id}/submissions", $this->validSubmissionPayload());
        $submission = Submission::first();

        $this->getJson("/api/patients/{$this->patient->id}/submissions/{$submission->id}")
             ->assertStatus(200)
             ->assertJsonPath('data.id', $submission->id)
             ->assertJsonCount(3, 'data.answers');
    }

    public function test_cannot_view_another_patients_submission(): void
    {
        $otherPatient = Patient::create([
            'name'          => 'Other',
            'date_of_birth' => '1980-01-01',
            'mrn'           => 'MRN-OTHER',
        ]);

        // Create submission under original patient
        $this->postJson("/api/patients/{$this->patient->id}/submissions", $this->validSubmissionPayload());
        $submission = Submission::first();

        // Try to access it via a different patient's route
        $this->getJson("/api/patients/{$otherPatient->id}/submissions/{$submission->id}")
             ->assertStatus(404);
    }

    public function test_returns_404_for_unknown_patient(): void
    {
        $this->getJson('/api/patients/9999/submissions')->assertStatus(404);
    }
}
