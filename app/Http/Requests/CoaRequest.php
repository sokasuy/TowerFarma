<?php

namespace App\Http\Requests;

use App\Models\Branch;
use App\Models\Coa;
use App\Models\General;
use Closure;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class CoaRequest extends FormRequest
{
    /**
     * Hanya nama akun yang dijadikan huruf besar; keterangan lama berhuruf campuran, kelompok mengikuti sumbernya.
     */
    protected function prepareForValidation(): void
    {
        if (is_string($name = $this->input('namaakun'))) {
            $this->merge(['namaakun' => Str::upper($name)]);
        }
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        $coa = $this->route('coa');
        $coa = $coa instanceof Coa ? $coa : null;
        $number = $coa ? $coa->noakun : $this->string('noakun')->toString();

        return [
            // Nomor akun dipakai tabel transaksi, jadi tidak bisa diubah.
            ...($coa ? [] : ['noakun' => ['bail', 'required', 'digits:4', Rule::unique(Coa::class, 'noakun')]]),
            'namaakun' => ['required', 'string', 'max:255'],
            'kelompok' => ['required', 'string', Rule::in(BranchRequest::choices(General::ACCOUNT_GROUP, $coa?->kelompok))],
            'tipe' => ['required', Rule::in([str_ends_with($number, '00') ? 'HEADER' : 'DETAIL'])],
            'saldo' => ['required', Rule::in(Coa::BALANCES)],
            'keterangan' => ['nullable', 'string', 'max:255'],
            'neraca' => ['boolean'],
            'labarugi' => ['boolean'],
            'discontinue' => ['boolean'],
        ];
    }

    /**
     * Menonaktifkan akun yang masih dipakai form master harus dikonfirmasi dulu.
     *
     * @return array<int, Closure>
     */
    public function after(): array
    {
        return [function (Validator $validator): void {
            $coa = $this->route('coa');

            if (! $coa instanceof Coa || $coa->discontinue || ! $this->boolean('discontinue') || $this->boolean('konfirmasi_discontinue')) {
                return;
            }

            if ($forms = $coa->usedBy()) {
                $validator->errors()->add('konfirmasi_discontinue', 'Akun ini masih dipakai di '.implode(', ', $forms).'. Tetap simpan sebagai discontinue?');
            }
        }];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'noakun.digits' => 'No akun harus 4 digit angka.',
            'noakun.unique' => 'No akun ini sudah dipakai.',
            'tipe.in' => 'Tipe tidak sesuai: no akun berakhiran 00 adalah HEADER, selain itu DETAIL.',
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public function coaData(): array
    {
        $data = $this->safe()->except('saldo');
        $balance = $this->validated('saldo');

        $coa = $this->route('coa');
        $discontinue = $this->boolean('discontinue');

        return [
            ...$data,
            'neraca' => $this->boolean('neraca'),
            'labarugi' => $this->boolean('labarugi'),
            'discontinue' => $discontinue,
            // Diisi saat pertama kali dinonaktifkan, dikosongkan jika diaktifkan lagi.
            'tgldiscontinue' => $discontinue
                ? (($coa instanceof Coa ? $coa->tgldiscontinue?->toDateString() : null) ?? Branch::today())
                : null,
            'debit' => $balance === 'DEBIT',
            'kredit' => $balance === 'KREDIT',
            'userid' => $this->user()->auditName(),
        ];
    }
}
