<?php

namespace Tests\Feature;

use App\Models\Instrument;
use App\Models\Patient;
use App\Models\Question;
use App\Models\Submission;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;
use Tests\Traits\AuthenticatesApi;

class SubmissionApiTest extends TestCase
{
    use RefreshDatabase, AuthenticatesApi;

    private function createInstrumentWithQuestions(): Instrument
    {
        $instrument = Instrument::create([
            'title' => 'Test Instrument',
            'description' => 'Test',
        ]);

        $instrument->questions()->createMany([
            ['prompt' => 'Rate health', 'response_type' => 'scale_1_5', 'order' => 1],
            ['prompt' => 'Had fatigue?', 'response_type' => 'yes_no', 'order' => 2],
            ['prompt' => 'Notes', 'response_type' => 'free_text', 'order' => 3],
        ]);

        return $instrument->fresh(['questions']);
    }

    public function test_can_create_submission(): void
    {
        $patient = Patient::create([
            'name' => 'Test',
            'date_of_birth' => '1985-01-01',
            'mrn' => 'MRN001',
        ]);

        $instrument = $this->createInstrumentWithQuestions();
        $questions = $instrument->questions()->orderBy('order')->get();

        $response = $this->postJson("/api/patients/{$patient->id}/submissions", [
            'instrument_id' => $instrument->id,
            'answers' => [
                ['question_id' => $questions[0]->id, 'value' => 4],
                ['question_id' => $questions[1]->id, 'value' => true],
                ['question_id' => $questions[2]->id, 'value' => 'Feeling good'],
            ],
        ], $this->authHeaders());

        $response->assertStatus(201)
            ->assertJson([
                'patient_id' => $patient->id,
                'instrument_id' => $instrument->id,
            ])
            ->assertJsonStructure(['id', 'patient_id', 'instrument_id', 'submitted_at']);

        $this->assertDatabaseHas('submissions', ['patient_id' => $patient->id]);
        $this->assertDatabaseCount('submission_answers', 3);
    }

    public function test_create_submission_fails_when_question_missing(): void
    {
        $patient = Patient::create([
            'name' => 'Test',
            'date_of_birth' => '1985-01-01',
            'mrn' => 'MRN001',
        ]);

        $instrument = $this->createInstrumentWithQuestions();
        $questions = $instrument->questions()->orderBy('order')->get();

        $response = $this->postJson("/api/patients/{$patient->id}/submissions", [
            'instrument_id' => $instrument->id,
            'answers' => [
                ['question_id' => $questions[0]->id, 'value' => 4],
                ['question_id' => $questions[1]->id, 'value' => true],
                // Missing question 3
            ],
        ], $this->authHeaders());

        $response->assertStatus(422)
            ->assertJsonFragment(['message' => 'Question ' . $questions[2]->id . ' (Notes) must be answered.']);
    }

    public function test_create_submission_fails_with_invalid_scale_value(): void
    {
        $patient = Patient::create([
            'name' => 'Test',
            'date_of_birth' => '1985-01-01',
            'mrn' => 'MRN001',
        ]);

        $instrument = $this->createInstrumentWithQuestions();
        $questions = $instrument->questions()->orderBy('order')->get();

        $response = $this->postJson("/api/patients/{$patient->id}/submissions", [
            'instrument_id' => $instrument->id,
            'answers' => [
                ['question_id' => $questions[0]->id, 'value' => 10], // Invalid: must be 1-5
                ['question_id' => $questions[1]->id, 'value' => true],
                ['question_id' => $questions[2]->id, 'value' => ''],
            ],
        ], $this->authHeaders());

        $response->assertStatus(422)
            ->assertJsonFragment(['message' => "Question {$questions[0]->id} expects scale_1_5 (integer 1-5)."]);
    }

    public function test_create_submission_sanitizes_free_text_answer(): void
    {
        $patient = Patient::create([
            'name' => 'Test',
            'date_of_birth' => '1985-01-01',
            'mrn' => 'MRN001',
        ]);

        $instrument = $this->createInstrumentWithQuestions();
        $questions = $instrument->questions()->orderBy('order')->get();

        $response = $this->postJson("/api/patients/{$patient->id}/submissions", [
            'instrument_id' => $instrument->id,
            'answers' => [
                ['question_id' => $questions[0]->id, 'value' => 4],
                ['question_id' => $questions[1]->id, 'value' => true],
                ['question_id' => $questions[2]->id, 'value' => "  <script>alert('x')</script><b>Feeling</b> better  "],
            ],
        ], $this->authHeaders());

        $response->assertStatus(201);
        $this->assertDatabaseHas('submission_answers', [
            'question_id' => $questions[2]->id,
            'value' => 'Feeling better',
        ]);
    }

    public function test_can_list_submissions_for_patient(): void
    {
        $patient = Patient::create([
            'name' => 'Test',
            'date_of_birth' => '1985-01-01',
            'mrn' => 'MRN001',
        ]);

        $instrument = Instrument::create(['title' => 'Test', 'description' => '']);
        Submission::create([
            'patient_id' => $patient->id,
            'instrument_id' => $instrument->id,
            'submitted_at' => now(),
        ]);

        $response = $this->getJson("/api/patients/{$patient->id}/submissions", $this->authHeaders());

        $response->assertStatus(200);
        $json = $response->json();
        $this->assertNotEmpty($json['data'] ?? $json);
        $items = $json['data'] ?? $json;
        $this->assertEquals($patient->id, $items[0]['patient_id']);
    }

    public function test_can_get_single_submission(): void
    {
        $patient = Patient::create([
            'name' => 'Test',
            'date_of_birth' => '1985-01-01',
            'mrn' => 'MRN001',
        ]);

        $instrument = $this->createInstrumentWithQuestions();
        $submission = Submission::create([
            'patient_id' => $patient->id,
            'instrument_id' => $instrument->id,
            'submitted_at' => now(),
        ]);

        $q = $instrument->questions()->first();
        $submission->answers()->create([
            'question_id' => $q->id,
            'value' => '4',
        ]);

        $response = $this->getJson("/api/patients/{$patient->id}/submissions/{$submission->id}", $this->authHeaders());

        $response->assertStatus(200)
            ->assertJson([
                'id' => $submission->id,
                'patient_id' => $patient->id,
                'instrument_id' => $instrument->id,
            ]);
        $data = $response->json();
        $this->assertNotEmpty($data['answers'] ?? [], 'Submission should include answers');
    }

    public function test_get_nonexistent_submission_returns_404(): void
    {
        $patient = Patient::create([
            'name' => 'Test',
            'date_of_birth' => '1985-01-01',
            'mrn' => 'MRN001',
        ]);

        $response = $this->getJson("/api/patients/{$patient->id}/submissions/99999", $this->authHeaders());

        $response->assertStatus(404)
            ->assertJson(['message' => 'Resource not found.']);
    }
}
