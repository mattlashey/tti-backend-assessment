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

    public function test_submission_creation_success(): void
    {
        $patient = Patient::create([
            'name' => 'Jane Doe',
            'date_of_birth' => '1990-05-12',
            'mrn' => 'MRN-3001',
        ]);

        $instrument = Instrument::create([
            'title' => 'Pain Intake',
            'description' => 'Initial questionnaire',
        ]);

        $questions = $instrument->questions()->createMany([
            [
                'prompt' => 'Rate your pain',
                'question_order' => 1,
                'response_type' => 'scale_1_5',
            ],
            [
                'prompt' => 'Did you sleep well?',
                'question_order' => 2,
                'response_type' => 'yes_no',
            ],
            [
                'prompt' => 'Any comments?',
                'question_order' => 3,
                'response_type' => 'free_text',
            ],
        ]);

        $response = $this->postJson("/api/patients/{$patient->id}/submissions", [
            'instrument_id' => $instrument->id,
            'answers' => [
                [
                    'instrument_question_id' => $questions[0]->id,
                    'value' => 4,
                ],
                [
                    'instrument_question_id' => $questions[1]->id,
                    'value' => true,
                ],
                [
                    'instrument_question_id' => $questions[2]->id,
                    'value' => '',
                ],
            ],
        ]);

        $response->assertStatus(201)
            ->assertJsonPath('data.patient.id', $patient->id)
            ->assertJsonPath('data.instrument.id', $instrument->id)
            ->assertJsonCount(3, 'data.answers')
            ->assertJsonPath('data.answers.0.value', 4)
            ->assertJsonPath('data.answers.1.value', true)
            ->assertJsonPath('data.answers.2.value', '');

        $this->assertDatabaseHas('submissions', [
            'patient_id' => $patient->id,
            'instrument_id' => $instrument->id,
        ]);

        $this->assertDatabaseHas('submission_answers', [
            'instrument_question_id' => $questions[0]->id,
            'answer_integer' => 4,
        ]);

        $this->assertDatabaseHas('submission_answers', [
            'instrument_question_id' => $questions[1]->id,
            'answer_boolean' => 1,
        ]);

        $this->assertDatabaseHas('submission_answers', [
            'instrument_question_id' => $questions[2]->id,
            'answer_text' => '',
        ]);
    }

    public function test_submission_rejects_missing_instrument_answers(): void
    {
        $patient = Patient::create([
            'name' => 'Jane Doe',
            'date_of_birth' => '1990-05-12',
            'mrn' => 'MRN-3002',
        ]);

        $instrument = Instrument::create([
            'title' => 'Pain Intake',
            'description' => 'Initial questionnaire',
        ]);

        $questions = $instrument->questions()->createMany([
            [
                'prompt' => 'Rate your pain',
                'question_order' => 1,
                'response_type' => 'scale_1_5',
            ],
            [
                'prompt' => 'Did you sleep well?',
                'question_order' => 2,
                'response_type' => 'yes_no',
            ],
        ]);

        $response = $this->postJson("/api/patients/{$patient->id}/submissions", [
            'instrument_id' => $instrument->id,
            'answers' => [
                [
                    'instrument_question_id' => $questions[0]->id,
                    'value' => 5,
                ],
            ],
        ]);

        $response->assertStatus(422)
            ->assertJsonValidationErrors(['answers'])
            ->assertJsonPath('message', 'All instrument questions must be answered exactly once.');

        $this->assertDatabaseCount('submissions', 0);
        $this->assertDatabaseCount('submission_answers', 0);
    }

    public function test_submission_rejects_question_from_another_instrument(): void
    {
        $patient = Patient::create([
            'name' => 'Jane Doe',
            'date_of_birth' => '1990-05-12',
            'mrn' => 'MRN-3003',
        ]);

        $instrument = Instrument::create([
            'title' => 'Pain Intake',
            'description' => 'Initial questionnaire',
        ]);

        $instrumentQuestions = $instrument->questions()->createMany([
            [
                'prompt' => 'Rate your pain',
                'question_order' => 1,
                'response_type' => 'scale_1_5',
            ],
            [
                'prompt' => 'Did you sleep well?',
                'question_order' => 2,
                'response_type' => 'yes_no',
            ],
        ]);

        $otherInstrument = Instrument::create([
            'title' => 'Sleep Intake',
            'description' => 'Secondary questionnaire',
        ]);

        $otherQuestion = $otherInstrument->questions()->create([
            'prompt' => 'Other question',
            'question_order' => 1,
            'response_type' => 'free_text',
        ]);

        $response = $this->postJson("/api/patients/{$patient->id}/submissions", [
            'instrument_id' => $instrument->id,
            'answers' => [
                [
                    'instrument_question_id' => $instrumentQuestions[0]->id,
                    'value' => 5,
                ],
                [
                    'instrument_question_id' => $otherQuestion->id,
                    'value' => '',
                ],
            ],
        ]);

        $response->assertStatus(422)
            ->assertJsonValidationErrors(['answers'])
            ->assertJsonPath('message', 'All instrument questions must be answered exactly once.');

        $this->assertDatabaseCount('submissions', 0);
        $this->assertDatabaseCount('submission_answers', 0);
    }

    public function test_patient_can_view_a_single_submission_with_ordered_answers(): void
    {
        $patient = Patient::create([
            'name' => 'Jane Doe',
            'date_of_birth' => '1990-05-12',
            'mrn' => 'MRN-3004',
        ]);

        $instrument = Instrument::create([
            'title' => 'Pain Intake',
            'description' => 'Initial questionnaire',
        ]);

        $questions = $instrument->questions()->createMany([
            [
                'prompt' => 'Rate your pain',
                'question_order' => 1,
                'response_type' => 'scale_1_5',
            ],
            [
                'prompt' => 'Did you sleep well?',
                'question_order' => 2,
                'response_type' => 'yes_no',
            ],
            [
                'prompt' => 'Any comments?',
                'question_order' => 3,
                'response_type' => 'free_text',
            ],
        ]);

        $submission = Submission::create([
            'patient_id' => $patient->id,
            'instrument_id' => $instrument->id,
            'submitted_at' => now(),
        ]);

        $submission->answers()->createMany([
            [
                'instrument_question_id' => $questions[0]->id,
                'answer_integer' => 2,
            ],
            [
                'instrument_question_id' => $questions[1]->id,
                'answer_boolean' => true,
            ],
            [
                'instrument_question_id' => $questions[2]->id,
                'answer_text' => 'Improving',
            ],
        ]);

        $response = $this->getJson("/api/patients/{$patient->id}/submissions/{$submission->id}");

        $response->assertStatus(200)
            ->assertJsonPath('data.id', $submission->id)
            ->assertJsonPath('data.patient.id', $patient->id)
            ->assertJsonPath('data.instrument.id', $instrument->id)
            ->assertJsonPath('data.instrument.title', 'Pain Intake')
            ->assertJsonCount(3, 'data.answers')
            ->assertJsonPath('data.answers.0.question_order', 1)
            ->assertJsonPath('data.answers.0.value', 2)
            ->assertJsonPath('data.answers.1.question_order', 2)
            ->assertJsonPath('data.answers.1.value', true)
            ->assertJsonPath('data.answers.2.question_order', 3)
            ->assertJsonPath('data.answers.2.value', 'Improving');
    }

    public function test_single_submission_returns_404_when_it_belongs_to_another_patient(): void
    {
        $patient = Patient::create([
            'name' => 'Jane Doe',
            'date_of_birth' => '1990-05-12',
            'mrn' => 'MRN-3005',
        ]);

        $otherPatient = Patient::create([
            'name' => 'Other Patient',
            'date_of_birth' => '1988-04-09',
            'mrn' => 'MRN-3006',
        ]);

        $instrument = Instrument::create([
            'title' => 'Pain Intake',
            'description' => 'Initial questionnaire',
        ]);

        $submission = Submission::create([
            'patient_id' => $otherPatient->id,
            'instrument_id' => $instrument->id,
            'submitted_at' => now(),
        ]);

        $response = $this->getJson("/api/patients/{$patient->id}/submissions/{$submission->id}");

        $response->assertStatus(404);
    }
}