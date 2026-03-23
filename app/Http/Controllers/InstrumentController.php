<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreInstrumentRequest;
use App\Http\Resources\InstrumentResource;
use App\Models\Instrument;
use App\Models\InstrumentQuestion;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\DB;

class InstrumentController extends Controller
{
    public function store(StoreInstrumentRequest $request): JsonResponse
    {
        return DB::transaction(function () use ($request) {
            // Create the instrument
            $instrument = Instrument::create([
                'title' => $request->title,
                'description' => $request->description,
            ]);

            // Create the questions
            $questions = [];
            foreach ($request->questions as $questionData) {
                $questions[] = new InstrumentQuestion([
                    'prompt' => $questionData['prompt'],
                    'question_order' => $questionData['question_order'],
                    'response_type' => $questionData['response_type'],
                ]);
            }

            $instrument->questions()->saveMany($questions);

            // Load the questions relationship and return
            return (new InstrumentResource($instrument->load('questions')))
                ->response()
                ->setStatusCode(201);
        });
    }
}