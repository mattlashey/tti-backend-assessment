<?php

namespace App\Services;

use App\Models\Answer;
use App\Models\Instrument;
use App\Models\Patient;
use App\Models\Question;
use App\Models\Submission;
use App\Repositories\SubmissionRepository;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class SubmissionService
{
    public function __construct(private SubmissionRepository $repository)
    {
    }

    public function createForPatient(Patient $patient, array $data): Submission
    {
        $instrument = $this->loadInstrumentWithQuestions($data['instrument_id']);
        $questions = $instrument->questions->sortBy('position')->values();
        $answers = collect($data['answers'] ?? []);

        $submittedByQuestionId = $this->validateAnswersMatchInstrument($answers, $questions);

        return DB::transaction(function () use ($patient, $instrument, $questions, $submittedByQuestionId) {
            $submission = Submission::create([
                'patient_id' => $patient->id,
                'instrument_id' => $instrument->id,
                'submitted_at' => now(),
            ]);

            foreach ($questions as $question) {
                $input = $submittedByQuestionId->get($question->id);
                $value = $input['value'];

                Answer::create(
                    $this->buildAnswerPayload($submission, $question, $value)
                );
            }

            return $submission->load([
                'instrument:id,title',
                'answers.question:id,instrument_id,position,prompt,response_type',
            ]);
        });
    }

    public function summarizeForPatientAndInstrument(Patient $patient, int $instrumentId): array
    {
        $stats = $this->repository->submissionStats($patient->id, $instrumentId);
        $total = (int) ($stats->total_submissions ?? 0);

        if ($total === 0) {
            return [
                'patient_id' => $patient->id,
                'instrument_id' => $instrumentId,
                'total_submissions' => 0,
                'date_range' => null,
                'questions' => [],
            ];
        }

        $rows = $this->repository->perQuestionSummary($patient->id, $instrumentId);

        $questions = $rows
            ->map(fn ($row) => $this->mapSummaryQuestion($row))
            ->values();

        return [
            'patient_id' => $patient->id,
            'instrument_id' => $instrumentId,
            'total_submissions' => $total,
            'date_range' => [
                'earliest' => $stats->earliest_submitted_at,
                'latest' => $stats->latest_submitted_at,
            ],
            'questions' => $questions,
        ];
    }

    private function loadInstrumentWithQuestions(int $instrumentId): Instrument
    {
        return Instrument::with('questions')->findOrFail($instrumentId);
    }

    private function validateAnswersMatchInstrument(Collection $answers, Collection $questions): Collection
    {
        if ($answers->count() !== $questions->count()) {
            throw ValidationException::withMessages([
                'answers' => ['All questions in the instrument must be answered.'],
            ]);
        }

        $questionIds = $answers->pluck('question_id');

        if ($questionIds->count() !== $questionIds->unique()->count()) {
            throw ValidationException::withMessages([
                'answers' => ['Duplicate question_id values are not allowed.'],
            ]);
        }

        $submittedByQuestionId = $answers->keyBy('question_id');

        foreach ($questions as $question) {
            if (!$submittedByQuestionId->has($question->id)) {
                throw ValidationException::withMessages([
                    'answers' => ["Missing answer for question_id {$question->id}."],
                ]);
            }
        }

        $instrumentQuestionIds = $questions->pluck('id')->all();

        foreach ($submittedByQuestionId as $questionId => $answerData) {
            if (!in_array((int) $questionId, $instrumentQuestionIds, true)) {
                throw ValidationException::withMessages([
                    'answers' => ["Question {$questionId} does not belong to the selected instrument."],
                ]);
            }
        }

        return $submittedByQuestionId;
    }

    private function buildAnswerPayload(Submission $submission, Question $question, mixed $value): array
    {
        $answerData = [
            'submission_id' => $submission->id,
            'question_id' => $question->id,
            'value_number' => null,
            'value_boolean' => null,
            'value_text' => null,
        ];

        $this->assignTypedValue($question, $value, $answerData);

        return $answerData;
    }

    private function assignTypedValue(Question $question, mixed $value, array &$answerData): void
    {
        if ($question->response_type === 'scale_1_5') {
            if (!is_int($value) || $value < 1 || $value > 5) {
                throw ValidationException::withMessages([
                    'answers' => ["Question {$question->id} must be an integer between 1 and 5."],
                ]);
            }

            $answerData['value_number'] = $value;
            return;
        }

        if ($question->response_type === 'yes_no') {
            if (!is_bool($value)) {
                throw ValidationException::withMessages([
                    'answers' => ["Question {$question->id} must be a boolean."],
                ]);
            }

            $answerData['value_boolean'] = $value;
            return;
        }

        if ($question->response_type === 'free_text') {
            if (!is_string($value)) {
                throw ValidationException::withMessages([
                    'answers' => ["Question {$question->id} must be a string."],
                ]);
            }

            $answerData['value_text'] = $value;
        }
    }

    private function mapSummaryQuestion(object $row): array
    {
        $item = [
            'question_id' => (int) $row->question_id,
            'position' => (int) $row->position,
            'prompt' => $row->prompt,
            'response_type' => $row->response_type,
        ];

        if ($row->response_type === 'scale_1_5') {
            $item['average'] = $row->scale_avg !== null
                ? round((float) $row->scale_avg, 2)
                : null;

            return $item;
        }

        if ($row->response_type === 'yes_no') {
            $item['yes_percentage'] = $row->yes_ratio !== null
                ? round(((float) $row->yes_ratio) * 100, 2)
                : null;

            return $item;
        }

        if ($row->response_type === 'free_text') {
            $item['non_empty_count'] = (int) $row->free_text_non_empty_count;
        }

        return $item;
    }
}
