<?php

namespace Database\Seeders;

use App\Models\User;
use App\Models\Patient;
use App\Models\Instrument;
use App\Models\InstrumentQuestion;
use App\Models\InstrumentSubmission;
use App\Models\InstrumentSubmissionAnswer;

// use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        // User::factory(10)->create();

        User::factory()->createOrFirst([
            'name' => 'Test User',
            'email' => 'test@example.com',
        ]);

        User::factory()->createOrFirst([
            'name' => 'Admin User',
            'email' => 'admin@example.com',
        ]);

        $user = User::factory()->createOrFirst([
            'name' => 'Patient User',
            'email' => 'patient@example.com',
        ]);

        $patient = Patient::createOrFirst([
            'user_id' => $user->id,
            'date_of_birth' => '1990-01-01',
            'medical_record_number' => 'MRN123456',
        ]);

        Instrument::createOrFirst([
            'title' => 'PHQ-4',
            'description' => 'A 4-question instrument used to screen for depression.',
        ]);

        $q1 = InstrumentQuestion::createOrFirst([
            'instrument_id' => 1,
            'prompt' => 'Over the last 2 weeks, how often have you been bothered by feeling down, depressed, or hopeless?',
            'response_type' => 'scale_1_5',
            'order' => 1,
        ]);

        $q2 = InstrumentQuestion::createOrFirst([
            'instrument_id' => 1,
            'prompt' => 'Over the last 2 weeks, how often have you been bothered by little interest or pleasure in doing things?',
            'response_type' => 'scale_1_5',
            'order' => 2,
        ]);

        $q3 = InstrumentQuestion::createOrFirst([
            'instrument_id' => 1,
            'prompt' => 'Over the last 2 weeks, have you been bothered by trouble falling or staying asleep, or sleeping too much?',
            'response_type' => 'yes_no',
            'order' => 3,
        ]);

        $q4 = InstrumentQuestion::createOrFirst([
            'instrument_id' => 1,
            'prompt' => 'Over the last 2 weeks, describe your quality of sleep.',
            'response_type' => 'free_text',
            'order' => 4,
        ]);

        $submission = InstrumentSubmission::createOrFirst([
            'patient_id' => $patient->id,
            'instrument_id' => 1,
            'submitted_at' => now()->subDays(3),
        ]);

        InstrumentSubmissionAnswer::createOrFirst([
            'instrument_submission_id' => $submission->id,
            'instrument_question_id' => $q1->id,
            'response' => '3',
        ]);

        InstrumentSubmissionAnswer::createOrFirst([
            'instrument_submission_id' => $submission->id,
            'instrument_question_id' => $q2->id,
            'response' => '2',
        ]);

        InstrumentSubmissionAnswer::createOrFirst([
            'instrument_submission_id' => $submission->id,
            'instrument_question_id' => $q3->id,
            'response' => 'yes',
        ]);

        InstrumentSubmissionAnswer::createOrFirst([
            'instrument_submission_id' => $submission->id,
            'instrument_question_id' => $q4->id,
            'response' => 'I have trouble falling asleep and often wake up in the middle of the night.',
        ]);

        $submission2 = InstrumentSubmission::createOrFirst([
            'patient_id' => $patient->id,
            'instrument_id' => 1,
            'submitted_at' => now()->subDays(2),
        ]);

        InstrumentSubmissionAnswer::createOrFirst([
            'instrument_submission_id' => $submission2->id,
            'instrument_question_id' => $q1->id,
            'response' => '3',
        ]);

        InstrumentSubmissionAnswer::createOrFirst([
            'instrument_submission_id' => $submission2->id,
            'instrument_question_id' => $q2->id,
            'response' => '2',
        ]);

        InstrumentSubmissionAnswer::createOrFirst([
            'instrument_submission_id' => $submission2->id,
            'instrument_question_id' => $q3->id,
            'response' => 'yes',
        ]);

        InstrumentSubmissionAnswer::createOrFirst([
            'instrument_submission_id' => $submission2->id,
            'instrument_question_id' => $q4->id,
            'response' => 'I have no trouble falling asleep for some reason.',
        ]);

        

        $submission3 = InstrumentSubmission::createOrFirst([
            'patient_id' => $patient->id,
            'instrument_id' => 1,
            'submitted_at' => now()->subDays(1),
        ]);

        InstrumentSubmissionAnswer::createOrFirst([
            'instrument_submission_id' => $submission3->id,
            'instrument_question_id' => $q1->id,
            'response' => '4',
        ]);

        InstrumentSubmissionAnswer::createOrFirst([
            'instrument_submission_id' => $submission3->id,
            'instrument_question_id' => $q2->id,
            'response' => '1',
        ]);

        InstrumentSubmissionAnswer::createOrFirst([
            'instrument_submission_id' => $submission3->id,
            'instrument_question_id' => $q3->id,
            'response' => 'yes',
        ]);

        InstrumentSubmissionAnswer::createOrFirst([
            'instrument_submission_id' => $submission3->id,
            'instrument_question_id' => $q4->id,
            'response' => 'I stayed asleep for exactly 6 hours each night.',
        ]);




    }
}
