<?php

namespace App\Actions\Purchasing;

use App\Actions\Hpp\MonthlyHpp;
use App\Actions\Journal\Journal;
use App\Actions\Period\OpenPeriod;
use App\Models\Item;
use App\Models\ItemUnit;
use App\Models\Purchasing;
use App\Models\PurchasingDetail;
use App\Models\Supplier;
use App\Models\UnitConversion;
use Brick\Math\BigDecimal;
use Brick\Math\RoundingMode;
use Carbon\CarbonImmutable;
use Closure;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class SavePurchasing
{
    /** Nama form sumber untuk kolom trxsource. */
    public const SOURCE = 'FormPembelian';

    /** Stok dan HPP disimpan per item, jadi sumbernya tabel detail. */
    private const SOURCE_TABLE = 'trpurchasingdetail';

    private const STOCK_IN = 1;

    /** Retur dan diskon pembelian: potongan faktur dijurnal ke akun ini. */
    private const DISCOUNT_ACCOUNT = '5202';

    public function __construct(private Journal $journal, private OpenPeriod $openPeriod, private MonthlyHpp $monthlyHpp) {}

    /**
     * Simpan faktur beserta hutang, stok, HPP, jurnal, dan status periodenya.
     *
     * @param  array<string, mixed>  $data  header tanpa nominalfaktur; nofaktur kosong = dibuat sistem
     * @param  array<int|string, array<string, mixed>>  $lines
     */
    public function handle(?Purchasing $purchasing, array $data, array $lines): Purchasing
    {
        return $this->queued($data['tglfaktur'], $data['userid'], fn (): Purchasing => $this->save($purchasing, $data, $lines));
    }

    /**
     * Batalkan faktur yang belum dibayar pada tanggal cancel: jurnal dibalik dan hutang dihapus.
     * Stok tidak dihapus: ditambah baris balik pada tanggal cancel. Selama periode faktur belum CLOSED,
     * cancel hanya boleh di bulan faktur dan detail HPP faktur dihapus. Kalau sudah CLOSED, HPP dikurangi
     * di bulan tanggal cancel; bulan faktur tidak diubah. Header dan detail faktur tetap disimpan.
     */
    public function cancel(Purchasing $purchasing, string $cancelDate, ?string $note, string $userid): void
    {
        $this->queued($cancelDate, $userid, function () use ($purchasing, $cancelDate, $note, $userid): Purchasing {
            $purchasing = $this->locked($purchasing);
            $debt = DB::table('trhutang')->where('nofaktur', $purchasing->nofaktur);

            if ((float) $debt->clone()->lockForUpdate()->value('nominalbayar') > 0) {
                throw ValidationException::withMessages(['cancel' => 'Faktur yang sudah dibayar tidak bisa dibatalkan. Batalkan pembayarannya dulu.']);
            }

            // Tanggal faktur bisa baru saja diubah orang lain.
            if ($cancelDate < $purchasing->tglfaktur->toDateString()) {
                throw ValidationException::withMessages(['tglcancel' => 'Tanggal cancel tidak boleh sebelum tanggal faktur.']);
            }

            $paymentCancelled = substr((string) DB::table('trpaymentdetail')
                ->join('trpayment', 'trpayment.nopembayaran', '=', 'trpaymentdetail.nopembayaran')
                ->where('trpaymentdetail.nofaktur', $purchasing->nofaktur)->max(DB::raw('coalesce(trpaymentdetail.tglcancel, trpayment.tglcancel)')), 0, 10);

            if ($cancelDate < $paymentCancelled) {
                $date = CarbonImmutable::parse($paymentCancelled)->format('d-m-Y');

                throw ValidationException::withMessages(['tglcancel' => "Tanggal cancel tidak boleh sebelum cancel pembayarannya ({$date}). Kalau itu di bulan lain, tutup dulu periode faktur di Period Status."]);
            }

            $sameMonth = $purchasing->tglfaktur->isSameMonth(CarbonImmutable::parse($cancelDate));
            $invoiceDate = $purchasing->tglfaktur->toDateString();

            if (! $sameMonth && ! $this->openPeriod->isClosed(self::SOURCE, $invoiceDate)) {
                throw ValidationException::withMessages(['tglcancel' => "Periode {$this->openPeriod->name($invoiceDate)} belum CLOSED, jadi tanggal cancel harus di bulan faktur."]);
            }

            $this->openPeriod->handle(self::SOURCE, $cancelDate, $userid, 'tglcancel');

            $details = $purchasing->details()->get();
            $number = $this->journalNumber($purchasing, $details->modelKeys());

            $affected = $sameMonth
                ? $this->forgetHpp($details->modelKeys())
                : $this->reverseHpp($details->modelKeys(), CarbonImmutable::parse($cancelDate), $userid);
            $this->reverseStock($details->modelKeys(), $cancelDate, $userid);
            $this->monthlyHpp->update($affected, $userid);

            if ($number !== null) {
                $this->journal->reverse($number, $cancelDate, $userid);
            }

            $debt->delete();
            DB::table('msitemexpirydate')->where('nofaktur', $purchasing->nofaktur)
                ->update(['cancelled' => true, 'tglcancel' => $cancelDate, 'userid' => $userid, 'updated_at' => DB::raw('CURRENT_TIMESTAMP')]);
            $purchasing->fill(['cancel' => true, 'tglcancel' => $cancelDate, 'keterangancancel' => $note, 'userid' => $userid, 'updated_at' => DB::raw('CURRENT_TIMESTAMP')])->save();

            return $purchasing;
        });
    }

    /**
     * Detail HPP bernilai negatif di bulan tanggal cancel.
     *
     * @param  array<int, int|string>  $detailIds
     * @return array<string, array{string, string, CarbonImmutable}> periode yang harus dihitung ulang
     */
    private function reverseHpp(array $detailIds, CarbonImmutable $date, string $userid): array
    {
        $period = $this->openPeriod->name($date->toDateString());
        $affected = [];

        $rows = DB::table('trhppdetail')->where('trxsourcetable', self::SOURCE_TABLE)
            ->whereIn('trxsourcetablerid', $detailIds)->orderBy('rid')->get();

        foreach ($rows as $row) {
            DB::table('trhppdetail')->insert([
                'kodeitem' => $row->kodeitem,
                'periodname' => $period,
                'qty' => (string) BigDecimal::of((string) $row->qty)->negated(),
                'nilai' => $row->nilai,
                'total' => (string) BigDecimal::of((string) $row->total)->negated(),
                'trxsource' => $row->trxsource,
                'trxsourcetable' => $row->trxsourcetable,
                'trxsourcetablerid' => $row->trxsourcetablerid,
                'userid' => $userid,
            ]);
            $affected["{$row->kodeitem}|{$period}"] = [$row->kodeitem, $period, $date];
        }

        return $affected;
    }

    /**
     * Baris stok balik pada tanggal cancel, sehingga jumlah stok faktur ini menjadi 0.
     *
     * @param  array<int, int|string>  $detailIds
     */
    private function reverseStock(array $detailIds, string $date, string $userid): void
    {
        $rows = DB::table('trtransactionmaterial')->where('trxsourcetable', self::SOURCE_TABLE)
            ->whereIn('trxsourcetablerid', $detailIds)->orderBy('rid')->get();

        DB::table('trtransactionmaterial')->insert($rows->map(fn (object $row): array => [
            'tanggal' => $date,
            'kodecabang' => $row->kodecabang,
            'kodegudang' => $row->kodegudang,
            'kodeitem' => $row->kodeitem,
            'qtyfactor' => -$row->qtyfactor,
            'qty' => $row->qty,
            'satuan' => $row->satuan,
            'trxsource' => $row->trxsource,
            'trxsourcetable' => $row->trxsourcetable,
            'trxsourcetablerid' => $row->trxsourcetablerid,
            'userid' => $userid,
        ])->all());
    }

    /**
     * nofaktur, journalno, dan (kodeitem, periodname) tidak punya index unik, jadi semua transaksi diantrekan.
     *
     * @param  Closure(): Purchasing  $work
     */
    private function queued(string $date, string $userid, Closure $work): Purchasing
    {
        return Cache::lock('save-transaction', 60)->block(15, function () use ($date, $userid, $work): Purchasing {
            $this->openPeriod->register(self::SOURCE, $date, $userid);

            return DB::transaction($work);
        });
    }

    /** Baca ulang di dalam antrean: halaman lama tidak boleh mengubah faktur yang sudah dibatalkan. */
    private function locked(Purchasing $purchasing): Purchasing
    {
        $purchasing = Purchasing::query()->lockForUpdate()->findOrFail($purchasing->rid);

        if ($purchasing->cancel) {
            throw ValidationException::withMessages(['cancel' => 'Faktur ini sudah dibatalkan.']);
        }

        return $purchasing;
    }

    /**
     * @param  array<string, mixed>  $data
     * @param  array<int|string, array<string, mixed>>  $lines
     */
    private function save(?Purchasing $purchasing, array $data, array $lines): Purchasing
    {
        $userid = $data['userid'];
        $now = DB::raw('CURRENT_TIMESTAMP');
        $purchasing = $purchasing ? $this->locked($purchasing) : null;

        if ($purchasing?->isPaid()) {
            throw ValidationException::withMessages(['cancel' => 'Faktur yang sudah dibayar tidak bisa diubah. Batalkan pembayarannya dulu.']);
        }

        // Jurnal pembayarannya tetap ada, jadi tanggal dan supplier faktur tidak boleh bergeser lagi.
        if ($purchasing?->hasPaymentHistory()) {
            $changed = array_filter([
                'tglfaktur' => $data['tglfaktur'] !== $purchasing->tglfaktur->toDateString() ? 'Tanggal faktur' : null,
                'kodesupplier' => $data['kodesupplier'] !== $purchasing->kodesupplier ? 'Supplier' : null,
            ]);

            if ($changed !== []) {
                throw ValidationException::withMessages(array_map(fn (string $label): string => "{$label} tidak bisa diubah karena faktur ini punya riwayat pembayaran.", $changed));
            }
        }

        // Tanggal lama diperiksa juga: faktur tidak boleh dipindahkan keluar dari periode CLOSED.
        if ($purchasing) {
            $this->openPeriod->assertOpen(self::SOURCE, $purchasing->tglfaktur->toDateString(), 'tglfaktur');
        }

        $this->openPeriod->handle(self::SOURCE, $data['tglfaktur'], $userid, 'tglfaktur');

        if ($purchasing) {
            $number = $purchasing->nofaktur;
        } else {
            $number = (string) ($data['nofaktur'] ?? '') ?: $this->nextNumber($data['tglfaktur']);

            // Diperiksa lagi di dalam antrean: bisa saja baru dipakai orang lain.
            if (Purchasing::query()->whereRaw('lower(nofaktur) = ?', [mb_strtolower($number)])->exists()) {
                throw ValidationException::withMessages(['nofaktur' => 'No faktur tersebut sudah dipakai.']);
            }
        }

        $data['nofaktur'] = $number;
        $existing = ($purchasing?->details()->get() ?? new Collection)->keyBy('rid');
        $journalNumber = $purchasing ? $this->journalNumber($purchasing, $existing->modelKeys()) : null;
        $affected = $this->forget($existing->modelKeys());
        $items = Item::query()->whereIn('kodeitem', array_column($lines, 'kodeitem'))->get()->keyBy('kodeitem');
        $nominal = BigDecimal::zero();
        $journalLines = [];
        $kept = [];
        $date = CarbonImmutable::parse($data['tglfaktur']);
        $period = strtoupper($date->format('M-y'));

        foreach ($lines as $line) {
            $detail = $existing->get((int) ($line['rid'] ?? 0)) ?? new PurchasingDetail;
            $total = BigDecimal::of((string) $line['qty'])->multipliedBy((string) $line['harga'])->toScale(2, RoundingMode::HalfUp);
            $nominal = $nominal->plus($total);

            // Nama dan status stok item disalin saat baris dibuat, tidak ikut berubah kalau master diubah.
            if ($detail->kodeitem !== $line['kodeitem']) {
                $item = $items[$line['kodeitem']];
                $detail->fill(['kodeitem' => $item->kodeitem, 'namaitem' => $item->namaitem, 'stockable' => $item->stockable]);
            }

            $detail->fill([
                'nofaktur' => $number,
                'qty' => $line['qty'],
                'satuan' => $line['satuan'],
                'harga' => $line['harga'],
                'total' => (string) $total,
                'namapabrik' => $line['namapabrik'] ?? null,
                'tglexpired' => $line['tglexpired'] ?? null,
                'noakundistribusi' => $line['noakundistribusi'],
                'keterangan' => $line['keterangan'] ?? null,
                'userid' => $userid,
                ...($detail->exists ? ['updated_at' => $now] : []),
            ]);
            $detail->fill($this->stockColumns($detail))->save();
            $kept[] = $detail->rid;
            $journalLines[] = [$detail, $total];

            if (! $detail->stockable) {
                continue;
            }

            $quantity = BigDecimal::of((string) $detail->qtystok);
            $source = ['trxsource' => self::SOURCE, 'trxsourcetable' => self::SOURCE_TABLE, 'trxsourcetablerid' => $detail->rid, 'userid' => $userid];

            DB::table('trtransactionmaterial')->insert([
                'tanggal' => $date->toDateString(),
                'kodecabang' => $data['kodecabang'],
                'kodegudang' => $data['kodegudang'],
                'kodeitem' => $detail->kodeitem,
                'qtyfactor' => self::STOCK_IN,
                'qty' => (string) $quantity,
                'satuan' => $detail->satuanstok,
                ...$source,
            ]);
            DB::table('trhppdetail')->insert([
                'kodeitem' => $detail->kodeitem,
                'periodname' => $period,
                'qty' => (string) $quantity,
                'nilai' => (string) $total->dividedBy($quantity, 2, RoundingMode::HalfUp),
                'total' => (string) $total,
                ...$source,
            ]);
            $affected["{$detail->kodeitem}|{$period}"] = [$detail->kodeitem, $period, $date];
        }

        PurchasingDetail::query()->whereKey($existing->keys()->diff($kept)->all())->delete();
        $this->saveExpiries($number, array_column($journalLines, 0), $userid);

        $this->monthlyHpp->update($affected, $userid);

        $discount = BigDecimal::of((string) $data['potongan']);

        if ($discount->isGreaterThan($nominal)) {
            throw ValidationException::withMessages(['potongan' => 'Potongan tidak boleh melebihi subtotal barang.']);
        }

        $nominal = $nominal->minus($discount);
        $header = [...$data, 'nominalfaktur' => (string) $nominal->toScale(2)];

        if ($purchasing) {
            $purchasing->fill([...$header, 'updated_at' => $now])->save();
        } else {
            $purchasing = Purchasing::create($header);
        }

        $this->saveDebt($purchasing, $nominal, $userid);
        $this->journal->write($journalNumber, $date->toDateString(), $this->journalRows($purchasing, $journalLines, $nominal), $userid);

        return $purchasing;
    }

    /**
     * Nomor jurnal faktur ini, dicari lewat baris sumbernya (hutang dari header, sisanya dari detail).
     *
     * @param  array<int, int|string>  $detailIds
     */
    private function journalNumber(Purchasing $purchasing, array $detailIds): ?string
    {
        return DB::table('trjournaldetail')->where('trxsource', self::SOURCE)
            ->where(fn ($query) => $query
                ->where(fn ($query) => $query->where('trxsourcetable', 'trpurchasing')->where('trxsourcetablerid', $purchasing->rid))
                ->orWhere(fn ($query) => $query->where('trxsourcetable', self::SOURCE_TABLE)->whereIn('trxsourcetablerid', $detailIds)))
            ->value('journalno');
    }

    /**
     * Satu baris per barang (akun distribusi) dan satu baris hutang sebesar nominal faktur.
     *
     * @param  list<array{PurchasingDetail, BigDecimal}>  $lines
     * @return list<array{noakun: string, amount: BigDecimal, notransaksi: string, deskripsitransaksi: string, trxsource: string, trxsourcetable: string, trxsourcetablerid: int}>
     */
    private function journalRows(Purchasing $purchasing, array $lines, BigDecimal $nominal): array
    {
        $invoice = [
            'PEMBELIAN',
            $purchasing->nofaktur,
            Supplier::query()->find($purchasing->kodesupplier)->namasupplier ?? $purchasing->kodesupplier,
            "{$purchasing->kodecabang}/{$purchasing->kodegudang}",
        ];
        // Dipotong 242 karakter supaya awalan CANCELLATION- masih muat di kolom 255.
        $row = fn (string $account, BigDecimal $amount, array $parts, string $table, int $rid): array => [
            'noakun' => $account,
            'amount' => $amount,
            'notransaksi' => $purchasing->nofaktur,
            'deskripsitransaksi' => mb_substr(implode('|', array_filter([...$invoice, ...$parts])), 0, 242),
            'trxsource' => self::SOURCE,
            'trxsourcetable' => $table,
            'trxsourcetablerid' => $rid,
        ];

        $rows = array_map(fn (array $line): array => $row($line[0]->noakundistribusi, $line[1], [
            sprintf('%s %s %s x %s', $line[0]->namaitem, (float) $line[0]->qty, $line[0]->satuan, number_format((float) $line[0]->harga, 2, ',', '.')),
            $line[0]->keterangan,
        ], self::SOURCE_TABLE, $line[0]->rid), $lines);

        // Akun retur dan diskon bersaldo kredit, jadi hutang dicatat sebesar subtotal dikurangi potongan.
        $rows[] = $row(self::DISCOUNT_ACCOUNT, BigDecimal::of((string) $purchasing->potongan), ['POTONGAN'], 'trpurchasing', $purchasing->rid);
        $rows[] = $row($purchasing->noakun, $nominal, [$purchasing->keterangan], 'trpurchasing', $purchasing->rid);

        return $rows;
    }

    /** PUR# + yymmdd tanggal faktur + 3 digit urut yang mulai lagi tiap tanggal. */
    private function nextNumber(string $date): string
    {
        $prefix = 'PUR#'.CarbonImmutable::parse($date)->format('ymd');

        $last = Purchasing::query()->where('nofaktur', 'like', "{$prefix}%")->pluck('nofaktur')
            ->map(fn (string $number): string => substr($number, strlen($prefix)))
            // Nomor bebas yang kebetulan berawalan sama diabaikan.
            ->filter(fn (string $suffix): bool => strlen($suffix) === 3 && ctype_digit($suffix))
            ->max();

        if ((int) $last >= 999) {
            throw ValidationException::withMessages(['nofaktur' => 'Nomor urut tanggal ini sudah habis (999). Isi no faktur sendiri.']);
        }

        return $prefix.sprintf('%03d', (int) $last + 1);
    }

    /**
     * Saat faktur diubah: hapus stok dan detail HPP milik baris-baris ini, untuk ditulis ulang.
     *
     * @param  array<int, int|string>  $detailIds
     * @return array<string, array{string, string, CarbonImmutable}>
     */
    private function forget(array $detailIds): array
    {
        DB::table('trtransactionmaterial')->where('trxsourcetable', self::SOURCE_TABLE)->whereIn('trxsourcetablerid', $detailIds)->delete();

        return $this->forgetHpp($detailIds);
    }

    /**
     * @param  array<int, int|string>  $detailIds
     * @return array<string, array{string, string, CarbonImmutable}> periode yang harus dihitung ulang
     */
    private function forgetHpp(array $detailIds): array
    {
        $affected = [];
        $mine = fn (string $table) => DB::table($table)->where('trxsourcetable', self::SOURCE_TABLE)->whereIn('trxsourcetablerid', $detailIds);

        foreach ($mine('trhppdetail')->get(['kodeitem', 'periodname']) as $row) {
            $affected["{$row->kodeitem}|{$row->periodname}"] = [$row->kodeitem, $row->periodname, CarbonImmutable::createFromFormat('!M-y', $row->periodname)];
        }

        $mine('trhppdetail')->delete();

        return $affected;
    }

    /**
     * Qty dalam satuan utama item, supaya stok dan HPP tidak mencampur BOX dengan BOTOL. Barang non stok
     * dikosongkan. Baris lama yang item dan satuannya tetap memakai konversi saat dibeli: perubahan di
     * master hanya berlaku untuk transaksi berikutnya.
     *
     * @return array{satuanstok: string|null, konversi: string|null, qtystok: string|null}
     */
    private function stockColumns(PurchasingDetail $detail): array
    {
        if (! $detail->stockable) {
            return ['satuanstok' => null, 'konversi' => null, 'qtystok' => null];
        }

        $stored = $detail->exists && ! $detail->isDirty(['kodeitem', 'satuan']) && $detail->konversi !== null;

        if ($stored && BigDecimal::of((string) $detail->qty)->isEqualTo((string) $detail->getOriginal('qty'))) {
            return ['satuanstok' => $detail->satuanstok, 'konversi' => (string) $detail->konversi, 'qtystok' => (string) $detail->qtystok];
        }

        $factor = UnitConversion::factorToMainUnit($detail->kodeitem, $detail->satuan);
        $rounded = $factor === null ? null : BigDecimal::of($factor[0])->dividedBy($factor[1], 4, RoundingMode::HalfUp);

        // Selama konversinya belum berubah dipakai angka aslinya, karena 4 desimal bisa meleset.
        if ($stored && ($rounded === null || ! $rounded->isEqualTo((string) $detail->konversi))) {
            $factor = [(string) $detail->konversi, '1'];
            $rounded = BigDecimal::of($factor[0]);
        }

        $converted = $factor === null
            ? null
            : BigDecimal::of((string) $detail->qty)->multipliedBy($factor[0])->dividedBy($factor[1], 2, RoundingMode::HalfUp);

        if ($converted === null || $converted->isZero()) {
            throw ValidationException::withMessages(['lines' => "Item {$detail->kodeitem}: qty {$detail->satuan} tidak bisa dikonversi ke satuan utama, atau hasil konversinya 0."]);
        }

        return [
            'satuanstok' => $stored ? $detail->satuanstok : ItemUnit::query()->where('kodeitem', $detail->kodeitem)->where('utama', true)->value('satuan'),
            'konversi' => (string) $rounded->toScale(4),
            'qtystok' => (string) $converted,
        ];
    }

    /**
     * Satu baris msitemexpirydate per item dan tanggal expired di faktur ini, hanya untuk barang stok.
     *
     * @param  list<PurchasingDetail>  $details
     */
    private function saveExpiries(string $number, array $details, string $userid): void
    {
        DB::table('msitemexpirydate')->where('nofaktur', $number)->delete();

        DB::table('msitemexpirydate')->insert(collect($details)
            ->filter(fn (PurchasingDetail $detail): bool => $detail->stockable)
            ->unique(fn (PurchasingDetail $detail): string => "{$detail->kodeitem}|{$detail->tglexpired}")
            ->map(fn (PurchasingDetail $detail): array => ['kodeitem' => $detail->kodeitem, 'tglexpired' => $detail->tglexpired, 'nofaktur' => $number, 'userid' => $userid])
            ->values()->all());
    }

    private function saveDebt(Purchasing $purchasing, BigDecimal $nominal, string $userid): void
    {
        $debt = DB::table('trhutang')->where('nofaktur', $purchasing->nofaktur);
        $current = $debt->first();
        // Faktur yang sudah dibayar ditolak di save(), jadi sisa = nominal dikurangi yang sudah dibayar (0).
        $values = [
            'tglfaktur' => $purchasing->tglfaktur->toDateString(),
            'nominalfaktur' => (string) $nominal->toScale(2),
            'sisafaktur' => (string) $nominal->minus((string) ($current->nominalbayar ?? 0))->toScale(2),
            'userid' => $userid,
        ];

        if (! $current) {
            DB::table('trhutang')->insert([...$values, 'nofaktur' => $purchasing->nofaktur, 'nominalbayar' => 0]);

            return;
        }

        $debt->update([...$values, 'updated_at' => DB::raw('CURRENT_TIMESTAMP')]);
    }
}
