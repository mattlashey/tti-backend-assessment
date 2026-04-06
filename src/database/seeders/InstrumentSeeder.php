<?php

namespace Database\Seeders;

use App\Models\Instrument;
use App\Models\Question;
use Illuminate\Database\Seeder;

class InstrumentSeeder extends Seeder
{
    public function run(): void
    {
        // Instrument 1: Pain Assessment
        $painAssessment = Instrument::create([
            'title' => 'Pain Assessment Questionnaire',
            'description' => 'Daily pain monitoring and symptom tracking for chronic pain patients',
        ]);

        $painQuestions = [
            [
                'prompt' => 'On a scale of 1-5, how would you rate your overall pain level today?',
                'response_type' => 'scale_1_5',
                'order' => 1,
            ],
            [
                'prompt' => 'Did you experience any sharp or stabbing pain today?',
                'response_type' => 'yes_no',
                'order' => 2,
            ]
        ];

        foreach ($painQuestions as $question) {
            Question::create(array_merge($question, ['instrument_id' => $painAssessment->id]));
        }

        // Instrument 2: Quality of Life Survey
        $qualityOfLife = Instrument::create([
            'title' => 'Quality of Life Assessment',
            'description' => 'Weekly assessment of overall well-being and life satisfaction',
        ]);

        $qolQuestions = [
            [
                'prompt' => 'On a scale of 1-5, how would you rate your overall quality of life this week?',
                'response_type' => 'scale_1_5',
                'order' => 1,
            ],
            [
                'prompt' => 'On a scale of 1-5, how satisfied are you with your physical health?',
                'response_type' => 'scale_1_5',
                'order' => 2,
            ],
            [
                'prompt' => 'Did you engage in social activities this week?',
                'response_type' => 'yes_no',
                'order' => 3,
            ],
            [
                'prompt' => 'On a scale of 1-5, how would you rate your emotional well-being?',
                'response_type' => 'scale_1_5',
                'order' => 4,
            ],
        ];

        foreach ($qolQuestions as $question) {
            Question::create(array_merge($question, ['instrument_id' => $qualityOfLife->id]));
        }

        // Instrument 3: Symptom Tracker
        $symptomTracker = Instrument::create([
            'title' => 'Daily Symptom Tracker',
            'description' => 'Track treatment side effects and symptoms',
        ]);

        $symptomQuestions = [
            [
                'prompt' => 'Did you experience nausea today?',
                'response_type' => 'yes_no',
                'order' => 1,
            ],
            [
                'prompt' => 'On a scale of 1-5, how would you rate your energy level today?',
                'response_type' => 'scale_1_5',
                'order' => 2,
            ],
            [
                'prompt' => 'Did you experience any dizziness or lightheadedness?',
                'response_type' => 'yes_no',
                'order' => 3,
            ],
            [
                'prompt' => 'On a scale of 1-5, how well did you sleep last night?',
                'response_type' => 'scale_1_5',
                'order' => 4,
            ],
            [
                'prompt' => 'Please describe any other symptoms you experienced',
                'response_type' => 'free_text',
                'order' => 5,
            ],
        ];

        foreach ($symptomQuestions as $question) {
            Question::create(array_merge($question, ['instrument_id' => $symptomTracker->id]));
        }

        $this->command->info('Created ' . Instrument::count() . ' instruments with ' . Question::count() . ' questions');
    }
}