<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreInstrumentRequest;
use App\Http\Resources\InstrumentResource;
use App\Models\Instrument;
use Symfony\Component\HttpFoundation\JsonResponse;

class InstrumentController extends Controller
{
    public function store(StoreInstrumentRequest $request): JsonResponse
    {
        //
    }
}
