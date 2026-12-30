@extends('layouts.app', ['title' => 'HPP'])

@section('body')
    <div class="card">
        <div class="card-header">
            <form method="get" class="row g-2">
                <div class="col-md-3">
                    <select name="periode" class="form-select" aria-label="Periode">
                        <option value="">Semua periode</option>
                        @foreach ($periods as $name)
                            <option value="{{ $name }}" @selected($period === $name)>{{ $name }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-5"><input type="search" name="search" value="{{ $search }}" class="form-control" placeholder="Cari kode atau nama item" aria-label="Cari item"></div>
                <div class="col-auto"><button type="submit" class="btn btn-outline-secondary">Tampilkan</button></div>
            </form>
        </div>
        <div class="card-body table-responsive p-0">
            <table class="table table-striped align-middle mb-0">
                <thead><tr><th>Periode</th><th>Kode item</th><th>Nama item</th><th class="text-end">HPP</th><th class="text-end">Aksi</th></tr></thead>
                <tbody>
                    @forelse ($rows as $row)
                        <tr>
                            <td>{{ $row->periodname }}</td>
                            <td>{{ $row->kodeitem }}</td>
                            <td>{{ $row->namaitem }}</td>
                            <td class="text-end">{{ number_format((float) $row->hpp, 2, ',', '.') }}</td>
                            <td class="text-end"><a href="{{ route('hpp.show', $row->rid) }}" class="btn btn-sm btn-outline-primary">Detail</a></td>
                        </tr>
                    @empty
                        <tr><td colspan="5" class="text-center">Belum ada data HPP.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if ($rows->hasPages())
            <div class="card-footer">{{ $rows->links() }}</div>
        @endif
    </div>
@endsection
