<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * @method static static create(array $attributes = [])
 * @method static static findOrFail(int|string $id)
 * @method static static|null find(int|string $id)
 * @method static \Illuminate\Database\Eloquent\Builder where(string|\Closure $column, mixed $operator = null, mixed $value = null)
 */
class Submission extends Model
{
    /** @use HasFactory<\Database\Factories\SubmissionFactory> */
    use HasFactory;

    protected $fillable = ['patient_id', 'instrument_id', 'submitted_at'];

    protected $casts = [
        'submitted_at' => 'datetime',
    ];
    /**
     * @return BelongsTo<Patient,Submission>
     */
    public function patient(): BelongsTo
    {
        return $this->belongsTo(Patient::class);
    }
    /**
     * @return BelongsTo<Instrument,Submission>
     */
    public function instrument(): BelongsTo
    {
        return $this->belongsTo(Instrument::class);
    }
    /**
     * @return HasMany<Answer,Submission>
     */
    public function answers(): HasMany
    {
        return $this->hasMany(Answer::class);
    }
}
