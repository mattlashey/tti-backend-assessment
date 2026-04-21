<?php

namespace App\Services;

use App\Enums\QuestionType;
use App\Models\InstrumentQuestion;
use App\Models\Patient;
use App\Models\Submission;
use App\Repositories\Contracts\InstrumentRepositoryInterface;
use App\Repositories\Contracts\SubmissionRepositoryInterface;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class SubmissionService
{
    public function __construct(
        private SubmissionRepositoryInterface $submissionRepository,
        private InstrumentRepositoryInterface $instrumentRepository,
    ) {}

    public function create(Patient $patient, array $data): Submission
    {
        $instrument = $this->instrumentRepository->findWithQuestions($data['instrument_id']);

        if (! $instrument) {
            throw ValidationException::withMessages([
                'instrument_id' => 'Instrument not found.',
            ]);
        }

        $this->validateAnswers($instrument->questions, $data['answers']);

        // Persist the submission and all answers atomically so partial writes
        // cannot leave the questionnaire in an inconsistent state.
        return DB::transaction(function () use ($patient, $data, $instrument) {
            $submission = $this->submissionRepository->create([
                'patient_id' => $patient->id,
                'instrument_id' => $instrument->id,
                'submitted_at' => now(),
            ]);

            foreach ($data['answers'] as $answer) {
                $question = $instrument->questions
                    ->firstWhere('id', $answer['question_id']);

                $this->submissionRepository->createAnswer(
                    $this->buildAnswer($submission->id, $question, $answer['value'])
                );
            }

            return $submission->load('answers.instrumentQuestion');
        });
    }

    public function listForPatient(Patient $patient, int $perPage = 15): LengthAwarePaginator
    {
        return $this->submissionRepository->findByPatient($patient->id, $perPage);
    }

    private function validateAnswers(Collection $questions, array $answers): void
    {
        $questionIds = $questions->pluck('id')->sort()->values();
        $answeredIds = collect($answers)->pluck('question_id')->sort()->values();

        // A submission must answer the instrument's full question set exactly once.
        // This rejects missing, extra, and duplicate question answers before persistence.
        if ($answeredIds->count() !== $answeredIds->unique()->count()) {
            throw ValidationException::withMessages([
                'answers' => 'Duplicate question IDs found in answers.',
            ]);
        }

        if ($questionIds->toArray() !== $answeredIds->toArray()) {
            throw ValidationException::withMessages([
                'answers' => 'Answers must match exactly the questions in this instrument.',
            ]);
        }

        foreach ($answers as $index => $answer) {
            $question = $questions->firstWhere('id', $answer['question_id']);
            $value = $answer['value'];

            $valid = match ($question->response_type) {
                QuestionType::Scale => is_int($value) && $value >= 1 && $value <= 5,
                QuestionType::YesNo => is_bool($value),
                QuestionType::Text => is_string($value),
            };

            if (! $valid) {
                throw ValidationException::withMessages([
                    "answers.{$index}.value" => "Invalid value for question {$answer['question_id']}. Expected type: {$question->response_type->value}.",
                ]);
            }
        }
    }

    private function buildAnswer(int $submissionId, InstrumentQuestion $question, mixed $value): array
    {
        return [
            'submission_id' => $submissionId,
            'instrument_question_id' => $question->id,
            'value_int' => $question->response_type === QuestionType::Scale ? $value : null,
            'value_bool' => $question->response_type === QuestionType::YesNo ? $value : null,
            'value_text' => $question->response_type === QuestionType::Text ? $value : null,
        ];
    }
}
