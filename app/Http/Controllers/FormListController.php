<?php

namespace App\Http\Controllers;

use App\Http\Requests\FormListRequest;
use App\Models\FormList;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\View\View;

class FormListController extends Controller
{
    public function index(Request $request): View
    {
        $search = $request->string('search')->trim()->toString();

        $forms = FormList::query()
            ->when($search !== '', function ($query) use ($search) {
                $term = '%'.Str::lower($search).'%';

                $query->where(fn ($query) => $query
                    ->whereRaw('lower(formname) like ?', [$term])
                    ->orWhereRaw('lower(displayname) like ?', [$term]));
            })
            ->orderBy('groupmenucode')
            ->orderBy('formname')
            ->paginate(15)
            ->withQueryString();

        return view('form-lists.index', ['forms' => $forms, 'search' => $search]);
    }

    public function create(): View
    {
        return view('form-lists.form', ['form' => null]);
    }

    public function store(FormListRequest $request): RedirectResponse
    {
        FormList::create($request->formData());

        return to_route('form-lists.index')->with('success', 'Form ditambahkan.');
    }

    public function edit(FormList $formList): View
    {
        return view('form-lists.form', ['form' => $formList]);
    }

    public function update(FormListRequest $request, FormList $formList): RedirectResponse
    {
        $formList->fill([...$request->formData(), 'updated_at' => DB::raw('CURRENT_TIMESTAMP')])->save();

        return to_route('form-lists.index')->with('success', 'Form diperbarui.');
    }
}
