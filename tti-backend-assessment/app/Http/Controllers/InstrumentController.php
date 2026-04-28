<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\Instrument;
use App\Models\InstrumentQuestion;

class InstrumentController extends Controller
{
    public function create(Request $request)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'description' => 'nullable|string',
            'questions' => 'required|array',
            'questions.*.question_text' => 'required|string',
            'questions.*.response_type' => 'required|in:scale_1_5,yes_no,free_text',
        ]);

        $instrument = Instrument::create([
            'title' => $validated['name'],
            'description' => $validated['description'] ?? null,
        ]);

        foreach($validated['questions'] as $index => $question) {
            InstrumentQuestion::create([
                'instrument_id' => $instrument->id,
                'prompt' => $question['question_text'],
                'response_type' => $question['response_type'],
                'order' => $index + 1,
            ]);
        }

        return response()->json('success', 201);
    }
}
