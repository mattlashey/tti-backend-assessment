<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Patient extends Model
{
    use HasFactory;

    protected $fillable = ['user_id', 'date_of_birth', 'medical_record_number'];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function instrumentSubmissions(): HasMany
    {
        return $this->hasMany(InstrumentSubmission::class);
    }
}
