<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class InstrumentResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'title' => $this->title,
            'description' => $this->description,
            'questions' => $this->whenLoaded('questions', function () {
                return $this->questions->map(fn ($question) => [
                    'id' => $question->id,
                    'position' => $question->position,
                    'prompt' => $question->prompt,
                    'response_type' => $question->response_type,
                ])->values();
            }),
        ];
    }
}
