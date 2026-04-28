<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use App\Models\InstrumentSubmission;
use App\Models\InstrumentResponse;
use App\Models\InstrumentQuestion;

class Instrument extends Model
{
    //
    protected $fillable = ['title', 'description', 'is_active'];

    public function submissions()
    {
        return $this->hasMany(InstrumentSubmission::class);
    }

    public function responses()
    {
        return $this->hasMany(InstrumentResponse::class);
    }

    public function questions()
    {
        return $this->hasMany(InstrumentQuestion::class);
    }
}
