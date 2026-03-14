<?php

namespace App\Services;

use App\Models\Instrument;
use Illuminate\Support\Collection;

class InstrumentService
{
    public function createInstrument(array $data): Instrument
    {
        $instrument = Instrument::create([
            'title' => $data['title'],
            'description' => $data['description'] ?? null,
        ]);

        foreach ($data['questions'] as $index => $q) {
            $instrument->questions()->create([
                'prompt' => $q['prompt'],
                'response_type' => $q['response_type'],
                'order' => $q['order'] ?? $index,
            ]);
        }

        return $instrument->load('questions');
    }

    public function getInstrumentWithQuestions(int $instrumentId): Instrument
    {
        return Instrument::with('questions')
            ->findOrFail($instrumentId);
    }
}
