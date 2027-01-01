<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Tabel msbank dipakai bersama aplikasi desktop. rid dan created_at diisi database.
 *
 * @property int $rid
 * @property string $registryidbank
 * @property string $bankname
 * @property string $norekening
 * @property string|null $namapemilik
 * @property string $bankaccount
 * @property string|null $bankcharge
 */
#[Fillable(['registryidbank', 'bankname', 'norekening', 'namapemilik', 'bankaccount', 'bankcharge', 'updated_at', 'userid'])]
class Bank extends Model
{
    protected $table = 'msbank';

    protected $primaryKey = 'rid';

    public $timestamps = false;

    /**
     * Pemisah yang biasa diketik dibuang; hasilnya tetap string supaya nol di depan tidak hilang.
     */
    public static function accountDigits(string $accountNumber): string
    {
        return (string) preg_replace('/[\s.\-]/', '', $accountNumber);
    }

    /** Sudah dipakai transaksi (yang dibatalkan juga, karena jurnalnya ada). Tambahkan tabel transaksi baru di sini. */
    public function isUsed(): bool
    {
        return DB::table('trpayment')->where('registryidbank', $this->registryidbank)->exists();
    }

    public static function registryIdTaken(string $registryId): bool
    {
        return self::query()->whereRaw('lower(registryidbank) = ?', [Str::lower($registryId)])->exists();
    }

    /**
     * 3 digit depan + 3 digit belakang no rekening. Kosong kalau digitnya kurang dari 6.
     */
    public static function registryId(string $accountNumber): string
    {
        return strlen($accountNumber) < 6 ? '' : substr($accountNumber, 0, 3).substr($accountNumber, -3);
    }
}
