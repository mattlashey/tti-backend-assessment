<?php

namespace Database\Seeders;

use App\Enums\QuestionType;
use App\Models\Instrument;
use App\Models\InstrumentQuestion;
use Illuminate\Database\Seeder;

class InstrumentSeeder extends Seeder
{
    public function run(): void
    {
        $instrument = Instrument::firstOrCreate(
            ['title' => 'Cancer Treatment Experience Survey'],
            ['description' => 'A questionnaire to track patient treatment experiences and quality of life.']
        );

        $questions = [
            [
                'prompt' => 'How would you rate your overall pain level today?',
                'response_type' => QuestionType::Scale->value,
                'sort_order' => 0,
            ],
            [
                'prompt' => 'Did you experience any nausea in the last 24 hours?',
                'response_type' => QuestionType::YesNo->value,
                'sort_order' => 1,
            ],
            [
                'prompt' => 'Please describe any other symptoms you are experiencing.',
                'response_type' => QuestionType::Text->value,
                'sort_order' => 2,
            ],
        ];

        foreach ($questions as $question) {
            InstrumentQuestion::firstOrCreate(
                [
                    'instrument_id' => $instrument->id,
                    'prompt' => $question['prompt'],
                ],
                [
                    'response_type' => $question['response_type'],
                    'sort_order' => $question['sort_order'],
                ]
            );
        }
    }
}
