<?php

namespace App\Repositories\Contracts;

use App\Models\Instrument;
use App\Models\InstrumentQuestion;

interface InstrumentRepositoryInterface
{
    public function create(array $data): Instrument;

    public function createQuestion(int $instrumentId, array $data): InstrumentQuestion;

    public function findWithQuestions(int $id): ?Instrument;
}
