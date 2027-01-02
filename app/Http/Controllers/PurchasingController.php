<?php

namespace App\Http\Controllers;

use App\Actions\Locking\EditLock;
use App\Actions\Period\OpenPeriod;
use App\Actions\Purchasing\SavePurchasing;
use App\Http\Requests\PurchasingRequest;
use App\Models\Branch;
use App\Models\Coa;
use App\Models\General;
use App\Models\ItemUnit;
use App\Models\Purchasing;
use App\Models\Supplier;
use App\Models\Warehouse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\View\View;

class PurchasingController extends Controller
{
    public function index(Request $request, OpenPeriod $openPeriod): View
    {
        $search = $request->string('search')->trim()->toString();

        $purchasings = Purchasing::query()
            ->when($search !== '', function ($query) use ($search) {
                $term = '%'.Str::lower($search).'%';

                $query->where(fn ($query) => $query
                    ->whereRaw('lower(nofaktur) like ?', [$term])
                    ->orWhereRaw('lower(kodesupplier) like ?', [$term])
                    ->orWhereIn('kodesupplier', Supplier::query()->select('kodesupplier')->whereRaw('lower(namasupplier) like ?', [$term])));
            })
            ->orderByDesc('tglfaktur')
            ->orderByDesc('rid')
            ->paginate(15)
            ->withQueryString();

        return view('purchasings.index', [
            'purchasings' => $purchasings,
            'closedPeriods' => $openPeriod->names(SavePurchasing::SOURCE, 'CLOSED'),
            'openPeriod' => $openPeriod,
            'search' => $search,
            'suppliers' => Supplier::query()->pluck('namasupplier', 'kodesupplier'),
            'paid' => DB::table('trhutang')->whereIn('nofaktur', $purchasings->pluck('nofaktur')->all())->where('nominalbayar', '>', 0)->pluck('nofaktur')->all(),
        ]);
    }

    public function create(): View
    {
        return $this->form(null);
    }

    public function store(PurchasingRequest $request, SavePurchasing $savePurchasing): RedirectResponse
    {
        $purchasing = $savePurchasing->handle(null, $request->headerData(), $request->validated('lines'));

        return to_route('purchasings.index')->with('success', "Pembelian {$purchasing->nofaktur} disimpan.");
    }

    public function edit(Purchasing $purchasing): View
    {
        return $this->form($purchasing);
    }

    public function lock(Request $request, Purchasing $purchasing, EditLock $editLock): mixed
    {
        abort_unless($request->user()->can('FormPembelian', 'memperbaharui') || $request->user()->can('FormPembelian', 'menghapus'), 403);

        return $editLock->ping($request, $purchasing);
    }

    public function update(PurchasingRequest $request, Purchasing $purchasing, SavePurchasing $savePurchasing, EditLock $editLock): RedirectResponse
    {
        $editLock->guard($purchasing, $request->user(), $request->input('token_edit'),
            fn () => $savePurchasing->handle($purchasing, $request->headerData(), $request->validated('lines')));

        return to_route('purchasings.index')->with('success', "Pembelian {$purchasing->nofaktur} diperbarui.");
    }

    public function destroy(Request $request, Purchasing $purchasing, SavePurchasing $savePurchasing, OpenPeriod $openPeriod, EditLock $editLock): RedirectResponse
    {
        $invoiceDate = $purchasing->tglfaktur->toDateString();
        $closed = $openPeriod->isClosed(SavePurchasing::SOURCE, $invoiceDate);
        // Tanggal cancel paling lambat hari ini; selama periode faktur belum CLOSED, tetap di bulan faktur.
        $latest = $closed ? Branch::today() : min(Branch::today(), $purchasing->tglfaktur->endOfMonth()->toDateString());
        $data = $request->validate(
            [
                'tglcancel' => ['bail', 'required', 'date_format:Y-m-d', "after_or_equal:{$invoiceDate}", "before_or_equal:{$latest}"],
                'keterangancancel' => ['nullable', 'string', 'max:255'],
                'konfirmasi' => $closed ? ['accepted'] : [],
            ],
            attributes: ['tglcancel' => 'tanggal cancel', 'keterangancancel' => 'keterangan cancel', 'konfirmasi' => 'konfirmasi cancel'],
        );
        $note = Str::upper(Str::squish((string) ($data['keterangancancel'] ?? ''))) ?: null;

        $editLock->guard($purchasing, $request->user(), $request->input('token_edit'),
            fn () => $savePurchasing->cancel($purchasing, $data['tglcancel'], $note, $request->user()->auditName()));

        return to_route('purchasings.index')->with('success', "Pembelian {$purchasing->nofaktur} dibatalkan.");
    }

