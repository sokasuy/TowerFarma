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
     * Data di kategori terkunci hanya boleh dibaca.
     */
    public function authorize(): bool
    {
        $general = $this->route('general');

        return ! $general instanceof General
            || in_array($general->kategori, GeneralCategory::editableNames(), true);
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

        return [
            'kategori' => ['required', 'string', Rule::in(GeneralCategory::editableNames())],
            'kode' => ['nullable', 'string', 'max:100'],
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
