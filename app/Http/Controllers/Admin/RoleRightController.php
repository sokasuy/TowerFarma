<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\RoleRightRequest;
use App\Models\FormList;
use App\Models\Role;
use App\Models\RoleRight;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class RoleRightController extends Controller
{
    public function index(Request $request): View
    {
        $role = $request->string('role')->toString();

        return view('role-rights.index', [
            'rights' => RoleRight::query()
                ->when($role !== '', fn ($query) => $query->where('role', $role))
                ->orderBy('role')
                ->orderBy('formname')
                ->paginate(15)
                ->withQueryString(),
            'roles' => Role::query()->orderBy('rolename')->pluck('rolename')->all(),
            'role' => $role,
            'forms' => FormList::options(),
        ]);
    }

    public function create(Request $request): View
    {
        return view('role-rights.form', [
            'right' => null,
            'roles' => RoleRight::rolesEditableBy($request->user()),
            'forms' => FormList::options(),
            'readonly' => false,
        ]);
    }

    public function store(RoleRightRequest $request): RedirectResponse
    {
        RoleRight::create($request->rightData());

        return to_route('role-rights.index')->with('success', 'Hak akses ditambahkan.');
    }

    public function edit(Request $request, RoleRight $roleRight): View
    {
        return view('role-rights.form', [
            'right' => $roleRight,
            'roles' => [$roleRight->role],
            'forms' => FormList::options(),
            'readonly' => ! $request->user()->can('FormMasterRoleRight', 'memperbaharui')
                || ! in_array($roleRight->role, RoleRight::rolesEditableBy($request->user()), true),
        ]);
    }

    public function update(RoleRightRequest $request, RoleRight $roleRight): RedirectResponse
    {
        $roleRight->fill([...$request->rightData(), 'updated_at' => DB::raw('CURRENT_TIMESTAMP')])->save();

        return to_route('role-rights.index')->with('success', 'Hak akses diperbarui.');
    }
}
