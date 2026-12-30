<?php

namespace App\Http\Requests;

use App\Models\Branch;
use App\Models\Employee;
use App\Models\General;
use Carbon\CarbonImmutable;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class EmployeeRequest extends FormRequest
{
    /**
     * Isian bebas disimpan dalam huruf besar. Pilihan dropdown dari tabel lain mengikuti sumbernya.
     */
    protected function prepareForValidation(): void
    {
        $uppercased = [];

        $fromTables = ['jeniskelamin', 'status', 'agama', 'goldarah', 'kodecabang'];

        foreach (array_diff(array_keys($this->rules()), $fromTables) as $field) {
            $value = $this->input($field);

            if (is_string($value)) {
                $uppercased[$field] = Str::upper($value);
            }
        }

        $this->merge($uppercased);
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        $option = fn (string $category) => Rule::exists(General::class, 'keterangan')->where('kategori', $category);
        $employee = $this->route('employee');
        $employee = $employee instanceof Employee ? $employee : null;

        return [
            'nik' => ['required', 'string', 'regex:/^(-|\d{16})$/'],
            'nama' => ['required', 'string', 'max:200'],
            'jeniskelamin' => ['required', 'string', $option(General::GENDER)->whereIn('kode', ['F', 'M'])],
            'alamat' => ['required', 'string', 'max:255'],
            'tempatlahir' => ['nullable', 'string', 'max:100'],
            'tanggallahir' => ['required', 'date_format:Y-m-d', 'before:today'],
            'tanggalmasuk' => ['required', 'date_format:Y-m-d'],
            'npwp' => ['nullable', 'string', 'regex:/^\d{20}$/'],
            'namaberdasarnpwp' => ['nullable', 'string', 'max:200'],
            'alamatberdasarnpwp' => ['nullable', 'string', 'max:255'],
            'nokk' => ['required', 'string', 'regex:/^(-|\d{16})$/'],
            'status' => ['nullable', 'string', $option(General::MARITAL_STATUS)],
            'jumlahanak' => ['nullable', 'integer', 'between:0,50'],
            'nohp' => ['nullable', 'string', 'regex:/^(\+62|62|0)8\d{7,11}$/'],
            'email' => ['nullable', 'string', 'email:rfc,filter', 'max:100'],
            'agama' => ['nullable', 'string', $option(General::RELIGION)],
            'goldarah' => ['nullable', 'string', $option(General::BLOOD_TYPE)],
            'pendidikan' => ['nullable', 'string', 'max:50'],
            'lulusandari' => ['nullable', 'string', 'max:200'],
            'tahunlulus' => ['nullable', 'string', 'max:16'],
            'bpjstk' => ['nullable', 'array'],
            'bpjstk.*' => ['distinct', Rule::in(Employee::BPJSTK_PROGRAMS)],
            'nobpjstk' => ['nullable', 'string', 'max:50'],
            'bpjskesehatan' => ['required', 'boolean'],
            'nobpjskesehatan' => ['nullable', 'required_if_accepted:bpjskesehatan', 'string', 'max:50'],
            'kodeposisi' => ['nullable', 'string', 'max:100'],
            'statusbekerja' => ['required', Rule::in(Employee::WORK_STATUSES)],
            'tanggalterakhirbekerja' => [
                'exclude_unless:statusbekerja,RESIGN', 'nullable', 'date_format:Y-m-d', 'after_or_equal:tanggalmasuk',
            ],
            'periodepenggajian' => ['required', Rule::in(Employee::PAYROLL_PERIODS)],
            'kodecabang' => ['nullable', 'string', Rule::in(array_keys(Branch::choices($employee?->kodecabang)))],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'nik.regex' => 'NIK harus 16 digit angka, atau "-" jika dikosongkan.',
            'nokk.regex' => 'No. KK harus 16 digit angka, atau "-" jika dikosongkan.',
            'npwp.regex' => 'NPWP harus tepat 20 digit angka.',
            'nohp.regex' => 'No. HP harus nomor seluler Indonesia, misalnya 081234567890.',
        ];
    }

    /**
     * Data siap simpan. Kolom yang tidak berlaku selalu dikosongkan.
     *
     * @return array<string, mixed>
     */
    public function employeeData(): array
    {
        $validated = $this->validated();

        $data = array_merge(array_fill_keys(
            array_filter(array_keys($this->rules()), fn (string $field): bool => ! str_contains($field, '.')),
            null,
        ), $validated);

        $programs = array_intersect(Employee::BPJSTK_PROGRAMS, $validated['bpjstk'] ?? []);
        $lastWorkingDate = $data['tanggalterakhirbekerja'];

        $data['bpjstk'] = $programs === [] ? null : implode(',', $programs);
        $data['bpjskesehatan'] = $this->boolean('bpjskesehatan');
        $data['nobpjskesehatan'] = $data['bpjskesehatan'] ? $data['nobpjskesehatan'] : null;
        $data['tanggalberhentibekerja'] = is_string($lastWorkingDate)
            ? CarbonImmutable::parse($lastWorkingDate)->addDay()->toDateString()
            : null;
        $data['userid'] = $this->user()->auditName();

        return $data;
    }
}
