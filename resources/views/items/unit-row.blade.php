<div class="row g-2 align-items-start mb-2" data-row>
    <div class="col-7 col-md-4">
        <select name="units[{{ $key }}][satuan]" aria-label="Satuan" @class(['form-select', 'is-invalid' => $errors->has("units.{$key}.satuan")]) required>
            <option value="">(pilih satuan)</option>
            @foreach ($unitChoices as $choice)
                <option value="{{ $choice }}" @selected(($row['satuan'] ?? '') === $choice)>{{ $choice }}</option>
            @endforeach
        </select>
        <div class="invalid-feedback">{{ $errors->first("units.{$key}.satuan") }}</div>
    </div>
    <div class="col-auto">
        <div class="form-check mt-2">
            <input class="form-check-input" type="radio" name="utama" id="utama-{{ $key }}" value="{{ $key }}" @checked((string) $key === $defaultKey) required>
            <label class="form-check-label" for="utama-{{ $key }}">Utama</label>
        </div>
    </div>
    @unless ($readonly)
        <div class="col-auto"><button type="button" class="btn btn-outline-danger" data-remove aria-label="Hapus satuan"><i class="bi bi-trash"></i></button></div>
    @endunless
</div>
