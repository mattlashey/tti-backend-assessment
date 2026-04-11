<?php

namespace App\Repositories\Database;

use App\Models\Submission;
use App\Repositories\Contracts\SubmissionRepositoryInterface;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class DatabaseSubmissionRepository implements SubmissionRepositoryInterface
{
    public function createWithAnswers(int $patientId, array $data): Submission
    {
        return DB::transaction(function () use ($patientId, $data) {
            $submission = Submission::create([
                'patient_id' => $patientId,
                'instrument_id' => $data['instrument_id'],
                'submitted_at' => $data['submitted_at'],
            ]);

            $answersData = [];
            foreach ($data['answers'] as $questionId => $value) {
                $answersData[] = [
                    'submission_id' => $submission->id,
                    'question_id' => $questionId,
                    'value' => is_bool($value) ? ($value ? '1' : '0') : (string) $value,
                    'created_at' => now(),
                    'updated_at' => now(),
                ];
            }

            $submission->answers()->insert($answersData);

            return $submission->load('answers');
        });
    }

    public function getSubmissionById(int $patientId, int $submissionId): ?Submission
    {
        // Fetches the single submission, ensuring it belongs to the correct patient,
        // and eagerly loads the associated answers.
        return Submission::with('answers')
            ->where('patient_id', $patientId)
            ->where('id', $submissionId)
            ->first();
    }

    public function getMetrics(int $patientId, int $instrumentId): ?object
    {
        return DB::table('submissions')
            ->where('patient_id', $patientId)
            ->where('instrument_id', $instrumentId)
            ->selectRaw('COUNT(id) as total_submissions, MIN(submitted_at) as earliest_date, MAX(submitted_at) as latest_date')
            ->first();
    }

    public function getAggregatedSummaries(int $patientId, int $instrumentId): Collection
    {
        return DB::table('questions as q')
            ->join('submission_answers as sa', 'q.id', '=', 'sa.question_id')
            ->join('submissions as s', 'sa.submission_id', '=', 's.id')
            ->where('s.patient_id', $patientId)
            ->where('s.instrument_id', $instrumentId)
            ->select(
                'q.id as question_id',
                'q.prompt',
                'q.response_type',
                DB::raw("
                    CASE 
                        WHEN q.response_type = 'scale_1_5' THEN ROUND(AVG(CAST(sa.value AS UNSIGNED)), 2)
                        WHEN q.response_type = 'yes_no' THEN ROUND((SUM(CASE WHEN sa.value = '1' THEN 1 ELSE 0 END) / COUNT(sa.id)) * 100, 2)
                        WHEN q.response_type = 'free_text' THEN SUM(CASE WHEN sa.value IS NOT NULL AND sa.value != '' THEN 1 ELSE 0 END)
                    END as metric_result
                ")
            )
            ->groupBy('q.id', 'q.prompt', 'q.response_type')
            ->get();
    }

    public function getPaginatedSubmissions(int $patientId, int $perPage = 15)
    {
        return Submission::with('instrument') // Eager load to avoid N+1 issues in the list
            ->where('patient_id', $patientId)
            ->orderByDesc('submitted_at')
            ->paginate($perPage);
    }
}
