<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Patient extends Model
{
    use HasFactory;
    
    protected $fillable = ['name', 'date_of_birth', 'mrn'];

    public function submissions()
    {
        return $this->hasMany(Submission::class);
    }
}