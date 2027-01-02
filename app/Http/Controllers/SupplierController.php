<?php

namespace App\Http\Controllers;

use App\Http\Requests\SupplierRequest;
use App\Models\General;
use App\Models\Supplier;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\View\View;

class SupplierController extends Controller
{
    public function index(Request $request): View
    {
        $search = $request->string('search')->trim()->toString();

        $suppliers = Supplier::query()
            ->when($search !== '', function ($query) use ($search) {
                $term = '%'.Str::lower($search).'%';

                $query->where(fn ($query) => $query
                    ->whereRaw('lower(kodesupplier) like ?', [$term])
                    ->orWhereRaw('lower(namasupplier) like ?', [$term]));
            })
            ->orderBy('kodesupplier')
            ->paginate(15)
            ->withQueryString();

        return view('suppliers.index', ['suppliers' => $suppliers, 'search' => $search]);
    }

    public function create(): View
    {
        return view('suppliers.form', ['supplier' => null, 'dueTerms' => General::dueTerms()]);
    }

    public function store(SupplierRequest $request): RedirectResponse
    {
        Supplier::create($request->supplierData());

        return to_route('suppliers.index')->with('success', 'Supplier ditambahkan.');
    }

    public function edit(Supplier $supplier): View
    {
        return view('suppliers.form', ['supplier' => $supplier, 'dueTerms' => General::dueTerms($supplier->jatuhtempo)]);
    }

    public function update(SupplierRequest $request, Supplier $supplier): RedirectResponse
    {
        $supplier->fill([...$request->supplierData(), 'updated_at' => DB::raw('CURRENT_TIMESTAMP')])->save();

        return to_route('suppliers.index')->with('success', 'Supplier diperbarui.');
    }
}
