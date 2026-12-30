<div class="row g-2 align-items-start mb-2" data-row>
    @foreach (['asal', 'tujuan'] as $side)
        @if ($side === 'tujuan')
            <div class="col-auto pt-2">=</div>
        @endif
        <div class="col-md-2">
            <input type="number" step="0.0001" min="0.0001" name="conversions[{{ $key }}][qty{{ $side }}]" value="{{ $row['qty'.$side] ?? 1 }}" aria-label="Qty {{ $side }}" @class(['form-control', 'is-invalid' => $errors->has("conversions.{$key}.qty{$side}")]) required>
            <div class="invalid-feedback">{{ $errors->first("conversions.{$key}.qty{$side}") }}</div>
        </div>
        <div class="col-md-2">
            <select name="conversions[{{ $key }}][satuan{{ $side }}]" aria-label="Satuan {{ $side }}" @class(['form-select', 'is-invalid' => $errors->has("conversions.{$key}.satuan{$side}")]) required>
                <option value="">(satuan {{ $side }})</option>
                @foreach ($unitChoices as $choice)
                    <option value="{{ $choice }}" @selected(($row['satuan'.$side] ?? '') === $choice)>{{ $choice }}</option>
                @endforeach
            </select>
            <div class="invalid-feedback">{{ $errors->first("conversions.{$key}.satuan{$side}") }}</div>
        </div>
    @endforeach
    @unless ($readonly)
        <div class="col-auto"><button type="button" class="btn btn-outline-danger" data-remove aria-label="Hapus konversi"><i class="bi bi-trash"></i></button></div>
    @endunless
</div>
