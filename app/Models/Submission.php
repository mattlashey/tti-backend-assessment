<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Submission extends Model
{
    protected $fillable = ['patient_id', 'instrument_id', 'submitted_at'];

    protected $casts = [
        'submitted_at' => 'datetime',
    ];

    public function patient() 
    { 
        return $this->belongsTo(Patient::class); 
    }
    
    public function instrument() 
    { 
        return $this->belongsTo(Instrument::class); 
    }
    
    public function answers() 
    { 
        return $this->hasMany(SubmissionAnswer::class); 
    }
}