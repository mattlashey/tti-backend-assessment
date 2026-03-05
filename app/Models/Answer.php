<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Answer extends Model
{
    use HasFactory;

    protected $fillable = [
        'submission_id',
        'question_id',
        'value',
    ];

    public function submission(): BelongsTo
    {
        return $this->belongsTo(Submission::class);
    }

    public function question(): BelongsTo
    {
        return $this->belongsTo(Question::class);
    }

    /**
     * Return the value cast to its proper PHP type based on the question's
     * response_type. This keeps display logic out of resources/controllers.
     */
    public function getCastValueAttribute(): mixed
    {
        $type = $this->question?->response_type;

        return match ($type) {
            'scale_1_5' => (int) $this->value,
            'yes_no'    => filter_var($this->value, FILTER_VALIDATE_BOOLEAN),
            default     => $this->value,
        };
    }
}
