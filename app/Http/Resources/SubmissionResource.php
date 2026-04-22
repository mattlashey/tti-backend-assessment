<?php

namespace App\Http\Resources;

use App\Enums\QuestionType;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class SubmissionResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'patient_id' => $this->patient_id,
            'instrument_id' => $this->instrument_id,
            'submitted_at' => $this->submitted_at->toISOString(),
            'answers' => $this->whenLoaded('answers', function () {
                return $this->answers->map(function ($answer) {
                    $question = $answer->instrumentQuestion;

                    return [
                        'question_id' => $question->id,
                        'prompt' => $question->prompt,
                        'response_type' => $question->response_type->value,
                        'value' => match ($question->response_type) {
                            QuestionType::Scale => $answer->value_int,
                            QuestionType::YesNo => $answer->value_bool,
                            QuestionType::Text => $answer->value_text,
                        },
                    ];
                })->values()->all();
            }),
        ];
    }
}
