@extends('layouts.app', ['title' => 'Master Role Right'])

@section('body')
    <div class="alert alert-info">Superuser selalu punya semua hak. Role lain hanya bisa membuka form yang diberi hak di sini.</div>

    <div class="card">
        <div class="card-header d-flex flex-wrap justify-content-between gap-2">
            <form action="{{ route('role-rights.index') }}" class="d-flex gap-2">
                <select name="role" class="form-select form-select-sm w-auto" aria-label="Role">
                    <option value="">Semua role</option>
                    @foreach ($roles as $name)
                        <option value="{{ $name }}" @selected($name === $role)>{{ $name }}</option>
                    @endforeach
                </select>
                <button type="submit" class="btn btn-sm btn-outline-secondary">Cari</button>
            </form>
            @can('FormMasterRoleRight', 'menambah')
                <a href="{{ route('role-rights.create') }}" class="btn btn-sm btn-primary ms-auto">
                    <i class="bi bi-plus-lg me-1"></i> Tambah hak akses
                </a>
            @endcan
        </div>
        <div class="card-body table-responsive p-0">
            <table class="table table-striped align-middle mb-0">
                <thead>
                    <tr>
                        <th>Role</th>
                        <th>Form</th>
                        @foreach (\App\Models\RoleRight::RIGHTS as $column)
                            <th class="text-center">{{ ucfirst($column) }}</th>
                        @endforeach
                        <th class="text-end">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($rights as $right)
                        <tr>
                            <td>{{ $right->role }}</td>
                            <td>{{ $forms[$right->formname] ?? $right->formname }}</td>
                            @foreach (\App\Models\RoleRight::RIGHTS as $column)
                                <td class="text-center">
                                    <i @class(['bi', 'bi-check-lg text-success' => $right->{$column}, 'bi-dash text-secondary' => ! $right->{$column}]) aria-hidden="true"></i>
                                    <span class="visually-hidden">{{ $right->{$column} ? 'Ya' : 'Tidak' }}</span>
                                </td>
                            @endforeach
                            <td class="text-end">
                                <a href="{{ route('role-rights.edit', $right) }}" class="btn btn-sm btn-outline-primary">{{ auth()->user()->can('FormMasterRoleRight', 'memperbaharui') ? 'Ubah' : 'Lihat' }}</a>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="8" class="text-center">Tidak ada data.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if ($rights->hasPages())
            <div class="card-footer">{{ $rights->links() }}</div>
        @endif
    </div>
@endsection
