<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * Tabel msgeneral (daftar pilihan) milik aplikasi desktop; hanya dibaca.
 *
 * @property string $kategori
 * @property string|null $kode
 * @property string $keterangan
 */
class General extends Model
{
    public const GENDER = 'jenis kelamin';

    public const MARITAL_STATUS = 'status';

    public const RELIGION = 'agama';

    public const BLOOD_TYPE = 'gol darah';

    protected $table = 'msgeneral';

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
}
