<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Instrument extends Model
{
    protected $guarded = [];

    /**
     * Get the questions for the instrument.
     */
    public function questions(): HasMany
    {
        return $this->hasMany(Question::class);
    }
}
