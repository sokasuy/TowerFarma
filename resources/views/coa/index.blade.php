@extends('layouts.app', ['title' => 'Master COA'])

@section('body')
    <div class="card">
        <div class="card-header d-flex flex-wrap justify-content-between gap-2">
            <form action="{{ route('coa.index') }}" class="d-flex gap-2">
                <input type="search" name="search" value="{{ $search }}" placeholder="Cari no atau nama akun" aria-label="Cari no atau nama akun" class="form-control form-control-sm">
                <button type="submit" class="btn btn-sm btn-outline-secondary">Cari</button>
            </form>
            @can('FormMasterCOA', 'menambah')
                <a href="{{ route('coa.create') }}" class="btn btn-sm btn-primary ms-auto">
                    <i class="bi bi-plus-lg me-1"></i> Tambah akun
                </a>
            @endcan
        </div>
        <div class="card-body table-responsive p-0">
            <table class="table table-striped align-middle mb-0">
                <thead>
                    <tr>
                        <th>No akun</th>
                        <th>Nama akun</th>
                        <th>Kelompok</th>
                        <th>Tipe</th>
                        <th>Keterangan</th>
                        <th class="text-end">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($accounts as $account)
                        <tr @class(['fw-bold' => $account->tipe === 'HEADER'])>
                            <td>{{ $account->noakun }}</td>
                            <td>
                                {{ $account->namaakun }}
                                @if ($account->discontinue)
                                    <span class="badge text-bg-secondary">Discontinue</span>
                                @endif
                            </td>
                            <td>{{ $account->kelompok }}</td>
                            <td>{{ $account->tipe }}</td>
                            <td>{{ $account->keterangan }}</td>
                            <td class="text-end">
                                <a href="{{ route('coa.edit', $account) }}" class="btn btn-sm btn-outline-primary">{{ auth()->user()->can('FormMasterCOA', 'memperbaharui') ? 'Ubah' : 'Lihat' }}</a>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="6" class="text-center">Tidak ada data.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if ($accounts->hasPages())
            <div class="card-footer">{{ $accounts->links() }}</div>
        @endif
    </div>
@endsection
