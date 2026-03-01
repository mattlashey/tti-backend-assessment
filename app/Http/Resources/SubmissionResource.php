<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class SubmissionResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'patient_id' => $this->patient_id,
            'instrument' => [
                'id' => $this->instrument->id,
                'title' => $this->instrument->title,
            ],
            'submitted_at' => optional($this->submitted_at)->toISOString(),
            'answers' => $this->answers->map(function ($a) {
                // Find whichever column is NOT null and use it as the value
                $value = $a->value_int ?? $a->value_bool ?? $a->value_text;
                
                return [
                    'question_id' => $a->question_id,
                    'prompt' => $a->question?->prompt,
                    'response_type' => $a->question?->response_type,
                    'value' => $value,
                ];
            })->values(),
        ];
    }
}