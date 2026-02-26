<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Carbon;
use App\Models\Patient;
use App\Models\Instrument;
use App\Models\Question;
use App\Models\Submission;
use App\Models\Answer;

class ProSeeder extends Seeder
{
    public function run(): void
    {
        // Patients
        $patient1 = Patient::create([
            'name' => 'Jane Doe',
            'date_of_birth' => '1988-04-12',
            'medical_record_number' => 'MRN-10001',
        ]);

        $patient2 = Patient::create([
            'name' => 'John Smith',
            'date_of_birth' => '1975-11-02',
            'medical_record_number' => 'MRN-10002',
        ]);

        // Instrument
        $instrument = Instrument::create([
            'title' => 'Weekly Symptom Check-in',
            'description' => 'Basic symptom and quality-of-life questionnaire.',
        ]);

        // Questions (ordered)
        $q1 = Question::create([
            'instrument_id' => $instrument->id,
            'position' => 1,
            'prompt' => 'In the past 24 hours, how would you rate your pain?',
            'response_type' => 'scale_1_5',
        ]);

        $q2 = Question::create([
            'instrument_id' => $instrument->id,
            'position' => 2,
            'prompt' => 'Have you experienced nausea today?',
            'response_type' => 'yes_no',
        ]);

        $q3 = Question::create([
            'instrument_id' => $instrument->id,
            'position' => 3,
            'prompt' => 'Any additional notes you want your care team to know?',
            'response_type' => 'free_text',
        ]);

        // One sample submission for patient1
        $submission = Submission::create([
            'patient_id' => $patient1->id,
            'instrument_id' => $instrument->id,
            'submitted_at' => Carbon::now()->subDay(),
        ]);

        Answer::insert([
            [
                'submission_id' => $submission->id,
                'question_id' => $q1->id,
                'value_number' => 4,
                'value_boolean' => null,
                'value_text' => null,
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [
                'submission_id' => $submission->id,
                'question_id' => $q2->id,
                'value_number' => null,
                'value_boolean' => false,
                'value_text' => null,
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [
                'submission_id' => $submission->id,
                'question_id' => $q3->id,
                'value_number' => null,
                'value_boolean' => null,
                'value_text' => 'Mild fatigue but otherwise okay.',
                'created_at' => now(),
                'updated_at' => now(),
            ],
        ]);
    }
}
