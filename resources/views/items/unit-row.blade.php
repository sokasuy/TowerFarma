<tr data-row>
    <td>
        <select name="units[{{ $key }}][satuan]" aria-label="Satuan" @class(['form-select', 'is-invalid' => $errors->has("units.{$key}.satuan")]) required>
            <option value="">(pilih satuan)</option>
            @foreach ($unitChoices as $choice)
                <option value="{{ $choice }}" @selected(($row['satuan'] ?? '') === $choice)>{{ $choice }}</option>
            @endforeach
        </select>
        <div class="invalid-feedback">{{ $errors->first("units.{$key}.satuan") }}</div>
    </td>
    <td class="text-center">
        <input class="form-check-input" type="radio" name="utama" id="utama-{{ $key }}" value="{{ $key }}" aria-label="Satuan utama" @checked((string) $key === $defaultKey) required>
    </td>
    @unless ($readonly)
        <td class="text-center"><button type="button" class="btn btn-outline-danger" data-remove aria-label="Hapus satuan"><i class="bi bi-trash"></i></button></td>
    @endunless
</tr>
