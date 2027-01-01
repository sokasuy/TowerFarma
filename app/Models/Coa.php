<?php

namespace App\Models;

use Carbon\CarbonInterface;
use Closure;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;

/**
 * Tabel mscoa dipakai bersama aplikasi desktop. rid dan created_at diisi database.
 * Transaksi hanya boleh memakai akun bertipe DETAIL, bukan HEADER.
 *
 * @property string $noakun
 * @property string $namaakun
 * @property string $kelompok
 * @property string $tipe
 * @property string|null $keterangan
 * @property bool $debit
 * @property bool $kredit
 * @property bool $neraca
 * @property bool $labarugi
 * @property bool $discontinue
 * @property CarbonInterface|null $tgldiscontinue
 */
#[Fillable(['noakun', 'namaakun', 'kelompok', 'tipe', 'keterangan', 'debit', 'kredit', 'neraca', 'labarugi', 'discontinue', 'tgldiscontinue', 'updated_at', 'userid'])]
class Coa extends Model
{
    public const TYPES = ['HEADER', 'DETAIL'];

    public const BALANCES = ['DEBIT', 'KREDIT'];

    /** Form master yang menyimpan no akun. Form master baru yang memakai akun wajib didaftarkan di sini. */
    private const USED_BY = [
        'Master Item' => [Item::class, 'noakunpersediaan'],
        'Master Bank (akun bank)' => [Bank::class, 'bankaccount'],
        'Master Bank (akun bank charge)' => [Bank::class, 'bankcharge'],
    ];

    protected $table = 'mscoa';

    protected $primaryKey = 'noakun';

    protected $keyType = 'string';

    public $incrementing = false;

    public $timestamps = false;

    /**
     * Akun persediaan (kelompok ASET, nomor 13xx) selain HEADER dan discontinue, ditambah akun yang sedang dipakai.
     *
     * @return array<int|string, string> noakun => "noakun - namaakun"
     */
    public static function inventoryChoices(?string $current = null): array
    {
        $choices = static::query()
            ->where('kelompok', 'ASET')
            ->where('noakun', 'like', '13%')
            ->where('tipe', '!=', 'HEADER')
            ->where(fn ($query) => $query->where('discontinue', false)->orWhere('noakun', $current))
            ->orderBy('noakun')
            ->get()
            ->mapWithKeys(fn (Coa $coa): array => [$coa->noakun => "{$coa->noakun} - {$coa->namaakun}"])
            ->all();

        // Operator + mempertahankan key angka; spread akan menomorinya ulang.
        return $current === null ? $choices : $choices + [$current => $current];
    }

    /**
     * Akun bank di Master Bank: kelompok ASET nomor 11xx.
     *
     * @return array<int|string, string>
     */
    public static function bankChoices(?string $current = null): array
    {
        return self::transactionChoices(fn ($query) => $query->where('kelompok', 'ASET')->where('noakun', 'like', '11%'), array_filter([$current]));
    }

    /**
     * Akun biaya bank di Master Bank: untuk saat ini hanya 6502.
     *
     * @return array<int|string, string>
     */
    public static function bankChargeChoices(?string $current = null): array
    {
        return self::transactionChoices(fn ($query) => $query->where('noakun', '6502'), array_filter([$current]));
    }

    /**
     * Akun hutang pembelian: kelompok KEWAJIBAN.
     *
     * @return array<int|string, string>
     */
    public static function liabilityChoices(?string $current = null): array
    {
        return self::transactionChoices(fn ($query) => $query->where('kelompok', 'KEWAJIBAN'), array_filter([$current]));
    }

    /**
     * Akun distribusi pembelian: persediaan, beban operasional, non-operasional, dan HPP nomor 52xx,
     * hanya yang bersaldo default debit. Retur dan diskon (5202) diisi sebagai potongan faktur.
     *
     * @param  array<int, string>  $current
     * @return array<int|string, string>
     */
    public static function distributionChoices(array $current = []): array
    {
        return self::transactionChoices(fn ($query) => $query->where('debit', true)->where(fn ($query) => $query
            ->whereIn('kelompok', ['BEBAN OPERASIONAL', 'NON-OPERASIONAL'])
            ->orWhere(fn ($query) => $query->where('kelompok', 'ASET')->where('noakun', 'like', '13%'))
            ->orWhere(fn ($query) => $query->where('kelompok', 'HPP')->where('noakun', 'like', '52%'))), $current);
    }

    /**
     * Transaksi tidak memakai akun HEADER atau discontinue, kecuali yang sudah tersimpan.
     *
     * @param  array<int, string>  $current
     * @return array<int|string, string> noakun => "noakun - namaakun"
     */
    private static function transactionChoices(Closure $group, array $current): array
    {
        return static::query()
            ->where(fn ($query) => $query
                ->where(fn ($query) => $query->where($group)->where('tipe', '!=', 'HEADER')->where('discontinue', false))
                ->orWhereIn('noakun', $current))
            ->orderBy('noakun')
            ->get()
            ->mapWithKeys(fn (Coa $coa): array => [$coa->noakun => "{$coa->noakun} - {$coa->namaakun}"])
            ->all();
    }

    /**
     * @return list<string> nama form master yang sedang memakai akun ini
     */
    public function usedBy(): array
    {
        return array_keys(array_filter(
            self::USED_BY,
            fn (array $usage): bool => $usage[0]::query()->where($usage[1], $this->noakun)->exists(),
        ));
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'debit' => 'boolean', 'kredit' => 'boolean', 'neraca' => 'boolean', 'labarugi' => 'boolean',
            'discontinue' => 'boolean', 'tgldiscontinue' => 'date',
        ];
    }
}
