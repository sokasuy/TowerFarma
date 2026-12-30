<?php

namespace App\Http\Requests;

use App\Models\Branch;
use App\Models\Warehouse;
use App\Rules\UniqueIgnoringCase;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class WarehouseRequest extends FormRequest
{
    protected function prepareForValidation(): void
    {
        foreach (['kodegudang', 'namagudang'] as $field) {
            if (is_string($value = $this->input($field))) {
                $this->merge([$field => Str::upper($value)]);
            }
        }
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        $warehouse = $this->route('warehouse');
        $warehouse = $warehouse instanceof Warehouse ? $warehouse : null;
        $branch = $warehouse ? $warehouse->kodecabang : $this->string('kodecabang')->toString();

        return [
            // Cabang dan kode adalah kunci gudang, jadi tidak bisa diubah.
            ...($warehouse ? [] : [
                'kodecabang' => ['required', 'string', Rule::in(array_keys(Branch::choices()))],
                'kodegudang' => ['bail', 'required', 'string', 'max:50', $this->uniqueInBranch('kodegudang', $branch, $warehouse)],
            ]),
            'namagudang' => ['bail', 'required', 'string', 'max:255', $this->uniqueInBranch('namagudang', $branch, $warehouse)],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return ['kodecabang' => 'cabang', 'kodegudang' => 'kode gudang', 'namagudang' => 'nama gudang'];
    }

    /**
     * @return array<string, mixed>
     */
    public function warehouseData(): array
    {
        return [...$this->validated(), 'userid' => $this->user()->auditName()];
    }

    /**
     * @param  literal-string  $column
     */
    private function uniqueInBranch(string $column, string $branch, ?Warehouse $ignore): UniqueIgnoringCase
    {
        return new UniqueIgnoringCase(Warehouse::class, $column, $ignore, ['kodecabang' => $branch]);
    }
}
