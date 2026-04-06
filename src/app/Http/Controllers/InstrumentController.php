<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreInstrumentRequest;
use App\Http\Resources\InstrumentResource;
use App\Services\InstrumentService;

class InstrumentController extends Controller
{
    protected $instrumentService;

    public function __construct(InstrumentService $instrumentService)
    {
        $this->instrumentService = $instrumentService;
    }

    /**
     * Store a new instrument and its questions.
     */
    public function store(StoreInstrumentRequest $request)
    {
        $instrument = $this->instrumentService->createInstrument($request->validated());

        return (new InstrumentResource($instrument))
            ->response()
            ->setStatusCode(201);
    }
}
