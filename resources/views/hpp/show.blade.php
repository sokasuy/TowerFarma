@php
    $number = fn ($value): string => number_format((float) (string) $value, 2, ',', '.');
    $previous = $calculation['previous'];
    $openingValue = $calculation['openingQty']->multipliedBy((string) ($previous->hpp ?? 0));
    $quantity = $calculation['openingQty']->plus($calculation['qty']);
    $value = $openingValue->plus($calculation['total']);
@endphp
@extends('layouts.app', ['title' => 'Detail HPP'])

@section('body')
    <p class="mb-3"><strong>{{ $name }}</strong> ({{ $row->kodeitem }}), periode <strong>{{ $row->periodname }}</strong>. Qty dalam satuan utama{{ $unit ? ': '.$unit : '' }}.</p>

    <div class="card mb-4">
        <div class="card-header"><h3 class="card-title">Bawaan dari bulan sebelumnya{{ $previous ? ' ('.$previous->periodname.')' : '' }}</h3></div>
        <div class="card-body table-responsive p-0">
            <table class="table mb-0">
                <thead><tr><th class="text-end">Qty</th><th class="text-end">HPP</th><th class="text-end">Value</th></tr></thead>
                <tbody>
                    <tr>
                        <td class="text-end">{{ $number($calculation['openingQty']) }}</td>
                        <td class="text-end">{{ $previous ? $number($previous->hpp) : '-' }}</td>
                        <td class="text-end">{{ $number($openingValue) }}</td>
                    </tr>
                </tbody>
            </table>
        </div>
    </div>

    <div class="card mb-4">
        <div class="card-header"><h3 class="card-title">HPP detail bulan ini</h3></div>
        <div class="card-body table-responsive p-0">
            <table class="table table-striped mb-0">
                <thead><tr><th>Tanggal</th><th>Sumber</th><th class="text-end">Qty</th><th class="text-end">Nilai</th><th class="text-end">Total</th></tr></thead>
                <tbody>
                    @forelse ($details as $detail)
                        @php $reversal = (float) $detail->qty < 0; $date = $reversal ? $detail->tglcancel : $detail->tglfaktur; @endphp
                        <tr>
                            <td>{{ $date ? \Carbon\CarbonImmutable::parse($date)->format('d-m-Y') : '-' }}</td>
                            <td>
                                @if ($detail->invoice_rid && auth()->user()->can('FormPembelian', 'melihat'))
                                    <a href="{{ route('purchasings.edit', $detail->invoice_rid) }}">{{ $detail->nofaktur }}</a>
                                @else
                                    {{ $detail->nofaktur ?? $detail->trxsource }}
                                @endif
                                {{ $reversal ? '(cancel)' : '' }}
                            </td>
                            <td class="text-end">{{ $number($detail->qty) }}</td>
                            <td class="text-end">{{ $number($detail->nilai) }}</td>
                            <td class="text-end">{{ $number($detail->total) }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="5" class="text-center">Tidak ada pembelian bulan ini; HPP bulan sebelumnya tetap berlaku.</td></tr>
                    @endforelse
                </tbody>
                <tfoot>
                    <tr class="fw-bold">
                        <td colspan="2">Jumlah bulan ini</td>
                        <td class="text-end">{{ $number($calculation['qty']) }}</td>
                        <td></td>
                        <td class="text-end">{{ $number($calculation['total']) }}</td>
                    </tr>
                </tfoot>
            </table>
        </div>
    </div>

    <p class="form-text mt-n2 mb-4">Nilai dibulatkan 2 desimal. Untuk hitung manual pakai kolom Total, yang diambil dari faktur.</p>

    <div class="card mb-4">
        <div class="card-header"><h3 class="card-title">Pembuktian hitungan</h3></div>
        <div class="card-body">
            <p class="mb-1">Total qty = {{ $number($calculation['openingQty']) }} + {{ $number($calculation['qty']) }} = <strong>{{ $number($quantity) }}</strong></p>
            <p class="mb-1">Total value = {{ $number($openingValue) }} + {{ $number($calculation['total']) }} = <strong>{{ $number($value) }}</strong></p>
            @if ($calculation['count'] > 0 && $quantity->isPositive() && ! $value->isNegative())
                <p class="mb-1">HPP = {{ $number($value) }} / {{ $number($quantity) }} = <strong>{{ $number($calculation['hpp']) }}</strong></p>
            @else
                <p class="mb-1">HPP memakai HPP bulan sebelumnya: <strong>{{ $number($calculation['hpp']) }}</strong></p>
            @endif
            <p class="mb-0">HPP tersimpan: <strong>{{ $number($row->hpp) }}</strong></p>
            @unless ($calculation['hpp']->isEqualTo((string) $row->hpp))
                <div class="alert alert-warning mt-3 mb-0" role="alert">HPP tersimpan tidak sama dengan hasil hitungan dari data saat ini.</div>
            @endunless
        </div>
    </div>

    <a href="{{ route('hpp.index', ['periode' => $row->periodname]) }}" class="btn btn-outline-secondary mb-4">Kembali</a>
@endsection
