@extends('layouts.app', ['title' => 'Pembelian'])

@section('body')
    <div class="card">
        <div class="card-header d-flex flex-wrap justify-content-between gap-2">
            <form action="{{ route('purchasings.index') }}" class="d-flex gap-2">
                <input type="search" name="search" value="{{ $search }}" placeholder="Cari no faktur atau supplier" aria-label="Cari no faktur atau supplier" class="form-control form-control-sm">
                <button type="submit" class="btn btn-sm btn-outline-secondary">Cari</button>
            </form>
            @can('FormPembelian', 'menambah')
                <a href="{{ route('purchasings.create') }}" class="btn btn-sm btn-primary ms-auto">
                    <i class="bi bi-plus-lg me-1"></i> Tambah pembelian
                </a>
            @endcan
        </div>
        <div class="card-body table-responsive p-0">
            <table class="table table-striped align-middle mb-0">
                <thead>
                    <tr>
                        <th>No faktur</th>
                        <th>Tanggal</th>
                        <th>Supplier</th>
                        <th>Cabang / gudang</th>
                        <th class="text-end">Nominal</th>
                        <th>Status</th>
                        <th class="text-end">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($purchasings as $purchasing)
                        <tr>
                            <td>{{ $purchasing->nofaktur }}</td>
                            <td>{{ $purchasing->tglfaktur->format('d-m-Y') }}</td>
                            <td>{{ $suppliers[$purchasing->kodesupplier] ?? $purchasing->kodesupplier }}</td>
                            <td>{{ $purchasing->kodecabang }} / {{ $purchasing->kodegudang }}</td>
                            <td class="text-end">{{ number_format((float) $purchasing->nominalfaktur, 2, ',', '.') }}</td>
                            <td>{{ $purchasing->cancel ? 'Dibatalkan' : 'Aktif' }}</td>
                            <td class="text-end text-nowrap">
                                <a href="{{ route('purchasings.attachments.index', $purchasing) }}" class="btn btn-sm btn-outline-secondary">Lampiran</a>
                                @can('FormJurnal', 'melihat')
                                    <a href="{{ route('journals.show', ['no' => $purchasing->nofaktur]) }}" class="btn btn-sm btn-outline-secondary">Jurnal</a>
                                @endcan
                                <a href="{{ route('purchasings.edit', $purchasing) }}" class="btn btn-sm btn-outline-primary">{{ ! $purchasing->cancel && ! in_array($purchasing->nofaktur, $paid, true) && ! in_array($openPeriod->name($purchasing->tglfaktur->toDateString()), $closedPeriods, true) && auth()->user()->can('FormPembelian', 'memperbaharui') ? 'Ubah' : 'Lihat' }}</a>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="7" class="text-center">Tidak ada data.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if ($purchasings->hasPages())
            <div class="card-footer">{{ $purchasings->links() }}</div>
        @endif
    </div>
@endsection
