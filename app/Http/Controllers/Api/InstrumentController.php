<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreInstrumentRequest;
use App\Http\Resources\InstrumentResource;
use App\Services\InstrumentService;
use Illuminate\Http\JsonResponse;

class InstrumentController extends Controller
{
    public function __construct(
        private InstrumentService $service
    ) {}

    public function store(StoreInstrumentRequest $request): JsonResponse
    {
        $instrument = $this->service->create($request->validated());

        return InstrumentResource::make($instrument)
            ->response()
            ->setStatusCode(201);
    }
}
