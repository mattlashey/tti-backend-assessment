<?php

namespace Database\Seeders;

use App\Models\Answer;
use App\Models\Instrument;
use App\Models\Patient;
use App\Models\Question;
use App\Models\Submission;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $alice = Patient::firstOrCreate(['mrn' => 'MRN-001'], [
            'name'          => 'Alice Johnson',
            'date_of_birth' => '1985-03-14',
        ]);

        $bob = Patient::firstOrCreate(['mrn' => 'MRN-002'], [
            'name'          => 'Bob Smith',
            'date_of_birth' => '1972-07-22',
        ]);

        $instrument = Instrument::firstOrCreate(['title' => 'Weekly Symptom Check'], [
            'description' => 'A brief weekly questionnaire to assess treatment side effects and quality of life.',
        ]);

        if ($instrument->questions()->count() === 0) {
            $q1 = $instrument->questions()->create(['prompt' => 'Rate your overall pain level this week.',  'response_type' => 'scale_1_5', 'order' => 0]);
            $q2 = $instrument->questions()->create(['prompt' => 'Did you experience nausea this week?',    'response_type' => 'yes_no',    'order' => 1]);
            $q3 = $instrument->questions()->create(['prompt' => 'Rate your energy level this week.',       'response_type' => 'scale_1_5', 'order' => 2]);
            $q4 = $instrument->questions()->create(['prompt' => 'Any additional comments about your week?','response_type' => 'free_text', 'order' => 3]);

            $weeks = [
                ['2024-01-07 09:00:00', '3', '0', '4', 'Feeling okay this week.'],
                ['2024-01-14 09:15:00', '2', '1', '3', ''],
                ['2024-01-21 08:45:00', '4', '0', '4', 'Tried a new diet, feeling better.'],
            ];

            foreach ($weeks as [$at, $pain, $nausea, $energy, $comments]) {
                $sub = Submission::create([
                    'patient_id'    => $alice->id,
                    'instrument_id' => $instrument->id,
                    'submitted_at'  => $at,
                ]);
                foreach ([[$q1->id, $pain], [$q2->id, $nausea], [$q3->id, $energy], [$q4->id, $comments]] as [$qid, $val]) {
                    Answer::create(['submission_id' => $sub->id, 'question_id' => $qid, 'value' => $val]);
                }
            }

            $sub = Submission::create([
                'patient_id'    => $bob->id,
                'instrument_id' => $instrument->id,
                'submitted_at'  => '2024-01-10 11:00:00',
            ]);
            foreach ([[$q1->id, '5'], [$q2->id, '1'], [$q3->id, '2'], [$q4->id, 'Very difficult week.']] as [$qid, $val]) {
                Answer::create(['submission_id' => $sub->id, 'question_id' => $qid, 'value' => $val]);
            }
        }
    }
}
