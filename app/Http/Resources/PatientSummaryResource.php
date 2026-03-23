<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class PatientSummaryResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'patient' => [
                'id' => $this['patient']->id,
                'name' => $this['patient']->name,
                'mrn' => $this['patient']->mrn,
                'date_of_birth' => $this['patient']->date_of_birth->format('Y-m-d'),
            ],
            'instrument' => [
                'id' => $this['instrument']->id,
                'title' => $this['instrument']->title,
                'description' => $this['instrument']->description,
            ],
            'total_submissions' => $this['total_submissions'],
            'date_range' => [
                'earliest_submission_date' => $this['earliest_submission_date']?->toISOString(),
                'latest_submission_date' => $this['latest_submission_date']?->toISOString(),
            ],
            'questions' => $this['questions'],
        ];
    }
}