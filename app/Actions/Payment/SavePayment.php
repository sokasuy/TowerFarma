<?php

namespace App\Actions\Payment;

use App\Actions\Journal\Journal;
use App\Actions\Period\OpenPeriod;
use App\Models\Bank;
use App\Models\Payment;
use App\Models\Purchasing;
use App\Models\Supplier;
use Brick\Math\BigDecimal;
use Carbon\CarbonImmutable;
use Closure;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class SavePayment
{
    /** Nama form sumber untuk kolom trxsource. */
    public const SOURCE = 'FormPembayaran';

    /** Kelebihan bayar ke supplier, dan kerugian kalau sisanya dihapus. */
    private const OVERPAYMENT_ACCOUNT = '1203';

    private const LOSS_ACCOUNT = '7203';

    public function __construct(private Journal $journal, private OpenPeriod $openPeriod) {}

    /**
     * Simpan pembayaran beserta pelunasan hutang, jurnal, dan status periodenya.
     *
     * @param  array{tglpembayaran: string, registryidbank: string, kodesupplier: string, nominalpembayaran: int|float|string, userid: string}  $data
     * @param  array<int|string, array{nofaktur: string, nominal: int|float|string, tglpelunasan?: string|null}>  $lines
     */
    public function handle(?Payment $payment, array $data, array $lines): Payment
    {
        $dates = $this->dates($data['tglpembayaran'], $lines);

        return $this->queued(['tglpembayaran' => $data['tglpembayaran'], ...$dates], $data['userid'], fn (): Payment => $this->save($payment, $data, $lines));
    }

    /**
     * Potongkan sisa pembayaran ke faktur lain. Pembayaran asal tidak diubah, jadi boleh walaupun
     * periodenya sudah CLOSED; hanya tanggal pelunasan yang harus di periode OPEN.
     *
     * @param  array<int|string, array{nofaktur: string, nominal: int|float|string, tglpelunasan: string}>  $lines
     */
    public function allocate(Payment $payment, array $lines, string $userid): void
    {
        $this->queued($this->dates(null, $lines), $userid, function () use ($payment, $lines, $userid): Payment {
            $payment = $this->locked($payment);
            $left = $payment->leftover();
            $paid = $this->addLines($payment->nopembayaran, $payment->kodesupplier, $payment->tglpembayaran->toDateString(), $lines, $userid);

            if ($this->total($paid)->isGreaterThan($left)) {
                throw ValidationException::withMessages(['lines' => 'Total melebihi sisa pembayaran ('.$this->money($left).').']);
            }

            $this->writeSettlements($payment, $paid, $userid);
            $this->assertOverpaymentAvailable($payment, 'lines');
            $payment->fill(['userid' => $userid, 'updated_at' => DB::raw('CURRENT_TIMESTAMP')])->save();

            return $payment;
        });
    }

    /** Seluruh sisa pembayaran dianggap kerugian: jurnal 7203 debit, 1203 kredit. */
    public function writeOff(Payment $payment, string $date, string $userid): void
    {
        $this->queued(['tglkerugian' => $date], $userid, function () use ($payment, $date, $userid): Payment {
            $payment = $this->locked($payment);
            $left = $payment->leftover();

            if (! $left->isPositive()) {
                throw ValidationException::withMessages(['tglkerugian' => 'Pembayaran ini tidak punya sisa.']);
            }

            // Sisa berada di 1203 sejak tanggal pembayaran, jadi boleh dihapus kapan saja sesudahnya.
            if ($date < $payment->tglpembayaran->toDateString()) {
                throw ValidationException::withMessages(['tglkerugian' => 'Tanggal kerugian tidak boleh sebelum tanggal pembayaran.']);
            }

            $row = fn (string $account, BigDecimal $amount): array => $this->row($payment, $account, $amount, ['KERUGIAN SELISIH PEMBAYARAN'], 'trpayment', $payment->rid);
            $this->journal->write(null, $date, [$row(self::LOSS_ACCOUNT, $left), $row(self::OVERPAYMENT_ACCOUNT, $left->negated())], $userid);
            $this->assertOverpaymentAvailable($payment, 'tglkerugian');
            // Potongan yang dibatalkan sesudah ada kerugian bisa menimbulkan sisa lagi, jadi dijumlahkan.
            $loss = $left->plus((string) ($payment->nominalkerugian ?? 0));
            $payment->fill(['nominalkerugian' => (string) $loss->toScale(2), 'tglkerugian' => max($date, (string) $payment->tglkerugian?->toDateString()), 'userid' => $userid, 'updated_at' => DB::raw('CURRENT_TIMESTAMP')])->save();

            return $payment;
        });
    }

    /**
     * Aturan sama dengan cancel pembelian: selama periode belum CLOSED hanya di bulan pembayaran.
     * Nominal dikembalikan ke hutang dan semua jurnalnya dibalik pada tanggal cancel; barisnya tetap disimpan.
     */
    public function cancel(Payment $payment, string $cancelDate, ?string $note, string $userid): void
    {
        $this->queued(['tglcancel' => $cancelDate], $userid, function () use ($payment, $cancelDate, $note, $userid): Payment {
            $payment = $this->locked($payment);
            $paymentDate = $payment->tglpembayaran->toDateString();

            if ($cancelDate < ($last = $payment->lastActivityDate())) {
                $date = CarbonImmutable::parse($last)->format('d-m-Y');

                throw ValidationException::withMessages(['tglcancel' => "Tanggal cancel tidak boleh sebelum pembayaran atau pelunasan terakhirnya ({$date})."]);
            }

            if (! $payment->tglpembayaran->isSameMonth(CarbonImmutable::parse($cancelDate)) && ! $this->openPeriod->isClosed(self::SOURCE, $paymentDate)) {
                throw ValidationException::withMessages(['tglcancel' => "Periode {$this->openPeriod->name($paymentDate)} belum CLOSED, jadi tanggal cancel harus di bulan pembayaran."]);
            }

            $numbers = $this->journalNumbers($payment);
            $this->release($payment, $userid);

            foreach ($numbers as $number) {
                $this->journal->reverse($number, $cancelDate, $userid);
            }

            $payment->fill(['cancel' => true, 'tglcancel' => $cancelDate, 'keterangancancel' => $note, 'userid' => $userid, 'updated_at' => DB::raw('CURRENT_TIMESTAMP')])->save();

            return $payment;
        });
    }

    /**
     * Batalkan potongan satu faktur: hutangnya muncul lagi dan uangnya kembali jadi sisa (1203) pada
     * tanggal batal. Jurnal asal tidak diubah; ditambah jurnal balik untuk faktur itu saja.
     */
    public function cancelLine(Payment $payment, int $detailId, string $cancelDate, ?string $note, string $userid): void
    {
        $this->queued(['tglbatal' => $cancelDate], $userid, function () use ($payment, $detailId, $cancelDate, $note, $userid): Payment {
            $payment = $this->locked($payment);
            $line = $payment->details()->where('rid', $detailId)->lockForUpdate()->first();

            if (! $line) {
                throw ValidationException::withMessages(['tglbatal' => 'Potongan ini tidak ada atau sudah dibatalkan.']);
            }

            $settled = substr((string) $line->tglpelunasanfaktur, 0, 10);

            if ($cancelDate < $settled) {
                throw ValidationException::withMessages(['tglbatal' => 'Tanggal batal tidak boleh sebelum tanggal pelunasannya.']);
            }

            if (! CarbonImmutable::parse($settled)->isSameMonth(CarbonImmutable::parse($cancelDate)) && ! $this->openPeriod->isClosed(self::SOURCE, $settled)) {
                throw ValidationException::withMessages(['tglbatal' => "Periode {$this->openPeriod->name($settled)} belum CLOSED, jadi tanggal batal harus di bulan pelunasannya."]);
            }

            $original = DB::table('trjournaldetail')->where('trxsource', self::SOURCE)
                ->where('trxsourcetable', 'trpaymentdetail')->where('trxsourcetablerid', $detailId)
                ->where('noakun', '!=', self::OVERPAYMENT_ACCOUNT)->orderBy('rid')->first(['noakun', 'deskripsitransaksi']);

            if (! $original) {
                throw ValidationException::withMessages(['tglbatal' => 'Jurnal potongan ini tidak ditemukan, jadi tidak bisa dibalik.']);
            }

            $amount = BigDecimal::of((string) $line->nominalfaktur);
            $description = mb_substr("CANCELLATION-{$original->deskripsitransaksi}", 0, 255);
            $rows = array_map(fn (string $account): array => [
                ...$this->row($payment, $account, $amount, [], 'trpaymentdetail', $detailId),
                'deskripsitransaksi' => $description,
            ], [$original->noakun, self::OVERPAYMENT_ACCOUNT]);
            $this->journal->write(null, $cancelDate, $rows, $userid);

            $debt = DB::table('trhutang')->where('nofaktur', $line->nofaktur)->lockForUpdate()->first();

            if ($debt) {
                $this->pay($debt, $amount->negated(), $userid);
            }

            DB::table('trpaymentdetail')->where('rid', $detailId)->update([
                'cancel' => true, 'tglcancel' => $cancelDate, 'keterangancancel' => $note, 'userid' => $userid, 'updated_at' => DB::raw('CURRENT_TIMESTAMP'),
            ]);
            $payment->fill(['userid' => $userid, 'updated_at' => DB::raw('CURRENT_TIMESTAMP')])->save();

            return $payment;
        });
    }

    /** Sisa di 1203 tidak boleh dipakai sebelum tanggal uang itu tersedia (misalnya sebelum potongan dibatalkan). */
    private function assertOverpaymentAvailable(Payment $payment, string $errorKey): void
    {
        $balances = DB::table('trjournaldetail')->where('trxsource', self::SOURCE)
            ->where('notransaksi', $payment->nopembayaran)->where('noakun', self::OVERPAYMENT_ACCOUNT)
            ->get(['journaldate', 'debit', 'kredit'])
            ->groupBy(fn (object $row): string => substr((string) $row->journaldate, 0, 10))
            ->sortKeys();
        $balance = BigDecimal::zero();

        foreach ($balances as $date => $rows) {
            foreach ($rows as $row) {
                $balance = $balance->plus((string) $row->debit)->minus((string) $row->kredit);
            }

            if ($balance->isNegative()) {
                $day = CarbonImmutable::parse($date)->format('d-m-Y');

                throw ValidationException::withMessages([$errorKey => "Sisa pembayaran belum tersedia pada tanggal {$day} (uangnya baru kembali saat potongan dibatalkan). Pakai tanggal yang lebih baru."]);
            }
        }
    }

    /**
     * Antrean yang sama dengan transaksi lain: nomor dan sisa hutang tidak boleh dihitung bersamaan.
     * Semua tanggal harus di periode OPEN, diperiksa dari yang paling lama karena yang baru menutup yang lama.
     *
     * @param  array<string, string>  $dates  kunci error => tanggal
     * @param  Closure(): Payment  $work
     */
    private function queued(array $dates, string $userid, Closure $work): Payment
    {
        asort($dates);

        return Cache::lock('save-transaction', 60)->block(15, function () use ($dates, $userid, $work): Payment {
            foreach ($dates as $date) {
                $this->openPeriod->register(self::SOURCE, $date, $userid);
            }

            return DB::transaction(function () use ($dates, $userid, $work): Payment {
                foreach ($dates as $key => $date) {
                    $this->openPeriod->assertOpen(self::SOURCE, $date, $key);
                }

                // Sebelum handle(): cancel() harus melihat status periode pembayaran sebelum ditutup oleh tanggal cancel.
                $payment = $work();

                foreach ($dates as $key => $date) {
                    $this->openPeriod->handle(self::SOURCE, $date, $userid, $key);
                }

                return $payment;
            });
        });
    }

    /**
     * @param  array<int|string, array{tglpelunasan?: string|null}>  $lines
     * @return array<string, string> kunci error => tanggal pelunasan
     */
    private function dates(?string $default, array $lines): array
    {
        $dates = [];

        foreach ($lines as $key => $line) {
            $dates["lines.{$key}.tglpelunasan"] = (string) ($line['tglpelunasan'] ?? $default);
        }

        return $dates;
    }

    /** Baca ulang di dalam antrean: halaman lama tidak boleh mengubah pembayaran yang sudah dibatalkan. */
    private function locked(Payment $payment): Payment
    {
        $payment = Payment::query()->lockForUpdate()->findOrFail($payment->rid);

        if ($payment->cancel) {
            throw ValidationException::withMessages(['cancel' => 'Pembayaran ini sudah dibatalkan.']);
        }

        return $payment;
    }

    /**
     * @param  array{tglpembayaran: string, registryidbank: string, kodesupplier: string, nominalpembayaran: int|float|string, userid: string}  $data
     * @param  array<int|string, array{nofaktur: string, nominal: int|float|string, tglpelunasan?: string|null}>  $lines
     */
    private function save(?Payment $payment, array $data, array $lines): Payment
    {
        $userid = $data['userid'];
        $date = $data['tglpembayaran'];
        $payment = $payment ? $this->locked($payment) : null;
        $journalNumber = null;
        $stored = [];

        if ($payment && (float) $payment->nominalkerugian > 0) {
            throw ValidationException::withMessages(['cancel' => 'Pembayaran yang sisanya sudah dihapus sebagai kerugian tidak bisa diubah. Cancel lalu input ulang.']);
        }

        if ($payment?->hasCancelledLines()) {
            throw ValidationException::withMessages(['cancel' => 'Pembayaran yang punya potongan dibatalkan tidak bisa diubah, supaya riwayat jurnalnya tetap ada. Pakai Batalkan potongan dan Potong sisa.']);
        }

        // Saat diubah: kembalikan dulu nominal lama, lalu tulis ulang. Nomor jurnal pembayaran dipertahankan;
        // jurnal pelunasan dibuat ulang karena nomornya memuat tanggal.
        if ($payment) {
            $journalNumber = $this->journalNumber($payment);

            foreach (array_diff($this->journalNumbers($payment), [$journalNumber]) as $number) {
                $this->journal->write($number, $date, [], $userid);
            }

            $stored = $payment->details()->get()->all();
            $this->release($payment, $userid);
            $payment->details()->delete();
        }

        $number = $payment->nopembayaran ?? $this->nextNumber($date);
        $paid = $this->addLines($number, $data['kodesupplier'], $date, $lines, $userid, $stored);
        $nominal = BigDecimal::of((string) $data['nominalpembayaran']);

        if ($this->total($paid)->isGreaterThan($nominal)) {
            throw ValidationException::withMessages(['nominalpembayaran' => 'Nominal dibayar lebih kecil dari total faktur yang dipotong ('.$this->money($this->total($paid)).').']);
        }

        $header = [...$data, 'nopembayaran' => $number, 'nominalpembayaran' => (string) $nominal->toScale(2)];

        if ($payment) {
            $payment->fill([...$header, 'updated_at' => DB::raw('CURRENT_TIMESTAMP')])->save();
        } else {
            $payment = Payment::create($header);
        }

        $this->writePaymentJournal($payment, $journalNumber, $paid, $userid);
        $this->writeSettlements($payment, array_values(array_filter($paid, fn (array $line): bool => $line['date'] !== $date)), $userid);

        return $payment;
    }

    /**
     * Tulis baris detail dan kurangi hutangnya. $stored = baris lama saat diubah: baris yang tidak
     * berubah tidak diperiksa lagi terhadap tanggal cancel pembayaran lain.
     *
     * @param  array<int|string, array{nofaktur: string, nominal: int|float|string, tglpelunasan?: string|null}>  $lines
     * @param  array<int, object>  $stored
     * @return list<array{invoice: Purchasing, amount: BigDecimal, rid: int, date: string}>
     */
    private function addLines(string $number, string $supplier, string $paymentDate, array $lines, string $userid, array $stored = []): array
    {
        $paid = [];

        foreach ($lines as $key => $line) {
            $invoiceNumber = (string) $line['nofaktur'];
            $date = (string) ($line['tglpelunasan'] ?? $paymentDate);
            $amount = BigDecimal::of((string) $line['nominal']);
            $debt = DB::table('trhutang')->where('nofaktur', $invoiceNumber)->lockForUpdate()->first();
            $invoice = Purchasing::query()->where('nofaktur', $invoiceNumber)->where('cancel', false)->first();
            $fail = fn (string $field, string $message) => throw ValidationException::withMessages(["lines.{$key}.{$field}" => "Faktur {$invoiceNumber}: {$message}"]);

            if (! $debt || ! $invoice) {
                $fail('nominal', 'tidak ada hutangnya atau sudah dibatalkan.');
            }

            if ($invoice->kodesupplier !== $supplier) {
                $fail('nominal', 'bukan faktur supplier pembayaran ini.');
            }

            if ($date < $paymentDate) {
                $fail('tglpelunasan', 'tanggal pelunasan tidak boleh sebelum tanggal pembayaran.');
            }

            if ($date < $invoice->tglfaktur->toDateString()) {
                $fail('tglpelunasan', 'tanggal pelunasan tidak boleh sebelum tanggal faktur.');
            }

            $unchanged = $this->take($stored, $invoiceNumber, $amount, $date);

            // Jurnal pembayaran lama baru dibalik pada tanggal cancelnya; sebelum itu faktur akan terlihat dibayar dua kali.
            $cancelled = DB::table('trpaymentdetail')
                ->join('trpayment', 'trpayment.nopembayaran', '=', 'trpaymentdetail.nopembayaran')
                ->where('trpaymentdetail.nofaktur', $invoiceNumber)
                ->where(fn ($query) => $query->where('trpayment.cancel', true)->orWhere('trpaymentdetail.cancel', true))
                ->orderByRaw('coalesce(trpaymentdetail.tglcancel, trpayment.tglcancel) desc')
                ->first(['trpayment.nopembayaran', DB::raw('coalesce(trpaymentdetail.tglcancel, trpayment.tglcancel) as tglcancel')]);

            if (! $unchanged && $cancelled && $date < substr((string) $cancelled->tglcancel, 0, 10)) {
                $until = CarbonImmutable::parse($cancelled->tglcancel)->format('d-m-Y');
                $fail('tglpelunasan', "pembayaran atau potongan {$cancelled->nopembayaran} atas faktur ini baru dibatalkan tanggal {$until}. Dengan tanggal sebelum itu, jurnal menunjukkan faktur dibayar dua kali. Pakai tanggal {$until} atau sesudahnya.");
            }

            $remaining = BigDecimal::of((string) $debt->nominalfaktur)->minus((string) ($debt->nominalbayar ?? 0));

            if ($amount->isGreaterThan($remaining)) {
                $fail('nominal', 'nominal melebihi sisa faktur ('.$this->money($remaining).').');
            }

            $detailId = DB::table('trpaymentdetail')->insertGetId([
                'nopembayaran' => $number,
                'nofaktur' => $invoiceNumber,
                'nominalfaktur' => (string) $amount->toScale(2),
                'tglpelunasanfaktur' => $date,
                'userid' => $userid,
            ], 'rid');
            $this->pay($debt, $amount, $userid);
            $paid[] = ['invoice' => $invoice, 'amount' => $amount, 'rid' => $detailId, 'date' => $date];
        }

        return $paid;
    }

    /**
     * Uang keluar pada tanggal pembayaran: bank/kas di kredit sebesar nominal dibayar. Di debit: hutang
     * faktur yang dilunasi hari itu, sisanya ke 1203.
     *
     * @param  list<array{invoice: Purchasing, amount: BigDecimal, rid: int, date: string}>  $paid
     */
    private function writePaymentJournal(Payment $payment, ?string $journalNumber, array $paid, string $userid): void
    {
        $date = $payment->tglpembayaran->toDateString();
        $bank = Bank::query()->where('registryidbank', $payment->registryidbank)->firstOrFail();
        $nominal = BigDecimal::of((string) $payment->nominalpembayaran);
        $sameDay = array_values(array_filter($paid, fn (array $line): bool => $line['date'] === $date));
        $bankName = "{$bank->bankname} {$bank->norekening}";

        // Nilai negatif = saldo akun berkurang: hutang di debit, bank/kas di kredit.
        $rows = array_map(fn (array $line): array => $this->row($payment, $line['invoice']->noakun, $line['amount']->negated(), [$bankName, ...$this->invoiceParts($line['invoice'])], 'trpaymentdetail', $line['rid']), $sameDay);
        $rows[] = $this->row($payment, self::OVERPAYMENT_ACCOUNT, $nominal->minus($this->total($sameDay)), [$bankName, 'KELEBIHAN BAYAR', ...array_slice($this->invoiceParts($paid[0]['invoice']), 1)], 'trpayment', $payment->rid);
        $rows[] = $this->row($payment, $bank->bankaccount, $nominal->negated(), [$bankName], 'trpayment', $payment->rid);

        $this->journal->write($journalNumber, $date, $rows, $userid);
    }

    /**
     * Satu jurnal per tanggal pelunasan belakangan: hutang debit per faktur, satu baris 1203 kredit.
     *
     * @param  list<array{invoice: Purchasing, amount: BigDecimal, rid: int, date: string}>  $paid
     */
    private function writeSettlements(Payment $payment, array $paid, string $userid): void
    {
        foreach (collect($paid)->groupBy('date') as $date => $lines) {
            $rows = $lines->map(fn (array $line): array => $this->row($payment, $line['invoice']->noakun, $line['amount']->negated(), ['PELUNASAN', ...$this->invoiceParts($line['invoice'])], 'trpaymentdetail', $line['rid']))->all();
            $first = $lines->first();
            $rows[] = $this->row($payment, self::OVERPAYMENT_ACCOUNT, $this->total($lines->all())->negated(), ['PELUNASAN', $this->invoiceParts($first['invoice'])[1]], 'trpaymentdetail', $first['rid']);

            $this->journal->write(null, (string) $date, $rows, $userid);
        }
    }

    /**
     * Cocokkan baris kiriman dengan baris lama yang sama persis; tiap baris lama hanya dipakai sekali.
     *
     * @param  array<int, object>  $stored
     */
    private function take(array &$stored, string $invoice, BigDecimal $amount, string $date): bool
    {
        foreach ($stored as $key => $line) {
            if ($line->nofaktur === $invoice && substr((string) $line->tglpelunasanfaktur, 0, 10) === $date && $amount->isEqualTo((string) $line->nominalfaktur)) {
                unset($stored[$key]);

                return true;
            }
        }

        return false;
    }

    /**
     * @return array{string, string}
     */
    private function invoiceParts(Purchasing $invoice): array
    {
        return [$invoice->nofaktur, Supplier::query()->find($invoice->kodesupplier)->namasupplier ?? $invoice->kodesupplier];
    }

    /**
     * @param  list<string>  $parts
     * @return array{noakun: string, amount: BigDecimal, notransaksi: string, deskripsitransaksi: string, trxsource: string, trxsourcetable: string, trxsourcetablerid: int}
     */
    private function row(Payment $payment, string $account, BigDecimal $amount, array $parts, string $table, int $rid): array
    {
        return [
            'noakun' => $account,
            'amount' => $amount,
            'notransaksi' => $payment->nopembayaran,
            // Dipotong 242 karakter supaya awalan CANCELLATION- masih muat di kolom 255.
            'deskripsitransaksi' => mb_substr(implode('|', ['PEMBAYARAN', $payment->nopembayaran, ...$parts]), 0, 242),
            'trxsource' => self::SOURCE,
            'trxsourcetable' => $table,
            'trxsourcetablerid' => $rid,
        ];
    }

    /**
     * @param  list<array{amount: BigDecimal}>  $paid
     */
    private function total(array $paid): BigDecimal
    {
        return array_reduce($paid, fn (BigDecimal $total, array $line): BigDecimal => $total->plus($line['amount']), BigDecimal::zero());
    }

    private function money(BigDecimal $amount): string
    {
        return number_format((float) (string) $amount, 2, ',', '.');
    }

    /** Kurangi lagi nominalbayar sebesar pembayaran ini saja; faktur bisa punya pembayaran lain. */
    private function release(Payment $payment, string $userid): void
    {
        foreach ($payment->details()->get() as $detail) {
            $debt = DB::table('trhutang')->where('nofaktur', $detail->nofaktur)->lockForUpdate()->first();

            if ($debt) {
                $this->pay($debt, BigDecimal::of((string) $detail->nominalfaktur)->negated(), $userid);
            }
        }
    }

    private function pay(object $debt, BigDecimal $amount, string $userid): void
    {
        $paid = BigDecimal::of((string) ($debt->nominalbayar ?? 0))->plus($amount);

        DB::table('trhutang')->where('rid', $debt->rid)->update([
            'nominalbayar' => (string) $paid->toScale(2),
            'sisafaktur' => (string) BigDecimal::of((string) $debt->nominalfaktur)->minus($paid)->toScale(2),
            'userid' => $userid,
            'updated_at' => DB::raw('CURRENT_TIMESTAMP'),
        ]);

        // Tanggal lunas hanya terisi selama tidak ada sisa.
        Purchasing::query()->where('nofaktur', $debt->nofaktur)->where('cancel', false)->update([
            'tgllunas' => $paid->isGreaterThanOrEqualTo((string) $debt->nominalfaktur) ? Purchasing::settledDate($debt->nofaktur) : null,
        ]);
    }

    /** Nomor jurnal pembayaran (yang memuat baris bank/kas). Dipakai saat edit, sebelum ada jurnal kerugian. */
    private function journalNumber(Payment $payment): ?string
    {
        return DB::table('trjournaldetail')->where('trxsource', self::SOURCE)
            ->where('trxsourcetable', 'trpayment')->where('trxsourcetablerid', $payment->rid)
            ->value('journalno');
    }

    /**
     * Semua jurnal pembayaran ini: pembayaran, pelunasan, dan kerugian.
     *
     * @return list<string>
     */
    private function journalNumbers(Payment $payment): array
    {
        return array_values(DB::table('trjournaldetail')->where('trxsource', self::SOURCE)
            ->where('notransaksi', $payment->nopembayaran)
            ->distinct()->orderBy('journalno')->pluck('journalno')->all());
    }

    /** PAY + yymmdd tanggal pembayaran + 4 digit urut yang mulai lagi tiap tanggal. */
    private function nextNumber(string $date): string
    {
        $prefix = 'PAY'.CarbonImmutable::parse($date)->format('ymd');

        $last = Payment::query()->where('nopembayaran', 'like', "{$prefix}%")->pluck('nopembayaran')
            ->map(fn (string $number): string => substr($number, strlen($prefix)))
            ->filter(fn (string $suffix): bool => strlen($suffix) === 4 && ctype_digit($suffix))
            ->max();

        if ((int) $last >= 9999) {
            throw ValidationException::withMessages(['tglpembayaran' => 'Nomor pembayaran tanggal ini sudah habis (9999).']);
        }

        return $prefix.sprintf('%04d', (int) $last + 1);
    }
}
