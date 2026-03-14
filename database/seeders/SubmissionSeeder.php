<?php

namespace Database\Seeders;

use App\Models\Patient;
use App\Models\Instrument;
use App\Models\Question;
use App\Models\Submission;
use App\Models\SubmissionAnswer;
use Carbon\Carbon;
use Illuminate\Database\Seeder;

class SubmissionSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $patient = Patient::first();
        $instrument = Instrument::first();
        $questions = $instrument->questions()->orderBy('order')->get();

        // First submission
        $submission1 = Submission::create([
            'patient_id' => $patient->id,
            'instrument_id' => $instrument->id,
            'submitted_at' => Carbon::now()->subDays(7),
        ]);

        SubmissionAnswer::create(['submission_id' => $submission1->id, 'question_id' => $questions[0]->id, 'value' => '4']);
        SubmissionAnswer::create(['submission_id' => $submission1->id, 'question_id' => $questions[1]->id, 'value' => 'true']);
        SubmissionAnswer::create(['submission_id' => $submission1->id, 'question_id' => $questions[2]->id, 'value' => 'Some mild fatigue.']);

        // Second submission
        $submission2 = Submission::create([
            'patient_id' => $patient->id,
            'instrument_id' => $instrument->id,
            'submitted_at' => Carbon::now()->subDays(3),
        ]);

        SubmissionAnswer::create(['submission_id' => $submission2->id, 'question_id' => $questions[0]->id, 'value' => '3']);
        SubmissionAnswer::create(['submission_id' => $submission2->id, 'question_id' => $questions[1]->id, 'value' => 'false']);
        SubmissionAnswer::create(['submission_id' => $submission2->id, 'question_id' => $questions[2]->id, 'value' => '']);

        // Third submission
        $submission3 = Submission::create([
            'patient_id' => $patient->id,
            'instrument_id' => $instrument->id,
            'submitted_at' => Carbon::now()->subDay(),
        ]);

        SubmissionAnswer::create(['submission_id' => $submission3->id, 'question_id' => $questions[0]->id, 'value' => '5']);
        SubmissionAnswer::create(['submission_id' => $submission3->id, 'question_id' => $questions[1]->id, 'value' => 'true']);
        SubmissionAnswer::create(['submission_id' => $submission3->id, 'question_id' => $questions[2]->id, 'value' => 'Feeling better.']);
    }
}
