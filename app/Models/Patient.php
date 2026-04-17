<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * @method static static create(array $attributes = [])
 * @method static static findOrFail(int|string $id)
 * @method static static|null find(int|string $id)
 * @method static \Illuminate\Database\Eloquent\Builder where(string|\Closure $column, mixed $operator = null, mixed $value = null)
 */
class Patient extends Model
{
    use HasFactory;

    protected $fillable = ['user_id', 'name', 'date_of_birth', 'mrn'];

    protected $casts = [
        'date_of_birth' => 'date',
    ];
    /**
     * @return BelongsTo<User,Patient>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
    /**
     * @return HasMany<Submission,Patient>
     */
    public function submissions(): HasMany
    {
        return $this->hasMany(Submission::class);
    }
}
