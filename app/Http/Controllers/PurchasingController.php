<?php

namespace App\Http\Controllers;

use App\Actions\Period\OpenPeriod;
use App\Actions\Purchasing\SavePurchasing;
use App\Http\Requests\PurchasingRequest;
use App\Models\Branch;
use App\Models\Coa;
use App\Models\ItemUnit;
use App\Models\Purchasing;
use App\Models\Supplier;
use App\Models\Warehouse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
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

    public function update(PurchasingRequest $request, Purchasing $purchasing, SavePurchasing $savePurchasing): RedirectResponse
    {
        $savePurchasing->handle($purchasing, $request->headerData(), $request->validated('lines'));

        return to_route('purchasings.index')->with('success', "Pembelian {$purchasing->nofaktur} diperbarui.");
    }

    public function destroy(Request $request, Purchasing $purchasing, SavePurchasing $savePurchasing, OpenPeriod $openPeriod): RedirectResponse
    {
        $invoiceDate = $purchasing->tglfaktur->toDateString();
        $closed = $openPeriod->isClosed(SavePurchasing::SOURCE, $invoiceDate);
        // Belum CLOSED: hanya di bulan faktur. Sudah CLOSED: tanggal sesudah periode OPEN terakhir akan
        // menutup periode yang sedang berjalan.
        $latest = $closed
            ? max(Branch::today(), $invoiceDate, $openPeriod->latestOpenEnd(SavePurchasing::SOURCE))
            : $purchasing->tglfaktur->endOfMonth()->toDateString();
        $data = $request->validate(
            [
                'tglcancel' => ['bail', 'required', 'date_format:Y-m-d', "after_or_equal:{$invoiceDate}", "before_or_equal:{$latest}"],
                'keterangancancel' => ['nullable', 'string', 'max:255'],
                'konfirmasi' => $closed ? ['accepted'] : [],
            ],
            attributes: ['tglcancel' => 'tanggal cancel', 'keterangancancel' => 'keterangan cancel', 'konfirmasi' => 'konfirmasi cancel'],
        );
        $note = Str::upper(Str::squish((string) ($data['keterangancancel'] ?? ''))) ?: null;

        $savePurchasing->cancel($purchasing, $data['tglcancel'], $note, $request->user()->auditName());

        return to_route('purchasings.index')->with('success', "Pembelian {$purchasing->nofaktur} dibatalkan.");
    }

    private function form(?Purchasing $purchasing): View
    {
        $details = $purchasing ? $purchasing->details()->get() : collect();
        $items = PurchasingRequest::items($details->pluck('kodeitem')->all());
        $units = ItemUnit::query()->whereIn('kodeitem', $items->modelKeys())->orderByDesc('utama')->orderBy('rid')->get()->groupBy('kodeitem');
        $branches = Branch::choices($purchasing?->kodecabang);
        $openPeriod = app(OpenPeriod::class);

        return view('purchasings.form', [
            'purchasing' => $purchasing,
            'periodClosed' => $purchasing && $openPeriod->isClosed(SavePurchasing::SOURCE, $purchasing->tglfaktur->toDateString()),
            'openPeriods' => $openPeriod->names(SavePurchasing::SOURCE, 'OPEN', $purchasing?->tglfaktur->toDateString()),
            'suppliers' => PurchasingRequest::suppliers($purchasing?->kodesupplier),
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
