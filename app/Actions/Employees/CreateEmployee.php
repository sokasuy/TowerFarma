<?php

namespace App\Actions\Employees;

use App\Models\Employee;
use Carbon\CarbonImmutable;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class CreateEmployee
{
    private const MAX_ATTEMPTS = 5;

    /**
     * IDK: kode jenis kelamin (1) + tanggal masuk YYMMDD (6) + nomor urut mulai 0000 (4).
     * Nomor urut dihitung per 7 digit pertama.
     *
     * @param  array<string, mixed>  $data
     */
    public function handle(array $data, string $genderCode): Employee
    {
        $prefix = $genderCode.CarbonImmutable::parse($data['tanggalmasuk'])->format('ymd');

        for ($attempt = 1; ; $attempt++) {
            $last = Employee::query()->where('idk', 'like', $prefix.'____')->max('idk');
            $number = $last === null ? 0 : (int) substr((string) $last, -4) + 1;

            if ($number > 9999) {
                throw ValidationException::withMessages(['tanggalmasuk' => 'Nomor urut IDK untuk tanggal ini sudah habis.']);
            }

            try {
                return DB::transaction(fn (): Employee => Employee::create([
                    ...$data,
                    'idk' => $prefix.str_pad((string) $number, 4, '0', STR_PAD_LEFT),
                ]));
            } catch (UniqueConstraintViolationException $exception) {
                // Nomor yang sama baru saja dipakai proses lain (misalnya aplikasi desktop).
                if ($attempt >= self::MAX_ATTEMPTS) {
                    throw $exception;
                }
            }
        }
    }
}
