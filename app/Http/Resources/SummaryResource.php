<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class SummaryResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'patient_id' => $this->resource['patient_id'],
            'instrument_id' => $this->resource['instrument_id'],
            'instrument_title' => $this->resource['instrument_title'],
            'total_submissions' => $this->resource['total_submissions'],
            'date_range' => [
                'earliest' => $this->resource['date_range']['earliest'],
                'latest' => $this->resource['date_range']['latest'],
            ],
            'question_summaries' => $this->resource['question_summaries'],
        ];
    }
}
