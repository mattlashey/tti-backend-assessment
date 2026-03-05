<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreSubmissionRequest;
use App\Http\Resources\SubmissionResource;
use App\Models\Patient;
use App\Models\Submission;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\DB;

class SubmissionController extends Controller
{
    /**
     * POST /api/patients/{patient}/submissions
     */
    public function store(StoreSubmissionRequest $request, Patient $patient): JsonResponse
    {
        $data = $request->validated();

        $submission = DB::transaction(function () use ($data, $patient) {
            $submission = Submission::create([
                'patient_id'    => $patient->id,
                'instrument_id' => $data['instrument_id'],
                'submitted_at'  => $data['submitted_at'] ?? now(),
            ]);

            foreach ($data['answers'] as $answerData) {
                $submission->answers()->create([
                    'question_id' => $answerData['question_id'],
                    'value'       => $this->normalizeValue($answerData['value']),
                ]);
            }

            return $submission;
        });

        $submission->load(['instrument', 'answers.question']);

        return response()->json([
            'data'    => new SubmissionResource($submission),
            'message' => 'Submission recorded successfully.',
        ], 201);
    }

    /**
     * GET /api/patients/{patient}/submissions
     */
    public function index(Patient $patient): JsonResponse
    {
        $submissions = $patient
            ->submissions()
            ->with('instrument')
            ->orderByDesc('submitted_at')
            ->paginate(15);

        return response()->json([
            'data'  => SubmissionResource::collection($submissions),
            'meta'  => [
                'current_page' => $submissions->currentPage(),
                'last_page'    => $submissions->lastPage(),
                'per_page'     => $submissions->perPage(),
                'total'        => $submissions->total(),
            ],
        ]);
    }

    /**
     * GET /api/patients/{patient}/submissions/{submission}
     */
    public function show(Patient $patient, Submission $submission): JsonResponse
    {
        // Make sure the submission belongs to the patient in the route
        if ($submission->patient_id !== $patient->id) {
            return response()->json(['message' => 'Submission not found.'], 404);
        }

        $submission->load(['instrument.questions', 'answers.question']);

        return response()->json([
            'data' => new SubmissionResource($submission),
        ]);
    }

    /**
     * Serialize booleans to a stable string so MySQL stores them consistently.
     */
    private function normalizeValue(mixed $value): string
    {
        if (is_bool($value)) {
            return $value ? 'true' : 'false';
        }

        if (in_array($value, [1, '1', 'true'], strict: true)) {
            return 'true';
        }

        if (in_array($value, [0, '0', 'false'], strict: true)) {
            return 'false';
        }

        return (string) $value;
    }
}
