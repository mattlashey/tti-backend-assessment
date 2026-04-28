<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\InstrumentSubmission;
use App\Models\InstrumentResponse;  
use App\Models\Patient;

class InstrumentSubmissionController extends Controller
{

    public function submit(Request $request, int $patientId)
    {
        //validate request
        $validated = $request->validate([
            'instrument_id' => 'required|exists:instruments,id',
            'responses' => 'required|array',
            'responses.*.question_id' => 'required|exists:instrument_questions,id',
            'responses.*.response' => 'required|string',
        ]);

        if(Patient::where('id', $patientId)->doesntExist()) {
            return response()->json(['error' => 'Patient not found'], 404);
        }

        if(InstrumentSubmission::where('patient_id', $patientId)->where('instrument_id', $validated['instrument_id'])->where('created_at', '>=', now()->startOfDay())->exists()) {
            return response()->json(['error' => 'A submission for this instrument has already been made today.'], 422);
        }

        //create submission
        $submission = InstrumentSubmission::create([
            'patient_id' => $patientId,
            'instrument_id' => $validated['instrument_id'],
            'submitted_at' => now(),
        ]);

        //create responses
        foreach($validated['responses'] as $response) {
            InstrumentResponse::create([
                'submission_id' => $submission->id,
                'question_id' => $response['question_id'],
                'response' => $response['response'],
            ]);
        }

        return response()->json('success', 201);
    }

    public function getUserSubmissions(int $patientId)
    {
        $submissions = InstrumentSubmission::where('patient_id', $patientId)->with('instrument', 'answers')->orderBy('submitted_at', 'desc')->paginate(10); //tbd on pagination approach

        if (!$submissions) {
            return response()->json('No submissions found for this patient', 404);
        }

        return response()->json($submissions);
    }

    public function getUserSubmission(int $patientId, int $submissionId)
    {
        $submission = InstrumentSubmission::where('patient_id', $patientId)->where('id', $submissionId)->with('instrument', 'answers')->first();

        if (!$submission) {
            return response()->json('Submission not found', 404);
        }

        return response()->json($submission);
    }
}
