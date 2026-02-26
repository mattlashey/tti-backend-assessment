<?php

namespace App\Repositories;

use App\Models\Patient;
use App\Models\Submission;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\DB;

class SubmissionRepository
{
    public function listByPatient(Patient $patient, int $perPage = 15): LengthAwarePaginator
    {
        return $patient->submissions()
            ->orderByDesc('submitted_at')
            ->orderByDesc('id')
            ->paginate($perPage);
    }

    public function findForPatientWithAnswers(Patient $patient, Submission $submission): Submission
    {
        return $submission->load([
            'instrument:id,title',
            'answers.question:id,instrument_id,position,prompt,response_type',
        ]);
    }

    public function submissionStats(int $patientId, int $instrumentId): object
    {
        return DB::table('submissions')
            ->where('patient_id', $patientId)
            ->where('instrument_id', $instrumentId)
            ->selectRaw('COUNT(*) as total_submissions')
            ->selectRaw('MIN(submitted_at) as earliest_submitted_at')
            ->selectRaw('MAX(submitted_at) as latest_submitted_at')
            ->first();
    }

    public function perQuestionSummary(int $patientId, int $instrumentId)
    {
        return DB::table('questions as q')
            ->join('answers as a', 'a.question_id', '=', 'q.id')
            ->join('submissions as s', 's.id', '=', 'a.submission_id')
            ->where('q.instrument_id', $instrumentId)
            ->where('s.patient_id', $patientId)
            ->where('s.instrument_id', $instrumentId)
            ->groupBy('q.id', 'q.position', 'q.prompt', 'q.response_type')
            ->orderBy('q.position')
            ->select([
                'q.id as question_id',
                'q.position',
                'q.prompt',
                'q.response_type',
            ])
            ->selectRaw("
                AVG(
                    CASE
                      WHEN q.response_type = 'scale_1_5'
                      THEN a.value_number
                      ELSE NULL
                    END
                ) as scale_avg
            ")
            ->selectRaw("
                (
                    SUM(
                        CASE
                          WHEN q.response_type = 'yes_no'
                           AND a.value_boolean = 1
                          THEN 1 ELSE 0
                        END
                    )
                    /
                    NULLIF(
                        SUM(CASE WHEN q.response_type = 'yes_no' THEN 1 ELSE 0 END),
                        0
                    )
                ) as yes_ratio
            ")
            ->selectRaw("
                SUM(
                    CASE
                      WHEN q.response_type = 'free_text'
                       AND TRIM(COALESCE(a.value_text, '')) <> ''
                      THEN 1 ELSE 0
                    END
                ) as free_text_non_empty_count
            ")
            ->get();
    }
}
