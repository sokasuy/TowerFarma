<?php

namespace App\Models;

use Brick\Math\BigDecimal;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Facades\DB;

/**
 * Tabel trpayment dipakai bersama aplikasi desktop. rid dan created_at diisi database.
 * Detail terhubung lewat nopembayaran; trpaymentdetail.nominalfaktur = nominal yang dipotongkan ke faktur itu.
 * Sisa pembayaran (kelebihan bayar) = nominalpembayaran - jumlah detail - nominalkerugian.
 *
 * @property int $rid
 * @property string $nopembayaran
 * @property CarbonInterface $tglpembayaran
 * @property string $registryidbank
 * @property string $kodesupplier
 * @property string $nominalpembayaran
 * @property string|null $nominalkerugian
 * @property CarbonInterface|null $tglkerugian
 * @property bool $cancel
 * @property CarbonInterface|null $tglcancel
 * @property string|null $keterangancancel
 */
#[Fillable(['nopembayaran', 'tglpembayaran', 'registryidbank', 'kodesupplier', 'nominalpembayaran', 'nominalkerugian', 'tglkerugian', 'cancel', 'tglcancel', 'keterangancancel', 'updated_at', 'userid'])]
class Payment extends Model
{
    protected $table = 'trpayment';

    protected $primaryKey = 'rid';

    public $timestamps = false;

    /** Potongan yang masih berlaku; yang dibatalkan hanya tinggal sebagai riwayat. */
    public function details(): Builder
    {
        return $this->allDetails()->where('cancel', false);
    }

    public function hasCancelledLines(): bool
    {
        return $this->allDetails()->where('cancel', true)->exists();
    }

    private function allDetails(): Builder
    {
        return DB::table('trpaymentdetail')->where('nopembayaran', $this->nopembayaran)->orderBy('rid');
    }

    /** Kelebihan bayar yang belum dipotongkan ke faktur atau dihapus sebagai kerugian. */
    public function leftover(): BigDecimal
    {
        if ($this->cancel) {
            return BigDecimal::zero();
        }

        return $this->details()->pluck('nominalfaktur')->reduce(
            fn (BigDecimal $left, mixed $amount): BigDecimal => $left->minus((string) $amount),
            BigDecimal::of((string) $this->nominalpembayaran)->minus((string) ($this->nominalkerugian ?? 0)),
        );
    }

    /**
     * Tanggal paling akhir yang sudah dipakai jurnal pembayaran ini (bayar, pelunasan, kerugian, batal potongan).
     */
    public function lastActivityDate(): string
    {
        return max(
            $this->tglpembayaran->toDateString(),
            substr((string) $this->allDetails()->max('tglpelunasanfaktur'), 0, 10),
            substr((string) $this->allDetails()->max('tglcancel'), 0, 10),
            (string) $this->tglkerugian?->toDateString(),
        );
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return ['tglpembayaran' => 'date', 'tglkerugian' => 'date', 'cancel' => 'boolean', 'tglcancel' => 'date'];
    }
}
