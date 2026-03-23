<?php

namespace App\Http\Requests;

use App\Models\Instrument;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class StoreSubmissionRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'instrument_id' => ['required', 'integer', Rule::exists('instruments', 'id')],
            'submitted_at' => ['nullable', 'date'],
            'answers' => ['required', 'array', 'min:1'],
            'answers.*.instrument_question_id' => ['required', 'integer', Rule::exists('instrument_questions', 'id'), 'distinct'],
            'answers.*.value' => ['present'],
        ];
    }

    public function messages(): array
    {
        return [
            'instrument_id.required' => 'Instrument id is required.',
            'instrument_id.integer' => 'Instrument id must be an integer.',
            'instrument_id.exists' => 'Instrument not found.',
            'submitted_at.date' => 'Submitted at must be a valid date.',
            'answers.required' => 'Answers are required.',
            'answers.array' => 'Answers must be an array.',
            'answers.min' => 'At least one answer is required.',
            'answers.*.instrument_question_id.required' => 'Each answer must include an instrument question id.',
            'answers.*.instrument_question_id.integer' => 'Instrument question id must be an integer.',
            'answers.*.instrument_question_id.exists' => 'One or more instrument questions were not found.',
            'answers.*.instrument_question_id.distinct' => 'Each instrument question may only be answered once.',
            'answers.*.value.present' => 'Each answer must include a value field.',
        ];
    }

    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $validator): void {
            $instrumentId = $this->integer('instrument_id');

            if (! $instrumentId) {
                return;
            }

            $instrument = Instrument::query()
                ->with('questions:id,instrument_id,response_type')
                ->find($instrumentId);

            if (! $instrument) {
                return;
            }

            $expectedQuestionIds = $instrument->questions
                ->pluck('id')
                ->map(static fn (int $id) => (string) $id)
                ->all();

            $answers = collect($this->input('answers', []));
            $submittedQuestionIds = $answers
                ->pluck('instrument_question_id')
                ->filter(static fn ($id) => $id !== null)
                ->map(static fn ($id) => (string) $id)
                ->all();

            sort($expectedQuestionIds);
            sort($submittedQuestionIds);

            if ($expectedQuestionIds !== $submittedQuestionIds) {
                $validator->errors()->add('answers', 'All instrument questions must be answered exactly once.');
                return;
            }

            $questionTypes = $instrument->questions
                ->mapWithKeys(static fn ($question) => [(string) $question->id => $question->response_type]);

            foreach ($answers as $index => $answer) {
                $questionId = (string) ($answer['instrument_question_id'] ?? '');
                $responseType = $questionTypes->get($questionId);
                $value = $answer['value'] ?? null;

                if (! $responseType) {
                    $validator->errors()->add("answers.$index.instrument_question_id", 'This question does not belong to the selected instrument.');
                    continue;
                }

                if ($responseType === 'scale_1_5' && (! is_int($value) || $value < 1 || $value > 5)) {
                    $validator->errors()->add("answers.$index.value", 'Scale responses must be an integer between 1 and 5.');
                }

                if ($responseType === 'yes_no' && ! is_bool($value)) {
                    $validator->errors()->add("answers.$index.value", 'Yes/no responses must be true or false.');
                }

                if ($responseType === 'free_text' && ! is_string($value) && ! is_null($value)) {
                    $validator->errors()->add("answers.$index.value", 'Free text responses must be a string and may be empty.');
                }
            }
        });
    }
}