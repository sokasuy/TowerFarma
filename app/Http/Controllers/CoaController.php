<?php

namespace App\Http\Controllers;

use App\Http\Requests\BranchRequest;
use App\Http\Requests\CoaRequest;
use App\Models\Coa;
use App\Models\General;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\View\View;

class CoaController extends Controller
{
    public function index(Request $request): View
    {
        $search = $request->string('search')->trim()->toString();

        $accounts = Coa::query()
            ->when($search !== '', function ($query) use ($search) {
                $term = '%'.Str::lower($search).'%';

                $query->where(fn ($query) => $query
                    ->whereRaw('lower(noakun) like ?', [$term])
                    ->orWhereRaw('lower(namaakun) like ?', [$term]));
            })
            ->orderBy('noakun')
            ->paginate(15)
            ->withQueryString();

        return view('coa.index', ['accounts' => $accounts, 'search' => $search]);
    }

    public function create(): View
    {
        return $this->form(null);
    }

    public function store(CoaRequest $request): RedirectResponse
    {
        Coa::create($request->coaData());

        return to_route('coa.index')->with('success', 'Akun ditambahkan.');
    }

    public function edit(Coa $coa): View
    {
        return $this->form($coa);
    }

    public function update(CoaRequest $request, Coa $coa): RedirectResponse
    {
        $coa->fill([...$request->coaData(), 'updated_at' => DB::raw('CURRENT_TIMESTAMP')])->save();

        return to_route('coa.index')->with('success', 'Akun diperbarui.');
    }

    private function form(?Coa $coa): View
    {
        return view('coa.form', [
            'coa' => $coa,
            'groups' => BranchRequest::choices(General::ACCOUNT_GROUP, $coa?->kelompok),
        ]);
    }
}
