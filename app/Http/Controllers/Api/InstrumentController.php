<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Instrument;
use App\Http\Requests\StoreInstrumentRequest;
use App\Http\Resources\InstrumentResource;
use App\Services\InstrumentService;

class InstrumentController extends Controller
{
    public function __construct(private InstrumentService $instrumentService) {}

    /**
     * @OA\Post(
     *     path="/instruments",
     *     summary="Create a new instrument with questions",
     *     tags={"Instruments"},
     *     @OA\RequestBody(required=true, @OA\JsonContent(
     *         required={"title","questions"},
     *         @OA\Property(property="title", type="string", example="Quality of Life Survey"),
     *         @OA\Property(property="description", type="string"),
     *         @OA\Property(property="questions", type="array", @OA\Items(
     *             @OA\Property(property="prompt", type="string"),
     *             @OA\Property(property="response_type", type="string", enum={"scale_1_5","yes_no","free_text"}),
     *             @OA\Property(property="order", type="integer")
     *         ))
     *     )),
     *     @OA\Response(response=201, description="Instrument created"),
     *     @OA\Response(response=422, description="Validation error")
     * )
     */
    public function createInstrument(StoreInstrumentRequest $request)
    {
        $this->authorize('create', Instrument::class);

        $instrument = $this->instrumentService->createInstrument($request->validated());
        return response()->json(new InstrumentResource($instrument), 201);
    }
}
