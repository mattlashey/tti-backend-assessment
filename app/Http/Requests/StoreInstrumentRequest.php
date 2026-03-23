<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreInstrumentRequest extends FormRequest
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
            'title' => 'required|string|max:255',
            'description' => 'nullable|string|max:1000',
            'questions' => 'required|array|min:1',
            'questions.*.prompt' => 'required|string|max:1000',
            'questions.*.question_order' => 'required|integer|min:1',
            'questions.*.response_type' => ['required', Rule::in(['scale_1_5', 'yes_no', 'free_text'])],
        ];
    }

    /**
     * Configure the validator instance.
     *
     * @param  \Illuminate\Validation\Validator  $validator
     * @return void
     */
    public function withValidator($validator)
    {
        $validator->after(function ($validator) {
            $questions = $this->input('questions', []);

            // Check for duplicate question_order values
            $orders = array_column($questions, 'question_order');
            $uniqueOrders = array_unique($orders);

            if (count($orders) !== count($uniqueOrders)) {
                $validator->errors()->add('questions', 'Question order values must be unique.');
            }
        });
    }

    /**
     * Get custom messages for validator errors.
     *
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'title.required' => 'Instrument title is required.',
            'title.string' => 'Instrument title must be a string.',
            'title.max' => 'Instrument title cannot exceed 255 characters.',
            'description.string' => 'Instrument description must be a string.',
            'description.max' => 'Instrument description cannot exceed 1000 characters.',
            'questions.required' => 'At least one question is required.',
            'questions.array' => 'Questions must be an array.',
            'questions.min' => 'At least one question is required.',
            'questions.*.prompt.required' => 'Question prompt is required.',
            'questions.*.prompt.string' => 'Question prompt must be a string.',
            'questions.*.prompt.max' => 'Question prompt cannot exceed 1000 characters.',
            'questions.*.question_order.required' => 'Question order is required.',
            'questions.*.question_order.integer' => 'Question order must be an integer.',
            'questions.*.question_order.min' => 'Question order must be at least 1.',
            'questions.*.response_type.required' => 'Response type is required.',
            'questions.*.response_type.in' => 'Response type must be one of: scale_1_5, yes_no, free_text.',
        ];
    }
}