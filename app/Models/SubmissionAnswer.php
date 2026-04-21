<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SubmissionAnswer extends Model
{
    use HasFactory;

    protected $fillable = [
        'submission_id',
        'instrument_question_id',
        'value_int',
        'value_bool',
        'value_text',
    ];

    protected $casts = [
        'value_int' => 'integer',
        'value_bool' => 'boolean',
    ];

    // Relations
    public function submission(): BelongsTo
    {
        return $this->belongsTo(Submission::class);
    }

    public function instrumentQuestion(): BelongsTo
    {
        return $this->belongsTo(InstrumentQuestion::class);
    }
}
