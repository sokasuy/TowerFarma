@extends('layouts.app', ['title' => 'Master Supplier'])

@section('body')
    <div class="card">
        <div class="card-header d-flex flex-wrap justify-content-between gap-2">
            <form action="{{ route('suppliers.index') }}" class="d-flex gap-2">
                <input type="search" name="search" value="{{ $search }}" placeholder="Cari kode atau nama" aria-label="Cari kode atau nama" class="form-control form-control-sm">
                <button type="submit" class="btn btn-sm btn-outline-secondary">Cari</button>
            </form>
            @can('FormMasterSupplier', 'menambah')
                <a href="{{ route('suppliers.create') }}" class="btn btn-sm btn-primary ms-auto">
                    <i class="bi bi-plus-lg me-1"></i> Tambah supplier
                </a>
            @endcan
        </div>
        <div class="card-body table-responsive p-0">
            <table class="table table-striped align-middle mb-0">
                <thead>
                    <tr>
                        <th>Kode</th>
                        <th>Nama supplier</th>
                        <th>Contact person</th>
                        <th>Telepon</th>
                        <th>Status</th>
                        <th class="text-end">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($suppliers as $supplier)
                        <tr>
                            <td>{{ $supplier->kodesupplier }}</td>
                            <td>{{ $supplier->namasupplier }}</td>
                            <td>{{ $supplier->contactperson }}</td>
                            <td>{{ $supplier->telepon }}</td>
                            <td>{{ $supplier->discontinue ? 'Discontinue' : 'Aktif' }}</td>
                            <td class="text-end">
                                <a href="{{ route('suppliers.attachments.index', $supplier) }}" class="btn btn-sm btn-outline-secondary">Lampiran</a>
                                <a href="{{ route('suppliers.edit', $supplier) }}" class="btn btn-sm btn-outline-primary">{{ auth()->user()->can('FormMasterSupplier', 'memperbaharui') ? 'Ubah' : 'Lihat' }}</a>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="6" class="text-center">Tidak ada data.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if ($suppliers->hasPages())
            <div class="card-footer">{{ $suppliers->links() }}</div>
        @endif
    </div>
@endsection
