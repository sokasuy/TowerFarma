@extends('layouts.app', ['title' => 'Period Status'])

@section('body')
    <div class="card">
        <div class="card-body table-responsive p-0">
            <table class="table table-striped align-middle mb-0">
                <thead>
                    <tr>
                        <th>Periode</th>
                        <th>Transaksi</th>
                        <th>Mulai</th>
                        <th>Selesai</th>
                        <th>Status</th>
                        <th class="text-end">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($periods as $period)
                        <tr>
                            <td>{{ $period->periodname }}</td>
                            <td>{{ $forms[$period->trxsource] ?? $period->trxsource }}</td>
                            <td>{{ $period->perioddatestart->format('d-m-Y') }}</td>
                            <td>{{ $period->perioddateend->format('d-m-Y') }}</td>
                            <td>{{ $period->periodstatus }}</td>
                            <td class="text-end">
                                <a href="{{ route('periods.edit', $period) }}" class="btn btn-sm btn-outline-primary">{{ auth()->user()->can('FormPeriodStatus', 'memperbaharui') ? 'Ubah' : 'Lihat' }}</a>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="6" class="text-center">Belum ada periode; dibuat otomatis saat transaksi disimpan.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if ($periods->hasPages())
            <div class="card-footer">{{ $periods->links() }}</div>
        @endif
    </div>
@endsection
