@extends('layouts.app', ['title' => 'Pengguna'])

@section('body')
    <div class="card">
        <div class="card-header d-flex flex-wrap justify-content-between gap-2">
            <form action="{{ route('users.index') }}" class="d-flex gap-2">
                <input type="search" name="search" value="{{ $search }}" placeholder="Cari nama atau email" class="form-control form-control-sm">
                <button type="submit" class="btn btn-sm btn-outline-secondary">Cari</button>
            </form>
            @can('FormMasterUser', 'menambah')
                <a href="{{ route('users.create') }}" class="btn btn-sm btn-primary ms-auto">
                    <i class="bi bi-person-plus me-1"></i> Tambah user
                </a>
            @endcan
        </div>
        <div class="card-body table-responsive p-0">
            <table class="table table-striped align-middle mb-0">
                <thead>
                    <tr>
                        <th>Nama</th>
                        <th>Email</th>
                        <th>Role</th>
                        <th>Status</th>
                        <th class="text-end">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($users as $user)
                        <tr>
                            <td>{{ $user->name }}</td>
                            <td>{{ $user->email }}</td>
                            <td>{{ $user->role ?? '-' }}</td>
                            <td>
                                <span class="badge text-bg-{{ $user->isActiveNow() ? 'success' : 'secondary' }}">
                                    {{ ! $user->is_active ? 'Nonaktif' : ($user->isWithinPeriod() ? 'Aktif' : 'Di luar masa aktif') }}
                                </span>
                            </td>
                            <td class="text-end text-nowrap">
                                @if (auth()->user()->canManage($user))
                                    <a href="{{ route('users.edit', $user) }}" class="btn btn-sm btn-outline-primary">{{ auth()->user()->can('FormMasterUser', 'memperbaharui') ? 'Ubah' : 'Lihat' }}</a>
                                    @if (! $user->is(auth()->user()) && auth()->user()->can('FormMasterUser', 'memperbaharui'))
                                        <form action="{{ route('users.status', $user) }}" method="post" class="d-inline"
                                              data-confirm="{{ ($user->is_active ? 'Nonaktifkan' : 'Aktifkan').' user '.$user->name.'?' }}"
                                              onsubmit="return confirm(this.dataset.confirm)">
                                            @csrf
                                            @method('PATCH')
                                            <input type="hidden" name="is_active" value="{{ $user->is_active ? 0 : 1 }}">
                                            <button type="submit" class="btn btn-sm btn-outline-{{ $user->is_active ? 'danger' : 'success' }} ms-1">
                                                {{ $user->is_active ? 'Nonaktifkan' : 'Aktifkan' }}
                                            </button>
                                        </form>
                                    @endif
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="5" class="text-center">Tidak ada data.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if ($users->hasPages())
            <div class="card-footer">{{ $users->links() }}</div>
        @endif
    </div>
@endsection
