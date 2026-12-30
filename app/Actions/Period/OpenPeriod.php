<?php

namespace App\Actions\Period;

use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Status periode per sumber transaksi (trperiodstatus), dipakai semua transaksi.
 * handle() dipanggil di dalam antrean dan transaksi database yang sama dengan penyimpanannya.
 */
class OpenPeriod
{
    /**
     * Tolak tanggal di periode CLOSED. Periode yang belum ada dibuat OPEN. Setiap penyimpanan menutup
     * periode sebelumnya pada sumber yang sama, termasuk yang sudah dibuka kembali.
     */
    public function handle(string $source, string $date, string $userid, string $errorKey): void
    {
        $this->assertOpen($source, $date, $errorKey);

        if (! $this->exists($source, $date)) {
            $this->create($source, $date, 'OPEN', $userid);
        }

        DB::table('trperiodstatus')->where('trxsource', $source)->where('periodstatus', 'OPEN')
            ->whereDate('perioddatestart', '<', CarbonImmutable::parse($date)->startOfMonth()->toDateString())
            ->update(['periodstatus' => 'CLOSED', 'userid' => $userid, 'updated_at' => DB::raw('CURRENT_TIMESTAMP')]);
    }

    /**
     * Bulan lama yang belum punya baris, padahal bulan sesudahnya sudah ada transaksi, dibuat CLOSED.
     * Panggil sebelum transaksi database: barisnya harus tetap ada walaupun penyimpanannya ditolak.
     */
    public function register(string $source, string $date, string $userid): void
    {
        $monthEnd = CarbonImmutable::parse($date)->endOfMonth()->toDateString();

        if (! $this->exists($source, $date) && $this->laterActivity($monthEnd) !== []) {
            $this->create($source, $date, 'CLOSED', $userid);
        }
    }

    /**
     * Transaksi sesudah tanggal itu yang HPP-nya sudah memakai periode sebelumnya: faktur pembelian yang
     * tidak dibatalkan, dan stok yang tidak net 0 dalam satu bulan (cancel di bulan yang sama net 0).
     *
     * @return list<string> paling banyak 5 faktur, ditambah bulan yang punya baris stok
     */
    public function laterActivity(string $date): array
    {
        $invoices = DB::table('trpurchasing')->where('cancel', false)->whereDate('tglfaktur', '>', $date)
            ->orderBy('tglfaktur')->limit(5)->pluck('nofaktur');
        // Per baris sumber per bulan: cancel di bulan lain tetap terhitung walaupun totalnya 0.
        $months = DB::table('trtransactionmaterial')->whereDate('tanggal', '>', $date)->orderBy('tanggal')
            ->get(['tanggal', 'trxsourcetable', 'trxsourcetablerid', 'qty', 'qtyfactor'])
            ->groupBy(fn (object $row): string => "{$this->name($row->tanggal)}|{$row->trxsourcetable}|{$row->trxsourcetablerid}")
            ->filter(fn ($rows): bool => round($rows->sum(fn (object $row): float => $row->qty * $row->qtyfactor), 2) != 0)
            ->map(fn ($rows): string => 'stok '.$this->name($rows->first()->tanggal))->unique();

        return array_values([...$invoices->all(), ...$months->all()]);
    }

    private function exists(string $source, string $date): bool
    {
        return DB::table('trperiodstatus')->where('trxsource', $source)->where('periodname', $this->name($date))->exists();
    }

    private function create(string $source, string $date, string $status, string $userid): void
    {
        $day = CarbonImmutable::parse($date);

        DB::table('trperiodstatus')->insert([
            'trxsource' => $source,
            'periodname' => $this->name($date),
            'perioddatestart' => $day->startOfMonth()->toDateString(),
            'perioddateend' => $day->endOfMonth()->toDateString(),
            'periodstatus' => $status,
            'userid' => $userid,
        ]);
    }

    public function assertOpen(string $source, string $date, string $errorKey): void
    {
        if ($this->isClosed($source, $date)) {
            throw ValidationException::withMessages([$errorKey => "Periode {$this->name($date)} sudah CLOSED."]);
        }
    }

    public function isClosed(string $source, string $date): bool
    {
        return in_array($this->name($date), $this->names($source, 'CLOSED'), true);
    }

    /**
     * @return list<string> nama periode berstatus itu, urut dari yang paling lama
     */
    public function names(string $source, string $status, ?string $from = null): array
    {
        return array_values(DB::table('trperiodstatus')->where('trxsource', $source)->where('periodstatus', $status)
            ->when($from, fn ($query) => $query->whereDate('perioddateend', '>=', $from))
            ->orderBy('perioddatestart')->pluck('periodname')->all());
    }

    /** Akhir periode OPEN paling baru; null kalau belum ada. */
    public function latestOpenEnd(string $source): ?string
    {
        $end = DB::table('trperiodstatus')->where('trxsource', $source)->where('periodstatus', 'OPEN')->max('perioddateend');

        return $end === null ? null : substr((string) $end, 0, 10);
    }

    public function name(string $date): string
    {
        return strtoupper(CarbonImmutable::parse($date)->format('M-y'));
    }
}
