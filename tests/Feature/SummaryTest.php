<?php

namespace Tests\Feature;

use App\Models\Instrument;
use App\Models\Patient;
use App\Models\Submission;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SummaryTest extends TestCase
{
    use RefreshDatabase;

    private Patient    $patient;
    private Instrument $instrument;
    private array      $questionIds;

    protected function setUp(): void
    {
        parent::setUp();

        $this->patient = Patient::create([
            'name'          => 'Summary Patient',
            'date_of_birth' => '1988-07-22',
            'mrn'           => 'MRN-SUM1',
        ]);

        $this->instrument = Instrument::create([
            'title' => 'Summary Instrument',
        ]);

        $q1 = $this->instrument->questions()->create(['prompt' => 'Energy level?',  'response_type' => 'scale_1_5', 'order' => 1]);
        $q2 = $this->instrument->questions()->create(['prompt' => 'Any nausea?',    'response_type' => 'yes_no',    'order' => 2]);
        $q3 = $this->instrument->questions()->create(['prompt' => 'Other comments', 'response_type' => 'free_text', 'order' => 3]);

        $this->questionIds = [$q1->id, $q2->id, $q3->id];

        // Create 2 submissions with known values
        $this->createSubmission(4, 'true', 'Some fatigue.');
        $this->createSubmission(2, 'false', '');
    }

    private function createSubmission(int $scale, string $yesNo, string $freeText): void
    {
        $submission = Submission::create([
            'patient_id'    => $this->patient->id,
            'instrument_id' => $this->instrument->id,
            'submitted_at'  => now(),
        ]);

        $submission->answers()->createMany([
            ['question_id' => $this->questionIds[0], 'value' => (string) $scale],
            ['question_id' => $this->questionIds[1], 'value' => $yesNo],
            ['question_id' => $this->questionIds[2], 'value' => $freeText],
        ]);
    }

    public function test_summary_returns_correct_aggregations(): void
    {
        $response = $this->getJson(
            "/api/patients/{$this->patient->id}/summary?instrument_id={$this->instrument->id}"
        );

        $response->assertStatus(200)
                 ->assertJsonPath('data.total_submissions', 2);

        $questions = collect($response->json('data.questions'));

        $scaleQ = $questions->firstWhere('response_type', 'scale_1_5');
        // (4 + 2) / 2 = 3.0
        $this->assertEquals(3.0, $scaleQ['average_score']);

        $yesNoQ = $questions->firstWhere('response_type', 'yes_no');
        // 1 yes out of 2 = 50%
        $this->assertEquals(50.0, $yesNoQ['yes_percentage']);

        $freeQ = $questions->firstWhere('response_type', 'free_text');
        // Only 1 non-empty answer
        $this->assertEquals(1, $freeQ['non_empty_count']);
    }

    public function test_summary_with_no_submissions_returns_empty(): void
    {
        $otherPatient = Patient::create([
            'name'          => 'Empty Patient',
            'date_of_birth' => '1995-03-03',
            'mrn'           => 'MRN-EMPTY',
        ]);

        $this->getJson("/api/patients/{$otherPatient->id}/summary?instrument_id={$this->instrument->id}")
             ->assertStatus(200)
             ->assertJsonPath('data.total_submissions', 0)
             ->assertJsonPath('data.date_range', null);
    }

    public function test_summary_requires_instrument_id(): void
    {
        $this->getJson("/api/patients/{$this->patient->id}/summary")
             ->assertStatus(422)
             ->assertJsonValidationErrors('instrument_id');
    }
}
