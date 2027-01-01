<?php

namespace App\Http\Controllers;

use App\Actions\Locking\EditLock;
use App\Actions\Payment\SavePayment;
use App\Actions\Period\OpenPeriod;
use App\Http\Requests\PaymentAllocationRequest;
use App\Http\Requests\PaymentRequest;
use App\Models\Bank;
use App\Models\Branch;
use App\Models\Payment;
use App\Models\Supplier;
use Carbon\CarbonImmutable;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\View\View;

class PaymentController extends Controller
{
    public function index(Request $request, OpenPeriod $openPeriod): View
    {
        $search = $request->string('search')->trim()->toString();

        $onlyLeftover = $request->boolean('sisa');
        $allocated = '(select coalesce(sum(nominalfaktur), 0) from trpaymentdetail where trpaymentdetail.nopembayaran = trpayment.nopembayaran and trpaymentdetail.cancel = false)';

        $payments = Payment::query()
            ->when($onlyLeftover, fn ($query) => $query->where('cancel', false)
                ->whereRaw("round(nominalpembayaran - coalesce(nominalkerugian, 0) - {$allocated}, 2) > 0"))
            ->when($search !== '', function ($query) use ($search) {
                $term = '%'.Str::lower($search).'%';

                $query->where(fn ($query) => $query
                    ->whereRaw('lower(nopembayaran) like ?', [$term])
                    ->orWhereIn('nopembayaran', DB::table('trpaymentdetail')->select('nopembayaran')->where('cancel', false)->whereRaw('lower(nofaktur) like ?', [$term])));
            })
            ->orderByDesc('tglpembayaran')
            ->orderByDesc('rid')
            ->paginate(15)
            ->withQueryString();

        return view('payments.index', [
            'payments' => $payments,
            'search' => $search,
            'onlyLeftover' => $onlyLeftover,
            'banks' => $this->banks(),
            'suppliers' => Supplier::query()->pluck('namasupplier', 'kodesupplier'),
            'closedPeriods' => $openPeriod->names(SavePayment::SOURCE, 'CLOSED'),
            'openPeriod' => $openPeriod,
        ]);
    }

    public function create(OpenPeriod $openPeriod): View
    {
        return $this->form(null, $openPeriod);
    }

    public function store(PaymentRequest $request, SavePayment $savePayment): RedirectResponse
    {
        $payment = $savePayment->handle(null, $request->headerData(), $request->validated('lines'));

        return to_route('payments.index')->with('success', "Pembayaran {$payment->nopembayaran} disimpan.");
    }

    public function edit(Payment $payment, OpenPeriod $openPeriod): View
    {
        return $this->form($payment, $openPeriod);
    }

    public function update(PaymentRequest $request, Payment $payment, SavePayment $savePayment, EditLock $editLock): RedirectResponse
    {
        $editLock->guard($payment, $request->user(), $request->input('token_edit'),
            fn () => $savePayment->handle($payment, $request->headerData(), $request->validated('lines')));

        return to_route('payments.index')->with('success', "Pembayaran {$payment->nopembayaran} diperbarui.");
    }

    public function lock(Request $request, Payment $payment, EditLock $editLock): mixed
    {
        abort_unless($request->user()->can('FormPembayaran', 'memperbaharui') || $request->user()->can('FormPembayaran', 'menghapus'), 403);

        return $editLock->ping($request, $payment);
    }

    public function allocate(PaymentAllocationRequest $request, Payment $payment, SavePayment $savePayment, EditLock $editLock): RedirectResponse
    {
        $editLock->guard($payment, $request->user(), $request->input('token_edit'),
            fn () => $savePayment->allocate($payment, $request->validated('lines'), $request->user()->auditName()));

        return to_route('payments.edit', $payment)->with('success', 'Sisa pembayaran dipotongkan ke faktur.');
    }

    public function cancelLine(Request $request, Payment $payment, int $detail, SavePayment $savePayment, OpenPeriod $openPeriod, EditLock $editLock): RedirectResponse
    {
        $line = $payment->details()->where('rid', $detail)->first();
        abort_unless((bool) $line, 404);

        $settled = substr((string) $line->tglpelunasanfaktur, 0, 10);
        $closed = $openPeriod->isClosed(SavePayment::SOURCE, $settled);
        $latest = $closed ? Branch::today() : min(Branch::today(), CarbonImmutable::parse($settled)->endOfMonth()->toDateString());
        $data = $request->validate(
            [
                'tglbatal' => ['bail', 'required', 'date_format:Y-m-d', "after_or_equal:{$settled}", "before_or_equal:{$latest}"],
                'keteranganbatal' => ['nullable', 'string', 'max:255'],
                'konfirmasi_batal' => $closed ? ['accepted'] : [],
            ],
            attributes: ['tglbatal' => 'tanggal batal', 'keteranganbatal' => 'keterangan batal', 'konfirmasi_batal' => 'konfirmasi batal'],
        );
        $note = Str::upper(Str::squish((string) ($data['keteranganbatal'] ?? ''))) ?: null;

        $editLock->guard($payment, $request->user(), $request->input('token_edit'),
            fn () => $savePayment->cancelLine($payment, $detail, $data['tglbatal'], $note, $request->user()->auditName()));

        return to_route('payments.edit', $payment)->with('success', "Potongan faktur {$line->nofaktur} dibatalkan.");
    }

