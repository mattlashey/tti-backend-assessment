<?php

declare(strict_types=1);

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class SubmissionDetailResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id'           => $this->id,
            'patient_id'   => $this->patient_id,
            'instrument'   => $this->whenLoaded('instrument', fn() => new InstrumentResource($this->instrument)),
            'submitted_at' => $this->submitted_at,
            'answers'      => AnswerResource::collection($this->whenLoaded('answers')),
        ];
    }
}
