<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Answer extends Model
{
    /** @use HasFactory<\Database\Factories\AnswerFactory> */
    use HasFactory;

    protected $fillable = ['submission_id', 'question_id', 'value_integer', 'value_boolean', 'value_text'];

    protected $casts = [
        'value_boolean' => 'boolean',
    ];

    /**
     * Returns the typed value for the answer, regardless of which column holds it.
     */
    public function getValueAttribute(): int|bool|string|null
    {
        return $this->value_integer ?? $this->value_boolean ?? $this->value_text;
    }
    /**
     * @return BelongsTo<Question,Answer>
     */
    public function question(): BelongsTo
    {
        return $this->belongsTo(Question::class);
    }
    /**
     * @return BelongsTo<Submission,Answer>
     */
    public function submission(): BelongsTo
    {
        return $this->belongsTo(Submission::class);
    }
}
