<?php

namespace App\Models;

use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Tabel msitem dipakai bersama aplikasi desktop. rid dan created_at diisi database.
 *
 * @property string $kodeitem
 * @property string $namaitem
 * @property string $kodetipe
 * @property string $kodekategori
 * @property string $kodejenis
 * @property bool $stockable
 * @property bool $discontinue
 * @property CarbonInterface|null $tgldiscontinue
 * @property string|null $noakunpersediaan
 */
#[Fillable([
    'kodeitem', 'namaitem', 'kodetipe', 'kodekategori', 'kodejenis', 'stockable', 'discontinue',
    'tgldiscontinue', 'noakunpersediaan', 'updated_at', 'userid',
])]
class Item extends Model
{
    protected $table = 'msitem';

    protected $primaryKey = 'kodeitem';

    protected $keyType = 'string';

    public $incrementing = false;

    public $timestamps = false;

    /**
     * Kode item: semua huruf konsonan dan angka dari nama, tanpa spasi atau tanda baca.
     */
    public static function codeFrom(string $name): string
    {
        return (string) preg_replace('/[^B-DF-HJ-NP-TV-Z0-9]/', '', Str::upper($name));
    }

    /**
     * @return HasMany<ItemUnit, $this>
     */
    public function units(): HasMany
    {
        return $this->hasMany(ItemUnit::class, 'kodeitem', 'kodeitem')->orderBy('rid');
    }

    /**
     * @return HasMany<UnitConversion, $this>
     */
    public function conversions(): HasMany
    {
        return $this->hasMany(UnitConversion::class, 'kodeitem', 'kodeitem')->orderBy('rid');
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return ['stockable' => 'boolean', 'discontinue' => 'boolean', 'tgldiscontinue' => 'date'];
    }

    /** Jumlah semua pergerakan stok (termasuk stok awal) tidak 0. */
    public function hasStock(): bool
    {
        return round((float) DB::table('trtransactionmaterial')->where('kodeitem', $this->kodeitem)
            ->selectRaw('sum(qty * qtyfactor) as qty')->value('qty'), 2) != 0;
    }

    /**
     * @return Collection<int, \stdClass> baris msitemexpirydate yang tidak di-cancel, paling dekat expired dulu
     */
    public function activeExpiries(): Collection
    {
        return DB::table('msitemexpirydate')->where('kodeitem', $this->kodeitem)
            ->where(fn ($query) => $query->where('cancelled', false)->orWhereNull('cancelled'))
            ->orderBy('tglexpired')->orderBy('nofaktur')->get(['tglexpired', 'nofaktur']);
    }
}
