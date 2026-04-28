<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\Patient;
use App\Models\InstrumentSubmission;
use App\Models\User;

class PatientController extends Controller
{
    //

    public function create(Request $request)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'email' => 'nullable|string|email|max:255',
            'date_of_birth' => 'required|date',
            'medical_record_number' => 'required|string|unique:patients,medical_record_number',
        ]);

        $user = User::where('name', $validated['name'])->first();

        if(!$user) {
            if(isset($validated['email'])) {
                //create user if email provided and no user with this name exists? tbd on requirements for this case
                $user = User::create([
                    'name' => $validated['name'],
                    'email' => $validated['email'],
                    'password' => bcrypt('password123'), //tbd on password handling for created users
                ]);
            }
            else{
                return response()->json(['error' => 'No user with this name found. Please supply an email address to create this patient.'], 422);
            }
        }

        $user->load('patient');

        if($user->patient) {
            return response()->json(['error' => 'This user already has a patient record.'], 422);
        }

        $patient = Patient::create([
            'user_id' => $user->id,
            'date_of_birth' => $validated['date_of_birth'],
            'medical_record_number' => $validated['medical_record_number'],
        ]);

        return response()->json($patient, 201);
    }

        //`GET /api/patients/{id}/summary?instrument_id={id}`

        //Returns an aggregated view of a patient's responses to a specific instrument over time:

        // - For `scale_1_5` questions: return the **average score** across all submissions
        // - For `yes_no` questions: return the **percentage of "yes" responses**
        // - For `free_text` questions: return the **count of submissions** with a non-empty response
        // - Include the **total number of submissions** and the **date range** (earliest to latest)
    public function summary(Request $request, $patientId)
    {
        $patient = Patient::find($patientId);

        if (!$patient) {
            return response()->json('Patient not found', 404);
        }
        
        $instrumentId = $request->get('instrument_id') ? intval($request->get('instrument_id')) : null;
        
        if (!$instrumentId) {
            return response()->json('Instrument ID is required', 422);
        }

        $submissions = InstrumentSubmission::where('patient_id', $patientId)->where('instrument_id', $instrumentId)->with('instrument', 'answers.question')->limit(20)->get();//tbd on pagination approach

        if ($submissions->isEmpty()) {
            return response()->json('No submissions found for this patient', 404);
        }

        $data=['instrument' => $submissions[0]->instrument, 'total_submissions' => count($submissions), 'date_range' => ['start' => $submissions->min('submitted_at'), 'end' => $submissions->max('submitted_at')], 'questions' => []];

        foreach ($submissions as $submission) {
            foreach ($submission->answers as $answer) {
                $questionId = $answer->instrument_question_id;
                $response = $answer->response;
                $responseType = $answer->question->response_type;

                if($responseType === 'scale_1_5') {
                    $response = intval($response);
                }

                if (!isset($data['questions'][$questionId])) {
                    $data['questions'][$questionId] = ['prompt' => $answer->question->prompt, 'response_type' => $responseType, 'responses' => []];
                }

                $data['questions'][$questionId]['responses'][] = $response;
            }
        }

        $data['questions'] = array_map(function($question) {
            $responses = $question['responses'];
            $responseType = $question['response_type'];

            if ($responseType === 'scale_1_5') {
                $question['average_score'] = array_sum($responses) / count($responses);
            } elseif ($responseType === 'yes_no') {
                $yesCount = count(array_filter($responses, function($r) { return strtolower($r) === 'yes'; }));
                $question['yes_percentage'] = ($yesCount / count($responses)) * 100;
            } elseif ($responseType === 'free_text') {
                $nonEmptyCount = count(array_filter($responses, function($r) { return !empty(trim($r)); }));
                $question['non_empty_count'] = $nonEmptyCount;
            }

            unset($question['responses']);
            return $question;
        }, $data['questions']);

        return response()->json($data, 200);
    }
}
