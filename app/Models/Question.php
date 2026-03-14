<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Question extends Model
{
    public const RESPONSE_TYPE_SCALE = 'scale_1_5';
    public const RESPONSE_TYPE_YES_NO = 'yes_no';
    public const RESPONSE_TYPE_FREE_TEXT = 'free_text';

    protected $fillable = ['instrument_id', 'prompt', 'response_type', 'order', 'is_active'];

    protected $casts = [
        'is_active' => 'boolean',
    ];

    public function instrument(): BelongsTo
    {
        return $this->belongsTo(Instrument::class);
    }

    public function submissionAnswers(): HasMany
    {
        return $this->hasMany(SubmissionAnswer::class);
    }
}
