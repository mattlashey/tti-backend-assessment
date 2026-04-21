<?php

namespace App\Models;

use App\Enums\QuestionType;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class InstrumentQuestion extends Model
{
    use HasFactory;

    protected $fillable = [
        'instrument_id',
        'prompt',
        'response_type',
        'sort_order',
    ];

    protected $casts = [
        'response_type' => QuestionType::class,
    ];

    // Relations
    public function instrument(): BelongsTo
    {
        return $this->belongsTo(Instrument::class);
    }
}
