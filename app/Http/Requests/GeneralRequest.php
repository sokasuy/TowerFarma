<?php

namespace App\Http\Requests;

use App\Models\General;
use App\Models\GeneralCategory;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class GeneralRequest extends FormRequest
{
    /**
     * Data di kategori terkunci, dan jatuh tempo yang sudah dipakai transaksi, hanya boleh dibaca.
     */
    public function authorize(): bool
    {
        $general = $this->route('general');

        return ! $general instanceof General
            || (in_array($general->kategori, GeneralCategory::editableNames(), true) && ! $general->usedByTransaction());
    }

    /**
     * Hanya kode dan keterangan yang dijadikan huruf besar; kategori mengikuti sumbernya.
     */
    protected function prepareForValidation(): void
    {
        foreach (['kode', 'keterangan'] as $field) {
            $value = $this->input($field);

            if (is_string($value)) {
                $this->merge([$field => Str::upper($value)]);
            }
        }
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        $general = $this->route('general');
        $unique = Rule::unique(General::class, 'keterangan')->where('kategori', $this->string('kategori')->toString());

        $code = Rule::unique(General::class, 'kode')->where('kategori', General::DUE_TERM);

        return [
            'kategori' => ['required', 'string', Rule::in(GeneralCategory::editableNames())],
            // Kode jatuh tempo adalah jumlah hari yang disimpan supplier dan faktur.
            'kode' => $this->input('kategori') === General::DUE_TERM
                ? ['bail', 'required', 'string', 'regex:/^(0|[1-9]\d{0,4})$/', 'integer', 'between:0,32767', $general instanceof General ? $code->ignore($general) : $code]
                : ['nullable', 'string', 'max:100'],
            'keterangan' => [
                'required', 'string', 'max:255',
                $general instanceof General ? $unique->ignore($general) : $unique,
            ],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'kategori.in' => 'Kategori tidak ada atau terkunci.',
            'kode.required' => 'Kode jatuh tempo wajib diisi dengan jumlah hari.',
            'kode.regex' => 'Kode jatuh tempo harus angka bulat jumlah hari, tanpa angka 0 di depan.',
            'kode.unique' => 'Kode jatuh tempo ini sudah dipakai.',
            'keterangan.unique' => 'Keterangan ini sudah ada di kategori tersebut.',
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public function generalData(): array
    {
        return [...$this->validated(), 'userid' => $this->user()->auditName()];
    }
}
