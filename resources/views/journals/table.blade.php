{{-- Satu tabel: tiap jurnal punya baris judul dan baris total. --}}
@php($money = fn ($value) => number_format((float) $value, 2, ',', '.'))

<div class="table-responsive">
    <table class="table table-bordered table-sm align-middle mb-0">
        <thead class="table-light">
            <tr>
                <th>No akun</th>
                <th>Nama akun</th>
                <th>Keterangan</th>
                <th class="text-end">Debit</th>
                <th class="text-end">Kredit</th>
            </tr>
        </thead>
        @forelse ($journals as $journalNumber => $lines)
            @php($first = $lines->first())
            <tbody>
                <tr class="table-primary">
                    <th colspan="5">
                        {{ $journalNumber }} &middot; {{ \Illuminate\Support\Carbon::parse($first->journaldate)->format('d-m-Y') }}
                        &middot; {{ $sources[$first->trxsource] ?? $first->trxsource }}
                        @if (str_starts_with($first->deskripsitransaksi, 'CANCELLATION-'))
                            <span class="badge text-bg-danger">Pembatalan</span>
                        @endif
                        <span class="float-end">
                            No transaksi:
                            @foreach ($lines->pluck('notransaksi')->unique() as $transaction)
                                <a href="{{ route('journals.show', ['no' => $transaction]) }}" title="Telusuri semua jurnal transaksi ini">{{ $transaction }}</a>
                            @endforeach
                        </span>
                    </th>
                </tr>
                @foreach ($lines as $line)
                    <tr>
                        <td class="text-nowrap">{{ $line->noakun ?? '-' }}</td>
                        <td>{{ $accounts[$line->noakun] ?? '-' }}</td>
                        <td class="small text-break">{{ $line->deskripsitransaksi }}</td>
                        <td class="text-end text-nowrap">{{ (float) $line->debit ? $money($line->debit) : '' }}</td>
                        <td class="text-end text-nowrap">{{ (float) $line->kredit ? $money($line->kredit) : '' }}</td>
                    </tr>
                @endforeach
                <tr class="fw-bold">
                    <td colspan="3" class="text-end">Total</td>
                    <td class="text-end text-nowrap">{{ $money($lines->sum(fn ($line) => (float) $line->debit)) }}</td>
                    <td class="text-end text-nowrap">{{ $money($lines->sum(fn ($line) => (float) $line->kredit)) }}</td>
                </tr>
            </tbody>
        @empty
            <tbody><tr><td colspan="5" class="text-center">Tidak ada jurnal.</td></tr></tbody>
        @endforelse
    </table>
</div>
