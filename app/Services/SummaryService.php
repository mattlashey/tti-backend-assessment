<?php

namespace App\Services;

use App\Models\Question;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

class SummaryService
{
    private const CACHE_TTL = 300; // 5 minutes
    private const CACHE_PREFIX = 'patient_summary:';

    public function getPatientSummary(int $patientId, int $instrumentId): array
    {
        $cacheKey = self::CACHE_PREFIX . "{$patientId}:{$instrumentId}";

        return Cache::remember($cacheKey, self::CACHE_TTL, function () use ($patientId, $instrumentId) {
            return $this->computeSummary($patientId, $instrumentId);
        });
    }

    public function clearPatientSummaryCache(int $patientId, ?int $instrumentId = null): void
    {
        if ($instrumentId !== null) {
            Cache::forget(self::CACHE_PREFIX . "{$patientId}:{$instrumentId}");
        } else {
            // Invalidate all summaries for this patient (e.g. after new submission)
            $keys = Cache::get('patient_summary_keys:' . $patientId, []);
            foreach ($keys as $key) {
                Cache::forget($key);
            }
        }
    }

    private function computeSummary(int $patientId, int $instrumentId): array
    {
        $instrument = \App\Models\Instrument::with('questions')
            ->findOrFail($instrumentId);

        $submissions = DB::table('submissions')
            ->where('patient_id', $patientId)
            ->where('instrument_id', $instrumentId)
            ->orderBy('submitted_at')
            ->pluck('submitted_at', 'id');

        $total = $submissions->count();
        if ($total === 0) {
            return [
                'patient_id' => $patientId,
                'instrument_id' => $instrumentId,
                'instrument_title' => $instrument->title,
                'total_submissions' => 0,
                'date_range' => ['earliest' => null, 'latest' => null],
                'question_summaries' => [],
            ];
        }

        $dateRange = [
            'earliest' => (string) $submissions->min(),
            'latest' => (string) $submissions->max(),
        ];

        $questionSummaries = [];
        $submissionIds = $submissions->keys()->toArray();
        $questionIds = $instrument->questions->pluck('id');

        $allAnswers = DB::table('submission_answers')
            ->whereIn('submission_id', $submissionIds)
            ->whereIn('question_id', $questionIds)
            ->get()
            ->groupBy('question_id');

        foreach ($instrument->questions as $question) {
            $answers = $allAnswers->get($question->id, collect());

            $questionSummaries[] = [
                'question_id' => $question->id,
                'prompt' => $question->prompt,
                'response_type' => $question->response_type,
                'summary' => $this->aggregateByType($question->response_type, $answers),
            ];
        }

        return [
            'patient_id' => $patientId,
            'instrument_id' => $instrumentId,
            'instrument_title' => $instrument->title,
            'total_submissions' => $total,
            'date_range' => $dateRange,
            'question_summaries' => $questionSummaries,
        ];
    }

    private function aggregateByType(string $responseType, $answers): float|int|null
    {
        return match ($responseType) {
            Question::RESPONSE_TYPE_SCALE => $this->avgScale($answers),
            Question::RESPONSE_TYPE_YES_NO => $this->pctYes($answers),
            Question::RESPONSE_TYPE_FREE_TEXT => $this->countNonEmpty($answers),
            default => null,
        };
    }

    private function avgScale($answers): ?float
    {
        $values = $answers->map(fn ($a) => (int) $a->value)->filter(fn ($v) => $v >= 1 && $v <= 5);
        if ($values->isEmpty()) {
            return null;
        }
        return round($values->avg(), 2);
    }

    private function pctYes($answers): ?float
    {
        $total = $answers->count();
        if ($total === 0) {
            return null;
        }
        $yes = $answers->filter(fn ($a) => in_array($a->value, ['true', '1', 1], true))->count();
        return round(($yes / $total) * 100, 2);
    }

    private function countNonEmpty($answers): int
    {
        return $answers->filter(fn ($a) => trim((string) ($a->value ?? '')) !== '')->count();
    }
}
