@extends('layouts.app', ['title' => 'Master Form List'])

@section('body')
    <div class="card">
        <div class="card-header d-flex flex-wrap justify-content-between gap-2">
            <form action="{{ route('form-lists.index') }}" class="d-flex gap-2">
                <input type="search" name="search" value="{{ $search }}" placeholder="Cari nama form" aria-label="Cari nama form" class="form-control form-control-sm">
                <button type="submit" class="btn btn-sm btn-outline-secondary">Cari</button>
            </form>
            @can('FormMasterFormList', 'menambah')
                <a href="{{ route('form-lists.create') }}" class="btn btn-sm btn-primary ms-auto">
                    <i class="bi bi-plus-lg me-1"></i> Tambah form
                </a>
            @endcan
        </div>
        <div class="card-body table-responsive p-0">
            <table class="table table-striped align-middle mb-0">
                <thead>
                    <tr>
                        <th>Nama form</th>
                        <th>Nama tampilan</th>
                        <th>Grup menu</th>
                        <th>Menu</th>
                        <th class="text-end">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($forms as $form)
                        <tr>
                            <td>{{ $form->formname }}</td>
                            <td>{{ $form->displayname }}</td>
                            <td>{{ $form->groupmenucode }}</td>
                            <td>{{ $form->menucode }}</td>
                            <td class="text-end">
                                <a href="{{ route('form-lists.edit', $form) }}" class="btn btn-sm btn-outline-primary">{{ auth()->user()->can('FormMasterFormList', 'memperbaharui') ? 'Ubah' : 'Lihat' }}</a>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="5" class="text-center">Tidak ada data.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if ($forms->hasPages())
            <div class="card-footer">{{ $forms->links() }}</div>
        @endif
    </div>
@endsection
