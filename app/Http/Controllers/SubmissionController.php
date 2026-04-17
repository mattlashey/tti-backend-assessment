<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreSubmissionRequest;
use App\Http\Resources\SubmissionDetailResource;
use App\Http\Resources\SubmissionResource;
use App\Models\Instrument;
use App\Models\Patient;
use App\Models\Submission;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Support\Facades\DB;

class SubmissionController extends Controller
{
    use AuthorizesRequests;

    public function store(StoreSubmissionRequest $request, Patient $patient): JsonResponse
    {
        $this->authorize('view', $patient);

        $instrument = Instrument::with('questions')->findOrFail($request->integer('instrument_id'));

        $submission = DB::transaction(function () use ($request, $patient, $instrument) {
            /** @var \App\Models\Submission $submission */
            $submission = $patient->submissions()->create([
                'instrument_id' => $instrument->id,
                'submitted_at'  => $request->input('submitted_at') ?? now(),
            ]);

            $questionMap = $instrument->questions->keyBy('id');

            $answersData = collect($request->input('answers'))->map(function ($answerInput) use ($questionMap) {
                $question = $questionMap->get((int) $answerInput['question_id']);
                $value    = $answerInput['value'];

                $row = ['question_id' => $question->id];

                match ($question->response_type) {
                    'scale_1_5' => $row['value_integer'] = (int) $value,
                    'yes_no'    => $row['value_boolean'] = (bool) $value,
                    'free_text' => $row['value_text']    = (string) $value,
                };

                return $row;
            });

            $submission->answers()->createMany($answersData);

            return $submission;
        });

        $submission->load(['instrument.questions', 'answers.question']);

        return (new SubmissionDetailResource($submission))->response()->setStatusCode(201);
    }

    public function index(Request $request, Patient $patient): AnonymousResourceCollection
    {
        $this->authorize('view', $patient);

        $submissions = $patient->submissions()
            ->with('instrument', 'answers')
            ->orderByDesc('submitted_at')
            ->paginate($request->integer('per_page', 15));

        return SubmissionResource::collection($submissions);
    }

    public function show(Patient $patient, Submission $submission): JsonResponse
    {
        $this->authorize('view', $patient);

        if ($submission->patient_id !== $patient->id) {
            abort(404);
        }

        $submission->load(['instrument.questions', 'answers.question']);

        return (new SubmissionDetailResource($submission))->response();
    }
}
