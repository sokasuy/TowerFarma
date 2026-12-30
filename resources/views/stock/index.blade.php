@extends('layouts.app', ['title' => 'Stok'])

@section('body')
    <div class="card">
        <div class="card-header">
            <form method="get" class="row g-2">
                <div class="col-md-4">
                    <select name="gudang" class="form-select" aria-label="Gudang">
                        <option value="">Semua gudang</option>
                        @foreach ($warehouses as $choice)
                            <option value="{{ $choice->kodecabang }}|{{ $choice->kodegudang }}" @selected($warehouse === $choice->kodecabang.'|'.$choice->kodegudang)>{{ $choice->kodecabang }} - {{ $choice->namagudang }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-5"><input type="search" name="search" value="{{ $search }}" class="form-control" placeholder="Cari kode atau nama item" aria-label="Cari item"></div>
                <div class="col-auto"><button type="submit" class="btn btn-outline-secondary">Tampilkan</button></div>
            </form>
        </div>
        <div class="card-body table-responsive p-0">
            <table class="table table-striped align-middle mb-0">
                <thead><tr><th>Kode item</th><th>Nama item</th><th>Cabang</th><th>Gudang</th><th class="text-end">Stok</th><th>Satuan</th></tr></thead>
                <tbody>
                    @forelse ($rows as $row)
                        <tr>
                            <td>{{ $row->kodeitem }}</td>
                            <td>{{ $row->namaitem }}</td>
                            <td>{{ $row->kodecabang }}</td>
                            <td>{{ $row->namagudang ?? $row->kodegudang }}</td>
                            <td class="text-end">{{ number_format((float) $row->qty, 2, ',', '.') }}</td>
                            <td>{{ $units[$row->kodeitem] ?? '' }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="6" class="text-center">Belum ada data stok.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if ($rows->hasPages())
            <div class="card-footer">{{ $rows->links() }}</div>
        @endif
    </div>
@endsection
