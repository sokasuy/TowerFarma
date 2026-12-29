<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\UserRequest;
use App\Models\Role;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rules\Password;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class UserController extends Controller
{
    public function index(Request $request): View
    {
        $search = trim($request->string('search')->toString());

        return view('users.index', [
            'search' => $search,
            'users' => User::query()
                ->when($search !== '', function ($query) use ($search) {
                    $term = '%'.Str::lower($search).'%';

                    $query->where(fn ($query) => $query
                        ->whereRaw('lower(name) like ?', [$term])
                        ->orWhereRaw('lower(email) like ?', [$term]));
                })
                ->orderBy('name')
                ->paginate(15)
                ->withQueryString(),
        ]);
    }

    public function create(Request $request): View
    {
        return view('users.form', [
            'user' => null,
            'roles' => $this->assignableRoles($request->user()),
        ]);
    }

    public function store(UserRequest $request): RedirectResponse
    {
        $user = new User($request->safe()->only(['name', 'email', 'password', 'startdate', 'enddate']));
        $user->role = $request->validated('role');
        $user->email_verified_at = now();
        $user->save();

        return to_route('users.index')->with('success', 'User ditambahkan.');
    }

    public function edit(Request $request, User $user): View
    {
        $this->ensureCanManage($request, $user);

        return view('users.form', [
            'user' => $user,
            'roles' => $this->assignableRoles($request->user(), $user),
        ]);
    }

    public function update(UserRequest $request, User $user): RedirectResponse
    {
        if ($user->isLastPermanentSuperuser() && $request->validated('role') !== Role::SUPERUSER) {
            throw ValidationException::withMessages(['role' => 'Superuser terakhir tidak bisa diturunkan.']);
        }

        $user->fill($request->safe()->only(['name', 'email', 'startdate']));
        $user->enddate = $request->validated('enddate');
        $user->role = $request->validated('role');
        $user->save();

        return to_route('users.index')->with('success', 'User diperbarui.');
    }

    public function updatePassword(Request $request, User $user): RedirectResponse
    {
        $this->ensureCanManage($request, $user);

        $validated = $request->validate([
            'password' => ['required', 'string', Password::default(), 'confirmed'],
        ]);

        $user->password = $validated['password'];
        $this->revokeAccess($request, $user);

        return to_route('users.index')->with('success', 'Password diganti.');
    }

    public function updateStatus(Request $request, User $user): RedirectResponse
    {
        $this->ensureCanManage($request, $user);

        $active = $request->validate(['is_active' => ['required', 'boolean']])['is_active'];

        abort_if(! $active && $user->is($request->user()), 403, 'Anda tidak bisa menonaktifkan akun sendiri.');
        abort_if(! $active && $user->isLastPermanentSuperuser(), 403, 'Superuser terakhir tidak bisa dinonaktifkan.');

        $user->is_active = (bool) $active;
        $this->revokeAccess($request, $user);

        return back()->with('success', $active ? 'User diaktifkan.' : 'User dinonaktifkan.');
    }

    private function ensureCanManage(Request $request, User $user): void
    {
        abort_unless($request->user()->canManage($user), 403);
    }

    /**
     * Simpan user lalu putuskan sesi lain dan token "ingat saya" miliknya.
     */
    private function revokeAccess(Request $request, User $user): void
    {
        $user->setRememberToken(Str::random(60));
        $user->save();

        DB::table(config('session.table'))
            ->where('user_id', $user->getKey())
            ->where('id', '!=', $request->session()->getId())
            ->delete();
    }

    /**
     * Role yang sedang dipakai target tetap ditawarkan, supaya tidak terhapus saat disimpan.
     *
     * @return list<string>
     */
    private function assignableRoles(User $actor, ?User $target = null): array
    {
        return array_values(Role::query()
            ->when(! $actor->isSuperuser(), fn ($query) => $query->whereNotIn(
                'rolename',
                array_diff(Role::PRIVILEGED, [$target?->role]),
            ))
            ->orderBy('rolename')
            ->get()
            ->map(fn (Role $role): string => $role->rolename)
            ->all());
    }
}
