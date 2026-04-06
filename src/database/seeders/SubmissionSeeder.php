<?php

namespace Database\Seeders;

use App\Models\Patient;
use App\Models\Instrument;
use App\Models\Submission;
use App\Models\Answer;
use Illuminate\Database\Seeder;
use Carbon\Carbon;

class SubmissionSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $patients = Patient::all();
        $instruments = Instrument::with('questions')->get();

        if ($patients->isEmpty() || $instruments->isEmpty()) {
            $this->command->error('Run PatientSeeder and InstrumentSeeder first!');
            return;
        }

        $totalSubmissions = 0;
        $totalAnswers = 0;

        // Create submissions for each patient
        foreach ($patients as $patient) {
            // Each patient submits each instrument 3-5 times over the past 30 days
            foreach ($instruments as $instrument) {
                $submissionCount = rand(1, 3);

                for ($i = 0; $i < $submissionCount; $i++) {
                    // Create submission with random date in past 30 days
                    $submission = Submission::create([
                        'patient_id' => $patient->id,
                        'instrument_id' => $instrument->id,
                        'submitted_at' => Carbon::now()->subDays(rand(1, 30))->subHours(rand(0, 23)),
                    ]);

                    $totalSubmissions++;

                    // Create answers for all questions in this instrument
                    foreach ($instrument->questions as $question) {
                        $value = $this->generateAnswerValue($question->response_type);

                        Answer::create([
                            'submission_id' => $submission->id,
                            'question_id' => $question->id,
                            'response_value' => $value,
                        ]);

                        $totalAnswers++;
                    }
                }
            }
        }

        $this->command->info("Created {$totalSubmissions} submissions with {$totalAnswers} answers");
    }

    /**
     * Generate realistic answer value based on question type
     */
    private function generateAnswerValue(string $responseType): string|int|bool
    {
        return match($responseType) {
            'scale_1_5' => rand(1, 5),
            'yes_no' => (bool) rand(0, 1),
            'free_text' => $this->generateFreeTextResponse(),
            default => '',
        };
    }

    /**
     * Generate realistic free text responses
     */
    private function generateFreeTextResponse(): string
    {
        $responses = [
            'Feeling much better today, pain is manageable.',
            'Still experiencing some discomfort but improving.',
            'No significant changes from yesterday.',
            'Noticed improvement after taking medication.',
            'Had a rough night but feeling better now.',
            'Pain increased after physical activity.',
            'Very minimal symptoms today.',
            'Experiencing some fatigue but overall good.',
            'Slight improvement in mobility.',
            'No major concerns to report.',
            '',
            'Lower back pain after sitting for long periods.',
            'Headache in the morning, improved by afternoon.',
            'Feeling great today, no issues.',
            'Minor joint stiffness upon waking.',
        ];

        return $responses[array_rand($responses)];
    }
}