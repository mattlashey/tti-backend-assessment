<?php

namespace App\Services;

use App\Models\Instrument;
use App\Repositories\Contracts\InstrumentRepositoryInterface;
use Illuminate\Support\Facades\DB;

class InstrumentService
{
    public function __construct(
        private InstrumentRepositoryInterface $repository
    ) {}

    public function create(array $data): Instrument
    {
        return DB::transaction(function () use ($data) {
            $instrument = $this->repository->create([
                'title' => $data['title'],
                'description' => $data['description'] ?? null,
            ]);

            foreach ($data['questions'] as $index => $question) {
                $this->repository->createQuestion($instrument->id, [
                    'prompt' => $question['prompt'],
                    'response_type' => $question['response_type'],
                    'sort_order' => $index,
                ]);
            }

            return $instrument->load('questions');
        });
    }

    public function findWithQuestions(int $id): ?Instrument
    {
        return $this->repository->findWithQuestions($id);
    }
}
