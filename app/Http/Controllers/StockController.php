<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\View\View;

/** Hanya baca: stok per item, cabang, dan gudang dari trtransactionmaterial. */
class StockController extends Controller
{
    public function index(Request $request): View
    {
        $search = $request->string('search')->trim()->toString();
        $warehouse = $request->string('gudang')->toString();

        $rows = DB::table('trtransactionmaterial as t')
            ->leftJoin('msitem as item', 'item.kodeitem', '=', 't.kodeitem')
            ->leftJoin('mswarehouse as warehouse', fn ($join) => $join->on('warehouse.kodecabang', '=', 't.kodecabang')->on('warehouse.kodegudang', '=', 't.kodegudang'))
            ->when($warehouse !== '', fn ($query) => $query->whereRaw("t.kodecabang || '|' || t.kodegudang = ?", [$warehouse]))
            ->when($search !== '', function ($query) use ($search) {
                $term = '%'.Str::lower($search).'%';

                $query->where(fn ($query) => $query->whereRaw('lower(t.kodeitem) like ?', [$term])->orWhereRaw('lower(item.namaitem) like ?', [$term]));
            })
            ->groupBy('t.kodeitem', 'item.namaitem', 't.kodecabang', 't.kodegudang', 'warehouse.namagudang')
            ->select('t.kodeitem', 'item.namaitem', 't.kodecabang', 't.kodegudang', 'warehouse.namagudang')
            ->selectRaw('sum(t.qty * t.qtyfactor) as qty')
            ->orderBy('item.namaitem')->orderBy('t.kodeitem')->orderBy('t.kodecabang')->orderBy('t.kodegudang')
            ->paginate(20)->withQueryString();

        return view('stock.index', [
            'rows' => $rows,
            'search' => $search,
            'warehouse' => $warehouse,
            'units' => DB::table('msitemunit')->where('utama', true)->whereIn('kodeitem', array_column($rows->items(), 'kodeitem'))->pluck('satuan', 'kodeitem'),
            'warehouses' => DB::table('mswarehouse')->orderBy('kodecabang')->orderBy('namagudang')->get(['kodecabang', 'kodegudang', 'namagudang']),
        ]);
    }
}
