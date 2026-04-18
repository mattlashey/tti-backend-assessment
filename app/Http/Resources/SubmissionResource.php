<?php

declare(strict_types=1);

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class SubmissionResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id'           => $this->id,
            'patient_id'   => $this->patient_id,
            'instrument'   => $this->whenLoaded('instrument', fn() => [
                'id'    => $this->instrument->id,
                'title' => $this->instrument->title,
            ]),
            'submitted_at' => $this->submitted_at,
            'answer_count' => $this->whenLoaded('answers', fn() => $this->answers->count()),
        ];
    }
}
