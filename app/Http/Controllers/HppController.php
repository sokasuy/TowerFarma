<?php

namespace App\Http\Controllers;

use App\Actions\Hpp\MonthlyHpp;
use Carbon\CarbonImmutable;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\View\View;

/** Hanya baca: HPP bulanan per item beserta rincian hitungannya. */
class HppController extends Controller
{
    public function index(Request $request): View
    {
        $search = $request->string('search')->trim()->toString();
        $period = $request->string('periode')->toString();

        $rows = DB::table('trhpp')->leftJoin('msitem', 'msitem.kodeitem', '=', 'trhpp.kodeitem')
            ->when($period !== '', fn ($query) => $query->where('trhpp.periodname', $period))
            ->when($search !== '', function ($query) use ($search) {
                $term = '%'.Str::lower($search).'%';

                $query->where(fn ($query) => $query->whereRaw('lower(trhpp.kodeitem) like ?', [$term])->orWhereRaw('lower(msitem.namaitem) like ?', [$term]));
            })
            ->orderByDesc('trhpp.periodstart')->orderBy('msitem.namaitem')
            ->select('trhpp.rid', 'trhpp.kodeitem', 'trhpp.periodname', 'trhpp.hpp', 'msitem.namaitem')
            ->paginate(20)->withQueryString();

        return view('hpp.index', [
            'rows' => $rows,
            'search' => $search,
            'period' => $period,
            'periods' => DB::table('trhpp')->select('periodname', 'periodstart')->distinct()->orderByDesc('periodstart')->pluck('periodname'),
        ]);
    }

    public function show(int $hpp, MonthlyHpp $monthlyHpp): View
    {
        $row = DB::table('trhpp')->where('rid', $hpp)->first() ?? abort(404);
        $details = DB::table('trhppdetail as d')
            ->leftJoin('trpurchasingdetail as line', fn ($join) => $join->on('line.rid', '=', 'd.trxsourcetablerid')->where('d.trxsourcetable', 'trpurchasingdetail'))
            ->leftJoin('trpurchasing as invoice', 'invoice.nofaktur', '=', 'line.nofaktur')
            ->where('d.kodeitem', $row->kodeitem)->where('d.periodname', $row->periodname)
            ->orderBy('d.rid')
            ->get(['d.qty', 'd.nilai', 'd.total', 'd.trxsource', 'invoice.rid as invoice_rid', 'invoice.nofaktur', 'invoice.tglfaktur', 'invoice.tglcancel']);

        return view('hpp.show', [
            'row' => $row,
            'name' => DB::table('msitem')->where('kodeitem', $row->kodeitem)->value('namaitem') ?? $row->kodeitem,
            'unit' => DB::table('msitemunit')->where('kodeitem', $row->kodeitem)->where('utama', true)->value('satuan'),
            'calculation' => $monthlyHpp->calculate($row->kodeitem, CarbonImmutable::parse($row->periodstart)),
            'details' => $details,
        ]);
    }
}
