<?php

namespace Database\Seeders;

use App\Models\Instrument;
use Illuminate\Database\Seeder;

class InstrumentSeeder extends Seeder
{
    public function run(): void
    {
        // Instrument 1 — Weekly Symptom Check
        $weekly = Instrument::firstOrCreate(
            ['title' => 'Weekly Symptom Check'],
            ['description' => 'A short weekly check-in on treatment side effects.']
        );

        if ($weekly->questions()->count() === 0) {
            $weekly->questions()->createMany([
                [
                    'prompt'        => 'How would you rate your overall energy level this week?',
                    'response_type' => 'scale_1_5',
                    'order'         => 1,
                ],
                [
                    'prompt'        => 'Did you experience nausea in the past seven days?',
                    'response_type' => 'yes_no',
                    'order'         => 2,
                ],
                [
                    'prompt'        => 'Did you have any pain or discomfort?',
                    'response_type' => 'yes_no',
                    'order'         => 3,
                ],
                [
                    'prompt'        => 'Please describe any other symptoms you noticed.',
                    'response_type' => 'free_text',
                    'order'         => 4,
                ],
            ]);
        }

        // Instrument 2 — Quality of Life Assessment
        $qol = Instrument::firstOrCreate(
            ['title' => 'Quality of Life Assessment'],
            ['description' => 'Monthly assessment of overall quality of life during treatment.']
        );

        if ($qol->questions()->count() === 0) {
            $qol->questions()->createMany([
                [
                    'prompt'        => 'How would you rate your quality of life overall?',
                    'response_type' => 'scale_1_5',
                    'order'         => 1,
                ],
                [
                    'prompt'        => 'Were you able to perform your normal daily activities?',
                    'response_type' => 'yes_no',
                    'order'         => 2,
                ],
                [
                    'prompt'        => 'Rate your sleep quality this month.',
                    'response_type' => 'scale_1_5',
                    'order'         => 3,
                ],
                [
                    'prompt'        => 'Is there anything else you would like your care team to know?',
                    'response_type' => 'free_text',
                    'order'         => 4,
                ],
            ]);
        }
    }
}
