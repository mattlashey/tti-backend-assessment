<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreSubmissionRequest;
use App\Http\Resources\SubmissionResource;
use App\Models\Instrument;
use App\Models\Patient;
use App\Models\Submission;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\DB;

class SubmissionController extends Controller
{
    public function store(Patient $patient, StoreSubmissionRequest $request): JsonResponse
    {
        $validated = $request->validated();

        $instrument = Instrument::query()
            ->with('questions:id,instrument_id,prompt,question_order,response_type')
            ->findOrFail($validated['instrument_id']);

        return DB::transaction(function () use ($patient, $validated, $instrument): JsonResponse {
            $submission = Submission::create([
                'patient_id' => $patient->id,
                'instrument_id' => $instrument->id,
                'submitted_at' => $validated['submitted_at'] ?? now(),
            ]);

            $questionsById = $instrument->questions->keyBy('id');
            $submissionAnswers = [];

            foreach ($validated['answers'] as $answer) {
                $question = $questionsById->get($answer['instrument_question_id']);

                $submissionAnswers[] = array_merge(
                    [
                        'instrument_question_id' => $question->id,
                    ],
                    $this->mapAnswerAttributes($question->response_type, $answer['value'])
                );
            }

            $submission->answers()->createMany($submissionAnswers);

            $submission->load([
                'patient',
                'instrument.questions',
                'answers.question',
            ]);

            return (new SubmissionResource($submission))
                ->response()
                ->setStatusCode(201);
        });
    }

    public function show(Patient $patient, Submission $submission): JsonResponse
    {
        $submission = $patient->submissions()
            ->whereKey($submission->id)
            ->with([
                'patient',
                'instrument.questions',
                'answers.question',
            ])
            ->firstOrFail();

        return (new SubmissionResource($submission))
            ->response();
    }

    private function mapAnswerAttributes(string $responseType, mixed $value): array
    {
        return match ($responseType) {
            'scale_1_5' => [
                'answer_integer' => $value,
                'answer_boolean' => null,
                'answer_text' => null,
            ],
            'yes_no' => [
                'answer_integer' => null,
                'answer_boolean' => $value,
                'answer_text' => null,
            ],
            'free_text' => [
                'answer_integer' => null,
                'answer_boolean' => null,
                'answer_text' => $value ?? '',
            ],
        };
    }
}