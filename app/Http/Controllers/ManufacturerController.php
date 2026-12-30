<?php

namespace App\Http\Controllers;

use App\Http\Requests\ManufacturerRequest;
use App\Models\Attachment;
use App\Models\Manufacturer;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\View\View;

class ManufacturerController extends Controller
{
    public function index(Request $request): View
    {
        $search = $request->string('search')->trim()->toString();

        $manufacturers = Manufacturer::query()
            ->when($search !== '', fn ($query) => $query->whereRaw('lower(namapabrik) like ?', ['%'.Str::lower($search).'%']))
            ->orderBy('namapabrik')
            ->paginate(15)
            ->withQueryString();

        return view('manufacturers.index', ['manufacturers' => $manufacturers, 'search' => $search]);
    }

    public function create(): View
    {
        return view('manufacturers.form', ['manufacturer' => null]);
    }

    public function store(ManufacturerRequest $request): RedirectResponse
    {
        Manufacturer::create($request->manufacturerData());

        return to_route('manufacturers.index')->with('success', 'Pabrik ditambahkan.');
    }

    public function edit(Manufacturer $manufacturer): View
    {
        return view('manufacturers.form', ['manufacturer' => $manufacturer]);
    }

    public function update(ManufacturerRequest $request, Manufacturer $manufacturer): RedirectResponse
    {
        $oldName = (string) $manufacturer->namapabrik;

        DB::transaction(function () use ($request, $manufacturer, $oldName) {
            $manufacturer->fill([...$request->manufacturerData(), 'updated_at' => DB::raw('CURRENT_TIMESTAMP')])->save();
            Attachment::moveOwner($manufacturer, $oldName);
        });

        return to_route('manufacturers.index')->with('success', 'Pabrik diperbarui.');
    }
}
