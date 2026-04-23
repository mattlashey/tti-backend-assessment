<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreInstrumentRequest;
use App\Http\Resources\InstrumentResource;
use App\Models\Instrument;
use Illuminate\Support\Facades\DB;

class InstrumentController extends Controller
{
    public function store(StoreInstrumentRequest $request): \Illuminate\Http\JsonResponse
    {
        $instrument = DB::transaction(function () use ($request) {
            $validated = $request->validated();

            $instrument = Instrument::create([
                'title'       => $validated['title'],
                'description' => $validated['description'] ?? null,
            ]);

            foreach ($validated['questions'] as $index => $q) {
                $instrument->questions()->create([
                    'prompt'        => $q['prompt'],
                    'response_type' => $q['response_type'],
                    'order'         => $index,
                ]);
            }

            return $instrument->load('questions');
        });

        return (new InstrumentResource($instrument))
            ->response()
            ->setStatusCode(201);
    }
}
