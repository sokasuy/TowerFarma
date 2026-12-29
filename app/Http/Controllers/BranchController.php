<?php

namespace App\Http\Controllers;

use App\Http\Requests\BranchRequest;
use App\Models\Branch;
use App\Models\General;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\View\View;

class BranchController extends Controller
{
    public function index(Request $request): View
    {
        $search = $request->string('search')->trim()->toString();

        $branches = Branch::query()
            ->when($search !== '', function ($query) use ($search) {
                $term = '%'.Str::lower($search).'%';

                $query->where(fn ($query) => $query
                    ->whereRaw('lower(kodecabang) like ?', [$term])
                    ->orWhereRaw('lower(namacabang) like ?', [$term]));
            })
            ->orderBy('kodecabang')
            ->paginate(15)
            ->withQueryString();

        return view('branches.index', ['branches' => $branches, 'search' => $search]);
    }

    public function create(): View
    {
        return $this->form(null);
    }

    public function store(BranchRequest $request): RedirectResponse
    {
        Branch::create($request->branchData());

        return to_route('branches.index')->with('success', 'Cabang ditambahkan.');
    }

    public function edit(Branch $branch): View
    {
        return $this->form($branch);
    }

    public function update(BranchRequest $request, Branch $branch): RedirectResponse
    {
        $branch->fill([...$request->branchData(), 'updated_at' => DB::raw('CURRENT_TIMESTAMP')])->save();

        return to_route('branches.index')->with('success', 'Cabang diperbarui.');
    }

    private function form(?Branch $branch): View
    {
        return view('branches.form', [
            'branch' => $branch,
            'cities' => BranchRequest::choices(General::CITY, $branch?->kota),
            'provinces' => BranchRequest::choices(General::PROVINCE, $branch?->provinsi),
        ]);
    }
}
