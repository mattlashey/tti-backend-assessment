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
        'value_number',
        'value_boolean',
        'value_text',
    ];

    protected $casts = [
        'value_boolean' => 'boolean',
    ];

    public function submission(): BelongsTo
    {
        return $this->belongsTo(Submission::class);
    }

    public function question(): BelongsTo
    {
        return $this->belongsTo(Question::class);
    }

        public function displayValue(): mixed
    {
        if ($this->value_number !== null) {
            return $this->value_number;
        }

        if ($this->value_boolean !== null) {
            return $this->value_boolean;
        }

        return $this->value_text;
    }
}
