<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreSubmissionRequest;
use App\Repositories\Contracts\SubmissionRepositoryInterface;
use App\Services\SubmissionService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class PatientSubmissionController extends Controller
{
    public function __construct(
        private readonly SubmissionService $submissionService,
        private readonly SubmissionRepositoryInterface $repository
    ) {}

    public function store(StoreSubmissionRequest $request, int $patientId): JsonResponse
    {
        $submission = $this->submissionService->processNewSubmission($patientId, $request->validated());

        return response()->json([
            'message' => 'Submission recorded successfully.',
            'data' => $submission,
        ], 201);
    }

    public function index(int $patientId): JsonResponse
    {
        $submissions = $this->repository->getPaginatedSubmissions($patientId, 15);

        return response()->json([
            'data' => $submissions->items(),
            'meta' => [
                'current_page' => $submissions->currentPage(),
                'last_page' => $submissions->lastPage(),
                'per_page' => $submissions->perPage(),
                'total' => $submissions->total(),
            ],
        ]);
    }

    public function show(int $patientId, int $submissionId): JsonResponse
    {
        $submission = $this->repository->getSubmissionById($patientId, $submissionId);

        if (! $submission) {
            return response()->json(['message' => 'Submission not found.'], 404);
        }

        return response()->json(['data' => $submission]);
    }

    public function summary(Request $request, int $patientId): JsonResponse
    {
        $request->validate(['instrument_id' => 'required|exists:instruments,id']);
        $instrumentId = (int) $request->query('instrument_id');

        $metrics = $this->repository->getMetrics($patientId, $instrumentId);

        if (! $metrics || $metrics->total_submissions === 0) {
            return response()->json(['message' => 'No submissions found.', 'data' => null], 404);
        }

        $aggregations = $this->repository->getAggregatedSummaries($patientId, $instrumentId);

        // Transform the results
        $formattedSummaries = collect($aggregations)->map(function ($item) {
            // Force $item to be an object so we can use -> notation safely
            $row = (object) $item;

            $metricKey = match ($row->response_type) {
                'scale_1_5' => 'average_score',
                'yes_no' => 'percentage_yes',
                'free_text' => 'non_empty_count',
                default => 'metric_result'
            };

            return [
                'question_id' => $row->question_id,
                'prompt' => $row->prompt,
                'response_type' => $row->response_type,
                $metricKey => is_numeric($row->metric_result) ? (float) $row->metric_result : $row->metric_result,
            ];
        });

        return response()->json([
            'data' => [
                'total_submissions' => $metrics->total_submissions,
                'date_range' => [
                    'earliest' => $metrics->earliest_date,
                    'latest' => $metrics->latest_date,
                ],
                'question_summaries' => $formattedSummaries,
            ],
        ]);
    }
}
