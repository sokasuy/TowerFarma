<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;

/**
 * Tabel msconversionunit: qtyasal satuanasal = qtytujuan satuantujuan. Setiap pasangan disimpan dua arah;
 * baris dengan rid lebih kecil adalah arah yang diketik user.
 *
 * @property int $rid
 * @property string $kodeitem
 * @property string $qtyasal
 * @property string $satuanasal
 * @property string $qtytujuan
 * @property string $satuantujuan
 */
#[Fillable(['kodeitem', 'qtyasal', 'satuanasal', 'qtytujuan', 'satuantujuan', 'updated_at', 'userid'])]
class UnitConversion extends Model
{
    protected $table = 'msconversionunit';

    protected $primaryKey = 'rid';

    public $timestamps = false;

    /**
     * Pengali dari satuan ke satuan utama item sebagai [kali, bagi]; null kalau tidak ada konversi langsung.
     * Memakai baris yang diketik user (rid terkecil); baris kebalikannya sudah dibulatkan 4 desimal.
     *
     * @return array{string, string}|null
     */
    public static function factorToMainUnit(string $item, string $unit): ?array
    {
        $main = ItemUnit::query()->where('kodeitem', $item)->where('utama', true)->value('satuan');

        if ($main === null || $main === $unit) {
            return $main === null ? null : ['1', '1'];
        }

        $row = static::query()->where('kodeitem', $item)
            ->whereIn('satuanasal', [$unit, $main])->whereIn('satuantujuan', [$unit, $main])
            ->orderBy('rid')->first();

        if ($row === null) {
            return null;
        }

        return $row->satuanasal === $unit
            ? [(string) $row->qtytujuan, (string) $row->qtyasal]
            : [(string) $row->qtyasal, (string) $row->qtytujuan];
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return ['qtyasal' => 'decimal:4', 'qtytujuan' => 'decimal:4'];
    }
}
