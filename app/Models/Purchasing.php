<?php

namespace App\Models;

use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\DB;

/**
 * Tabel trpurchasing dipakai bersama aplikasi desktop. rid dan created_at diisi database.
 * Detail dan hutang terhubung lewat nofaktur, jadi nofaktur unik dan tidak bisa diubah.
 *
 * @property int $rid
 * @property string $nofaktur
 * @property CarbonInterface $tglfaktur
 * @property string $nominalfaktur
 * @property string $kodesupplier
 * @property string $kodecabang
 * @property string $kodegudang
 * @property string|null $keterangan
 * @property string $noakun
 * @property string $potongan
 * @property bool $cancel
 * @property CarbonInterface|null $tglcancel
 * @property string|null $keterangancancel
 */
#[Fillable(['nofaktur', 'tglfaktur', 'nominalfaktur', 'kodesupplier', 'kodecabang', 'kodegudang', 'keterangan', 'noakun', 'potongan', 'cancel', 'tglcancel', 'keterangancancel', 'updated_at', 'userid'])]
class Purchasing extends Model
{
    protected $table = 'trpurchasing';

    protected $primaryKey = 'rid';

    public $timestamps = false;

    /**
     * @return HasMany<PurchasingDetail, $this>
     */
    public function details(): HasMany
    {
        return $this->hasMany(PurchasingDetail::class, 'nofaktur', 'nofaktur')->orderBy('rid');
    }

    /** Pernah dibayar, termasuk yang potongan atau pembayarannya sudah dibatalkan: jurnalnya tetap ada. */
    public function hasPaymentHistory(): bool
    {
        return DB::table('trpaymentdetail')->where('nofaktur', $this->nofaktur)->exists();
    }

    /**
     * Sudah dibayar, penuh atau sebagian.
     */
    public function isPaid(): bool
    {
        return (float) DB::table('trhutang')->where('nofaktur', $this->nofaktur)->value('nominalbayar') > 0;
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return ['tglfaktur' => 'date', 'cancel' => 'boolean', 'tglcancel' => 'date'];
    }
}
