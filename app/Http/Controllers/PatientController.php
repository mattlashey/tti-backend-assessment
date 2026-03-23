<?php

namespace App\Http\Controllers;

use App\Http\Requests\PatientSummaryRequest;
use App\Http\Requests\StorePatientRequest;
use App\Http\Resources\PatientResource;
use App\Http\Resources\PatientSummaryResource;
use App\Http\Resources\SubmissionListResource;
use App\Models\Instrument;
use App\Models\Patient;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;

class PatientController extends Controller
{
    public function store(StorePatientRequest $request): JsonResponse
    {
        $patient = Patient::create($request->validated());

        return (new PatientResource($patient))
            ->response()
            ->setStatusCode(201);
    }

    public function getSubmissions(Patient $patient, Request $request): JsonResponse
    {
        $perPage = min(max($request->integer('per_page', 15), 1), 100);

        $submissions = $patient->submissions()
            ->with('instrument:id,title,description')
            ->orderByDesc('submitted_at')
            ->paginate($perPage)
            ->withQueryString();

        return SubmissionListResource::collection($submissions)
            ->response();
    }

    public function getSummary(Patient $patient, PatientSummaryRequest $request): JsonResponse
    {
        $instrument = Instrument::query()
            ->with('questions:id,instrument_id,prompt,question_order,response_type')
            ->findOrFail($request->integer('instrument_id'));

        $submissions = $patient->submissions()
            ->where('instrument_id', $instrument->id)
            ->with(['answers.question'])
            ->orderBy('submitted_at')
            ->get();

        $questions = $instrument->questions->map(function ($question) use ($submissions) {
            $answers = $submissions->flatMap(function ($submission) use ($question) {
                return $submission->answers->where('instrument_question_id', $question->id);
            });

            return [
                'instrument_question_id' => $question->id,
                'prompt' => $question->prompt,
                'question_order' => $question->question_order,
                'response_type' => $question->response_type,
                'summary' => $this->buildQuestionSummary($question->response_type, $answers),
            ];
        })->values();

        return (new PatientSummaryResource([
            'patient' => $patient,
            'instrument' => $instrument,
            'total_submissions' => $submissions->count(),
            'earliest_submission_date' => $submissions->first()?->submitted_at,
            'latest_submission_date' => $submissions->last()?->submitted_at,
            'questions' => $questions,
        ]))->response();
    }

    private function buildQuestionSummary(string $responseType, $answers): array
    {
        return match ($responseType) {
            'scale_1_5' => [
                'average_score' => $answers->isEmpty()
                    ? null
                    : (float) round($answers->avg('answer_integer'), 2),
            ],
            'yes_no' => [
                'yes_percentage' => $answers->isEmpty()
                    ? null
                    : (float) round(($answers->where('answer_boolean', true)->count() / $answers->count()) * 100, 2),
            ],
            'free_text' => [
                'non_empty_response_count' => $answers
                    ->filter(fn ($answer) => filled(trim((string) $answer->answer_text)))
                    ->count(),
            ],
        };
    }
}