<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class SubmissionDetailResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id'         => $this->id,
            'patient_id' => $this->patient_id,
            'instrument' => $this->whenLoaded('instrument', fn() => [
                'id'    => $this->instrument->id,
                'title' => $this->instrument->title,
            ]),
            'submitted_at' => $this->submitted_at,
            'answers'      => $this->whenLoaded('answers', fn() =>
                $this->answers->map(fn($a) => [
                    'question_id'   => $a->question_id,
                    'prompt'        => $a->question?->prompt,
                    'response_type' => $a->question?->response_type,
                    'value'         => $this->castValue($a->value, $a->question?->response_type),
                ])->values()
            ),
            'created_at' => $this->created_at,
        ];
    }

    private function castValue(mixed $value, ?string $type): mixed
    {
        return match ($type) {
            'scale_1_5' => $value !== null ? (int) $value : null,
            'yes_no'    => $value !== null ? $value === '1' : null,
            default     => $value,
        };
    }
}
