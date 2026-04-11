<?php

namespace App\Http\Requests;

use App\Models\Question;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\DB;

class StoreSubmissionRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $instrumentId = $this->input('instrument_id');

        $rules = [
            'instrument_id' => ['required', 'exists:instruments,id'],
            'submitted_at' => ['required', 'date'],
            'answers' => ['required', 'array'],
        ];

        if (! $instrumentId) {
            return $rules;
        }

        // Use the Question MODEL instead of DB::table
        // This ensures response_type is cast to the ResponseType Enum
        $questions = Question::where('instrument_id', $instrumentId)->get();

        foreach ($questions as $question) {
            $key = "answers.{$question->id}";
            $rules[$key] = ['required'];

            // Now $question->response_type is an Enum object, so ->value works!
            match ($question->response_type->value) {
                'scale_1_5' => array_push($rules[$key], 'integer', 'between:1,5'),
                'yes_no' => $rules[$key][] = 'boolean',
                'free_text' => array_push($rules[$key], 'string', 'nullable'),
            };
        }

        return $rules;
    }
}
