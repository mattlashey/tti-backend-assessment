<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\Role;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;

/**
 * @method static User create(array $attributes = [])
 * @method static User findOrFail(int|string $id)
 * @method static User|null find(int|string $id)
 * @method static \Illuminate\Database\Eloquent\Builder where(string|\Closure $column, mixed $operator = null, mixed $value = null)
 */
class User extends Authenticatable
{
    /** @use HasFactory<\Database\Factories\UserFactory> */
    use HasFactory;
    use Notifiable;
    use HasApiTokens;

    /** @var list<string> */
    protected $fillable = ['name', 'email', 'password', 'role'];

    /** @var list<string> */
    protected $hidden = ['password', 'remember_token'];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password'          => 'hashed',
            'role'              => Role::class,
        ];
    }

    /** @return HasOne<Patient, User> */
    public function patient(): HasOne
    {
        return $this->hasOne(Patient::class);
    }

    public function isClinician(): bool
    {
        return $this->role === Role::Clinician;
    }

    public function isPatient(): bool
    {
        return $this->role === Role::Patient;
    }
}
