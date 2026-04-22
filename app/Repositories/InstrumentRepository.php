<?php

namespace App\Repositories;

use App\Models\Instrument;
use App\Models\InstrumentQuestion;
use App\Repositories\Contracts\InstrumentRepositoryInterface;

class InstrumentRepository implements InstrumentRepositoryInterface
{
    public function create(array $data): Instrument
    {
        return Instrument::create($data);
    }

    public function findWithQuestions(int $id): ?Instrument
    {
        return Instrument::with('questions')->find($id);
    }

    public function createQuestion(int $instrumentId, array $data): InstrumentQuestion
    {
        return InstrumentQuestion::create([
            ...$data,
            'instrument_id' => $instrumentId,
        ]);
    }
}