    private function form(?Purchasing $purchasing): View
    {
        $details = $purchasing ? $purchasing->details()->get() : collect();
        $items = PurchasingRequest::items($details->pluck('kodeitem')->all());
        $units = ItemUnit::query()->whereIn('kodeitem', $items->modelKeys())->orderByDesc('utama')->orderBy('rid')->get()->groupBy('kodeitem');
        $branches = Branch::choices($purchasing?->kodecabang);
        $openPeriod = app(OpenPeriod::class);

        $user = request()->user();
        $lockToken = $lockedBy = null;
        $mayChange = $user->can('FormPembelian', 'memperbaharui');

        $periodClosed = $purchasing && $openPeriod->isClosed(SavePurchasing::SOURCE, $purchasing->tglfaktur->toDateString());
        // Dikunci hanya kalau user ini punya tombol aksi: Simpan atau Batalkan.
        $hasAction = $purchasing && ! $purchasing->cancel && ! $purchasing->isPaid()
            && ($user->can('FormPembelian', 'menghapus') || ($mayChange && ! $periodClosed));

        if ($hasAction) {
            $editLock = app(EditLock::class);
            $lockToken = $editLock->token($purchasing);
            $lockedBy = $editLock->acquire($purchasing, $user, $lockToken);
        }

        $paymentHistory = (bool) $purchasing?->hasPaymentHistory();
        $suppliers = PurchasingRequest::suppliers($purchasing?->kodesupplier);

        return view('purchasings.form', [
            'purchasing' => $purchasing,
            'lockToken' => $lockToken,
            'lockedBy' => $lockedBy,
            'paid' => (bool) $purchasing?->isPaid(),
            'periodClosed' => $periodClosed,
            'paymentHistory' => $paymentHistory,
            'openStarts' => $openPeriod->openStarts(SavePurchasing::SOURCE),
            'openPeriods' => $openPeriod->names(SavePurchasing::SOURCE, 'OPEN', $purchasing?->tglfaktur->toDateString()),
            'suppliers' => $paymentHistory ? array_intersect_key($suppliers, [$purchasing->kodesupplier => true]) : $suppliers,
            'dueTerms' => General::dueTerms($purchasing?->jatuhtempo),
            'supplierTerms' => Supplier::query()->whereIn('kodesupplier', array_keys($suppliers))->pluck('jatuhtempo', 'kodesupplier'),
            'branches' => $branches,
            'warehouses' => Warehouse::query()->whereIn('kodecabang', array_keys($branches))->orderBy('kodegudang')->get(['kodecabang', 'kodegudang', 'namagudang']),
            'liabilityAccounts' => Coa::liabilityChoices($purchasing?->noakun),
            'distributionAccounts' => Coa::distributionChoices($details->pluck('noakundistribusi')->all()),
            'manufacturers' => PurchasingRequest::manufacturers($details->pluck('namapabrik')->filter()->all()),
            'itemChoices' => $items->mapWithKeys(fn ($item): array => [$item->kodeitem => [
                'name' => $item->namaitem,
                'account' => $item->noakunpersediaan,
                'stockable' => $item->stockable,
                'units' => $units->get($item->kodeitem)?->pluck('satuan')->all() ?? [],
            ]])->all(),
            'lineRows' => $purchasing ? $details->map(fn ($detail): array => $detail->only([
                'rid', 'kodeitem', 'qty', 'satuan', 'harga', 'namapabrik', 'tglexpired', 'noakundistribusi', 'keterangan',
            ]))->all() : [[]],
        ]);
    }
}
