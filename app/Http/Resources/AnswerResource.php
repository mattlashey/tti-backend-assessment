<?php

declare(strict_types=1);

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class AnswerResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'question_id'   => $this->question_id,
            'prompt'        => $this->whenLoaded('question', fn() => $this->question->prompt),
            'response_type' => $this->whenLoaded('question', fn() => $this->question->response_type),
            'sort_order'    => $this->whenLoaded('question', fn() => $this->question->sort_order),
            'value'         => $this->value,
        ];
    }
}
