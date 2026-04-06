<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class PatientSummaryResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'patient' => [
                'id' => $this['patient']->id,
                'name' => $this['patient']->name,
                'mrn' => $this['patient']->mrn,
            ],
            'instrument' => [
                'id' => $this['instrument']['id'],
                'title' => $this['instrument']['title'],
            ],
            'summary_metrics' => [
                'total_submissions' => $this['total_submissions'],
                'date_range' => [
                    'earliest' => $this['date_range']['start'],
                    'latest' => $this['date_range']['end'],
                ],
            ],
            'questions_summary' => $this['questions_summary'],
        ];
    }
}
