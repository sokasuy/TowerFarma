@php
    // Sama dengan SaveItem: 1 satuan tujuan = qty asal / qty tujuan satuan asal, 4 desimal.
    $from = (float) ($row['qtyasal'] ?? 1);
    $to = (float) ($row['qtytujuan'] ?? 1);
    $reverse = ($row['balik'] ?? null) ?? ($to > 0 ? $from / $to : 0);
    $reverseText = ($row['satuanasal'] ?? '') !== '' && ($row['satuantujuan'] ?? '') !== ''
        ? '1 '.$row['satuantujuan'].' = '.rtrim(rtrim(number_format((float) $reverse, 4, ',', '.'), '0'), ',').' '.$row['satuanasal']
        : '-';
@endphp
<tr data-row>
    @foreach (['asal', 'tujuan'] as $side)
        @if ($side === 'tujuan')
            <td class="text-center">=</td>
        @endif
        <td>
            <input type="number" step="0.0001" min="0.0001" name="conversions[{{ $key }}][qty{{ $side }}]" value="{{ $row['qty'.$side] ?? 1 }}" aria-label="Qty {{ $side }}" @class(['form-control', 'is-invalid' => $errors->has("conversions.{$key}.qty{$side}")]) required>
            <div class="invalid-feedback">{{ $errors->first("conversions.{$key}.qty{$side}") }}</div>
        </td>
        <td>
            <select name="conversions[{{ $key }}][satuan{{ $side }}]" aria-label="Satuan {{ $side }}" @class(['form-select', 'is-invalid' => $errors->has("conversions.{$key}.satuan{$side}")]) required>
                <option value="">(satuan {{ $side }})</option>
                @foreach ($unitChoices as $choice)
                    <option value="{{ $choice }}" @selected(($row['satuan'.$side] ?? '') === $choice)>{{ $choice }}</option>
                @endforeach
            </select>
            <div class="invalid-feedback">{{ $errors->first("conversions.{$key}.satuan{$side}") }}</div>
        </td>
    @endforeach
    <td class="table-light text-nowrap" data-reverse>{{ $reverseText }}</td>
    @unless ($readonly)
        <td class="text-center"><button type="button" class="btn btn-outline-danger" data-remove aria-label="Hapus konversi"><i class="bi bi-trash"></i></button></td>
    @endunless
</tr>
