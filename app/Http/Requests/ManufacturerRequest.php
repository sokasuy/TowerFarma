<?php

namespace App\Http\Requests;

use App\Models\Branch;
use App\Models\Manufacturer;
use App\Rules\UniqueIgnoringCase;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Str;

class ManufacturerRequest extends FormRequest
{
    protected function prepareForValidation(): void
    {
        if (is_string($name = $this->input('namapabrik'))) {
            $this->merge(['namapabrik' => Str::upper(Str::squish($name))]);
        }
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'namapabrik' => ['bail', 'required', 'string', 'max:255', new UniqueIgnoringCase(Manufacturer::class, 'namapabrik', $this->manufacturer())],
            'discontinue' => ['required', 'boolean'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return ['namapabrik' => 'nama pabrik'];
    }

    /**
     * @return array<string, mixed>
     */
    public function manufacturerData(): array
    {
        $manufacturer = $this->manufacturer();
        $discontinue = $this->boolean('discontinue');

        return [
            'namapabrik' => $this->validated('namapabrik'),
            'discontinue' => $discontinue,
            // Tanggal pertama kali discontinue dipertahankan saat pabrik disimpan ulang.
            'tgldiscontinue' => $discontinue
                ? (($manufacturer?->discontinue ? $manufacturer->tgldiscontinue?->toDateString() : null) ?? Branch::today())
                : null,
            'userid' => $this->user()->auditName(),
        ];
    }

    private function manufacturer(): ?Manufacturer
    {
        $manufacturer = $this->route('manufacturer');

        return $manufacturer instanceof Manufacturer ? $manufacturer : null;
    }
}
