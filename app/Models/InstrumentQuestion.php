<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class InstrumentQuestion extends Model
{
    protected $fillable = ['instrument_id', 'order', 'prompt', 'response_type'];

    public function instrument()
    {
        return $this->belongsTo(Instrument::class);
    }
}