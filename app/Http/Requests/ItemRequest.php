<?php

namespace App\Http\Requests;

use App\Models\Branch;
use App\Models\Coa;
use App\Models\General;
use App\Models\Item;
use App\Rules\UniqueIgnoringCase;
use Closure;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class ItemRequest extends FormRequest
{
    /**
     * Hanya nama item yang dijadikan huruf besar; pilihan mengikuti huruf besar kecil sumbernya.
     */
    protected function prepareForValidation(): void
    {
        if (is_string($name = $this->input('namaitem'))) {
            $this->merge(['namaitem' => Str::upper(Str::squish($name))]);
        }

        // Kode yang dikosongkan dibuat dari nama; hanya berlaku saat menambah.
        if (! $this->item()) {
            $code = $this->string('kodeitem')->trim()->upper()->toString();
            $this->merge(['kodeitem' => $code !== '' ? $code : Item::codeFrom($this->string('namaitem')->toString())]);
        }
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        $item = $this->item();
        $units = BranchRequest::choices(General::UNIT, null);
        $usedUnits = $item ? $item->units()->pluck('satuan')->all() : [];
        $submitted = collect((array) $this->input('units'))->pluck('satuan')->filter(fn ($unit) => is_string($unit))->all();
        $quantity = ['bail', 'required', 'numeric', 'decimal:0,4', 'gt:0', 'max:999999999'];

        return [
            // Kode dipakai tabel satuan dan konversi, jadi tidak bisa diubah setelah item dibuat.
            ...($item ? [] : ['kodeitem' => [
                'bail', 'required', 'string', 'max:255', 'regex:/^[A-Z0-9][A-Z0-9._-]*$/',
                new UniqueIgnoringCase(Item::class, 'kodeitem'),
            ]]),
            'namaitem' => ['bail', 'required', 'string', 'max:255', new UniqueIgnoringCase(Item::class, 'namaitem', $item)],
            'kodetipe' => ['required', 'string', Rule::in(array_keys(General::codes(General::ITEM_TYPE, $item?->kodetipe)))],
            'kodekategori' => ['required', 'string', Rule::in(array_keys(General::codes(General::ITEM_CATEGORY, $item?->kodekategori)))],
            'kodejenis' => ['required', 'string', Rule::in(array_keys(General::codes(General::ITEM_KIND, $item?->kodejenis)))],
            'noakunpersediaan' => ['nullable', 'string', Rule::in(array_keys(Coa::inventoryChoices($item?->noakunpersediaan)))],
            'stockable' => ['required', 'boolean'],
            'discontinue' => ['required', 'boolean'],
            'units' => ['required', 'array', 'max:50'],
            'units.*.satuan' => ['required', 'string', 'distinct', Rule::in([...$units, ...$usedUnits])],
            // Radio: nilainya kunci baris satuan, sehingga satuan utama pasti tepat satu.
            'utama' => ['required', Rule::in(array_keys((array) $this->input('units')))],
            'conversions' => ['nullable', 'array', 'max:100'],
            'conversions.*.qtyasal' => $quantity,
            'conversions.*.qtytujuan' => $quantity,
            'conversions.*.satuanasal' => ['required', 'string', Rule::in($submitted), 'different:conversions.*.satuantujuan'],
            'conversions.*.satuantujuan' => ['required', 'string', Rule::in($submitted)],
        ];
    }

    /**
     * @return array<int, Closure>
     */
    public function after(): array
    {
        return [function (Validator $validator): void {
            if ($validator->errors()->isNotEmpty()) {
                return;
            }

            $item = $this->item();

            $errors = $item?->lockedChanges((array) $this->input('units'), (string) $this->input('utama'), $this->boolean('stockable')) ?? [];

            foreach ($errors as $field => $message) {
                $validator->errors()->add($field, $message);
            }

            $pairs = [];

            foreach ((array) $this->input('conversions') as $key => $row) {
                $pair = [$row['satuanasal'], $row['satuantujuan']];
                sort($pair);

                if (in_array($pair, $pairs, true)) {
                    $validator->errors()->add("conversions.{$key}.satuanasal", 'Pasangan satuan ini sudah diisi; kebalikannya dibuat otomatis.');
                }

                $pairs[] = $pair;

                if (round($row['qtyasal'] / $row['qtytujuan'], 4) <= 0) {
                    $validator->errors()->add("conversions.{$key}.qtytujuan", 'Terlalu besar: konversi kebalikannya menjadi 0 pada 4 angka di belakang koma.');
                }
            }
        }];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'kodeitem' => 'kode item',
            'namaitem' => 'nama item',
            'kodetipe' => 'tipe item',
            'kodekategori' => 'kategori item',
            'kodejenis' => 'jenis item',
            'noakunpersediaan' => 'akun persediaan',
            'units.*.satuan' => 'satuan',
            'conversions.*.qtyasal' => 'qty asal',
            'conversions.*.qtytujuan' => 'qty tujuan',
            'conversions.*.satuanasal' => 'satuan asal',
            'conversions.*.satuantujuan' => 'satuan tujuan',
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'kodeitem.required' => 'Isi kode item; nama ini tidak punya huruf konsonan atau angka.',
            'kodeitem.regex' => 'Kode item hanya boleh huruf, angka, titik, - dan _ tanpa spasi.',
            'units.required' => 'Isi minimal satu satuan.',
            'units.*.satuan.distinct' => 'Satuan tidak boleh kembar.',
            'utama.required' => 'Pilih satu satuan utama.',
            'utama.in' => 'Pilih satu satuan utama.',
            'conversions.*.satuanasal.in' => 'Satuan harus ada di daftar satuan item.',
            'conversions.*.satuantujuan.in' => 'Satuan harus ada di daftar satuan item.',
            'conversions.*.satuanasal.different' => 'Satuan asal dan tujuan tidak boleh sama.',
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public function itemData(): array
    {
        $item = $this->item();
        $discontinue = $this->boolean('discontinue');

        return [
            ...$this->safe()->only(['kodeitem', 'namaitem', 'kodetipe', 'kodekategori', 'kodejenis', 'noakunpersediaan']),
            'stockable' => $this->boolean('stockable'),
            'discontinue' => $discontinue,
            // Tanggal pertama kali discontinue dipertahankan saat item disimpan ulang.
            'tgldiscontinue' => $discontinue
                ? (($item?->discontinue ? $item->tgldiscontinue?->toDateString() : null) ?? Branch::today())
                : null,
            'userid' => $this->user()->auditName(),
        ];
    }

    private function item(): ?Item
    {
        $item = $this->route('item');

        return $item instanceof Item ? $item : null;
    }
}
