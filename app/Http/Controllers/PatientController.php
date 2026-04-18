<?php

namespace App\Http\Controllers;

use App\Http\Requests\StorePatientRequest;
use App\Http\Requests\SummaryRequest;
use App\Http\Resources\PatientResource;
use App\Models\Instrument;
use App\Models\Patient;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Support\Facades\DB;

class PatientController extends Controller
{
    use AuthorizesRequests;

    public function index(): AnonymousResourceCollection
    {
        $this->authorize('viewAny', Patient::class);

        $patients = Patient::orderBy('name')->get();

        return PatientResource::collection($patients);
    }

    public function show(Patient $patient): JsonResponse
    {
        $this->authorize('view', $patient);

        return (new PatientResource($patient))->response();
    }
    public function store(StorePatientRequest $request): JsonResponse
    {
        $this->authorize('create', Patient::class);

        $patient = Patient::create($request->validated());

        return (new PatientResource($patient))->response()->setStatusCode(201);
    }

    public function summary(SummaryRequest $request, Patient $patient): JsonResponse
    {
        $this->authorize('view', $patient);

        $instrumentId = $request->integer('instrument_id');
        $instrument   = Instrument::findOrFail($instrumentId);

        $submissionStats = $patient->submissions()
            ->where('instrument_id', $instrumentId)
            ->selectRaw('COUNT(*) as total, MIN(submitted_at) as earliest, MAX(submitted_at) as latest')
            ->first();

        $totalSubmissions = (int) $submissionStats->total;

        $dateRange = $totalSubmissions > 0
            ? ['earliest' => $submissionStats->earliest, 'latest' => $submissionStats->latest]
            : ['earliest' => null, 'latest' => null];

        $rows = DB::table('questions')
            ->leftJoin('answers', function ($join) use ($patient, $instrumentId) {
                $join->on('answers.question_id', '=', 'questions.id')
                     ->whereIn('answers.submission_id', function ($sub) use ($patient, $instrumentId) {
                         $sub->select('id')
                             ->from('submissions')
                             ->where('patient_id', $patient->id)
                             ->where('instrument_id', $instrumentId);
                     });
            })
            ->where('questions.instrument_id', $instrumentId)
            ->groupBy('questions.id', 'questions.prompt', 'questions.response_type', 'questions.sort_order')
            ->orderBy('questions.sort_order')
            ->select([
                'questions.id as question_id',
                'questions.prompt',
                'questions.response_type',
                DB::raw('AVG(CASE WHEN questions.response_type = \'scale_1_5\' THEN answers.value_integer END) as avg_scale'),
                DB::raw('SUM(CASE WHEN questions.response_type = \'yes_no\' AND answers.value_boolean = 1 THEN 1 ELSE 0 END) as yes_count'),
                DB::raw('COUNT(CASE WHEN questions.response_type = \'free_text\' AND answers.value_text IS NOT NULL AND answers.value_text != \'\' THEN 1 END) as non_empty_count'),
            ])
            ->get();

        $questions = $rows->map(function ($row) use ($totalSubmissions) {
            $aggregation = match ($row->response_type) {
                'scale_1_5' => [
                    'average' => $row->avg_scale !== null ? round((float) $row->avg_scale, 2) : null,
                ],
                'yes_no' => [
                    'yes_percentage' => $totalSubmissions > 0
                        ? round((int) $row->yes_count / $totalSubmissions * 100, 2)
                        : null,
                ],
                'free_text' => [
                    'non_empty_count' => (int) $row->non_empty_count,
                ],
                default => [],
            };

            return [
                'question_id'   => $row->question_id,
                'prompt'        => $row->prompt,
                'response_type' => $row->response_type,
                ...$aggregation,
            ];
        });

        return response()->json([
            'data' => [
                'patient_id'        => $patient->id,
                'instrument_id'     => $instrumentId,
                'instrument_title'  => $instrument->title,
                'total_submissions' => $totalSubmissions,
                'date_range'        => $dateRange,
                'questions'         => $questions->values(),
            ],
        ]);
    }
}
