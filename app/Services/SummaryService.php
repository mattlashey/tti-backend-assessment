<?php

namespace App\Services;

use App\Enums\QuestionType;
use App\Models\InstrumentQuestion;
use App\Models\Patient;
use App\Repositories\Contracts\InstrumentRepositoryInterface;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class SummaryService
{
    public function __construct(
        private InstrumentRepositoryInterface $instrumentRepository,
    ) {}

    /**
     * Aggregates a patient's submission history for a specific instrument.
     *
     * All aggregation is done at the SQL layer to keep the endpoint fast 
     * even when a patient has many submissions. Each question type
     * has its own aggregation:
     *   - scale_1_5: average of integer answers
     *   - yes_no:    percentage of "true" answers
     *   - free_text: count of non-empty responses
     */
    public function getSummary(Patient $patient, int $instrumentId): array
    {
        $instrument = $this->instrumentRepository->findWithQuestions($instrumentId);

        if (! $instrument) {
            throw ValidationException::withMessages([
                'instrument_id' => 'Instrument not found.',
            ]);
        }

        $submissionBaseQuery = DB::table('submissions')
            ->where('patient_id', $patient->id)
            ->where('instrument_id', $instrumentId);

        $submissionIds = (clone $submissionBaseQuery)->pluck('id');

        if ($submissionIds->isEmpty()) {
            return [
                'patient_id' => $patient->id,
                'instrument_id' => $instrumentId,
                'total_submissions' => 0,
                'date_range' => null,
                'questions' => [],
            ];
        }

        $totalSubmissions = $submissionIds->count();

        $dateRange = (clone $submissionBaseQuery)
            ->selectRaw('MIN(submitted_at) as earliest, MAX(submitted_at) as latest')
            ->first();

        $questions = $instrument->questions
            ->map(function ($question) use ($submissionIds) {
                return [
                    'question_id' => $question->id,
                    'prompt' => $question->prompt,
                    'type' => $question->response_type->value,
                    'summary' => $this->aggregateQuestion($question, $submissionIds),
                ];
            })
            ->values()
            ->all();

        return [
            'patient_id' => $patient->id,
            'instrument_id' => $instrumentId,
            'total_submissions' => $totalSubmissions,
            // Normalize summary dates to ISO 8601 so they match the rest of the API.
            'date_range' => [
                'earliest' => Carbon::parse($dateRange->earliest)->toISOString(),
                'latest' => Carbon::parse($dateRange->latest)->toISOString(),
            ],
            'questions' => $questions,
        ];
    }

    private function aggregateQuestion(InstrumentQuestion $question, Collection $submissionIds): array
    {
        return match ($question->response_type) {

            QuestionType::Scale => [
                'average_score' => round(
                    DB::table('submission_answers')
                        ->whereIn('submission_id', $submissionIds)
                        ->where('instrument_question_id', $question->id)
                        ->avg('value_int') ?? 0,
                    2
                ),
            ],

            // Cast booleans to UNSIGNED so percentage aggregation works on both
            // MySQL (which uses UNSIGNED/SIGNED for CAST) and SQLite (lenient about cast targets).
            QuestionType::YesNo => [
                'yes_percentage' => round(
                    (
                        DB::table('submission_answers')
                            ->whereIn('submission_id', $submissionIds)
                            ->where('instrument_question_id', $question->id)
                            ->avg(DB::raw('CAST(value_bool AS UNSIGNED)')) ?? 0
                    ) * 100,
                    2
                ),
            ],

            QuestionType::Text => [
                'non_empty_count' => DB::table('submission_answers')
                    ->whereIn('submission_id', $submissionIds)
                    ->where('instrument_question_id', $question->id)
                    ->whereNotNull('value_text')
                    ->where('value_text', '!=', '')
                    ->count(),
            ],
        };
    }
}
