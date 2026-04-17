<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * @method static Question create(array $attributes = [])
 */
class Question extends Model
{
    /** @use HasFactory<\Database\Factories\QuestionFactory> */
    use HasFactory;

    protected $fillable = ['instrument_id', 'prompt', 'response_type', 'sort_order'];
    /**
     * @return BelongsTo<Instrument,Question>
     */
    public function instrument(): BelongsTo
    {
        return $this->belongsTo(Instrument::class);
    }
    /**
     * @return HasMany<Answer,Question>
     */
    public function answers(): HasMany
    {
        return $this->hasMany(Answer::class);
    }
}
