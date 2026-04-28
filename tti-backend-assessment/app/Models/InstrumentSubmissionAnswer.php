<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use App\Models\InstrumentQuestion;
use App\Models\InstrumentSubmission;

class InstrumentSubmissionAnswer extends Model
{
    protected $fillable = ['instrument_submission_id', 'instrument_question_id', 'response'];

    public function submission()
    {
        return $this->belongsTo(InstrumentSubmission::class, 'instrument_submission_id');
    }

    public function question()
    {
        return $this->belongsTo(InstrumentQuestion::class,'instrument_question_id');
    }
}
