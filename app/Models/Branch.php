<?php

namespace App\Models;

use App\Concerns\HasActivePeriod;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;

/**
 * Tabel msbranch dipakai bersama aplikasi desktop. rid dan created_at diisi database.
 *
 * @property int $rid
 * @property string $kodecabang
 * @property string $namacabang
 * @property string|null $kota
 * @property string|null $provinsi
 * @property CarbonInterface|null $startdate
 * @property CarbonInterface|null $enddate
 */
#[Fillable([
    'kodecabang', 'namacabang', 'kota', 'provinsi', 'alamat', 'contactperson', 'telepon', 'email',
    'startdate', 'enddate', 'updated_at', 'userid',
])]
class Branch extends Model
{
    use HasActivePeriod;

    protected $table = 'msbranch';

    protected $primaryKey = 'rid';

    public $timestamps = false;

    /**
     * Cabang yang masih aktif, ditambah cabang yang sedang dipakai supaya tidak hilang saat disimpan.
     *
     * @return array<string, string> kodecabang => namacabang
     */
    public static function choices(?string $current = null): array
    {
        return static::query()
            ->where(fn ($query) => $query
                ->where(fn ($query) => $query->withinPeriod())
                ->when($current !== null, fn ($query) => $query->orWhere('kodecabang', $current)))
            ->orderBy('kodecabang')
            ->pluck('namacabang', 'kodecabang')
            ->all();
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return ['startdate' => 'date', 'enddate' => 'date'];
    }
}
