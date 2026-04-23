<?php

namespace App\Http\Requests;

use App\Models\Instrument;
use Illuminate\Foundation\Http\FormRequest;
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
            'instrument_id'         => ['required', 'integer', 'exists:instruments,id'],
            'submitted_at'          => ['nullable', 'date'],
            'answers'               => ['required', 'array'],
            'answers.*.question_id' => ['required', 'integer', 'exists:questions,id'],
            'answers.*.value'       => ['present'],
        ];
    }

    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $v) {
            if ($v->errors()->isNotEmpty()) {
                return;
            }

            $instrument = Instrument::with('questions')->find($this->instrument_id);
            if (! $instrument) {
                return;
            }

            $requiredIds  = $instrument->questions->pluck('id')->sort()->values()->all();
            $submittedIds = collect($this->answers)->pluck('question_id')->sort()->values()->all();

            if ($requiredIds !== $submittedIds) {
                $v->errors()->add('answers', 'All questions in the instrument must be answered exactly once.');
                return;
            }

            $questionsById = $instrument->questions->keyBy('id');

            foreach ($this->answers as $i => $answer) {
                $question = $questionsById[$answer['question_id']] ?? null;
                if (! $question) {
                    continue;
                }

                $value = $answer['value'];
                $field = "answers.{$i}.value";

                if ($question->response_type === 'scale_1_5') {
                    if (! is_int($value) || $value < 1 || $value > 5) {
                        $v->errors()->add($field, 'Must be an integer between 1 and 5.');
                    }
                } elseif ($question->response_type === 'yes_no') {
                    if (! is_bool($value)) {
                        $v->errors()->add($field, 'Must be a boolean (true or false).');
                    }
                } elseif ($question->response_type === 'free_text') {
                    if (! is_string($value)) {
                        $v->errors()->add($field, 'Must be a string (empty string is allowed).');
                    }
                }
            }
        });
    }
}
