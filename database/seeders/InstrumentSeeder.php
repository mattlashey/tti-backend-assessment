<?php

namespace Database\Seeders;

use App\Models\Instrument;
use App\Models\Question;
use Illuminate\Database\Seeder;

class InstrumentSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $instrument = Instrument::create([
            'title' => 'Quality of Life Survey',
            'description' => 'A questionnaire to assess overall quality of life and symptom burden.',
            'is_active' => true,
        ]);

        $questions = [
            ['prompt' => 'How would you rate your overall health today?', 'response_type' => 'scale_1_5', 'order' => 1],
            ['prompt' => 'Have you experienced fatigue in the past week?', 'response_type' => 'yes_no', 'order' => 2],
            ['prompt' => 'Describe any other symptoms or concerns.', 'response_type' => 'free_text', 'order' => 3],
        ];

        foreach ($questions as $q) {
            Question::create(array_merge($q, ['instrument_id' => $instrument->id]));
        }

        $instrument2 = Instrument::create([
            'title' => 'Symptom Tracker',
            'description' => 'Brief symptom and side effect assessment.',
            'is_active' => true,
        ]);

        $questions2 = [
            ['prompt' => 'Pain level (1=no pain, 5=severe)', 'response_type' => 'scale_1_5', 'order' => 1],
            ['prompt' => 'Are you taking your medication as prescribed?', 'response_type' => 'yes_no', 'order' => 2],
        ];

        foreach ($questions2 as $q) {
            Question::create(array_merge($q, ['instrument_id' => $instrument2->id]));
        }
    }
}