    public function writeOff(Request $request, Payment $payment, SavePayment $savePayment, EditLock $editLock): RedirectResponse
    {
        $data = $request->validate(
            ['tglkerugian' => ['required', 'date_format:Y-m-d', 'after_or_equal:2000-01-01', 'before_or_equal:'.Branch::today()]],
            attributes: ['tglkerugian' => 'tanggal kerugian'],
        );

        $editLock->guard($payment, $request->user(), $request->input('token_edit'),
            fn () => $savePayment->writeOff($payment, $data['tglkerugian'], $request->user()->auditName()));

        return to_route('payments.edit', $payment)->with('success', 'Sisa pembayaran dicatat sebagai kerugian.');
    }

    public function destroy(Request $request, Payment $payment, SavePayment $savePayment, OpenPeriod $openPeriod, EditLock $editLock): RedirectResponse
    {
        $paymentDate = $payment->tglpembayaran->toDateString();
        $closed = $openPeriod->isClosed(SavePayment::SOURCE, $paymentDate);
        // Sama dengan cancel pembelian.
        $latest = $closed ? Branch::today() : min(Branch::today(), $payment->tglpembayaran->endOfMonth()->toDateString());
        $data = $request->validate(
            [
                'tglcancel' => ['bail', 'required', 'date_format:Y-m-d', "after_or_equal:{$paymentDate}", "before_or_equal:{$latest}"],
                'keterangancancel' => ['nullable', 'string', 'max:255'],
                'konfirmasi' => $closed ? ['accepted'] : [],
            ],
            attributes: ['tglcancel' => 'tanggal cancel', 'keterangancancel' => 'keterangan cancel', 'konfirmasi' => 'konfirmasi cancel'],
        );
        $note = Str::upper(Str::squish((string) ($data['keterangancancel'] ?? ''))) ?: null;

        $editLock->guard($payment, $request->user(), $request->input('token_edit'),
            fn () => $savePayment->cancel($payment, $data['tglcancel'], $note, $request->user()->auditName()));

        return to_route('payments.index')->with('success', "Pembayaran {$payment->nopembayaran} dibatalkan.");
    }

    private function form(?Payment $payment, OpenPeriod $openPeriod): View
    {
        $periodClosed = $payment && $openPeriod->isClosed(SavePayment::SOURCE, $payment->tglpembayaran->toDateString());
        $writtenOff = $payment && (float) $payment->nominalkerugian > 0;
        $user = request()->user();
        $mayChange = $user->can('FormPembayaran', 'memperbaharui');
        $mayCancel = $user->can('FormPembayaran', 'menghapus');
        $lockToken = $lockedBy = null;

        $hasCancelledLines = (bool) $payment?->hasCancelledLines();
        $own = $payment ? $payment->details()->get() : collect();
        $leftover = $payment ? (float) (string) $payment->leftover() : 0.0;
        // Dikunci hanya kalau user ini punya tombol aksi: Batalkan, Simpan, atau Potong sisa/kerugian.
        $hasAction = $payment && ! $payment->cancel
            && ($mayCancel || ($mayChange && ($leftover > 0 || ! ($periodClosed || $writtenOff || $hasCancelledLines))));

        if ($hasAction) {
            $editLock = app(EditLock::class);
            $lockToken = $editLock->token($payment);
            $lockedBy = $editLock->acquire($payment, $user, $lockToken);
        }

        $mayChange = $mayChange && ! $lockedBy;
        $readonly = $payment && ($payment->cancel || $periodClosed || $writtenOff || $hasCancelledLines || ! $mayChange);
        $canSettle = $payment && ! $payment->cancel && $mayChange && $leftover > 0;
        $editable = ! $readonly;
        $invoices = $this->invoices($own->pluck('nofaktur'), $editable, $payment?->kodesupplier);

        return view('payments.form', [
            'payment' => $payment,
            'periodClosed' => $periodClosed,
            'readonly' => $readonly,
            'writtenOff' => $writtenOff,
            'leftover' => $leftover,
            'canSettle' => $canSettle,
            'rows' => $this->rows($invoices, $own, $editable),
            // Saat periode pembayaran CLOSED, sisanya masih bisa dipotongkan ke faktur supplier yang sama.
            'candidates' => $canSettle && $readonly ? $this->rows($this->invoices(collect(), true, $payment->kodesupplier), collect(), true) : collect(),
            'openStarts' => $openPeriod->openStarts(SavePayment::SOURCE),
            'openPeriods' => $openPeriod->names(SavePayment::SOURCE, 'OPEN', $payment?->tglpembayaran->toDateString()),
            'banks' => $this->banks(),
            'suppliers' => Supplier::query()->orderBy('namasupplier')->pluck('namasupplier', 'kodesupplier'),
            'own' => $own,
            'lockToken' => $lockToken,
            'lockedBy' => $lockedBy,
            'hasCancelledLines' => $hasCancelledLines,
            'cancellableLines' => $payment && ! $payment->cancel && $mayCancel && ! $lockedBy
                ? $own->map(function (object $line) use ($openPeriod): object {
                    $settled = substr((string) $line->tglpelunasanfaktur, 0, 10);
                    $closed = $openPeriod->isClosed(SavePayment::SOURCE, $settled);

                    return (object) [
                        'rid' => $line->rid,
                        'nofaktur' => $line->nofaktur,
                        'amount' => $line->nominalfaktur,
                        'settled' => $settled,
                        'closed' => $closed,
                        'latest' => $closed ? Branch::today() : min(Branch::today(), CarbonImmutable::parse($settled)->endOfMonth()->toDateString()),
                    ];
                })
                : collect(),
        ]);
    }

