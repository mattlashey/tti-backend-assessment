<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreInstrumentRequest;
use App\Models\Instrument;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\DB;

class InstrumentController extends Controller
{
    /**
     * POST /api/instruments
     */
    public function store(StoreInstrumentRequest $request): JsonResponse
    {
        $validated = $request->validated();

        $instrument = DB::transaction(function () use ($validated) {
            $instrument = Instrument::create([
                'title' => $validated['title'],
                'description' => $validated['description'] ?? null,
            ]);

            // Eloquent relationship handles the instrument_id automatically
            $instrument->questions()->createMany($validated['questions']);

            return $instrument->load('questions');
        });

        return response()->json([
            'message' => 'Instrument created successfully.',
            'data' => $instrument,
        ], 201);
    }
}
