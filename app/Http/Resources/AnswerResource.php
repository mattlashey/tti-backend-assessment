<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class AnswerResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'question_id'   => $this->question_id,
            'prompt'        => $this->whenLoaded('question', fn () => $this->question->prompt),
            'response_type' => $this->whenLoaded('question', fn () => $this->question->response_type),
            'value'         => $this->cast_value,
        ];
    }
}
