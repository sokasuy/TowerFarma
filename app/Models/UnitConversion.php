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
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return ['qtyasal' => 'decimal:4', 'qtytujuan' => 'decimal:4'];
    }
}
