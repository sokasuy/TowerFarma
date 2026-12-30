<?php

namespace App\Models;

use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;

/**
 * Tabel trperiodstatus dipakai bersama aplikasi desktop. Baris dibuat oleh transaksi (lihat OpenPeriod).
 * Kunci di database adalah (trxsource, periodname); Eloquent memakai rid.
 *
 * @property int $rid
 * @property string $trxsource
 * @property string $periodname
 * @property CarbonInterface $perioddatestart
 * @property CarbonInterface $perioddateend
 * @property string $periodstatus
 */
#[Fillable(['periodstatus', 'updated_at', 'userid'])]
class PeriodStatus extends Model
{
    public const STATUSES = ['OPEN', 'CLOSED'];

    protected $table = 'trperiodstatus';

    protected $primaryKey = 'rid';

    public $timestamps = false;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return ['perioddatestart' => 'date', 'perioddateend' => 'date'];
    }
}
