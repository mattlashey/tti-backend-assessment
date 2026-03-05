<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreInstrumentRequest;
use App\Http\Resources\InstrumentResource;
use App\Models\Instrument;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\DB;

class InstrumentController extends Controller
{
    public function store(StoreInstrumentRequest $request): JsonResponse
    {
        $data = $request->validated();

        $instrument = DB::transaction(function () use ($data) {
            $instrument = Instrument::create([
                'title'       => $data['title'],
                'description' => $data['description'] ?? null,
            ]);

            foreach ($data['questions'] as $questionData) {
                $instrument->questions()->create([
                    'prompt'        => $questionData['prompt'],
                    'response_type' => $questionData['response_type'],
                    'order'         => $questionData['order'],
                ]);
            }

            return $instrument;
        });

        $instrument->load('questions');

        return response()->json([
            'data'    => new InstrumentResource($instrument),
            'message' => 'Instrument created successfully.',
        ], 201);
    }
}
