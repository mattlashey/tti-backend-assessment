<?php

namespace Database\Seeders;

use App\Models\Instrument;
use App\Models\Patient;
use App\Models\Submission;
use Illuminate\Database\Seeder;

class TtiDemoSeeder extends Seeder
{
    public function run(): void
    {
        $patients = [
            Patient::query()->updateOrCreate(
                ['mrn' => 'MRN-1001'],
                ['name' => 'Jane Doe', 'date_of_birth' => '1990-05-12']
            ),
            Patient::query()->updateOrCreate(
                ['mrn' => 'MRN-1002'],
                ['name' => 'Marcus Hill', 'date_of_birth' => '1984-11-03']
            ),
            Patient::query()->updateOrCreate(
                ['mrn' => 'MRN-1003'],
                ['name' => 'Elena Park', 'date_of_birth' => '1978-02-19']
            ),
        ];

        $instrument = Instrument::query()->updateOrCreate(
            ['title' => 'Pain Intake'],
            ['description' => 'Baseline pain and recovery questionnaire']
        );

        $questions = collect([
            [
                'prompt' => 'Rate your pain today',
                'question_order' => 1,
                'response_type' => 'scale_1_5',
            ],
            [
                'prompt' => 'Did you sleep well last night?',
                'question_order' => 2,
                'response_type' => 'yes_no',
            ],
            [
                'prompt' => 'Any additional comments?',
                'question_order' => 3,
                'response_type' => 'free_text',
            ],
        ])->map(function (array $questionData) use ($instrument) {
            return $instrument->questions()->updateOrCreate(
                ['instrument_id' => $instrument->id, 'question_order' => $questionData['question_order']],
                $questionData
            );
        })->keyBy('question_order');

        foreach ($patients as $patient) {
            Submission::query()
                ->where('patient_id', $patient->id)
                ->where('instrument_id', $instrument->id)
                ->delete();
        }

        $this->seedPatientSubmissions($patients[0], $instrument->id, $questions, [
            ['submitted_at' => '2026-03-01 09:00:00', 'scale' => 4, 'yes' => false, 'text' => 'Sharp pain in the morning, improving by midday.'],
            ['submitted_at' => '2026-03-08 09:00:00', 'scale' => 3, 'yes' => true, 'text' => 'Less stiffness after stretching.'],
            ['submitted_at' => '2026-03-15 09:00:00', 'scale' => 2, 'yes' => true, 'text' => ''],
        ]);

        $this->seedPatientSubmissions($patients[1], $instrument->id, $questions, [
            ['submitted_at' => '2026-03-02 14:30:00', 'scale' => 5, 'yes' => false, 'text' => 'Pain remains severe after long shifts.'],
            ['submitted_at' => '2026-03-09 14:30:00', 'scale' => 4, 'yes' => false, 'text' => 'Still waking up at night from discomfort.'],
            ['submitted_at' => '2026-03-16 14:30:00', 'scale' => 4, 'yes' => true, 'text' => 'Able to manage better with medication.'],
        ]);

        $this->seedPatientSubmissions($patients[2], $instrument->id, $questions, [
            ['submitted_at' => '2026-03-05 11:15:00', 'scale' => 2, 'yes' => true, 'text' => 'Mild soreness only after exercise.'],
            ['submitted_at' => '2026-03-12 11:15:00', 'scale' => 1, 'yes' => true, 'text' => 'Feeling close to normal this week.'],
        ]);
    }

    private function seedPatientSubmissions(Patient $patient, int $instrumentId, $questions, array $entries): void
    {
        foreach ($entries as $entry) {
            $submission = Submission::factory()->create([
                'patient_id' => $patient->id,
                'instrument_id' => $instrumentId,
                'submitted_at' => $entry['submitted_at'],
            ]);

            $submission->answers()->createMany([
                [
                    'instrument_question_id' => $questions[1]->id,
                    'answer_integer' => $entry['scale'],
                    'answer_boolean' => null,
                    'answer_text' => null,
                ],
                [
                    'instrument_question_id' => $questions[2]->id,
                    'answer_integer' => null,
                    'answer_boolean' => $entry['yes'],
                    'answer_text' => null,
                ],
                [
                    'instrument_question_id' => $questions[3]->id,
                    'answer_integer' => null,
                    'answer_boolean' => null,
                    'answer_text' => $entry['text'],
                ],
            ]);
        }
    }
}