<?php

namespace App\Actions\Journal;

use App\Models\Coa;
use Brick\Math\BigDecimal;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Jurnal (trjournal, trjournaldetail), dipakai semua transaksi.
 * Panggil di dalam antrean dan transaksi database yang sama dengan penyimpanannya.
 */
class Journal
{
    /**
     * Buat jurnal, atau ganti baris jurnal yang nomornya sudah ada. Sisi debit/kredit mengikuti
     * saldo default akun di mscoa; nilai negatif (saldo berkurang) masuk ke sisi sebaliknya. Baris bernilai 0 dilewati; jurnal tanpa baris dihapus.
     *
     * @param  list<array{noakun: string, amount: BigDecimal, notransaksi: string, deskripsitransaksi: string, trxsource: string, trxsourcetable: string, trxsourcetablerid: int}>  $rows
     */
    public function write(?string $number, string $date, array $rows, string $userid): void
    {
        $rows = array_values(array_filter($rows, fn (array $row): bool => ! $row['amount']->isZero()));
        $accounts = Coa::query()->whereIn('noakun', array_column($rows, 'noakun'))->get()->keyBy('noakun');
        $debit = $credit = BigDecimal::zero();
        $lines = [];

        foreach ($rows as $row) {
            ['noakun' => $code, 'amount' => $amount] = $row;
            $account = $accounts->get($code);

            if (! $account || $account->debit === $account->kredit) {
                throw ValidationException::withMessages(['lines' => "Akun {$code} belum punya saldo default debit atau kredit di Master COA."]);
            }

            $isDebit = $amount->isNegative() ? $account->kredit : $account->debit;
            $amount = $amount->abs();
            $debit = $isDebit ? $debit->plus($amount) : $debit;
            $credit = $isDebit ? $credit : $credit->plus($amount);

            unset($row['amount']);
            $lines[] = [
                ...$row,
                'debit' => (string) ($isDebit ? $amount : BigDecimal::zero()),
                'kredit' => (string) ($isDebit ? BigDecimal::zero() : $amount),
                'journaldate' => $date,
                'tgltransaksi' => $date,
                'userid' => $userid,
            ];
        }

        if (! $debit->isEqualTo($credit)) {
            $wrong = $accounts->filter(fn (Coa $account): bool => $account->kredit)->keys()->implode(', ');

            throw ValidationException::withMessages([
                'lines' => "Jurnal tidak seimbang (debit {$debit}, kredit {$credit}). Periksa saldo default akun di Master COA; akun bersaldo kredit: {$wrong}.",
            ]);
        }

        if ($number !== null) {
            DB::table('trjournaldetail')->where('journalno', $number)->delete();
        }

        if ($lines === []) {
            DB::table('trjournal')->where('journalno', $number)->delete();

            return;
        }

        if ($number === null) {
            $number = $this->nextNumber($date);
            DB::table('trjournal')->insert(['journalno' => $number, 'journaldate' => $date, 'userid' => $userid]);
        } else {
            DB::table('trjournal')->where('journalno', $number)
                ->update(['journaldate' => $date, 'userid' => $userid, 'updated_at' => DB::raw('CURRENT_TIMESTAMP')]);
        }

        DB::table('trjournaldetail')->insert(array_map(fn (array $line): array => ['journalno' => $number, ...$line], $lines));
    }

    /** Jurnal balik: baris asal disalin dengan debit dan kredit ditukar. */
    public function reverse(string $number, string $date, string $userid): void
    {
        $rows = DB::table('trjournaldetail')->where('journalno', $number)->orderBy('rid')->get();
        $reversal = $this->nextNumber($date);

        DB::table('trjournal')->insert(['journalno' => $reversal, 'journaldate' => $date, 'userid' => $userid]);
        DB::table('trjournaldetail')->insert($rows->map(fn (object $row): array => [
            'journalno' => $reversal,
            'journaldate' => $date,
            'tgltransaksi' => $date,
            'noakun' => $row->noakun,
            'notransaksi' => $row->notransaksi,
            'deskripsitransaksi' => mb_substr("CANCELLATION-{$row->deskripsitransaksi}", 0, 255),
            'debit' => $row->kredit,
            'kredit' => $row->debit,
            'trxsource' => $row->trxsource,
            'trxsourcetable' => $row->trxsourcetable,
            'trxsourcetablerid' => $row->trxsourcetablerid,
            'userid' => $userid,
        ])->all());
    }

    /** JE + yymmdd tanggal jurnal + 4 digit urut yang mulai lagi tiap tanggal. */
    private function nextNumber(string $date): string
    {
        $prefix = 'JE'.CarbonImmutable::parse($date)->format('ymd');

        $last = DB::table('trjournal')->where('journalno', 'like', "{$prefix}%")->pluck('journalno')
            ->map(fn (string $number): string => substr($number, strlen($prefix)))
            ->filter(fn (string $suffix): bool => strlen($suffix) === 4 && ctype_digit($suffix))
            ->max();

        if ((int) $last >= 9999) {
            throw ValidationException::withMessages(['lines' => 'Nomor jurnal tanggal ini sudah habis (9999).']);
        }

        return $prefix.sprintf('%04d', (int) $last + 1);
    }
}
