<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreInstrumentRequest;
use App\Http\Resources\InstrumentResource;
use App\Models\Instrument;
use App\Models\Question;
use Illuminate\Support\Facades\DB;

class InstrumentController extends Controller
{
    public function store(StoreInstrumentRequest $request)
    {
        $validated = $request->validated();

        $instrument = DB::transaction(function () use ($validated) {
            $instrument = Instrument::create([
                'title' => $validated['title'],
                'description' => $validated['description'] ?? null,
            ]);

            foreach ($validated['questions'] as $questionData) {
                Question::create([
                    'instrument_id' => $instrument->id,
                    'position' => $questionData['position'],
                    'prompt' => $questionData['prompt'],
                    'response_type' => $questionData['response_type'],
                ]);
            }

            return $instrument->load(['questions' => fn ($query) => $query->orderBy('position')]);
        });

        return (new InstrumentResource($instrument))
            ->additional(['message' => 'Instrument created successfully.'])
            ->response()
            ->setStatusCode(201);
    }
}
