<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use App\Models\InstrumentSubmissionAnswer;
use App\Models\Patient;
use App\Models\Instrument;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class InstrumentSubmission extends Model
{
    protected $fillable = ['patient_id', 'instrument_id', 'submitted_at'];

    public function answers()
    {
        return $this->hasMany(InstrumentSubmissionAnswer::class);
    }

    public function patient()
    {
        return $this->belongsTo(Patient::class);
    }

    public function instrument()
    {
        return $this->belongsTo(Instrument::class);
    }
}
