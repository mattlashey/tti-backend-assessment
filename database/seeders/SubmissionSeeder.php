<?php

namespace Database\Seeders;

use App\Models\Instrument;
use App\Models\Patient;
use App\Models\Submission;
use App\Models\SubmissionAnswer;
use Illuminate\Database\Seeder;

class SubmissionSeeder extends Seeder
{
    public function run(): void
    {
        $instrument = Instrument::with('questions')->firstOrFail();
        $patients = Patient::all();

        foreach ($patients as $patient) {
            // Each patient gets 3 submissions
            for ($i = 0; $i < 3; $i++) {
                $submission = Submission::create([
                    'patient_id' => $patient->id,
                    'instrument_id' => $instrument->id,
                    'submitted_at' => now()->subDays(rand(1, 60)),
                ]);

                foreach ($instrument->questions as $question) {
                    SubmissionAnswer::factory()
                        ->forQuestion($question)
                        ->create(['submission_id' => $submission->id]);
                }
            }
        }
    }
}
