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

    /** Sudah ada transaksi atau HPP, termasuk yang dibatalkan. Tabel transaksi baru ditambahkan di sini. */
    public function isUsed(): bool
    {
        foreach (['trpurchasingdetail', 'trtransactionmaterial', 'trhpp', 'trhppdetail'] as $table) {
            if (DB::table($table)->where('kodeitem', $this->kodeitem)->exists()) {
                return true;
            }
        }

        return false;
    }

    /**
     * Satuan yang sudah dipakai baris transaksi, termasuk yang dibatalkan. Tabel transaksi baru ditambahkan di sini.
     *
     * @return list<string>
     */
    public function usedUnits(): array
    {
        return array_values(DB::table('trpurchasingdetail')->where('kodeitem', $this->kodeitem)->distinct()->pluck('satuan')->all());
    }

    public function mainUnit(): ?string
    {
        return $this->units()->where('utama', true)->value('satuan');
    }

    /**
     * Perubahan yang ditolak karena item sudah punya stok atau transaksi. Dipakai saat validasi dan diulang
     * di dalam antrean transaksi saat menyimpan.
     *
     * @param  array<int|string, array<string, mixed>>  $units
     * @return array<string, string> kolom => pesan
     */
    public function lockedChanges(array $units, string $mainKey, bool $stockable): array
    {
        $errors = [];

        if ($this->stockable && ! $stockable && $this->hasStock()) {
            $errors['stockable'] = 'Item ini masih punya stok, jadi tidak bisa diubah menjadi non-stockable.';
        }

        $main = $this->mainUnit();

        if ($main !== null && ($units[$mainKey]['satuan'] ?? null) !== $main && $this->isUsed()) {
            $errors['utama'] = "Satuan utama {$main} tidak bisa diganti karena item ini sudah punya transaksi.";
        }

        // Diganti nama = satuan lama hilang, jadi satu pemeriksaan untuk ubah dan hapus.
        $removed = array_diff(array_intersect($this->usedUnits(), $this->units()->pluck('satuan')->all()), array_column($units, 'satuan'));

        if ($removed !== []) {
            $errors['units'] = 'Satuan '.implode(', ', $removed).' sudah dipakai transaksi, jadi tidak bisa diganti atau dihapus.';
        }

        return $errors;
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