    /**
     * Satu baris per baris pembayaran yang tersimpan, ditambah (kalau bisa diisi) satu baris kosong untuk
     * tiap faktur yang masih punya sisa, termasuk yang sudah punya baris di pembayaran ini.
     *
     * @param  Collection<int, object>  $invoices
     * @param  Collection<int, object>  $own
     * @return Collection<int, object{key: string, invoice: object, line: object|null}>
     */
    private function rows(Collection $invoices, Collection $own, bool $editable): Collection
    {
        $lines = $own->groupBy('nofaktur');

        return $invoices->flatMap(function (object $invoice) use ($lines, $editable): array {
            $rows = $lines->get($invoice->nofaktur, collect())
                ->map(fn (object $line): object => (object) ['key' => "L{$line->rid}", 'invoice' => $invoice, 'line' => $line])->all();

            if ($editable && ! $invoice->cancel && (float) $invoice->sisafaktur > 0) {
                $rows[] = (object) ['key' => "N{$invoice->rid}", 'invoice' => $invoice, 'line' => null];
            }

            return $rows;
        });
    }

    /**
     * Faktur milik pembayaran ini, ditambah (kalau $outstanding) faktur yang masih punya sisa.
     *
     * @param  Collection<int, int|string>  $own
     * @return Collection<int, object>
     */
    private function invoices(Collection $own, bool $outstanding, ?string $supplier): Collection
    {
        // Baris hutang dari aplikasi desktop bisa belum mengisi sisafaktur.
        $remaining = DB::raw('coalesce(trhutang.sisafaktur, trhutang.nominalfaktur - coalesce(trhutang.nominalbayar, 0))');

        // shortcut: semua faktur belum lunas dikirim ke halaman; kalau sudah ribuan, cari di server.
        // Dari trpurchasing: faktur yang kemudian dibatalkan sudah tidak punya hutang, tetapi tetap ditampilkan.
        return DB::table('trpurchasing')
            ->leftJoin('trhutang', 'trhutang.nofaktur', '=', 'trpurchasing.nofaktur')
            ->where(fn ($query) => $query
                ->whereIn('trpurchasing.nofaktur', $own->all())
                ->when($outstanding, fn ($query) => $query->orWhere(fn ($query) => $query->where('trpurchasing.cancel', false)->where($remaining, '>', 0)
                    ->when($supplier !== null, fn ($query) => $query->where('trpurchasing.kodesupplier', $supplier)))))
            ->orderBy('trpurchasing.tglfaktur')
            ->orderBy('trpurchasing.nofaktur')
            ->get(['trpurchasing.rid', 'trpurchasing.cancel', 'trpurchasing.nofaktur', 'trpurchasing.tglfaktur', 'trpurchasing.nominalfaktur', DB::raw("{$remaining->getValue(DB::getQueryGrammar())} as sisafaktur"), 'trpurchasing.kodesupplier']);
    }

    /**
     * @return array<string, string> registryidbank => "bank - no rekening - pemilik"
     */
    private function banks(): array
    {
        return Bank::query()->orderBy('bankname')->orderBy('norekening')->get()
            ->mapWithKeys(fn (Bank $bank): array => [$bank->registryidbank => implode(' - ', array_filter([$bank->bankname, $bank->norekening, $bank->namapemilik]))])
            ->all();
    }
}
