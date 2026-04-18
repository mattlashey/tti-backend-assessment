<?php

namespace Database\Seeders;

use App\Models\Answer;
use App\Models\Instrument;
use App\Models\Patient;
use App\Models\Question;
use App\Models\Submission;
use App\Models\User;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        // Clinician
        User::factory()->clinician()->create([
            'name'     => 'Dr. Jane Smith',
            'email'    => 'clinician@example.com',
            'password' => 'Password123!',
        ]);

        // Patient user + patient record
        $patientUser = User::factory()->patient()->create([
            'name'     => 'John Doe',
            'email'    => 'patient@example.com',
            'password' => 'Password123!',
        ]);

        $patient = Patient::factory()->create([
            'user_id'       => $patientUser->id,
            'name'          => 'John Doe',
            'date_of_birth' => '1990-05-15',
            'mrn'           => 'MRN-000001',
        ]);

        // Instrument with one question of each type
        $instrument = Instrument::factory()->create([
            'title'       => 'General Health Assessment',
            'description' => 'A standard assessment covering pain, wellbeing, and patient notes.',
        ]);

        $q1 = Question::factory()->scale()->create([
            'instrument_id' => $instrument->id,
            'prompt'        => 'On a scale of 1 to 5, how would you rate your pain today?',
            'sort_order'    => 1,
        ]);

        $q2 = Question::factory()->yesNo()->create([
            'instrument_id' => $instrument->id,
            'prompt'        => 'Have you experienced any dizziness in the past week?',
            'sort_order'    => 2,
        ]);

        $q3 = Question::factory()->freeText()->create([
            'instrument_id' => $instrument->id,
            'prompt'        => 'Please describe any additional symptoms or concerns.',
            'sort_order'    => 3,
        ]);

        // Submission for the patient
        $submission = Submission::factory()->create([
            'patient_id'    => $patient->id,
            'instrument_id' => $instrument->id,
            'submitted_at'  => now(),
        ]);

        Answer::factory()->forQuestion($q1)->create(['submission_id' => $submission->id]);
        Answer::factory()->forQuestion($q2)->create(['submission_id' => $submission->id]);
        Answer::factory()->forQuestion($q3)->create(['submission_id' => $submission->id]);
    }
}
