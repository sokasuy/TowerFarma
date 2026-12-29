<?php

namespace App\Http\Requests;

use App\Models\Branch;
use App\Models\General;
use App\Rules\UniqueIgnoringCase;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class BranchRequest extends FormRequest
{
    /**
     * Pilihan dari msgeneral, ditambah nilai yang sudah tersimpan supaya tidak hilang saat disimpan ulang.
     *
     * @return list<string>
     */
    public static function choices(string $category, ?string $current): array
    {
        return array_values(array_unique(array_filter([...General::options($category), $current])));
    }

    /**
     * Kota dan provinsi mengikuti huruf besar kecil msgeneral.
     */
    protected function prepareForValidation(): void
    {
        foreach (['kodecabang', 'namacabang', 'alamat', 'contactperson'] as $field) {
            if (is_string($value = $this->input($field))) {
                $this->merge([$field => Str::upper($value)]);
            }
        }

        if (is_string($email = $this->input('email'))) {
            $this->merge(['email' => Str::lower($email)]);
        }
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        $branch = $this->route('branch');
        $branch = $branch instanceof Branch ? $branch : null;

        return [
            // Kode cabang dipakai karyawan dan gudang, jadi tidak bisa diubah.
            ...($branch ? [] : ['kodecabang' => [
                'bail', 'required', 'string', 'max:50', 'regex:/^[A-Za-z0-9_-]+$/',
                new UniqueIgnoringCase(Branch::class, 'kodecabang'),
            ]]),
            'namacabang' => ['bail', 'required', 'string', 'max:255', new UniqueIgnoringCase(Branch::class, 'namacabang', $branch)],
            'kota' => ['nullable', 'string', Rule::in(self::choices(General::CITY, $branch?->kota))],
            'provinsi' => ['nullable', 'string', Rule::in(self::choices(General::PROVINCE, $branch?->provinsi))],
            'alamat' => ['nullable', 'string', 'max:255'],
            'contactperson' => ['nullable', 'string', 'max:150'],
            'telepon' => ['nullable', 'string', 'regex:/^(\+62|62|0)[2-9]\d{6,11}$/'],
            'email' => ['nullable', 'string', 'email:rfc,filter', 'max:150'],
            ...Branch::periodRules($branch, $this->input('startdate')),
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'kodecabang.regex' => 'Kode cabang hanya boleh huruf, angka, - dan _.',
            'telepon.regex' => 'Telepon harus nomor Indonesia tanpa spasi, misalnya 0315678901 atau 081234567890.',
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public function branchData(): array
    {
        return [...$this->validated(), 'userid' => $this->user()->auditName()];
    }
}
