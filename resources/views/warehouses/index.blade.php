@extends('layouts.app', ['title' => 'Master Gudang'])

@section('body')
    <div class="card">
        <div class="card-header d-flex flex-wrap justify-content-between gap-2">
            <form action="{{ route('warehouses.index') }}" class="d-flex gap-2">
                <input type="search" name="search" value="{{ $search }}" placeholder="Cari kode atau nama" aria-label="Cari kode atau nama" class="form-control form-control-sm">
                <button type="submit" class="btn btn-sm btn-outline-secondary">Cari</button>
            </form>
            @can('FormMasterGudang', 'menambah')
                <a href="{{ route('warehouses.create') }}" class="btn btn-sm btn-primary ms-auto">
                    <i class="bi bi-plus-lg me-1"></i> Tambah gudang
                </a>
            @endcan
        </div>
        <div class="card-body table-responsive p-0">
            <table class="table table-striped align-middle mb-0">
                <thead>
                    <tr>
                        <th>Cabang</th>
                        <th>Kode</th>
                        <th>Nama gudang</th>
                        <th class="text-end">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($warehouses as $warehouse)
                        <tr>
                            <td>{{ $branches[$warehouse->kodecabang] ?? $warehouse->kodecabang }}</td>
                            <td>{{ $warehouse->kodegudang }}</td>
                            <td>{{ $warehouse->namagudang }}</td>
                            <td class="text-end">
                                <a href="{{ route('warehouses.edit', $warehouse) }}" class="btn btn-sm btn-outline-primary">{{ auth()->user()->can('FormMasterGudang', 'memperbaharui') ? 'Ubah' : 'Lihat' }}</a>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="4" class="text-center">Tidak ada data.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if ($warehouses->hasPages())
            <div class="card-footer">{{ $warehouses->links() }}</div>
        @endif
    </div>
@endsection
