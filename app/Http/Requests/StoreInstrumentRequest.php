<?php

namespace App\Http\Requests;

use App\Models\Question;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreInstrumentRequest extends FormRequest
{
    protected function prepareForValidation(): void
    {
        $questions = $this->input('questions', []);

        if (is_array($questions)) {
            foreach ($questions as $index => $question) {
                if (! is_array($question)) {
                    continue;
                }

                if (array_key_exists('prompt', $question) && is_string($question['prompt'])) {
                    $questions[$index]['prompt'] = trim($question['prompt']);
                }
            }
        }

        $this->merge([
            'title' => is_string($this->input('title')) ? trim($this->input('title')) : $this->input('title'),
            'description' => is_string($this->input('description')) ? trim($this->input('description')) : $this->input('description'),
            'questions' => $questions,
        ]);
    }

    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'title' => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string'],
            'questions' => ['required', 'array', 'min:1'],
            'questions.*.prompt' => ['required', 'string', 'max:500'],
            'questions.*.response_type' => [
                'required',
                Rule::in([Question::RESPONSE_TYPE_SCALE, Question::RESPONSE_TYPE_YES_NO, Question::RESPONSE_TYPE_FREE_TEXT]),
            ],
            'questions.*.order' => ['nullable', 'integer', 'min:0'],
        ];
    }
}
