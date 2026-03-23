<?php

namespace Tests\Feature;

use App\Models\Instrument;
use App\Models\Patient;
use App\Models\Submission;
use App\Models\SubmissionAnswer;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PatientTest extends TestCase
{
    use RefreshDatabase;

    /**
     * Test successful patient creation returns 201 with correct JSON structure.
     */
    public function test_patient_creation_success(): void
    {
        $patientData = [
            'name' => 'John Doe',
            'date_of_birth' => '1990-01-15',
            'mrn' => 'MRN-12345',
        ];

        $response = $this->postJson('/api/patients', $patientData);

        $response->assertStatus(201)
            ->assertJsonStructure([
                'data' => [
                    'id',
                    'name',
                    'date_of_birth',
                    'mrn',
                    'created_at',
                    'updated_at',
                ],
            ])
            ->assertJson([
                'data' => [
                    'name' => 'John Doe',
                    'date_of_birth' => '1990-01-15',
                    'mrn' => 'MRN-12345',
                ],
            ]);

        // Verify patient was actually created in database
        $this->assertDatabaseHas('patients', [
            'name' => 'John Doe',
            'date_of_birth' => '1990-01-15',
            'mrn' => 'MRN-12345',
        ]);
    }

    /**
     * Test duplicate MRN validation returns 422 with appropriate error message.
     */
    public function test_duplicate_mrn_validation_failure(): void
    {
        // Create first patient
        Patient::create([
            'name' => 'Jane Doe',
            'date_of_birth' => '1985-05-20',
            'mrn' => 'MRN-DUPLICATE',
        ]);

        // Attempt to create second patient with same MRN
        $duplicateData = [
            'name' => 'John Smith',
            'date_of_birth' => '1992-03-10',
            'mrn' => 'MRN-DUPLICATE', // Same MRN
        ];

        $response = $this->postJson('/api/patients', $duplicateData);

        $response->assertStatus(422)
            ->assertJsonValidationErrors(['mrn'])
            ->assertJson([
                'message' => 'This MRN is already in use.',
                'errors' => [
                    'mrn' => ['This MRN is already in use.'],
                ],
            ]);

        // Verify only one patient exists with this MRN
        $this->assertEquals(1, Patient::where('mrn', 'MRN-DUPLICATE')->count());
    }

    public function test_patient_submissions_are_paginated_scoped_and_sorted_newest_first(): void
    {
        $patient = Patient::create([
            'name' => 'Jane Doe',
            'date_of_birth' => '1990-05-12',
            'mrn' => 'MRN-LIST-1001',
        ]);

        $otherPatient = Patient::create([
            'name' => 'Other Patient',
            'date_of_birth' => '1989-01-01',
            'mrn' => 'MRN-LIST-1002',
        ]);

        $instrument = Instrument::create([
            'title' => 'Pain Intake',
            'description' => 'Initial questionnaire',
        ]);

        for ($index = 1; $index <= 16; $index++) {
            Submission::create([
                'patient_id' => $patient->id,
                'instrument_id' => $instrument->id,
                'submitted_at' => now()->subMinutes(16 - $index),
            ]);
        }

        Submission::create([
            'patient_id' => $otherPatient->id,
            'instrument_id' => $instrument->id,
            'submitted_at' => now()->addHour(),
        ]);

        $response = $this->getJson("/api/patients/{$patient->id}/submissions");

        $response->assertStatus(200)
            ->assertJsonCount(15, 'data')
            ->assertJsonPath('meta.total', 16)
            ->assertJsonPath('meta.current_page', 1)
            ->assertJsonPath('meta.last_page', 2)
            ->assertJsonPath('data.0.instrument.id', $instrument->id)
            ->assertJsonPath('data.0.instrument.title', 'Pain Intake');

        $responseData = $response->json('data');

        $this->assertCount(15, $responseData);
        $this->assertTrue($responseData[0]['submitted_at'] > $responseData[1]['submitted_at']);
        $this->assertSame(
            $patient->submissions()->orderByDesc('submitted_at')->first()->id,
            $responseData[0]['id']
        );

        foreach ($responseData as $submission) {
            $this->assertSame($instrument->id, $submission['instrument']['id']);
        }
    }

    public function test_patient_summary_returns_aggregated_metrics_for_an_instrument(): void
    {
        $patient = Patient::create([
            'name' => 'Jane Doe',
            'date_of_birth' => '1990-05-12',
            'mrn' => 'MRN-SUMMARY-1001',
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

        $submissionOne = Submission::create([
            'patient_id' => $patient->id,
            'instrument_id' => $instrument->id,
            'submitted_at' => '2026-03-20 14:00:00',
        ]);

        $submissionTwo = Submission::create([
            'patient_id' => $patient->id,
            'instrument_id' => $instrument->id,
            'submitted_at' => '2026-03-23 09:30:00',
        ]);

        SubmissionAnswer::insert([
            [
                'submission_id' => $submissionOne->id,
                'instrument_question_id' => $questions[0]->id,
                'answer_integer' => 2,
                'answer_boolean' => null,
                'answer_text' => null,
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [
                'submission_id' => $submissionOne->id,
                'instrument_question_id' => $questions[1]->id,
                'answer_integer' => null,
                'answer_boolean' => true,
                'answer_text' => null,
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [
                'submission_id' => $submissionOne->id,
                'instrument_question_id' => $questions[2]->id,
                'answer_integer' => null,
                'answer_boolean' => null,
                'answer_text' => 'First note',
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [
                'submission_id' => $submissionTwo->id,
                'instrument_question_id' => $questions[0]->id,
                'answer_integer' => 4,
                'answer_boolean' => null,
                'answer_text' => null,
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [
                'submission_id' => $submissionTwo->id,
                'instrument_question_id' => $questions[1]->id,
                'answer_integer' => null,
                'answer_boolean' => false,
                'answer_text' => null,
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [
                'submission_id' => $submissionTwo->id,
                'instrument_question_id' => $questions[2]->id,
                'answer_integer' => null,
                'answer_boolean' => null,
                'answer_text' => '',
                'created_at' => now(),
                'updated_at' => now(),
            ],
        ]);

        $response = $this->getJson("/api/patients/{$patient->id}/summary?instrument_id={$instrument->id}");

        $response->assertStatus(200)
            ->assertJsonPath('data.patient.id', $patient->id)
            ->assertJsonPath('data.instrument.id', $instrument->id)
            ->assertJsonPath('data.total_submissions', 2)
            ->assertJsonPath('data.date_range.earliest_submission_date', '2026-03-20T14:00:00.000000Z')
            ->assertJsonPath('data.date_range.latest_submission_date', '2026-03-23T09:30:00.000000Z')
                ->assertJsonPath('data.questions.0.summary.average_score', 3)
                ->assertJsonPath('data.questions.1.summary.yes_percentage', 50)
            ->assertJsonPath('data.questions.2.summary.non_empty_response_count', 1);
    }

    public function test_patient_summary_requires_a_valid_instrument_id(): void
    {
        $patient = Patient::create([
            'name' => 'Jane Doe',
            'date_of_birth' => '1990-05-12',
            'mrn' => 'MRN-SUMMARY-1002',
        ]);

        $response = $this->getJson("/api/patients/{$patient->id}/summary");

        $response->assertStatus(422)
            ->assertJsonValidationErrors(['instrument_id'])
            ->assertJsonPath('message', 'Instrument id is required.');
    }
}