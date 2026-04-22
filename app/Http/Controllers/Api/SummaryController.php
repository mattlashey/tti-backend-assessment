<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\GetSummaryRequest;
use App\Http\Resources\SummaryResource;
use App\Models\Patient;
use App\Services\SummaryService;

class SummaryController extends Controller
{
    public function __construct(
        private SummaryService $service
    ) {}

    public function __invoke(GetSummaryRequest $request, Patient $patient): SummaryResource
    {
        $validated = $request->validated();

        $summary = $this->service->getSummary(
            $patient,
            (int) $validated['instrument_id']
        );

        return SummaryResource::make($summary);
    }
}
