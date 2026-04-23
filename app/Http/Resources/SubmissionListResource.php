<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class SubmissionListResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id'               => $this->id,
            'instrument_id'    => $this->instrument_id,
            'instrument_title' => $this->whenLoaded('instrument', fn() => $this->instrument->title),
            'submitted_at'     => $this->submitted_at,
            'answers_count'    => $this->answers_count,
        ];
    }
}
