@extends('layouts.app', ['title' => 'Master Bank'])

@section('body')
    <div class="card">
        <div class="card-header d-flex flex-wrap justify-content-between gap-2">
            <form action="{{ route('banks.index') }}" class="d-flex gap-2">
                <input type="search" name="search" value="{{ $search }}" placeholder="Cari bank, rekening, pemilik" aria-label="Cari bank, rekening, pemilik" class="form-control form-control-sm">
                <button type="submit" class="btn btn-sm btn-outline-secondary">Cari</button>
            </form>
            @can('FormMasterBank', 'menambah')
                <a href="{{ route('banks.create') }}" class="btn btn-sm btn-primary ms-auto">
                    <i class="bi bi-plus-lg me-1"></i> Tambah bank
                </a>
            @endcan
        </div>
        <div class="card-body table-responsive p-0">
            <table class="table table-striped align-middle mb-0">
                <thead>
                    <tr>
                        <th>Registry ID</th>
                        <th>Nama bank</th>
                        <th>No rekening</th>
                        <th>Nama pemilik</th>
                        <th>Akun bank</th>
                        <th>Akun bank charge</th>
                        <th class="text-end">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($banks as $bank)
                        <tr>
                            <td>{{ $bank->registryidbank }}</td>
                            <td>{{ $bank->bankname }}</td>
                            <td>{{ $bank->norekening }}</td>
                            <td>{{ $bank->namapemilik }}</td>
                            <td>{{ $bank->bankaccount }} - {{ $accountNames[$bank->bankaccount] ?? '' }}</td>
                            <td>{{ $bank->bankcharge ? $bank->bankcharge.' - '.($accountNames[$bank->bankcharge] ?? '') : '' }}</td>
                            <td class="text-end text-nowrap">
                                <a href="{{ route('banks.attachments.index', $bank) }}" class="btn btn-sm btn-outline-secondary">Lampiran</a>
                                <a href="{{ route('banks.edit', $bank) }}" class="btn btn-sm btn-outline-primary">{{ auth()->user()->can('FormMasterBank', 'memperbaharui') ? 'Ubah' : 'Lihat' }}</a>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="7" class="text-center">Tidak ada data.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if ($banks->hasPages())
            <div class="card-footer">{{ $banks->links() }}</div>
        @endif
    </div>
@endsection
