@extends('layouts.app', ['title' => 'Pembayaran'])

@section('body')
    <div class="card">
        <div class="card-header d-flex flex-wrap justify-content-between gap-2">
            <form action="{{ route('payments.index') }}" class="d-flex gap-2">
                <input type="search" name="search" value="{{ $search }}" placeholder="Cari no pembayaran atau no faktur" aria-label="Cari no pembayaran atau no faktur" class="form-control form-control-sm">
                <div class="form-check text-nowrap align-self-center">
                    <input type="checkbox" name="sisa" value="1" id="sisa" class="form-check-input" @checked($onlyLeftover) onchange="this.form.submit()">
                    <label for="sisa" class="form-check-label small">Masih ada sisa</label>
                </div>
                <button type="submit" class="btn btn-sm btn-outline-secondary">Cari</button>
            </form>
            @can('FormPembayaran', 'menambah')
                <a href="{{ route('payments.create') }}" class="btn btn-sm btn-primary ms-auto">
                    <i class="bi bi-plus-lg me-1"></i> Tambah pembayaran
                </a>
            @endcan
        </div>
        <div class="card-body table-responsive p-0">
            <table class="table table-striped align-middle mb-0">
                <thead>
                    <tr>
                        <th>No pembayaran</th>
                        <th>Tanggal</th>
                        <th>Supplier</th>
                        <th>Bank / kas</th>
                        <th class="text-end">Nominal dibayar</th>
                        <th class="text-end">Sisa</th>
                        <th>Status</th>
                        <th class="text-end">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($payments as $payment)
                        <tr>
                            <td>{{ $payment->nopembayaran }}</td>
                            <td>{{ $payment->tglpembayaran->format('d-m-Y') }}</td>
                            <td>{{ $suppliers[$payment->kodesupplier] ?? $payment->kodesupplier }}</td>
                            <td>{{ $banks[$payment->registryidbank] ?? $payment->registryidbank }}</td>
                            <td class="text-end">{{ number_format((float) $payment->nominalpembayaran, 2, ',', '.') }}</td>
                            <td class="text-end">{{ number_format((float) (string) $payment->leftover(), 2, ',', '.') }}</td>
                            <td>{{ $payment->cancel ? 'Dibatalkan' : 'Aktif' }}</td>
                            <td class="text-end text-nowrap">
                                <a href="{{ route('payments.attachments.index', $payment) }}" class="btn btn-sm btn-outline-secondary">Lampiran</a>
                                @can('FormJurnal', 'melihat')
                                    <a href="{{ route('journals.show', ['no' => $payment->nopembayaran]) }}" class="btn btn-sm btn-outline-secondary">Jurnal</a>
                                @endcan
                                <a href="{{ route('payments.edit', $payment) }}" class="btn btn-sm btn-outline-primary">{{ ! $payment->cancel && (float) $payment->nominalkerugian == 0 && ! in_array($openPeriod->name($payment->tglpembayaran->toDateString()), $closedPeriods, true) && auth()->user()->can('FormPembayaran', 'memperbaharui') ? 'Ubah' : 'Lihat' }}</a>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="8" class="text-center">Tidak ada data.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if ($payments->hasPages())
            <div class="card-footer">{{ $payments->links() }}</div>
        @endif
    </div>
@endsection
