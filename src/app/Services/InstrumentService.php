<?php

namespace App\Services;

use App\Models\Instrument;
use App\Repositories\InstrumentRepository;

class InstrumentService
{
    protected $instrumentRepository;

    public function __construct(InstrumentRepository $instrumentRepository)
    {
        $this->instrumentRepository = $instrumentRepository;
    }

    /**
     * Create a new instrument with its questions.
     */
    public function createInstrument(array $data): Instrument
    {
        try {
            $instrumentData = [
                'title' => $data['title'],
                'description' => $data['description'] ?? null,
            ];

            return $this->instrumentRepository->createWithQuestions($instrumentData, $data['questions']);
        } catch (\Exception $e) {
            \Log::error('Instrument creation failed: ' . $e->getMessage());
            throw $e;
        }
    }
}
