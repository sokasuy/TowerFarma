<?php

namespace App\Http\Requests;

use App\Models\General;
use App\Models\Item;
use App\Models\Supplier;
use App\Rules\UniqueIgnoringCase;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class SupplierRequest extends FormRequest
{
    protected function prepareForValidation(): void
    {
        foreach (['namasupplier', 'alamatsupplier', 'contactperson'] as $field) {
            if (is_string($value = $this->input($field))) {
                $this->merge([$field => Str::upper(Str::squish($value))]);
            }
        }

        // Kode yang dikosongkan dibuat dari nama; hanya berlaku saat menambah.
        if (! $this->supplier()) {
            $code = $this->string('kodesupplier')->trim()->upper()->toString();
            $this->merge(['kodesupplier' => $code !== '' ? $code : Item::codeFrom($this->string('namasupplier')->toString())]);
        }
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        $supplier = $this->supplier();

        return [
            // Kode adalah kunci supplier, jadi tidak bisa diubah setelah dibuat.
            ...($supplier ? [] : ['kodesupplier' => [
                'bail', 'required', 'string', 'max:255', 'regex:/^[A-Z0-9][A-Z0-9._-]*$/',
                new UniqueIgnoringCase(Supplier::class, 'kodesupplier'),
            ]]),
            'namasupplier' => ['bail', 'required', 'string', 'max:255', new UniqueIgnoringCase(Supplier::class, 'namasupplier', $supplier)],
            'alamatsupplier' => ['nullable', 'string', 'max:255'],
            'contactperson' => ['nullable', 'string', 'max:100'],
            'telepon' => ['nullable', 'string', 'max:100'],
            'email' => ['nullable', 'string', 'email', 'max:100'],
            'discontinue' => ['required', 'boolean'],
            'jatuhtempo' => ['bail', 'required', 'integer', 'between:0,32767', Rule::in(array_keys(General::dueTerms($supplier?->jatuhtempo)))],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'kodesupplier' => 'kode supplier',
            'namasupplier' => 'nama supplier',
            'alamatsupplier' => 'alamat',
            'contactperson' => 'contact person',
            'jatuhtempo' => 'jatuh tempo',
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'kodesupplier.required' => 'Isi kode supplier; nama ini tidak punya huruf konsonan atau angka.',
            'kodesupplier.regex' => 'Kode supplier hanya boleh huruf, angka, titik, - dan _ tanpa spasi.',
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public function supplierData(): array
    {
        return [
            ...$this->validated(),
            'discontinue' => $this->boolean('discontinue'),
            'userid' => $this->user()->auditName(),
        ];
    }

    private function supplier(): ?Supplier
    {
        $supplier = $this->route('supplier');

        return $supplier instanceof Supplier ? $supplier : null;
    }
}
