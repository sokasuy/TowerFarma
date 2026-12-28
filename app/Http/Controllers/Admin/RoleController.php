<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Role;
use Closure;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\View\View;

class RoleController extends Controller
{
    public function index(): View
    {
        return view('roles.index', [
            'roles' => Role::query()->orderBy('rid')->orderBy('rolename')->get(['rolename', 'superid', 'created_at']),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'rolename' => [
                'bail',
                'required',
                'string',
                'max:100',
                function (string $attribute, mixed $value, Closure $fail): void {
                    if (Role::query()->whereRaw('lower(rolename) = ?', [Str::lower($value)])->exists()) {
                        $fail('Role tersebut sudah ada.');
                    }
                },
            ],
        ]);

        Role::create([
            'rolename' => $validated['rolename'],
            'superid' => Str::limit($request->user()->name, 100, ''),
        ]);

        return to_route('roles.index')->with('success', 'Role ditambahkan.');
    }
}
