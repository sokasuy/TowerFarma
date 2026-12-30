@extends('layouts.app', ['title' => 'Master Pabrik'])

@section('body')
    <div class="card">
        <div class="card-header d-flex flex-wrap justify-content-between gap-2">
            <form action="{{ route('manufacturers.index') }}" class="d-flex gap-2">
                <input type="search" name="search" value="{{ $search }}" placeholder="Cari nama pabrik" aria-label="Cari nama pabrik" class="form-control form-control-sm">
                <button type="submit" class="btn btn-sm btn-outline-secondary">Cari</button>
            </form>
            @can('FormMasterPabrik', 'menambah')
                <a href="{{ route('manufacturers.create') }}" class="btn btn-sm btn-primary ms-auto">
                    <i class="bi bi-plus-lg me-1"></i> Tambah pabrik
                </a>
            @endcan
        </div>
        <div class="card-body table-responsive p-0">
            <table class="table table-striped align-middle mb-0">
                <thead>
                    <tr>
                        <th>Nama pabrik</th>
                        <th>Status</th>
                        <th class="text-end">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($manufacturers as $manufacturer)
                        <tr>
                            <td>{{ $manufacturer->namapabrik }}</td>
                            <td>{{ $manufacturer->discontinue ? 'Discontinue '.$manufacturer->tgldiscontinue?->format('d-m-Y') : 'Aktif' }}</td>
                            <td class="text-end">
                                <a href="{{ route('manufacturers.attachments.index', $manufacturer) }}" class="btn btn-sm btn-outline-secondary">Lampiran</a>
                                <a href="{{ route('manufacturers.edit', $manufacturer) }}" class="btn btn-sm btn-outline-primary">{{ auth()->user()->can('FormMasterPabrik', 'memperbaharui') ? 'Ubah' : 'Lihat' }}</a>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="3" class="text-center">Tidak ada data.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if ($manufacturers->hasPages())
            <div class="card-footer">{{ $manufacturers->links() }}</div>
        @endif
    </div>
@endsection
