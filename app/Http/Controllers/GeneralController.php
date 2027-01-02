<?php

namespace App\Http\Controllers;

use App\Http\Requests\GeneralRequest;
use App\Models\General;
use App\Models\GeneralCategory;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\View\View;

class GeneralController extends Controller
{
    public function index(Request $request): View
    {
        $category = $request->string('kategori')->toString();
        $search = $request->string('search')->trim()->toString();

        $generals = General::query()
            ->when($category !== '', fn ($query) => $query->where('kategori', $category))
            ->when($search !== '', function ($query) use ($search) {
                $term = '%'.Str::lower($search).'%';

                $query->where(fn ($query) => $query
                    ->whereRaw('lower(kode) like ?', [$term])
                    ->orWhereRaw('lower(keterangan) like ?', [$term]));
            })
            ->orderBy('kategori')
            ->orderBy('keterangan')
            ->paginate(15)
            ->withQueryString();

        return view('generals.index', [
            'generals' => $generals,
            'categories' => GeneralCategory::names(),
            'editable' => GeneralCategory::editableNames(),
            'category' => $category,
            'search' => $search,
        ]);
    }

    public function create(): View
    {
        return view('generals.form', [
            'general' => null,
            'categories' => GeneralCategory::editableNames(),
            'locked' => false,
            'used' => false,
        ]);
    }

    public function store(GeneralRequest $request): RedirectResponse
    {
        General::create($request->generalData());

        return to_route('generals.index')->with('success', 'Data ditambahkan.');
    }

    public function edit(General $general): View
    {
        $editable = GeneralCategory::editableNames();
        $used = $general->usedByTransaction();
        $locked = $used || ! in_array($general->kategori, $editable, true);

        return view('generals.form', [
            'general' => $general,
            'categories' => $locked ? [$general->kategori] : $editable,
            'locked' => $locked,
            'used' => $used,
        ]);
    }

    public function update(GeneralRequest $request, General $general): RedirectResponse
    {
        $general->fill([...$request->generalData(), 'updated_at' => DB::raw('CURRENT_TIMESTAMP')])->save();

        return to_route('generals.index')->with('success', 'Data diperbarui.');
    }
}
