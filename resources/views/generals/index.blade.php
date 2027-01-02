@extends('layouts.app', ['title' => 'Master General'])

@section('body')
    <div class="card">
        <div class="card-header d-flex flex-wrap justify-content-between gap-2">
            <form action="{{ route('generals.index') }}" class="d-flex flex-wrap gap-2">
                <select name="kategori" class="form-select form-select-sm w-auto" aria-label="Kategori">
                    <option value="">Semua kategori</option>
                    @foreach ($categories as $name)
                        <option value="{{ $name }}" @selected($name === $category)>{{ $name }}</option>
                    @endforeach
                </select>
                <input type="search" name="search" value="{{ $search }}" placeholder="Cari kode atau keterangan" aria-label="Cari kode atau keterangan" class="form-control form-control-sm w-auto">
                <button type="submit" class="btn btn-sm btn-outline-secondary">Cari</button>
            </form>
            @can('FormMasterGeneral', 'menambah')
                <a href="{{ route('generals.create') }}" class="btn btn-sm btn-primary ms-auto">
                    <i class="bi bi-plus-lg me-1"></i> Tambah data
                </a>
            @endcan
        </div>
        <div class="card-body table-responsive p-0">
            <table class="table table-striped align-middle mb-0">
                <thead>
                    <tr>
                        <th>Kategori</th>
                        <th>Kode</th>
                        <th>Keterangan</th>
                        <th class="text-end">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($generals as $general)
                        @php($canEdit = in_array($general->kategori, $editable, true) && ! $general->usedByTransaction())
                        <tr>
                            <td>
                                {{ $general->kategori }}
                                @unless ($canEdit)
                                    <span class="badge text-bg-secondary">{{ in_array($general->kategori, $editable, true) ? 'Dipakai transaksi' : 'Terkunci' }}</span>
                                @endunless
                            </td>
                            <td>{{ $general->kode }}</td>
                            <td>{{ $general->keterangan }}</td>
                            <td class="text-end">
                                <a href="{{ route('generals.edit', $general) }}" class="btn btn-sm btn-outline-primary">{{ $canEdit && auth()->user()->can('FormMasterGeneral', 'memperbaharui') ? 'Ubah' : 'Lihat' }}</a>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="4" class="text-center">Tidak ada data.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if ($generals->hasPages())
            <div class="card-footer">{{ $generals->links() }}</div>
        @endif
    </div>
@endsection
