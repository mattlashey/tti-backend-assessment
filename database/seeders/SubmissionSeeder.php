<?php

namespace Database\Seeders;

use App\Models\Instrument;
use App\Models\Patient;
use App\Models\Submission;
use Illuminate\Database\Seeder;

class SubmissionSeeder extends Seeder
{
    public function run(): void
    {
        $patient    = Patient::where('mrn', 'MRN-10001')->first();
        $instrument = Instrument::where('title', 'Weekly Symptom Check')->first();

        if (! $patient || ! $instrument) {
            return;
        }

        $questions = $instrument->questions()->orderBy('order')->get();

        // Create 4 sample submissions spread over recent weeks
        $weeks = ['-4 weeks', '-3 weeks', '-2 weeks', '-1 week'];

        foreach ($weeks as $offset) {
            if (Submission::where('patient_id', $patient->id)
                ->where('instrument_id', $instrument->id)
                ->whereDate('submitted_at', now()->modify($offset)->toDateString())
                ->exists()) {
                continue;
            }

            $submission = Submission::create([
                'patient_id'    => $patient->id,
                'instrument_id' => $instrument->id,
                'submitted_at'  => now()->modify($offset),
            ]);

            foreach ($questions as $question) {
                $value = match ($question->response_type) {
                    'scale_1_5' => (string) rand(2, 5),
                    'yes_no'    => (rand(0, 1) ? 'true' : 'false'),
                    'free_text' => $this->randomFreeText(),
                };

                $submission->answers()->create([
                    'question_id' => $question->id,
                    'value'       => $value,
                ]);
            }
        }
    }

    private function randomFreeText(): string
    {
        $samples = [
            'Mild fatigue in the afternoons.',
            'Feeling better compared to last week.',
            '',
            'Some headaches on days 3 and 5.',
            'No notable issues this week.',
        ];

        return $samples[array_rand($samples)];
    }
}
