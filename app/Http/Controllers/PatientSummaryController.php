<?php

namespace App\Http\Controllers;

use App\Models\Patient;
use App\Models\Instrument;
use App\Models\Submission;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Carbon\Carbon;

class PatientSummaryController extends Controller
{
    public function __invoke(Request $request, Patient $patient)
    {
        $validated = $request->validate([
            'instrument_id' => ['required', 'integer', 'exists:instruments,id'],
        ]);

        $instrumentId = $validated['instrument_id'];

        // 1. Establish the base query for this specific patient and instrument
        $base = Submission::where('patient_id', $patient->id)
            ->where('instrument_id', $instrumentId);

        $total = (clone $base)->count();
        
        if ($total === 0) {
            return response()->json([
                'patient_id' => $patient->id,
                'instrument_id' => (int)$instrumentId,
                'total_submissions' => 0,
                'date_range' => null,
                'questions' => [],
            ]);
        }

        // 2. Get earliest and latest submission dates
        $range = (clone $base)->selectRaw('MIN(submitted_at) as min_date, MAX(submitted_at) as max_date')->first();

        // 3. The SQL Aggregate Magic
        $rows = DB::table('instrument_questions as q')
            ->leftJoin('submission_answers as a', 'a.question_id', '=', 'q.id')
            ->leftJoin('submissions as s', function ($join) use ($patient, $instrumentId) {
                $join->on('s.id', '=', 'a.submission_id')
                    ->where('s.patient_id', '=', $patient->id)
                    ->where('s.instrument_id', '=', $instrumentId);
            })
            ->where('q.instrument_id', $instrumentId)
            ->groupBy('q.id', 'q.prompt', 'q.response_type', 'q.order')
            ->orderBy('q.order')
            ->selectRaw('
                q.id as question_id,
                q.prompt,
                q.response_type,
                AVG(a.value_int) as avg_scale,
                AVG(
                    CASE 
                        WHEN a.value_bool = 1 THEN 1 
                        WHEN a.value_bool = 0 THEN 0 
                        ELSE NULL 
                    END
                ) as yes_ratio,
                SUM(CASE WHEN a.value_text IS NOT NULL AND a.value_text != "" THEN 1 ELSE 0 END) as non_empty_text_count
            ')
            ->get();

        // 4. Map the raw SQL results into the clean JSON format required by TTI
        $questions = $rows->map(function ($r) {
            $metric = null;

            if ($r->response_type === 'scale_1_5') {
                $metric = ['average' => $r->avg_scale !== null ? round((float)$r->avg_scale, 2) : null];
            } elseif ($r->response_type === 'yes_no') {
                $metric = ['yes_percentage' => $r->yes_ratio !== null ? round(((float)$r->yes_ratio) * 100, 2) : null];
            } else {
                $metric = ['non_empty_count' => (int)$r->non_empty_text_count];
            }

            return [
                'question_id' => (int)$r->question_id,
                'prompt' => $r->prompt,
                'response_type' => $r->response_type,
                'metric' => $metric,
            ];
        });

        return response()->json([
            'patient_id' => $patient->id,
            'instrument_id' => (int)$instrumentId,
            'total_submissions' => $total,
            'date_range' => [
                'earliest' => $range->min_date ? Carbon::parse($range->min_date)->toIso8601String() : null,
                'latest' => $range->max_date ? Carbon::parse($range->max_date)->toIso8601String() : null,
            ],
            'questions' => $questions,
        ]);
    }
}