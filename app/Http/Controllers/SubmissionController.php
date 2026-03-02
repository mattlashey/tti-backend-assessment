<?php

namespace App\Http\Controllers;

use App\Models\Patient;
use App\Models\Submission;
use App\Models\InstrumentQuestion;
use App\Http\Requests\StoreSubmissionRequest;
use App\Http\Resources\SubmissionResource;
use Illuminate\Support\Facades\DB;

class SubmissionController extends Controller
{
    public function index(Patient $patient)
    {
        $subs = Submission::where('patient_id', $patient->id)
            ->with(['instrument', 'answers.question'])
            ->orderByDesc('submitted_at')
            ->paginate(10);

        return SubmissionResource::collection($subs);
    }

    public function store(StoreSubmissionRequest $request, Patient $patient)
    {
        $data = $request->validated();

        $submission = DB::transaction(function () use ($data, $patient) {
            $submission = Submission::create([
                'patient_id' => $patient->id,
                'instrument_id' => $data['instrument_id'],
                'submitted_at' => now(),
            ]);

            $questions = InstrumentQuestion::where('instrument_id', $data['instrument_id'])
                ->get()->keyBy('id');

            foreach ($data['answers'] as $a) {
                $q = $questions[$a['question_id']];
                $value = $a['value'];

                $payload = ['question_id' => $q->id];

                // Dynamically route the value to the correct column
                if ($q->response_type === 'scale_1_5') {
                    $payload['value_int'] = $value;
                }
                if ($q->response_type === 'yes_no') {
                    $payload['value_bool'] = $value;
                }
                if ($q->response_type === 'free_text') {
                    $payload['value_text'] = $value;
                }

                $submission->answers()->create($payload);
            }

            return $submission->load(['instrument.questions', 'answers.question']);
        });

        return (new SubmissionResource($submission))
            ->response()
            ->setStatusCode(201);
    }

    public function show(Patient $patient, Submission $submission)
    {
        if ($submission->patient_id !== $patient->id) {
            return response()->json(['message' => 'Submission not found for this patient.'], 404);
        }

        $submission->load(['instrument.questions', 'answers.question']);

        return new SubmissionResource($submission);
    }
}