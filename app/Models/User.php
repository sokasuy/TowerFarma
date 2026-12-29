<?php

namespace App\Models;

use App\Concerns\HasActivePeriod;
use Carbon\CarbonInterface;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Str;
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
 * @property CarbonInterface|null $startdate
 * @property CarbonInterface|null $enddate
 * @property CarbonInterface|null $created_at
 * @property CarbonInterface|null $updated_at
 */
#[Fillable(['name', 'email', 'password', 'startdate', 'enddate'])]
#[Hidden(['password', 'two_factor_secret', 'two_factor_recovery_codes', 'remember_token'])]
class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasActivePeriod, HasFactory, Notifiable, TwoFactorAuthenticatable;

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

    /** Boleh masuk: tidak dinonaktifkan dan masih dalam masa aktif. */
    public function isActiveNow(): bool
    {
        return $this->is_active && $this->isWithinPeriod();
    }

    /**
     * Hak atas sebuah form menurut Master Role Right. Superuser selalu boleh; tanpa baris hak berarti ditolak.
     */
    public function hasRight(string $formName, string $right = 'melihat'): bool
    {
        if (! $this->isActiveNow()) {
            return false;
        }

        if ($this->isSuperuser()) {
            return true;
        }

        $rights = once(fn () => RoleRight::query()->where('role', $this->role)->get()->keyBy('formname'));

        return (bool) $rights->get($formName)?->getAttribute($right);
    }

    /**
     * Akun admin dan superuser hanya boleh dikelola superuser, atau oleh pemiliknya sendiri.
     */
    public function canManage(User $target): bool
    {
        return $this->isSuperuser()
            || $this->is($target)
            || ! in_array($target->role, Role::PRIVILEGED, true);
    }

    /**
     * Satu-satunya superuser aktif tanpa tanggal selesai. Akun ini tidak boleh diberi tanggal selesai,
     * diturunkan, dinonaktifkan, atau dihapus, supaya selalu ada superuser.
     */
    public function isLastPermanentSuperuser(): bool
    {
        return $this->isSuperuser()
            && $this->isActiveNow()
            && ! static::query()
                ->where('role', Role::SUPERUSER)
                ->where('is_active', true)
                ->whereNull('enddate')
                ->withinPeriod()
                ->whereKeyNot($this->getKey())
                ->exists();
    }

    /** Reset password lewat email hanya untuk superuser yang aktif. */
    public function canResetPasswordByEmail(): bool
    {
        return $this->isSuperuser() && $this->isActiveNow();
    }

    public function sendPasswordResetNotification(#[\SensitiveParameter] $token): void
    {
        if ($this->canResetPasswordByEmail()) {
            parent::sendPasswordResetNotification($token);
        }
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
            'enddate' => 'date',
            'startdate' => 'date',
            'is_active' => 'boolean',
            'password' => 'hashed',
            'two_factor_confirmed_at' => 'datetime',
        ];
    }

    /**
     * Nilai kolom userid di tabel bersama: huruf besar kecil sesuai nama user.
     */
    public function auditName(): string
    {
        return Str::substr($this->name, 0, 25);
    }
}
