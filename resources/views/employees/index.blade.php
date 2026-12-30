@extends('layouts.app', ['title' => 'Karyawan'])

@section('body')
    <div class="card">
        <div class="card-header d-flex flex-wrap justify-content-between gap-2">
            <form action="{{ route('employees.index') }}" class="d-flex gap-2">
                <input type="search" name="search" value="{{ $search }}" placeholder="Cari IDK, nama, atau NIK" class="form-control form-control-sm">
                <button type="submit" class="btn btn-sm btn-outline-secondary">Cari</button>
            </form>
            @can('FormMasterKaryawan', 'menambah')
                <a href="{{ route('employees.create') }}" class="btn btn-sm btn-primary ms-auto">
                    <i class="bi bi-person-plus me-1"></i> Tambah karyawan
                </a>
            @endcan
        </div>
        <div class="card-body table-responsive p-0">
            <table class="table table-striped align-middle mb-0">
                <thead>
                    <tr>
                        <th>IDK</th>
                        <th>Nama</th>
                        <th>Jenis kelamin</th>
                        <th>Tanggal masuk</th>
                        <th>Status kerja</th>
                        <th class="text-end">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($employees as $employee)
                        <tr>
                            <td>{{ $employee->idk }}</td>
                            <td>{{ $employee->nama }}</td>
                            <td>{{ $employee->jeniskelamin }}</td>
                            <td>{{ $employee->tanggalmasuk->format('d-m-Y') }}</td>
                            <td>
                                <span class="badge text-bg-{{ $employee->statusbekerja === 'AKTIF' ? 'success' : 'secondary' }}">
                                    {{ $employee->statusbekerja }}
                                </span>
                            </td>
                            <td class="text-end">
                                <a href="{{ route('employees.attachments.index', $employee) }}" class="btn btn-sm btn-outline-secondary">Lampiran</a>
                                <a href="{{ route('employees.edit', $employee) }}" class="btn btn-sm btn-outline-primary">{{ auth()->user()->can('FormMasterKaryawan', 'memperbaharui') ? 'Ubah' : 'Lihat' }}</a>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="6" class="text-center">Tidak ada data.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if ($employees->hasPages())
            <div class="card-footer">{{ $employees->links() }}</div>
        @endif
    </div>
@endsection
