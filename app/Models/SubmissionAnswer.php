<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class SubmissionAnswer extends Model
{
    protected $fillable = ['submission_id', 'question_id', 'value_int', 'value_bool', 'value_text'];

    public function submission() 
    { 
        return $this->belongsTo(Submission::class); 
    }
    
    public function question() 
    { 
        return $this->belongsTo(InstrumentQuestion::class, 'question_id'); 
    }
}