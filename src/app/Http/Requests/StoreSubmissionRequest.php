<?php

namespace App\Http\Requests;

use App\Models\Instrument;
use App\Models\Question;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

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
            'instrument_id' => ['required', 'integer', Rule::exists('instruments', 'id')],
            'submitted_at' => ['nullable', 'date'],
            'answers' => ['required', 'array', 'min:1'],
            'answers.*.question_id' => ['required', 'integer', Rule::exists('questions', 'id'), 'distinct'],
            'answers.*.value' => ['present'],
        ];
    }

    /**
     * Get the custom messages for validator errors.
     */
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
            'answers.*.question_id.required' => 'Each answer must include a question id.',
            'answers.*.question_id.integer' => 'Question id must be an integer.',
            'answers.*.question_id.exists' => 'One or more questions were not found.',
            'answers.*.question_id.distinct' => 'Each question may only be answered once.',
            'answers.*.value.present' => 'Each answer must include a value field.',
        ];
    }

    /**
     * Configure the validator instance for complex rules.
     */
    public function withValidator(Validator $validator): void
    {
        $validator->after(function ($validator) {
            // Skip if basic validation already failed
            if ($validator->errors()->has('instrument_id') || $validator->errors()->has('answers')) {
                return;
            }

            $instrument = Instrument::with('questions')->find($this->instrument_id);
            $requiredQuestionIds = $instrument->questions->pluck('id')->toArray();
            $providedAnswers = collect($this->answers)->keyBy('question_id');
            $providedQuestionIds = $providedAnswers->keys()->toArray();

            // 1. Check if ALL questions for this instrument are present
            foreach ($requiredQuestionIds as $id) {
                if (!in_array($id, $providedQuestionIds)) {
                    $question = $instrument->questions->firstWhere('id', $id);
                    $validator->errors()->add('answers', "The question '{$question->prompt}' (ID: {$id}) has not been answered.");
                }
            }

            // 2. Check if ANY provided questions do NOT belong to this instrument
            foreach ($providedQuestionIds as $id) {
                if (!in_array($id, $requiredQuestionIds)) {
                    $validator->errors()->add('answers', "Question ID {$id} does not belong to the selected instrument.");
                }
            }

            // 3. Validate values against question types
            foreach ($instrument->questions as $question) {
                if (!$providedAnswers->has($question->id)) continue;

                $value = $providedAnswers->get($question->id)['value'];

                switch ($question->response_type) {
                    case 'scale_1_5':
                        if (!is_numeric($value) || $value < 1 || $value > 5) {
                            $validator->errors()->add('answers', "Question ID {$question->id} requires an integer between 1 and 5.");
                        }
                        break;
                    case 'yes_no':
                        if (!is_bool($value) && !in_array($value, [0, 1, "0", "1"], true)) {
                            $validator->errors()->add('answers', "Question ID {$question->id} requires a boolean value.");
                        }
                        break;
                    case 'free_text':
                        if (!is_string($value) && !is_null($value)) {
                            $validator->errors()->add('answers', "Question ID {$question->id} requires a string value.");
                        }
                        break;
                }
            }
        });
    }
}
