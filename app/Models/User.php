<?php

declare(strict_types=1);

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;
use App\Enums\Role;

#[Fillable(['name', 'email', 'password','role'])]
#[Hidden(['password', 'remember_token'])]
/**
 * @method static User create(array $attributes = [])
 * @method static User findOrFail(int|string $id)
 * @method static User|null find(int|string $id)
 * @method static \Illuminate\Database\Eloquent\Builder where(string|\Closure $column, mixed $operator = null, mixed $value = null)
 */
class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory;
    use Notifiable;
    use HasApiTokens;

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'role'              => Role::class,
        ];
    }
    /**
     * @return HasOne<Patient,User>
     */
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
