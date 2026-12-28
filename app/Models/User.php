<?php

namespace App\Models;

use Carbon\CarbonInterface;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Fortify\TwoFactorAuthenticatable;

/**
 * @property int $id
 * @property string $name
 * @property string $email
 * @property CarbonInterface|null $email_verified_at
 * @property string $password
 * @property string|null $two_factor_secret
 * @property string|null $two_factor_recovery_codes
 * @property CarbonInterface|null $two_factor_confirmed_at
 * @property string|null $remember_token
 * @property string|null $role
 * @property bool $is_active
 * @property CarbonInterface|null $created_at
 * @property CarbonInterface|null $updated_at
 */
#[Fillable(['name', 'email', 'password'])]
#[Hidden(['password', 'two_factor_secret', 'two_factor_recovery_codes', 'remember_token'])]
class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable, TwoFactorAuthenticatable;

    /**
     * Nilai awal yang sama dengan default database.
     *
     * @var array<string, mixed>
     */
    protected $attributes = [
        'is_active' => true,
    ];

    public function isSuperuser(): bool
    {
        return $this->role === Role::SUPERUSER;
    }

    public function canManageUsers(): bool
    {
        return $this->is_active && in_array($this->role, [Role::SUPERUSER, Role::ADMIN], true);
    }

    /**
     * Akun admin dan superuser hanya boleh dikelola superuser, atau oleh pemiliknya sendiri.
     */
    public function canManage(User $target): bool
    {
        return $this->canManageUsers()
            && ($this->isSuperuser()
                || $this->is($target)
                || ! in_array($target->role, Role::PRIVILEGED, true));
    }

    public function isLastActiveSuperuser(): bool
    {
        return $this->isSuperuser()
            && $this->is_active
            && ! static::query()
                ->where('role', Role::SUPERUSER)
                ->where('is_active', true)
                ->whereKeyNot($this->getKey())
                ->exists();
    }

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'is_active' => 'boolean',
            'password' => 'hashed',
            'two_factor_confirmed_at' => 'datetime',
        ];
    }
}
