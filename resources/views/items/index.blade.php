@extends('layouts.app', ['title' => 'Master Item'])

@section('body')
    <div class="card">
        <div class="card-header d-flex flex-wrap justify-content-between gap-2">
            <form action="{{ route('items.index') }}" class="d-flex gap-2">
                <input type="search" name="search" value="{{ $search }}" placeholder="Cari kode atau nama item" aria-label="Cari kode atau nama item" class="form-control form-control-sm">
                <button type="submit" class="btn btn-sm btn-outline-secondary">Cari</button>
            </form>
            @can('FormMasterItem', 'menambah')
                <a href="{{ route('items.create') }}" class="btn btn-sm btn-primary ms-auto">
                    <i class="bi bi-plus-lg me-1"></i> Tambah item
                </a>
            @endcan
        </div>
        <div class="card-body table-responsive p-0">
            <table class="table table-striped align-middle mb-0">
                <thead>
                    <tr>
                        <th>Kode</th>
                        <th>Nama item</th>
                        <th>Tipe</th>
                        <th>Kategori</th>
                        <th>Akun persediaan</th>
                        <th>Status</th>
                        <th class="text-end">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($items as $item)
                        <tr>
                            <td>{{ $item->kodeitem }}</td>
                            <td>{{ $item->namaitem }}</td>
                            <td>{{ $types[$item->kodetipe] ?? $item->kodetipe }}</td>
                            <td>{{ $categories[$item->kodekategori] ?? $item->kodekategori }}</td>
                            <td>{{ $item->noakunpersediaan }}</td>
                            <td>{{ $item->discontinue ? 'Discontinue '.$item->tgldiscontinue?->format('d-m-Y') : 'Aktif' }}</td>
                            <td class="text-end">
                                <a href="{{ route('items.attachments.index', $item) }}" class="btn btn-sm btn-outline-secondary">Lampiran</a>
                                <a href="{{ route('items.edit', $item) }}" class="btn btn-sm btn-outline-primary">{{ auth()->user()->can('FormMasterItem', 'memperbaharui') ? 'Ubah' : 'Lihat' }}</a>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="7" class="text-center">Tidak ada data.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if ($items->hasPages())
            <div class="card-footer">{{ $items->links() }}</div>
        @endif
    </div>
@endsection
