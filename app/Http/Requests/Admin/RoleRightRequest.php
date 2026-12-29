<?php

namespace App\Http\Requests\Admin;

use App\Models\FormList;
use App\Models\RoleRight;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class RoleRightRequest extends FormRequest
{
    public function authorize(): bool
    {
        $right = $this->route('roleRight');

        return ! $right instanceof RoleRight
            || in_array($right->role, RoleRight::rolesEditableBy($this->user()), true);
    }

    /**
     * Role dan form hanya diisi saat menambah.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        $rights = array_fill_keys(RoleRight::RIGHTS, ['boolean']);

        if ($this->route('roleRight')) {
            return $rights;
        }

        return [
            'role' => ['bail', 'required', 'string', 'max:50', Rule::in(RoleRight::rolesEditableBy($this->user()))],
            'formname' => [
                'bail', 'required', 'string', Rule::exists(FormList::class, 'formname'),
                Rule::unique(RoleRight::class, 'formname')->where('role', $this->string('role')->toString()),
            ],
            ...$rights,
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return ['formname.unique' => 'Hak akses role ini untuk form tersebut sudah ada.'];
    }

    /**
     * Checkbox yang tidak dicentang tidak terkirim, jadi kelima hak selalu diisi.
     * Hak lain tidak berguna tanpa melihat, jadi melihat ikut aktif.
     *
     * @return array<string, mixed>
     */
    public function rightData(): array
    {
        $data = [];

        foreach (RoleRight::RIGHTS as $right) {
            $data[$right] = $this->boolean($right);
        }

        $data['melihat'] = in_array(true, $data, true);
        $data['superid'] = Str::limit($this->user()->name, 100, '');

        return [...$this->safe()->only(['role', 'formname']), ...$data];
    }
}
