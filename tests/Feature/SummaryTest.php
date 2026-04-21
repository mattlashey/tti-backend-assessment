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

class SummaryTest extends TestCase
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
            'description' => 'Test description',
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

    private function createSubmissionWithAnswers(
        int $scaleValue,
        bool $yesNoValue,
        string $textValue
    ): Submission {
        $submission = Submission::create([
            'patient_id' => $this->patient->id,
            'instrument_id' => $this->instrument->id,
            'submitted_at' => now(),
        ]);

        SubmissionAnswer::factory()->forQuestion($this->scaleQuestion)->create([
            'submission_id' => $submission->id,
            'value_int' => $scaleValue,
        ]);

        SubmissionAnswer::factory()->forQuestion($this->yesNoQuestion)->create([
            'submission_id' => $submission->id,
            'value_bool' => $yesNoValue,
        ]);

        SubmissionAnswer::factory()->forQuestion($this->textQuestion)->create([
            'submission_id' => $submission->id,
            'value_text' => $textValue,
        ]);

        return $submission;
    }

    private function summaryUrl(): string
    {
        return "/api/patients/{$this->patient->id}/summary?instrument_id={$this->instrument->id}";
    }

    public function test_calculates_correct_average_for_scale_questions(): void
    {
        $this->createSubmissionWithAnswers(2, true, 'First.');
        $this->createSubmissionWithAnswers(4, false, 'Second.');

        $response = $this->getJson($this->summaryUrl());

        $response->assertStatus(200)
            ->assertJsonPath('data.total_submissions', 2);

        $questions = $response->json('data.questions');

        $scaleQuestion = collect($questions)->firstWhere('prompt', 'Rate your pain.');

        $this->assertNotNull($scaleQuestion);
        $this->assertEquals(3.0, $scaleQuestion['summary']['average_score']);
    }

    public function test_calculates_correct_percentage_for_yes_no_questions(): void
    {
        $this->createSubmissionWithAnswers(3, true, 'First.');
        $this->createSubmissionWithAnswers(3, false, 'Second.');

        $response = $this->getJson($this->summaryUrl());

        $response->assertStatus(200);

        $questions = $response->json('data.questions');

        $yesNoQuestion = collect($questions)->firstWhere('prompt', 'Did you feel nausea?');

        $this->assertNotNull($yesNoQuestion);
        $this->assertEquals(50.0, $yesNoQuestion['summary']['yes_percentage']);
    }

    public function test_calculates_correct_count_for_free_text_questions(): void
    {
        $this->createSubmissionWithAnswers(3, true, 'Has text.');
        $this->createSubmissionWithAnswers(3, false, '');

        $response = $this->getJson($this->summaryUrl());

        $response->assertStatus(200);

        $questions = $response->json('data.questions');

        $textQuestion = collect($questions)->firstWhere('prompt', 'Any other comments?');

        $this->assertNotNull($textQuestion);
        $this->assertEquals(1, $textQuestion['summary']['non_empty_count']);
    }

    public function test_returns_zero_submissions_when_no_submissions_exist(): void
    {
        $response = $this->getJson($this->summaryUrl());

        $response->assertStatus(200)
            ->assertJsonPath('data.patient_id', $this->patient->id)
            ->assertJsonPath('data.instrument_id', $this->instrument->id)
            ->assertJsonPath('data.total_submissions', 0)
            ->assertJsonPath('data.date_range', null)
            ->assertJsonPath('data.questions', []);
    }

    public function test_returns_404_for_nonexistent_patient(): void
    {
        $response = $this->getJson(
            "/api/patients/99999/summary?instrument_id={$this->instrument->id}"
        );

        $response->assertStatus(404);
    }

    public function test_returns_422_when_instrument_id_missing(): void
    {
        $response = $this->getJson(
            "/api/patients/{$this->patient->id}/summary"
        );

        $response->assertStatus(422)
            ->assertJsonValidationErrors(['instrument_id']);
    }

    public function test_returns_422_when_instrument_does_not_exist(): void
    {
        $response = $this->getJson(
            "/api/patients/{$this->patient->id}/summary?instrument_id=99999"
        );

        $response->assertStatus(422)
            ->assertJsonValidationErrors(['instrument_id']);
    }
}
