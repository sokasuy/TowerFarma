<?php

namespace App\Http\Controllers;

use App\Http\Requests\WarehouseRequest;
use App\Models\Branch;
use App\Models\Warehouse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\View\View;

class WarehouseController extends Controller
{
    public function index(Request $request): View
    {
        $search = $request->string('search')->trim()->toString();

        $warehouses = Warehouse::query()
            ->when($search !== '', function ($query) use ($search) {
                $term = '%'.Str::lower($search).'%';

                $query->where(fn ($query) => $query
                    ->whereRaw('lower(kodegudang) like ?', [$term])
                    ->orWhereRaw('lower(namagudang) like ?', [$term]));
            })
            ->orderBy('kodecabang')
            ->orderBy('kodegudang')
            ->paginate(15)
            ->withQueryString();

        return view('warehouses.index', [
            'warehouses' => $warehouses,
            'search' => $search,
            'branches' => Branch::query()->pluck('namacabang', 'kodecabang'),
        ]);
    }

    public function create(): View
    {
        return $this->form(null);
    }

    public function store(WarehouseRequest $request): RedirectResponse
    {
        Warehouse::create($request->warehouseData());

        return to_route('warehouses.index')->with('success', 'Gudang ditambahkan.');
    }

    public function edit(Warehouse $warehouse): View
    {
        return $this->form($warehouse);
    }

    public function update(WarehouseRequest $request, Warehouse $warehouse): RedirectResponse
    {
        $warehouse->fill([...$request->warehouseData(), 'updated_at' => DB::raw('CURRENT_TIMESTAMP')])->save();

        return to_route('warehouses.index')->with('success', 'Gudang diperbarui.');
    }

    private function form(?Warehouse $warehouse): View
    {
        return view('warehouses.form', [
            'warehouse' => $warehouse,
            'branches' => Branch::choices($warehouse?->kodecabang),
        ]);
    }
}
