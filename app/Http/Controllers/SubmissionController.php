<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreSubmissionRequest;
use App\Http\Resources\SubmissionDetailResource;
use App\Http\Resources\SubmissionListResource;
use App\Models\Patient;
use App\Models\Submission;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Support\Facades\DB;

class SubmissionController extends Controller
{
    public function store(StoreSubmissionRequest $request, Patient $patient): JsonResponse
    {
        $submission = DB::transaction(function () use ($request, $patient) {
            $validated = $request->validated();

            $submission = $patient->submissions()->create([
                'instrument_id' => $validated['instrument_id'],
                'submitted_at'  => $validated['submitted_at'] ?? now(),
            ]);

            $rows = array_map(function ($a) use ($submission) {
                $value = $a['value'];

                // yes_no booleans → '1'/'0'; everything else cast to string.
                // free_text null is rejected by validation, so (string) null → '' is a safe fallback.
                $stored = is_bool($value) ? ($value ? '1' : '0') : (string) $value;

                return [
                    'submission_id' => $submission->id,
                    'question_id'   => $a['question_id'],
                    'value'         => $stored,
                    'created_at'    => now(),
                    'updated_at'    => now(),
                ];
            }, $validated['answers']);

            $submission->answers()->insert($rows);

            return $submission->load(['instrument.questions', 'answers.question']);
        });

        return (new SubmissionDetailResource($submission))
            ->response()
            ->setStatusCode(201);
    }

    public function index(Patient $patient): AnonymousResourceCollection
    {
        $submissions = $patient->submissions()
            ->with('instrument')
            ->withCount('answers')
            ->orderByDesc('submitted_at')
            ->paginate(15);

        return SubmissionListResource::collection($submissions);
    }

    public function show(Patient $patient, Submission $submission): SubmissionDetailResource
    {
        abort_unless($submission->patient_id === $patient->id, 404);

        $submission->load(['instrument.questions', 'answers.question']);

        return new SubmissionDetailResource($submission);
    }

    public function summary(Request $request, Patient $patient): JsonResponse
    {
        $request->validate([
            'instrument_id' => ['required', 'integer', 'exists:instruments,id'],
        ]);

        $instrumentId = $request->integer('instrument_id');

        // Both queries share a REPEATABLE READ snapshot so the count and
        // aggregates are guaranteed to reflect the same set of submissions.
        [$stats, $rows] = DB::transaction(function () use ($patient, $instrumentId) {
            $stats = DB::table('submissions')
                ->where('patient_id', $patient->id)
                ->where('instrument_id', $instrumentId)
                ->selectRaw('COUNT(*) as total, MIN(submitted_at) as earliest, MAX(submitted_at) as latest')
                ->first();

            if (! $stats || $stats->total === 0) {
                return [$stats, collect()];
            }

            $rows = DB::table('questions as q')
                ->join('answers as a', 'a.question_id', '=', 'q.id')
                ->join('submissions as s', 's.id', '=', 'a.submission_id')
                ->where('s.patient_id', $patient->id)
                ->where('s.instrument_id', $instrumentId)
                ->groupBy('q.id', 'q.prompt', 'q.response_type', 'q.order')
                ->orderBy('q.order')
                ->selectRaw('q.id, q.prompt, q.response_type')
                ->selectRaw('AVG(CASE WHEN q.response_type = ? THEN CAST(a.value AS DECIMAL(10,2)) END) as average', ['scale_1_5'])
                ->selectRaw('SUM(CASE WHEN q.response_type = ? AND a.value = ? THEN 1 ELSE 0 END) as yes_count', ['yes_no', '1'])
                ->selectRaw('SUM(CASE WHEN q.response_type = ? THEN 1 ELSE 0 END) as yes_no_total', ['yes_no'])
                ->selectRaw('SUM(CASE WHEN q.response_type = ? AND a.value != ? THEN 1 ELSE 0 END) as non_empty_count', ['free_text', ''])
                ->get();

            return [$stats, $rows];
        });

        if (! $stats || $stats->total === 0) {
            return response()->json([
                'patient_id'        => $patient->id,
                'instrument_id'     => $instrumentId,
                'total_submissions' => 0,
                'date_range'        => null,
                'questions'         => [],
            ]);
        }

        $questions = $rows->map(function ($row) {
            $summary = [
                'question_id'   => $row->id,
                'prompt'        => $row->prompt,
                'response_type' => $row->response_type,
            ];

            if ($row->response_type === 'scale_1_5') {
                $summary['average'] = $row->average !== null ? round((float) $row->average, 2) : null;
            } elseif ($row->response_type === 'yes_no') {
                $total = (int) $row->yes_no_total;
                $summary['yes_percentage'] = $total > 0
                    ? round((int) $row->yes_count / $total * 100, 1)
                    : 0.0;
            } elseif ($row->response_type === 'free_text') {
                $summary['non_empty_count'] = (int) $row->non_empty_count;
            }

            return $summary;
        });

        return response()->json([
            'patient_id'        => $patient->id,
            'instrument_id'     => $instrumentId,
            'total_submissions' => $stats->total,
            'date_range'        => [
                'earliest' => $stats->earliest,
                'latest'   => $stats->latest,
            ],
            'questions' => $questions,
        ]);
    }
}
