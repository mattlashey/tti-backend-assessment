<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\User;
use App\Models\Patient;
use App\Models\InstrumentSubmission;
use App\Models\InstrumentSubmissionAnswer;

class TestController extends Controller
{
    //

    public function test(Request $request)
    {
        // $patientId = 1; // For testing purposes, we can hardcode a patient ID or get it from the request
        
        // $patient = Patient::find($patientId);

        // if (!$patient) {
        //     return response()->json('Patient not found', 404);
        // }
        
        // $instrumentId = 1; // For testing purposes, we can hardcode an instrument ID or get it from the request
        
        // if (!$instrumentId) {
        //     return response()->json('Instrument ID is required', 422);
        // }

        // $submissions = InstrumentSubmission::where('patient_id', $patientId)->where('instrument_id', $instrumentId)->with('instrument', 'answers.question')->limit(20)->get();

        // if ($submissions->isEmpty()) {
        //     return response()->json('No submissions found for this patient', 404);
        // }

        // $data=['instrument' => $submissions[0]->instrument, 'total_submissions' => count($submissions), 'date_range' => ['start' => $submissions->min('submitted_at'), 'end' => $submissions->max('submitted_at')], 'questions' => []];

        // foreach ($submissions as $submission) {
        //     foreach ($submission->answers as $answer) {
        //         $questionId = $answer->instrument_question_id;
        //         $response = $answer->response;
        //         $responseType = $answer->question->response_type;

        //         if($responseType === 'scale_1_5') {
        //             $response = intval($response);
        //         }

        //         if (!isset($data['questions'][$questionId])) {
        //             $data['questions'][$questionId] = ['prompt' => $answer->question->prompt, 'response_type' => $responseType, 'responses' => []];
        //         }

        //         $data['questions'][$questionId]['responses'][] = $response;
        //     }
        // }

        // $data['questions'] = array_map(function($question) {
        //     $responses = $question['responses'];
        //     $responseType = $question['response_type'];

        //     if ($responseType === 'scale_1_5') {
        //         $question['average_score'] = array_sum($responses) / count($responses);
        //     } elseif ($responseType === 'yes_no') {
        //         $yesCount = count(array_filter($responses, function($r) { return strtolower($r) === 'yes'; }));
        //         $question['yes_percentage'] = strval(($yesCount / count($responses)) * 100) . '%';
        //     } elseif ($responseType === 'free_text') {
        //         $nonEmptyCount = count(array_filter($responses, function($r) { return !empty(trim($r)); }));
        //         $question['non_empty_count'] = $nonEmptyCount;
        //     }

        //     unset($question['responses']);
        //     return $question;
        // }, $data['questions']);

        // return response()->json($data, 200);
    }
}
