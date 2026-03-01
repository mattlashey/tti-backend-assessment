<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use App\Models\InstrumentQuestion;

class StoreSubmissionRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, \Illuminate\Contracts\Validation\ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'instrument_id' => ['required', 'exists:instruments,id'],
            'answers' => ['required', 'array'],
            'answers.*.question_id' => ['required', 'exists:instrument_questions,id'],
            'answers.*.value' => ['present'],
        ];
    }
    public function withValidator($validator)
    {
        $validator->after(function ($validator) {
            $instrumentId = $this->input('instrument_id');
            $answers = collect($this->input('answers', []));

            $questionIds = $answers->pluck('question_id');

            // 1. Check for duplicate answers
            if ($questionIds->count() !== $questionIds->unique()->count()) {
                $validator->errors()->add('answers', 'Duplicate question_id in answers.');
                return;
            }

            // 2. Fetch the expected questions from the DB
            $questions = InstrumentQuestion::where('instrument_id', $instrumentId)->get();
            if ($questions->isEmpty()) {
                $validator->errors()->add('instrument_id', 'Instrument has no questions.');
                return;
            }

            // 3. Ensure all questions are answered
            $expectedIds = $questions->pluck('id')->sort()->values();
            $providedIds = $questionIds->sort()->values();

            if ($expectedIds->count() !== $providedIds->count() || $expectedIds->values()->all() !== $providedIds->values()->all()) {
                $validator->errors()->add('answers', 'All instrument questions must be answered exactly once.');
                return;
            }

            // 4. Validate data types match the response_type
            $questionById = $questions->keyBy('id');

            foreach ($answers as $i => $a) {
                $q = $questionById[$a['question_id']];
                $value = $a['value'] ?? null;

                switch ($q->response_type) {
                    case 'scale_1_5':
                        if (!is_int($value) || $value < 1 || $value > 5) {
                            $validator->errors()->add("answers.$i.value", 'Must be an integer between 1 and 5.');
                        }
                        break;
                    case 'yes_no':
                        if (!is_bool($value)) {
                            $validator->errors()->add("answers.$i.value", 'Must be a boolean.');
                        }
                        break;
                    case 'free_text':
                        if (!is_string($value) && !is_null($value)) {
                            $validator->errors()->add("answers.$i.value", 'Must be a string.');
                        } elseif (is_string($value) && strlen($value) > 5000) {
                            $validator->errors()->add("answers.$i.value", 'Text cannot exceed 5000 characters.');
                        }
                        break;
                }
            }
        });
    }
}