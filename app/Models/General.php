<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;

/**
 * Tabel msgeneral (daftar pilihan) dipakai bersama aplikasi desktop. rid dan created_at diisi database.
 *
 * @property int $rid
 * @property string $kategori
 * @property string|null $kode
 * @property string $keterangan
 */
#[Fillable(['kategori', 'kode', 'keterangan', 'updated_at', 'userid'])]
class General extends Model
{
    public const GENDER = 'jenis kelamin';

    public const MARITAL_STATUS = 'status';

    public const RELIGION = 'agama';

    public const BLOOD_TYPE = 'gol darah';

    public const CITY = 'kota';

    public const PROVINCE = 'provinsi';

    public const ACCOUNT_GROUP = 'kelompok coa';

    public const ITEM_TYPE = 'tipe item';

    public const ITEM_CATEGORY = 'kategori item';

    public const ITEM_KIND = 'jenis item';

    public const UNIT = 'satuan';

    public const BANK = 'bank & kas';

    protected $table = 'msgeneral';

    protected $primaryKey = 'rid';

    public $timestamps = false;

    /**
     * @return list<string>
     */
    public static function options(string $category): array
    {
        return array_values(static::query()
            ->where('kategori', $category)
            ->orderBy('rid')
            ->orderBy('keterangan')
            ->get()
            ->map(fn (General $general): string => $general->keterangan)
            ->all());
    }

    /**
     * Untuk pilihan yang menampilkan keterangan tetapi menyimpan kode. Nilai tersimpan selalu ikut.
     *
     * @return array<string, string> kode => keterangan
     */
    public static function codes(string $category, ?string $current = null): array
    {
        $codes = static::query()
            ->where('kategori', $category)
            ->whereNotNull('kode')
            ->orderBy('rid')
            ->orderBy('keterangan')
            ->pluck('keterangan', 'kode')
            ->all();

        return $current === null ? $codes : $codes + [$current => $current];
    }
}
