<?php

namespace App\Actions\Hpp;

use Brick\Math\BigDecimal;
use Brick\Math\RoundingMode;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;

/**
 * HPP bulanan per item (trhpp). Setiap item yang sudah punya HPP mendapat satu baris per bulan sampai
 * bulan berjalan; periode yang CLOSED langsung membentuk baris bulan berikutnya.
 * Dipanggil di dalam antrean 'save-transaction' dan satu transaksi database.
 */
class MonthlyHpp
{
    /** Form yang penutupan periodenya membentuk HPP bulan berikutnya. */
    public const PERIOD_SOURCE = 'FormPembelian';

    /**
     * Hitung ulang item yang berubah sampai bulan terakhir, lalu lengkapi baris item lain.
     *
     * @param  array<string, array{string, string, CarbonImmutable}>  $affected  kodeitem, periodname, tanggal di bulan itu
     */
    public function update(array $affected, string $userid): void
    {
        $changed = [];

        foreach ($affected as [$code, , $day]) {
            $month = $day->startOfMonth();
            $changed[$code] = isset($changed[$code]) ? $month->min($changed[$code]) : $month;
        }

        $target = $this->target();

        // Bulan paling lama dulu: HPP sebuah bulan menjadi HPP awal bulan sesudahnya.
        foreach ($changed as $code => $month) {
            for ($last = $target?->max($month) ?? $month; $month <= $last; $month = $month->addMonth()) {
                $this->recalculate((string) $code, $month, $userid);
            }
        }

        $this->carryForward($target, $userid);
    }

    /** Bulan terakhir yang harus punya baris: periode terbaru, atau bulan sesudah periode CLOSED terbaru. */
    private function target(): ?CarbonImmutable
    {
        $periods = DB::table('trperiodstatus')->where('trxsource', self::PERIOD_SOURCE);
        $latest = $periods->clone()->max('perioddatestart');
        $closed = $periods->clone()->where('periodstatus', 'CLOSED')->max('perioddatestart');

        $months = array_filter([
            DB::table('trhpp')->max('periodstart'),
            $latest,
            $closed === null ? null : CarbonImmutable::parse($closed)->addMonth()->toDateString(),
        ]);

        return $months === [] ? null : CarbonImmutable::parse(max($months))->startOfMonth();
    }

    /** Salin HPP bulan sebelumnya untuk item yang belum punya baris, bulan demi bulan. Baris yang ada tidak diubah. */
    private function carryForward(?CarbonImmutable $target, string $userid): void
    {
        $first = DB::table('trhpp')->min('periodstart');

        if ($target === null || $first === null) {
            return;
        }

        for ($month = CarbonImmutable::parse($first)->startOfMonth()->addMonth(); $month <= $target; $month = $month->addMonth()) {
            $rows = DB::table('trhpp as previous')
                ->whereDate('previous.periodstart', $month->subMonth()->toDateString())
                ->whereNotExists(fn ($query) => $query->from('trhpp as current')
                    ->whereColumn('current.kodeitem', 'previous.kodeitem')
                    ->whereDate('current.periodstart', $month->toDateString()))
                ->get(['kodeitem', 'hpp']);

            foreach ($rows->chunk(500) as $chunk) {
                DB::table('trhpp')->insert($chunk->map(fn (object $row): array => $this->row($row->kodeitem, $month, (string) $row->hpp, $userid))->values()->all());
            }
        }
    }

    /**
     * HPP bulan = (stok awal x HPP sebelumnya + nilai masuk bulan itu) / (stok awal + qty masuk).
     * Bulan tanpa pembelian memakai HPP sebelumnya. Dipakai juga form HPP untuk pembuktian hitungan.
     *
     * @return array{previous: ?\stdClass, openingQty: BigDecimal, count: int, qty: BigDecimal, total: BigDecimal, hpp: BigDecimal}
     */
    public function calculate(string $code, CarbonImmutable $month): array
    {
        $start = $month->toDateString();
        $detail = DB::table('trhppdetail')->where('kodeitem', $code)->where('periodname', strtoupper($month->format('M-y')))
            ->selectRaw('count(*) as jumlah, sum(total) as total, sum(qty) as qty')->first();
        $previous = DB::table('trhpp')->where('kodeitem', $code)->whereDate('periodstart', '<', $start)
            ->orderByDesc('periodstart')->first(['periodname', 'hpp']);
        $stock = BigDecimal::zero();

        if ($previous !== null) {
            $stock = BigDecimal::of((string) (DB::table('trtransactionmaterial')->where('kodeitem', $code)
                ->whereDate('tanggal', '<', $start)->selectRaw('sum(qty * qtyfactor) as qty')->value('qty') ?? 0));

            if ($stock->isNegative()) {
                $stock = BigDecimal::zero();
            }
        }

        $opening = BigDecimal::of((string) ($previous->hpp ?? 0));
        $average = $opening->toScale(2, RoundingMode::HalfUp);
        $quantity = BigDecimal::of((string) ($detail->qty ?? 0));
        $total = BigDecimal::of((string) ($detail->total ?? 0));

        if ((int) $detail->jumlah > 0) {
            $allQuantity = $stock->plus($quantity);
            $allTotal = $stock->multipliedBy($opening)->plus($total);

            // Cancel bisa menghabiskan qty atau nilai kalau stoknya sudah terpakai: HPP sebelumnya dipertahankan.
            if ($allQuantity->isPositive() && ! $allTotal->isNegative()) {
                $average = $allTotal->dividedBy($allQuantity, 2, RoundingMode::HalfUp);
            }
        }

        return ['previous' => $previous, 'openingQty' => $stock, 'count' => (int) $detail->jumlah, 'qty' => $quantity, 'total' => $total, 'hpp' => $average];
    }

    private function recalculate(string $code, CarbonImmutable $month, string $userid): void
    {
        $calculation = $this->calculate($code, $month);
        $hpp = DB::table('trhpp')->where('kodeitem', $code)->where('periodname', strtoupper($month->format('M-y')));

        if ($calculation['count'] === 0 && $calculation['previous'] === null) {
            $hpp->delete();

            return;
        }

        $average = (string) $calculation['hpp'];

        if ($hpp->exists()) {
            $hpp->update(['hpp' => $average, 'userid' => $userid, 'updated_at' => DB::raw('CURRENT_TIMESTAMP')]);

            return;
        }

        DB::table('trhpp')->insert($this->row($code, $month, $average, $userid));
    }

    /**
     * @return array{kodeitem: string, periodname: string, periodstart: string, periodend: string, hpp: string, userid: string}
     */
    private function row(string $code, CarbonImmutable $month, string $hpp, string $userid): array
    {
        return [
            'kodeitem' => $code,
            'periodname' => strtoupper($month->format('M-y')),
            'periodstart' => $month->toDateString(),
            'periodend' => $month->endOfMonth()->toDateString(),
            'hpp' => $hpp,
            'userid' => $userid,
        ];
    }
}
