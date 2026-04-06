<?php

namespace Tests\Feature;

use App\Models\Instrument;
use App\Models\Patient;
use App\Models\Submission;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Foundation\Testing\WithFaker;
use Tests\TestCase;
use Illuminate\Support\Carbon;

class SummaryApiTest extends TestCase
{
    use RefreshDatabase, WithFaker;

    protected function setUp(): void
    {
        parent::setUp();
        
        $this->patient = Patient::factory()->create();
        
        $this->instrument = Instrument::create([
            'title' => 'Test Instrument'
        ]);

        $this->questionScale = $this->instrument->questions()->create([
            'prompt' => 'Scale?',
            'response_type' => 'scale_1_5',
            'order' => 1
        ]);
        
        $this->questionBool = $this->instrument->questions()->create([
            'prompt' => 'Yes/No?',
            'response_type' => 'yes_no',
            'order' => 2
        ]);
        
        $this->questionText = $this->instrument->questions()->create([
            'prompt' => 'Text?',
            'response_type' => 'free_text',
            'order' => 3
        ]);
    }

    public function test_can_get_aggregated_summary()
    {
        $now = Carbon::now();
        
        // Submission 1
        $submission1 = Submission::create([
            'patient_id' => $this->patient->id,
            'instrument_id' => $this->instrument->id,
            'submitted_at' => $now->copy()->subDays(2)
        ]);
        $submission1->answers()->create(['question_id' => $this->questionScale->id, 'response_value' => '4']);
        $submission1->answers()->create(['question_id' => $this->questionBool->id, 'response_value' => '1']); // yes
        $submission1->answers()->create(['question_id' => $this->questionText->id, 'response_value' => 'some text']);
        
        // Submission 2
        $submission2 = Submission::create([
            'patient_id' => $this->patient->id,
            'instrument_id' => $this->instrument->id,
            'submitted_at' => $now->copy()->subDays(1)
        ]);
        $submission2->answers()->create(['question_id' => $this->questionScale->id, 'response_value' => '2']);
        $submission2->answers()->create(['question_id' => $this->questionBool->id, 'response_value' => '0']); // no
        $submission2->answers()->create(['question_id' => $this->questionText->id, 'response_value' => '']); // empty

        $response = $this->getJson("/api/patients/{$this->patient->id}/summary?instrument_id={$this->instrument->id}");

        $response->assertStatus(200)
                 ->assertJson([
                     'data' => [
                         'summary_metrics' => [
                             'total_submissions' => 2,
                         ],
                     ]
                 ]);
                 
        $questionsSummary = $response->json('data.questions_summary');
        
        // Assertions for aggregated metrics
        $scaleResult = collect($questionsSummary)->firstWhere('question_id', $this->questionScale->id);
        $this->assertEquals(3.0, $scaleResult['average']); // (4 + 2) / 2 = 3
        
        $boolResult = collect($questionsSummary)->firstWhere('question_id', $this->questionBool->id);
        $this->assertEquals(50.0, $boolResult['yes_percentage']); // 1 out of 2 is 50%
        
        $textResult = collect($questionsSummary)->firstWhere('question_id', $this->questionText->id);
        $this->assertEquals(1, $textResult['non_empty_count']); // only 1 non-empty
    }

    public function test_404_if_no_submissions_for_summary()
    {
        $response = $this->getJson("/api/patients/{$this->patient->id}/summary?instrument_id={$this->instrument->id}");

        $response->assertStatus(404);
    }
}
