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
            'patient' => [
                'id' => $this->patient->id,
                'name' => $this->patient->name,
                'mrn' => $this->patient->mrn,
            ],
            'instrument' => [
                'id' => $this->instrument->id,
                'title' => $this->instrument->title,
            ],
            'submitted_at' => $this->submitted_at->toISOString(),
            'answers' => $this->answers
                ->sortBy('question.question_order')
                ->values()
                ->map(function ($answer) {
                    return [
                        'instrument_question_id' => $answer->instrument_question_id,
                        'prompt' => $answer->question->prompt,
                        'question_order' => $answer->question->question_order,
                        'response_type' => $answer->question->response_type,
                        'value' => $this->formatAnswerValue($answer),
                    ];
                }),
            'created_at' => $this->created_at->toISOString(),
            'updated_at' => $this->updated_at->toISOString(),
        ];
    }

    private function formatAnswerValue($answer): mixed
    {
        return match ($answer->question->response_type) {
            'scale_1_5' => $answer->answer_integer,
            'yes_no' => $answer->answer_boolean,
            'free_text' => $answer->answer_text,
        };
    }
}