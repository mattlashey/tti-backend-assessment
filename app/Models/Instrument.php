<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * @method static static findOrFail(int|string $id)
 * @method static Instrument create(array $attributes = [])
 */
class Instrument extends Model
{
    /** @use HasFactory<\Database\Factories\InstrumentFactory> */
    use HasFactory;

    protected $fillable = ['title', 'description'];

    /**
     * @return HasMany<Question,Instrument>
     */
    public function questions(): HasMany
    {
        return $this->hasMany(Question::class)->orderBy('sort_order');
    }
    /**
     * @return HasMany<Submission,Instrument>
     */
    public function submissions(): HasMany
    {
        return $this->hasMany(Submission::class);
    }
}
