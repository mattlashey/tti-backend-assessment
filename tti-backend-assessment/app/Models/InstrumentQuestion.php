<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use App\Models\Instrument;

class InstrumentQuestion extends Model
{
    //
    protected $fillable = ['instrument_id', 'prompt', 'response_type', 'order', 'is_active'];

    public function instrument()
    {
        return $this->belongsTo(Instrument::class);
    }
}
