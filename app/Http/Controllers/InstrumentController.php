<?php

namespace App\Http\Controllers;

use App\Models\Instrument;
use App\Http\Requests\StoreInstrumentRequest;
use App\Http\Resources\InstrumentResource;
use Illuminate\Support\Facades\DB;

class InstrumentController extends Controller
{
    public function store(StoreInstrumentRequest $request)
    {
        $data = $request->validated();

        $instrument = DB::transaction(function () use ($data) {
            $instrument = Instrument::create([
                'title' => $data['title'],
                'description' => $data['description'] ?? null,
            ]);

            foreach ($data['questions'] as $q) {
                $instrument->questions()->create($q);
            }

            return $instrument->load('questions');
        });

        return (new InstrumentResource($instrument))
            ->response()
            ->setStatusCode(201);
    }
}