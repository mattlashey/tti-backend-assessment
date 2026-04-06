<?php

namespace App\Repositories;

use App\Models\Instrument;
use Illuminate\Support\Facades\DB;

class InstrumentRepository
{
    /**
     * Create an instrument and its associated questions within a transaction.
     */
    public function createWithQuestions(array $instrumentData, array $questionsData): Instrument
    {
        return DB::transaction(function () use ($instrumentData, $questionsData) {
            $instrument = Instrument::create($instrumentData);

            foreach ($questionsData as $questionData) {
                $instrument->questions()->create($questionData);
            }

            return $instrument->load('questions');
        });
    }

    /**
     * Get a single instrument with its questions.
     */
    public function getByIdWithQuestions(int $id): Instrument
    {
        return Instrument::with('questions')->findOrFail($id);
    }
}
