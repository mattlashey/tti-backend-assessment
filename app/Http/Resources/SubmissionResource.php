<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class SubmissionResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'instrument_id' => $this->instrument_id,
            'submitted_at' => $this->submitted_at?->toISOString(),

            'instrument' => $this->whenLoaded('instrument', fn () => [
                'id' => $this->instrument->id,
                'title' => $this->instrument->title,
            ]),

            'answers' => $this->whenLoaded('answers', fn () =>
                $this->answers->map(fn ($answer) => [
                    'question_id' => $answer->question_id,
                    'value' => $answer->displayValue(),
                    'question' => $answer->relationLoaded('question') ? [
                        'position' => $answer->question->position,
                        'prompt' => $answer->question->prompt,
                        'response_type' => $answer->question->response_type,
                    ] : null,
                ])->values()
            ),
        ];
    }
}
