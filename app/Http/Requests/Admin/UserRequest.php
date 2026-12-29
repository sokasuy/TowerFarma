<?php

namespace App\Http\Requests\Admin;

use App\Concerns\PasswordValidationRules;
use App\Concerns\ProfileValidationRules;
use App\Models\Role;
use App\Models\User;
use Closure;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class UserRequest extends FormRequest
{
    use PasswordValidationRules, ProfileValidationRules;

    /**
     * Dicek sebelum validasi, supaya pesan validasi tidak membocorkan apa pun.
     */
    public function authorize(): bool
    {
        $target = $this->route('user');

        return $target === null || ($target instanceof User && $this->user()->canManage($target));
    }

    protected function prepareForValidation(): void
    {
        if ($this->filled('email')) {
            $this->merge(['email' => Str::lower($this->string('email')->toString())]);
        }
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        /** @var User|null $user */
        $user = $this->route('user');

        return [
            ...User::periodRules($user, $this->input('startdate')),
            ...$this->profileRules($user?->id),
            ...($user === null ? ['password' => $this->passwordRules()] : []),
            'role' => [
                'nullable',
                'string',
                Rule::exists(Role::class, 'rolename'),
                function (string $attribute, mixed $value, Closure $fail) use ($user): void {
                    if (in_array($value, Role::PRIVILEGED, true) && $value !== $user?->role && ! $this->user()->isSuperuser()) {
                        $fail('Hanya superuser yang boleh memberi role admin atau superuser.');
                    }
                },
            ],
        ];
    }

    /**
     * Cegah user mengunci dirinya sendiri, superuser terakhir, atau mengganti rolenya sendiri.
     *
     * @return list<Closure>
     */
    public function after(): array
    {
        return [function (Validator $validator): void {
            $target = $this->route('user');

            if (! $target instanceof User || $validator->errors()->isNotEmpty()) {
                return;
            }

            $period = (new User)->forceFill($this->safe()->only(['startdate', 'enddate']));

            if ($this->user()->is($target)) {
                if (! $period->isWithinPeriod()) {
                    $validator->errors()->add('enddate', 'Masa aktif akun Anda sendiri harus mencakup hari ini.');
                }

                if (! $this->user()->isSuperuser() && $this->input('role') !== $target->role) {
                    $validator->errors()->add('role', 'Anda tidak bisa mengubah role akun sendiri.');
                }
            }

            if ($target->isLastPermanentSuperuser() && ($period->enddate !== null || ! $period->isWithinPeriod())) {
                $validator->errors()->add('enddate', 'Superuser terakhir harus tetap aktif tanpa tanggal selesai.');
            }
        }];
    }
}
