@extends('layouts.app', ['title' => 'Master Cabang'])

@section('body')
    <div class="card">
        <div class="card-header d-flex flex-wrap justify-content-between gap-2">
            <form action="{{ route('branches.index') }}" class="d-flex gap-2">
                <input type="search" name="search" value="{{ $search }}" placeholder="Cari kode atau nama" aria-label="Cari kode atau nama" class="form-control form-control-sm">
                <button type="submit" class="btn btn-sm btn-outline-secondary">Cari</button>
            </form>
            @can('FormMasterCabang', 'menambah')
                <a href="{{ route('branches.create') }}" class="btn btn-sm btn-primary ms-auto">
                    <i class="bi bi-plus-lg me-1"></i> Tambah cabang
                </a>
            @endcan
        </div>
        <div class="card-body table-responsive p-0">
            <table class="table table-striped align-middle mb-0">
                <thead>
                    <tr>
                        <th>Kode</th>
                        <th>Nama cabang</th>
                        <th>Kota</th>
                        <th>Mulai</th>
                        <th>Selesai</th>
                        <th>Status</th>
                        <th class="text-end">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($branches as $branch)
                        <tr>
                            <td>{{ $branch->kodecabang }}</td>
                            <td>{{ $branch->namacabang }}</td>
                            <td>{{ $branch->kota }}</td>
                            <td>{{ $branch->startdate?->format('d-m-Y') }}</td>
                            <td>{{ $branch->enddate?->format('d-m-Y') ?? '-' }}</td>
                            <td>
                                <span class="badge text-bg-{{ $branch->isWithinPeriod() ? 'success' : 'secondary' }}">
                                    {{ $branch->isWithinPeriod() ? 'Aktif' : 'Tidak aktif' }}
                                </span>
                            </td>
                            <td class="text-end">
                                <a href="{{ route('branches.edit', $branch) }}" class="btn btn-sm btn-outline-primary">{{ auth()->user()->can('FormMasterCabang', 'memperbaharui') ? 'Ubah' : 'Lihat' }}</a>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="7" class="text-center">Tidak ada data.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if ($branches->hasPages())
            <div class="card-footer">{{ $branches->links() }}</div>
        @endif
    </div>
@endsection
