<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class InstrumentResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id'          => $this->id,
            'title'       => $this->title,
            'description' => $this->description,
            'questions'   => $this->whenLoaded('questions', fn() =>
                $this->questions->map(fn($q) => [
                    'id'            => $q->id,
                    'prompt'        => $q->prompt,
                    'response_type' => $q->response_type,
                    'order'         => $q->order,
                ])->values()
            ),
            'created_at'  => $this->created_at,
        ];
    }
}
