@extends('layouts.app', ['title' => 'Jurnal transaksi '.$number])

@section('body')
    @php($money = fn ($value) => number_format((float) $value, 2, ',', '.'))

    <a href="{{ route('journals.index') }}" class="btn btn-sm btn-outline-secondary mb-3">Kembali ke daftar jurnal</a>

    <div class="card mb-4">
        <div class="card-header fw-bold">Urutan jurnal, dari yang pertama</div>
        <div class="card-body p-0">
            @include('journals.table')
        </div>
    </div>

    <div class="card">
        <div class="card-header fw-bold">Ringkasan per akun (posisi akhir transaksi ini)</div>
        <div class="card-body table-responsive p-0">
            <table class="table table-bordered table-sm mb-0">
                <thead class="table-light">
                    <tr>
                        <th>No akun</th>
                        <th>Nama akun</th>
                        <th class="text-end">Total debit</th>
                        <th class="text-end">Total kredit</th>
                        <th class="text-end">Saldo</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($balances as $account => $total)
                        @php($balance = round($total['debit'] - $total['kredit'], 2))
                        <tr>
                            <td>{{ $account ?: '-' }}</td>
                            <td>{{ $accounts[$account] ?? '-' }}</td>
                            <td class="text-end">{{ $money($total['debit']) }}</td>
                            <td class="text-end">{{ $money($total['kredit']) }}</td>
                            <td class="text-end">{{ $balance == 0 ? '0,00' : $money(abs($balance)).($balance > 0 ? ' (D)' : ' (K)') }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>
@endsection
