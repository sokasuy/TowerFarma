<?php

namespace App\Http\Controllers;

use App\Actions\Items\SaveItem;
use App\Http\Requests\BranchRequest;
use App\Http\Requests\ItemRequest;
use App\Models\Coa;
use App\Models\General;
use App\Models\Item;
use App\Models\UnitConversion;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\View\View;

class ItemController extends Controller
{
    public function index(Request $request): View
    {
        $search = $request->string('search')->trim()->toString();

        $items = Item::query()
            ->when($search !== '', function ($query) use ($search) {
                $term = '%'.Str::lower($search).'%';

                $query->where(fn ($query) => $query
                    ->whereRaw('lower(kodeitem) like ?', [$term])
                    ->orWhereRaw('lower(namaitem) like ?', [$term]));
            })
            ->orderBy('namaitem')
            ->paginate(15)
            ->withQueryString();

        return view('items.index', [
            'items' => $items,
            'search' => $search,
            'types' => General::codes(General::ITEM_TYPE),
            'categories' => General::codes(General::ITEM_CATEGORY),
        ]);
    }

    public function create(): View
    {
        return $this->form(null);
    }

    public function store(ItemRequest $request, SaveItem $saveItem): RedirectResponse
    {
        $item = $this->save($request, $saveItem, null);

        return to_route('items.index')->with('success', "Item ditambahkan dengan kode {$item->kodeitem}.");
    }

    /** Untuk form tambah: kode usulan dari nama, dan item yang sudah memakai kode tersebut. */
    public function code(Request $request): JsonResponse
    {
        $generated = Item::codeFrom($request->string('namaitem')->toString());
        $code = $request->string('kodeitem')->trim()->upper()->toString() ?: $generated;
        $duplicate = $code === '' ? null : Item::query()->whereRaw('lower(kodeitem) = ?', [Str::lower($code)])->first();

        return response()->json([
            'generated' => $generated,
            'code' => $code,
            'duplicate' => $duplicate ? ['name' => $duplicate->namaitem, 'url' => route('items.show', $duplicate)] : null,
        ]);
    }

    /** Potongan HTML untuk pop up informasi item. */
    public function show(Item $item): View
    {
        return view('items.info', [
            'item' => $item,
            'type' => General::codes(General::ITEM_TYPE, $item->kodetipe)[$item->kodetipe],
            'category' => General::codes(General::ITEM_CATEGORY, $item->kodekategori)[$item->kodekategori],
            'kind' => General::codes(General::ITEM_KIND, $item->kodejenis)[$item->kodejenis],
            'account' => $item->noakunpersediaan ? Coa::inventoryChoices($item->noakunpersediaan)[$item->noakunpersediaan] : '-',
            'units' => $item->units()->get(),
            'conversions' => $item->conversions()->get(),
        ]);
    }

    public function edit(Item $item): View
    {
        return $this->form($item);
    }

    public function update(ItemRequest $request, Item $item, SaveItem $saveItem): RedirectResponse
    {
        $this->save($request, $saveItem, $item);

        return to_route('items.index')->with('success', "Item {$item->kodeitem} diperbarui.");
    }

    private function save(ItemRequest $request, SaveItem $saveItem, ?Item $item): Item
    {
        return $saveItem->handle(
            $item,
            $request->itemData(),
            $request->validated('units'),
            (string) $request->validated('utama'),
            $request->validated('conversions') ?? [],
        );
    }

    private function form(?Item $item): View
    {
        $units = $item ? $item->units()->get() : collect();
        $defaultKey = $units->search(fn ($unit) => $unit->utama);

        // Satu baris per pasangan: yang rid-nya lebih kecil. Kebalikannya dibuat ulang saat disimpan.
        $allConversions = $item ? $item->conversions()->get() : collect();
        $conversions = $item
            ? $allConversions->unique(function (UnitConversion $conversion): string {
                $pair = [$conversion->satuanasal, $conversion->satuantujuan];
                sort($pair);

                return implode('|', $pair);
            })
            : collect();

        $unitChoices = BranchRequest::choices(General::UNIT, null);

        return view('items.form', [
            'item' => $item,
            'hasStock' => (bool) $item?->hasStock(),
            'lockedUnit' => $item?->isUsed() ? $item->mainUnit() : null,
            'usedUnits' => $item?->usedUnits() ?? [],
            'expiries' => $item?->stockable ? $item->activeExpiries() : null,
            'types' => General::codes(General::ITEM_TYPE, $item?->kodetipe),
            'categories' => General::codes(General::ITEM_CATEGORY, $item?->kodekategori),
            'kinds' => General::codes(General::ITEM_KIND, $item?->kodejenis),
            'accounts' => Coa::inventoryChoices($item?->noakunpersediaan),
            'discontinuedAccount' => $item?->noakunpersediaan
                ? Coa::query()->where('noakun', $item->noakunpersediaan)->where('discontinue', true)->first()
                : null,
            'unitChoices' => array_values(array_unique([...$unitChoices, ...$units->pluck('satuan')->all()])),
            'unitRows' => $item ? $units->map(fn ($unit) => ['satuan' => $unit->satuan])->all() : [['satuan' => '']],
            'defaultKey' => $defaultKey === false ? 0 : $defaultKey,
            'conversionRows' => $conversions->map(fn (UnitConversion $conversion) => [
                'qtyasal' => rtrim(rtrim($conversion->qtyasal, '0'), '.'),
                'satuanasal' => $conversion->satuanasal,
                'qtytujuan' => rtrim(rtrim($conversion->qtytujuan, '0'), '.'),
                'satuantujuan' => $conversion->satuantujuan,
                'balik' => $allConversions->first(fn (UnitConversion $other): bool => $other->rid !== $conversion->rid
                    && $other->satuanasal === $conversion->satuantujuan && $other->satuantujuan === $conversion->satuanasal)?->qtytujuan,
            ])->values()->all(),
        ]);
    }
}
