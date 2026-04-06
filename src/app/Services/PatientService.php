<?php

namespace App\Services;

use App\Models\Patient;
use App\Models\Instrument;
use App\Repositories\InstrumentRepository;
use App\Repositories\PatientRepository;

class PatientService
{
    protected $patientRepository;
    protected $instrumentRepository;

    public function __construct(
        PatientRepository $patientRepository,
        InstrumentRepository $instrumentRepository
    ) {
        $this->patientRepository = $patientRepository;
        $this->instrumentRepository = $instrumentRepository;
    }

    /**
     * Register a new patient.
     */
    public function registerPatient(array $data): Patient
    {
        try {
            return $this->patientRepository->create($data);
        } catch (\Exception $e) {
            \Log::error('Patient registration failed: ' . $e->getMessage());
            throw $e;
        }
    }

    /**
     * Generate an aggregated summary of a patient's responses to an instrument.
     */
    public function getInstrumentSummary(Patient $patient, int $instrumentId): array
    {
        try {
            // Retrieve the instrument and ensure all its questions are quickly eager-loaded in memory
            $instrument = $this->instrumentRepository->getByIdWithQuestions($instrumentId);
            
            // Retrieve all submissions from this specific patient bound to the specific instrument
            $submissions = $this->patientRepository->getSubmissionsForInstrument($patient, $instrumentId);

            if ($submissions->isEmpty()) {
                return [
                    'has_data' => false,
                ];
            }

            // Tally the total number of valid submissions captured so far
            $totalSubmissions = $submissions->count();
            
            $earliest = $submissions->min('submitted_at');
            $latest = $submissions->max('submitted_at');

            // Group answers by question id
            $answersByQuestion = $submissions->flatMap->answers->groupBy('question_id');

            // Iterate over every question defined by the instrument to compile individual analytics
            $summary = $instrument->questions->map(function ($question) use ($answersByQuestion) {
                // Fetch the pool of submitted answers strictly tied to the current question context
                $questionAnswers = $answersByQuestion->get($question->id, collect());
                
                // Initialize the core response schema that identifies the question being quantified
                $result = [
                    'question_id' => $question->id,
                    'prompt' => $question->prompt,
                    'response_type' => $question->response_type,
                ];

                // Dynamically calculate analytical metrics strictly based on the question's response archetype
                switch ($question->response_type) {
                    case 'scale_1_5':
                        $result['average'] = $questionAnswers->isNotEmpty() 
                            ? round($questionAnswers->avg('response_value'), 2) 
                            : 0;
                        break;
                    case 'yes_no':
                        $yesCount = $questionAnswers->where('response_value', '1')->count();
                        $result['yes_percentage'] = $questionAnswers->isNotEmpty() 
                            ? round(($yesCount / $questionAnswers->count()) * 100, 2) 
                            : 0;
                        break;
                    case 'free_text':
                        $result['non_empty_count'] = $questionAnswers->filter(fn($a) => !empty(trim($a->response_value)))->count();
                        break;
                }

                return $result;
            });

            return [
                'has_data' => true,
                'instrument' => [
                    'id' => $instrument->id,
                    'title' => $instrument->title,
                ],
                'total_submissions' => $totalSubmissions,
                'date_range' => [
                    'start' => $earliest,
                    'end' => $latest,
                ],
                'questions_summary' => $summary,
            ];
        } catch (\Exception $e) {
            \Log::error('Generating instrument summary failed: ' . $e->getMessage());
            throw $e;
        }
    }
}
