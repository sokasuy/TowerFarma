{{-- $editable = baris bisa dicentang dan diisi; kalau tidak, hanya tampil baris milik pembayaran ini. --}}
<div class="table-responsive">
    <table class="table table-sm table-bordered align-middle mb-0">
        <thead>
            <tr>
                @if ($editable)
                    <th><span class="visually-hidden">Pilih</span></th>
                @endif
                <th>No faktur</th><th>Tgl faktur</th><th>Supplier</th><th class="text-end">Nominal faktur</th>
                <th class="text-end">{{ $editable ? 'Sisa faktur' : 'Sisa sekarang' }}</th><th>Tgl pelunasan</th><th class="text-end">Dipotong</th>
            </tr>
        </thead>
        <tbody>
            @forelse ($rows as $row)
                @php
                    $invoice = $row->invoice;
                    $line = $row->line;
                    $key = $row->key;
                    // Sisa yang bisa dipotong termasuk bagian baris ini, yang ditulis ulang saat disimpan.
                    $available = round((float) $invoice->sisafaktur + ($editable ? (float) ($line->nominalfaktur ?? 0) : 0), 2);
                    $input = $chosen->get($key);
                    $checked = $input !== null;
                @endphp
                <tr data-row data-supplier="{{ $invoice->kodesupplier }}" data-number="{{ mb_strtolower($invoice->nofaktur) }}">
                    @if ($editable)
                        <td><input type="checkbox" name="lines[{{ $key }}][nofaktur]" value="{{ $invoice->nofaktur }}" class="form-check-input" aria-label="Potong faktur {{ $invoice->nofaktur }}" data-pick @checked($checked)></td>
                    @endif
                    <td>{{ $invoice->nofaktur }}</td>
                    <td class="text-nowrap">{{ \Carbon\Carbon::parse($invoice->tglfaktur)->format('d-m-Y') }}</td>
                    <td>{{ $suppliers[$invoice->kodesupplier] ?? $invoice->kodesupplier }}</td>
                    <td class="text-end">{{ $money($invoice->nominalfaktur) }}</td>
                    <td class="text-end">{{ $money($available) }}</td>
                    @if ($editable)
                        <td><input type="date" name="lines[{{ $key }}][tglpelunasan]" value="{{ $input['tglpelunasan'] ?? '' }}" max="{{ \App\Models\Branch::today() }}" class="form-control form-control-sm" aria-label="Tanggal pelunasan {{ $invoice->nofaktur }}" data-settle data-period-date @disabled(! $checked) required></td>
                        <td><input type="number" name="lines[{{ $key }}][nominal]" step="0.01" min="0.01" max="{{ $available }}" value="{{ $input['nominal'] ?? '' }}" data-available="{{ $available }}" class="form-control form-control-sm text-end" aria-label="Nominal dipotong {{ $invoice->nofaktur }}" data-amount @disabled(! $checked) required></td>
                    @else
                        <td class="text-nowrap">{{ $line ? \Carbon\Carbon::parse($line->tglpelunasanfaktur)->format('d-m-Y') : '' }}</td>
                        <td class="text-end">{{ $money($line->nominalfaktur ?? 0) }}</td>
                    @endif
                </tr>
            @empty
                <tr><td colspan="{{ $editable ? 8 : 7 }}" class="text-center">Tidak ada faktur.</td></tr>
            @endforelse
        </tbody>
    </table>
</div>
