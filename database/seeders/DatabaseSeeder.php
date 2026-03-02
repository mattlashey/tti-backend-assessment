<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

use App\Models\Patient;
use App\Models\Instrument;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        // User::factory(10)->create();

        // User::factory()->create([
        //     'name' => 'Test User',
        //     'email' => 'test@example.com',
        // ]);

        // 1. Generate 5 fake patients using the Factory we just made
        Patient::factory(5)->create();

        // 2. Building a realistic Instrument
        $instrument = Instrument::create([
            'title' => 'Patient Health Questionnaire (PHQ-9)',
            'description' => 'A brief depression severity measure.',
        ]);

        // 3. Attaching questions to that instrument
        $instrument->questions()->createMany([
            [
                'order' => 1,
                'prompt' => 'Little interest or pleasure in doing things?',
                'response_type' => 'scale_1_5'
            ],
            [
                'order' => 2,
                'prompt' => 'Feeling down, depressed, or hopeless?',
                'response_type' => 'scale_1_5'
            ],
            [
                'order' => 3,
                'prompt' => 'Have you previously been diagnosed with depression?',
                'response_type' => 'yes_no'
            ],
            [
                'order' => 4,
                'prompt' => 'Any additional notes or symptoms you would like to share?',
                'response_type' => 'free_text'
            ]
        ]);
    }
}