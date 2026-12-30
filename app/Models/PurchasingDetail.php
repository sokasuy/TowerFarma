<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;

/**
 * Tabel trpurchasingdetail dipakai bersama aplikasi desktop. rid dan created_at diisi database.
 *
 * @property int $rid
 * @property string $nofaktur
 * @property string $kodeitem
 * @property string $namaitem
 * @property string $qty
 * @property string $satuan
 * @property bool $stockable
 * @property string $harga
 * @property string $total
 * @property string|null $namapabrik
 * @property string|null $tglexpired Y-m-d
 * @property string $noakundistribusi
 * @property string|null $keterangan
 */
#[Fillable(['nofaktur', 'kodeitem', 'namaitem', 'qty', 'satuan', 'stockable', 'harga', 'total', 'namapabrik', 'tglexpired', 'noakundistribusi', 'keterangan', 'updated_at', 'userid'])]
class PurchasingDetail extends Model
{
    protected $table = 'trpurchasingdetail';

    protected $primaryKey = 'rid';

    public $timestamps = false;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return ['stockable' => 'boolean'];
    }
}
