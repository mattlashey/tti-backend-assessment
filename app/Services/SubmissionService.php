<?php

namespace App\Services;

use App\Models\Instrument;
use App\Models\Patient;
use App\Models\Question;
use App\Models\Submission;
use App\Models\SubmissionAnswer;
use App\Services\SummaryService;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

class SubmissionService
{
    public function __construct(private SummaryService $summaryService) {}

    public function createSubmission(int $patientId, array $data): Submission
    {
        Patient::findOrFail($patientId);
        $instrument = Instrument::with('questions')->findOrFail($data['instrument_id']);

        $this->validateAnswers($instrument, $data['answers']);

        return DB::transaction(function () use ($patientId, $data, $instrument) {
            $submittedAt = isset($data['submitted_at'])
                ? Carbon::parse($data['submitted_at'])
                : Carbon::now();

            $submission = Submission::create([
                'patient_id' => $patientId,
                'instrument_id' => $instrument->id,
                'submitted_at' => $submittedAt,
            ]);

            foreach ($data['answers'] as $answer) {
                SubmissionAnswer::create([
                    'submission_id' => $submission->id,
                    'question_id' => $answer['question_id'],
                    'value' => $this->formatValue($answer['value']),
                ]);
            }

            $this->summaryService->clearPatientSummaryCache($patientId, $instrument->id);

            return $submission->load(['answers.question', 'instrument']);
        });
    }

    public function getSubmissionForPatient(int $patientId, int $submissionId): Submission
    {
        return Submission::where('patient_id', $patientId)
            ->with(['instrument', 'answers.question'])
            ->findOrFail($submissionId);
    }

    private function validateAnswers(Instrument $instrument, array $answers): void
    {
        $questions = $instrument->questions->keyBy('id');
        $answerByQuestion = collect($answers)->keyBy('question_id');

        $questionIds = $questions->keys();
        $answerQuestionIds = $answerByQuestion->keys();

        if ($answerQuestionIds->diff($questionIds)->isNotEmpty()) {
            throw new InvalidArgumentException('Answers provided for questions not in this instrument.');
        }

        foreach ($questions as $question) {
            if (! $answerByQuestion->has($question->id)) {
                throw new InvalidArgumentException("Question {$question->id} ({$question->prompt}) must be answered.");
            }
            $this->validateAnswerType($question, $answerByQuestion[$question->id]['value']);
        }
    }

    private function validateAnswerType(Question $question, mixed $value): void
    {
        switch ($question->response_type) {
            case Question::RESPONSE_TYPE_SCALE:
                $intVal = is_numeric($value) ? (int) $value : null;
                if ($intVal === null || $intVal < 1 || $intVal > 5) {
                    throw new InvalidArgumentException("Question {$question->id} expects scale_1_5 (integer 1-5).");
                }
                break;
            case Question::RESPONSE_TYPE_YES_NO:
                if (! is_bool($value) && ! in_array($value, ['true', 'false', 1, 0, '1', '0'], true)) {
                    throw new InvalidArgumentException("Question {$question->id} expects yes_no (boolean).");
                }
                break;
            case Question::RESPONSE_TYPE_FREE_TEXT:
                if (! is_string($value) && $value !== null) {
                    throw new InvalidArgumentException("Question {$question->id} expects free_text (string).");
                }
                break;
        }
    }

    private function formatValue(mixed $value): ?string
    {
        if (is_bool($value)) {
            return $value ? 'true' : 'false';
        }

        if ($value === null) {
            return '';
        }

        if (is_string($value)) {
            return $this->sanitizeText($value);
        }

        return (string) $value;
    }

    private function sanitizeText(string $value): string
    {
        $withoutScriptTags = preg_replace('/<script\b[^>]*>(.*?)<\/script>/is', '', $value) ?? $value;
        $withoutStyleTags = preg_replace('/<style\b[^>]*>(.*?)<\/style>/is', '', $withoutScriptTags) ?? $withoutScriptTags;
        $withoutHtmlTags = strip_tags($withoutStyleTags);

        return trim($withoutHtmlTags);
    }
}
