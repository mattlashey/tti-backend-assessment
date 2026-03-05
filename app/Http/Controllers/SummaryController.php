<?php

namespace App\Http\Controllers;

use App\Models\Instrument;
use App\Models\Patient;
use App\Models\Submission;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class SummaryController extends Controller
{
    /**
     * GET /api/patients/{patient}/summary?instrument_id={id}
     */
    public function show(Request $request, Patient $patient): JsonResponse
    {
        $request->validate([
            'instrument_id' => ['required', 'integer', 'exists:instruments,id'],
        ]);

        $instrument = Instrument::with('questions')->findOrFail($request->integer('instrument_id'));

        // Grab all submission IDs for this patient + instrument in one query
        $submissionIds = Submission::where('patient_id', $patient->id)
            ->where('instrument_id', $instrument->id)
            ->orderBy('submitted_at')
            ->pluck('submitted_at', 'id');

        if ($submissionIds->isEmpty()) {
            return response()->json([
                'data' => [
                    'patient_id'       => $patient->id,
                    'instrument_id'    => $instrument->id,
                    'total_submissions' => 0,
                    'date_range'       => null,
                    'questions'        => [],
                ],
            ]);
        }

        $totalSubmissions = $submissionIds->count();
        $dateRange = [
            'earliest' => $submissionIds->first()->toIso8601String(),
            'latest'   => $submissionIds->last()->toIso8601String(),
        ];

        // Load all answers for those submissions, keyed by question_id
        $allAnswers = \App\Models\Answer::whereIn('submission_id', $submissionIds->keys())
            ->with('question')
            ->get()
            ->groupBy('question_id');

        $questionSummaries = $instrument->questions->map(function ($question) use ($allAnswers, $totalSubmissions) {
            $answers = $allAnswers->get($question->id, collect());

            return match ($question->response_type) {
                'scale_1_5' => $this->summarizeScale($question, $answers),
                'yes_no'    => $this->summarizeYesNo($question, $answers, $totalSubmissions),
                'free_text' => $this->summarizeFreeText($question, $answers),
            };
        });

        return response()->json([
            'data' => [
                'patient_id'        => $patient->id,
                'instrument_id'     => $instrument->id,
                'total_submissions' => $totalSubmissions,
                'date_range'        => $dateRange,
                'questions'         => $questionSummaries,
            ],
        ]);
    }

    private function summarizeScale(\App\Models\Question $question, \Illuminate\Support\Collection $answers): array
    {
        $avg = $answers->isEmpty()
            ? null
            : round($answers->avg(fn ($a) => (int) $a->value), 2);

        return [
            'question_id'   => $question->id,
            'prompt'        => $question->prompt,
            'response_type' => $question->response_type,
            'average_score' => $avg,
        ];
    }

    private function summarizeYesNo(\App\Models\Question $question, \Illuminate\Support\Collection $answers, int $totalSubmissions): array
    {
        $yesCount = $answers->filter(fn ($a) => filter_var($a->value, FILTER_VALIDATE_BOOLEAN))->count();
        $total    = $answers->count();

        $percentage = $total > 0
            ? round(($yesCount / $total) * 100, 2)
            : 0.0;

        return [
            'question_id'    => $question->id,
            'prompt'         => $question->prompt,
            'response_type'  => $question->response_type,
            'yes_percentage' => $percentage,
        ];
    }

    private function summarizeFreeText(\App\Models\Question $question, \Illuminate\Support\Collection $answers): array
    {
        $nonEmptyCount = $answers->filter(fn ($a) => trim((string) $a->value) !== '')->count();

        return [
            'question_id'    => $question->id,
            'prompt'         => $question->prompt,
            'response_type'  => $question->response_type,
            'non_empty_count' => $nonEmptyCount,
        ];
    }
}
