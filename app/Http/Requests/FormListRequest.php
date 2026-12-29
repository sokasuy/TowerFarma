<?php

namespace App\Http\Requests;

use App\Models\FormList;
use App\Rules\UniqueIgnoringCase;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Str;

class FormListRequest extends FormRequest
{
    /**
     * Hanya nama tampilan yang dijadikan huruf besar; nama form dan kode menu dipakai oleh kode program.
     */
    protected function prepareForValidation(): void
    {
        if (is_string($value = $this->input('displayname'))) {
            $this->merge(['displayname' => Str::upper($value)]);
        }
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            // Nama form dirujuk oleh route dan hak akses, jadi tidak bisa diubah.
            ...($this->route('formList') ? [] : ['formname' => [
                'bail', 'required', 'string', 'max:100', 'regex:/^Form[A-Za-z0-9_]+$/',
                new UniqueIgnoringCase(FormList::class, 'formname'),
            ]]),
            'displayname' => ['required', 'string', 'max:100'],
            'groupmenucode' => ['required', 'string', 'max:100'],
            'menucode' => ['required', 'string', 'max:100'],
            'submenucode' => ['nullable', 'string', 'max:100'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return ['formname.regex' => 'Nama form harus diawali "Form" tanpa spasi, misalnya FormMasterItem.'];
    }

    /**
     * @return array<string, mixed>
     */
    public function formData(): array
    {
        return [...$this->validated(), 'userid' => $this->user()->auditName()];
    }
}
