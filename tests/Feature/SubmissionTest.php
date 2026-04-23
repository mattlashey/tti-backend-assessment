<?php

namespace Tests\Feature;

use App\Models\Instrument;
use App\Models\Patient;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SubmissionTest extends TestCase
{
    use RefreshDatabase;

    // -------------------------------------------------------------------------
    // Helpers
    // -------------------------------------------------------------------------

    private function makeSetup(): array
    {
        $patient    = Patient::create(['name' => 'Alice', 'date_of_birth' => '1985-01-01', 'mrn' => 'MRN-A']);
        $instrument = Instrument::create(['title' => 'Test Instrument']);

        $questions = [
            $instrument->questions()->create(['prompt' => 'Pain?',   'response_type' => 'scale_1_5', 'order' => 0]),
            $instrument->questions()->create(['prompt' => 'Nausea?', 'response_type' => 'yes_no',    'order' => 1]),
            $instrument->questions()->create(['prompt' => 'Notes?',  'response_type' => 'free_text', 'order' => 2]),
        ];

        return [$patient, $instrument, $questions];
    }

    private function answers(array $questions, mixed $scale, mixed $yesNo, mixed $text): array
    {
        return [
            ['question_id' => $questions[0]->id, 'value' => $scale],
            ['question_id' => $questions[1]->id, 'value' => $yesNo],
            ['question_id' => $questions[2]->id, 'value' => $text],
        ];
    }

    // -------------------------------------------------------------------------
    // Submission creation
    // -------------------------------------------------------------------------

    public function test_can_submit_instrument(): void
    {
        [$patient, $instrument, $questions] = $this->makeSetup();

        $this->postJson("/api/patients/{$patient->id}/submissions", [
            'instrument_id' => $instrument->id,
            'answers'       => $this->answers($questions, 3, true, 'feeling ok'),
        ])
        ->assertStatus(201)
        ->assertJsonPath('data.patient_id', $patient->id)
        ->assertJsonCount(3, 'data.answers');
    }

    // -------------------------------------------------------------------------
    // Validation edge cases
    // -------------------------------------------------------------------------

    public function test_all_questions_must_be_answered(): void
    {
        [$patient, $instrument, $questions] = $this->makeSetup();

        $this->postJson("/api/patients/{$patient->id}/submissions", [
            'instrument_id' => $instrument->id,
            'answers'       => [
                ['question_id' => $questions[0]->id, 'value' => 3],
                // questions[1] and questions[2] deliberately omitted
            ],
        ])
        ->assertStatus(422)
        ->assertJsonValidationErrors('answers');
    }

    public function test_scale_answer_out_of_range_is_rejected(): void
    {
        [$patient, $instrument, $questions] = $this->makeSetup();

        $this->postJson("/api/patients/{$patient->id}/submissions", [
            'instrument_id' => $instrument->id,
            'answers'       => $this->answers($questions, 9, true, ''),
        ])
        ->assertStatus(422)
        ->assertJsonValidationErrors('answers.0.value');
    }

    public function test_yes_no_answer_must_be_boolean(): void
    {
        [$patient, $instrument, $questions] = $this->makeSetup();

        $this->postJson("/api/patients/{$patient->id}/submissions", [
            'instrument_id' => $instrument->id,
            'answers'       => $this->answers($questions, 3, 'yes', ''),
        ])
        ->assertStatus(422)
        ->assertJsonValidationErrors('answers.1.value');
    }

    public function test_free_text_rejects_null(): void
    {
        [$patient, $instrument, $questions] = $this->makeSetup();

        $this->postJson("/api/patients/{$patient->id}/submissions", [
            'instrument_id' => $instrument->id,
            'answers'       => $this->answers($questions, 3, true, null),
        ])
        ->assertStatus(422)
        ->assertJsonValidationErrors('answers.2.value');
    }

    public function test_free_text_accepts_empty_string(): void
    {
        [$patient, $instrument, $questions] = $this->makeSetup();

        $this->postJson("/api/patients/{$patient->id}/submissions", [
            'instrument_id' => $instrument->id,
            'answers'       => $this->answers($questions, 3, true, ''),
        ])
        ->assertStatus(201);
    }

    // -------------------------------------------------------------------------
    // Ownership scoping
    // -------------------------------------------------------------------------

    public function test_submission_is_scoped_to_its_patient(): void
    {
        [$patient, $instrument, $questions] = $this->makeSetup();
        $other = Patient::create(['name' => 'Bob', 'date_of_birth' => '1980-01-01', 'mrn' => 'MRN-B']);

        $submissionId = $this->postJson("/api/patients/{$patient->id}/submissions", [
            'instrument_id' => $instrument->id,
            'answers'       => $this->answers($questions, 3, true, ''),
        ])->assertStatus(201)->json('data.id');

        $this->getJson("/api/patients/{$other->id}/submissions/{$submissionId}")
             ->assertStatus(404);
    }

    // -------------------------------------------------------------------------
    // Summary aggregation (SQL path)
    // -------------------------------------------------------------------------

    public function test_summary_aggregates_are_correct(): void
    {
        [$patient, $instrument, $questions] = $this->makeSetup();

        // Two submissions with known values so we can assert exact aggregates.
        // scale: [2, 4] → avg 3.0
        // yes_no: [false, true] → 50 % yes
        // free_text: ["hello", ""] → 1 non-empty
        foreach ([[2, false, 'hello'], [4, true, '']] as [$pain, $nausea, $notes]) {
            $this->postJson("/api/patients/{$patient->id}/submissions", [
                'instrument_id' => $instrument->id,
                'answers'       => $this->answers($questions, $pain, $nausea, $notes),
            ])->assertStatus(201);
        }

        $summary = $this->getJson("/api/patients/{$patient->id}/summary?instrument_id={$instrument->id}")
                        ->assertStatus(200)
                        ->json();

        $this->assertEquals(2, $summary['total_submissions']);

        $byType = collect($summary['questions'])->keyBy('response_type');

        $this->assertEqualsWithDelta(3.0,  $byType['scale_1_5']['average'],        0.01);
        $this->assertEqualsWithDelta(50.0, $byType['yes_no']['yes_percentage'],     0.1);
        $this->assertEquals(1,             $byType['free_text']['non_empty_count']);
    }

    public function test_summary_returns_empty_for_no_submissions(): void
    {
        [$patient, $instrument] = $this->makeSetup();

        $this->getJson("/api/patients/{$patient->id}/summary?instrument_id={$instrument->id}")
             ->assertStatus(200)
             ->assertJsonPath('total_submissions', 0)
             ->assertJsonPath('date_range', null)
             ->assertJsonPath('questions', []);
    }
}
