<?php

namespace App\Http\Requests;

use App\Models\Bank;
use App\Models\Coa;
use App\Models\General;
use App\Rules\UniqueIgnoringCase;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class BankRequest extends FormRequest
{
    protected function prepareForValidation(): void
    {
        // Nama bank tidak diubah hurufnya: mengikuti msgeneral.
        if (is_string($owner = $this->input('namapemilik'))) {
            $this->merge(['namapemilik' => Str::upper(Str::squish($owner))]);
        }

        if (is_string($number = $this->input('norekening'))) {
            $this->merge(['norekening' => Bank::accountDigits($number)]);
        }

        $this->merge(['registryidbank' => $this->registryId()]);
    }

    /**
     * Tetap setelah bank dibuat (folder lampiran memakainya). Saat tambah dihitung dari no rekening;
     * isian user hanya dipakai kalau hasil hitungan sudah dipakai bank lain.
     */
    private function registryId(): mixed
    {
        if ($bank = $this->bank()) {
            return $bank->registryidbank;
        }

        $number = $this->input('norekening');
        $automatic = is_string($number) ? Bank::registryId($number) : '';
        $typed = $this->input('registryidbank');

        if (blank($typed) || ! Bank::registryIdTaken($automatic)) {
            return $automatic;
        }

        return is_string($typed) ? Str::upper(Str::squish($typed)) : $typed;
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        $bank = $this->bank();

        return [
            'bankname' => ['required', 'string', 'max:50', Rule::in(BranchRequest::choices(General::BANK, $bank?->bankname))],
            // Kunci utama tabel adalah (bankname, norekening).
            'norekening' => ['bail', 'required', 'string', 'regex:/^\d+$/', 'min:6', 'max:100', new UniqueIgnoringCase(Bank::class, 'norekening', $bank, ['bankname' => $this->string('bankname')->toString()])],
            'registryidbank' => ['bail', 'nullable', 'string', 'max:100', new UniqueIgnoringCase(Bank::class, 'registryidbank', $bank)],
            'namapemilik' => ['nullable', 'string', 'max:200'],
            // Akun yang sudah dipakai transaksi tidak boleh diganti.
            'bankaccount' => ['required', Rule::in($bank?->isUsed() ? [$bank->bankaccount] : array_keys(Coa::bankChoices($bank?->bankaccount)))],
            'bankcharge' => ['nullable', Rule::in(array_keys(Coa::bankChargeChoices($bank?->bankcharge)))],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'bankname' => 'nama bank',
            'norekening' => 'no rekening',
            'registryidbank' => 'registry ID',
            'namapemilik' => 'nama pemilik',
            'bankaccount' => 'akun bank',
            'bankcharge' => 'akun bank charge',
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'norekening.regex' => 'No rekening hanya boleh angka.',
            ...($this->bank()?->isUsed() ? ['bankaccount.in' => 'Akun bank sudah dipakai transaksi, jadi tidak bisa diganti.'] : []),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public function bankData(): array
    {
        return [...$this->validated(), 'userid' => $this->user()->auditName()];
    }

    private function bank(): ?Bank
    {
        $bank = $this->route('bank');

        return $bank instanceof Bank ? $bank : null;
    }
}
