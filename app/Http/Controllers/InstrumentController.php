<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreInstrumentRequest;
use App\Http\Resources\InstrumentResource;
use App\Models\Instrument;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Symfony\Component\HttpFoundation\JsonResponse;

class InstrumentController extends Controller
{
    use AuthorizesRequests;

    public function store(StoreInstrumentRequest $request): JsonResponse
    {
        $this->authorize('create', Instrument::class);

        $instrument = Instrument::create($request->only('title', 'description'));

        $questions = collect($request->input('questions'))->map(function ($q, $index) {
            return [
                'prompt'        => $q['prompt'],
                'response_type' => $q['response_type'],
                'sort_order'    => $q['sort_order'] ?? $index,
            ];
        });

        $instrument->questions()->createMany($questions);

        $instrument->load('questions');

        return (new InstrumentResource($instrument))->response()->setStatusCode(201);
    }
}
