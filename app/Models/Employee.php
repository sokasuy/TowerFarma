<?php

namespace App\Models;

use Carbon\CarbonInterface;
use Database\Factories\EmployeeFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

/**
 * Tabel msemployee dipakai bersama aplikasi desktop. rid dan created_at diisi database.
 *
 * @property string $idk
 * @property string $nik
 * @property string $nama
 * @property string $jeniskelamin
 * @property CarbonInterface|null $tanggallahir
 * @property CarbonInterface $tanggalmasuk
 * @property string|null $bpjstk
 * @property bool $bpjskesehatan
 * @property string $statusbekerja
 * @property CarbonInterface|null $tanggalterakhirbekerja
 * @property CarbonInterface|null $tanggalberhentibekerja
 */
#[Fillable([
    'idk', 'nik', 'nama', 'jeniskelamin', 'alamat', 'tempatlahir', 'tanggallahir', 'tanggalmasuk',
    'npwp', 'namaberdasarnpwp', 'alamatberdasarnpwp', 'nokk', 'status', 'jumlahanak', 'nohp', 'email',
    'agama', 'goldarah', 'pendidikan', 'lulusandari', 'tahunlulus', 'bpjstk', 'nobpjstk',
    'bpjskesehatan', 'nobpjskesehatan', 'kodeposisi', 'statusbekerja', 'tanggalberhentibekerja',
    'tanggalterakhirbekerja', 'periodepenggajian', 'kodecabang', 'updated_at', 'userid',
])]
class Employee extends Model
{
    /** @use HasFactory<EmployeeFactory> */
    use HasFactory;

    public const BPJSTK_PROGRAMS = ['JHT', 'JP', 'JKK', 'JKM', 'JKP'];

    public const WORK_STATUSES = ['AKTIF', 'RESIGN'];

    public const PAYROLL_PERIODS = ['MINGGUAN', 'BULANAN'];

    protected $table = 'msemployee';

    protected $primaryKey = 'idk';

    protected $keyType = 'string';

    public $incrementing = false;

    public $timestamps = false;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'tanggallahir' => 'date',
            'tanggalmasuk' => 'date',
            'tanggalberhentibekerja' => 'date',
            'tanggalterakhirbekerja' => 'date',
            'bpjskesehatan' => 'boolean',
        ];
    }
}
