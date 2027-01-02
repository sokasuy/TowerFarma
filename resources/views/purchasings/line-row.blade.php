@php
    $item = (string) ($row['kodeitem'] ?? '');
    $invalid = fn (string $field): array => ['is-invalid' => $errors->has("lines.{$key}.{$field}")];
@endphp
<tr data-row>
    <td class="position-sticky start-0 bg-body z-1" style="min-width: 12rem">
        <input type="hidden" name="lines[{{ $key }}][rid]" value="{{ $row['rid'] ?? '' }}">
        {{-- Pilihan item dicari lewat dialog, jadi hanya item terpilih yang ditulis di sini. --}}
        <div class="position-relative">
            <select name="lines[{{ $key }}][kodeitem]" @class(['form-select', 'form-select-sm', ...$invalid('kodeitem')]) aria-label="Item" tabindex="-1" data-item required>
                <option value="">(pilih item)</option>
                @isset($itemChoices[$item])
                    <option value="{{ $item }}" selected>{{ $itemChoices[$item]['name'] }}</option>
                @endisset
            </select>
            <button type="button" class="btn position-absolute top-0 start-0 w-100 h-100" data-pick aria-label="Cari item"></button>
        </div>
        <div class="text-danger small">{{ $errors->first("lines.{$key}.kodeitem") }}</div>
    </td>
    <td style="min-width: 4.5rem">
        <input type="number" step="0.01" min="0.01" name="lines[{{ $key }}][qty]" value="{{ $row['qty'] ?? '' }}" @class(['form-control', 'form-control-sm', ...$invalid('qty')]) aria-label="Qty" data-qty required>
        <div class="invalid-feedback">{{ $errors->first("lines.{$key}.qty") }}</div>
    </td>
    <td style="min-width: 5.5rem">
        <select name="lines[{{ $key }}][satuan]" @class(['form-select', 'form-select-sm', ...$invalid('satuan')]) aria-label="Satuan" data-unit required>
            {{-- Satuan tersimpan yang sudah dihapus dari master; tanpa ini browser diam-diam memilih satuan pertama. --}}
            @if (is_string($row['satuan'] ?? null) && $row['satuan'] !== '' && ! in_array($row['satuan'], $itemChoices[$item]['units'] ?? [], true))
                <option value="{{ $row['satuan'] }}" selected>{{ $row['satuan'] }}</option>
            @endif
            @foreach ($itemChoices[$item]['units'] ?? [] as $unit)
                <option value="{{ $unit }}" @selected(($row['satuan'] ?? '') === $unit)>{{ $unit }}</option>
            @endforeach
        </select>
        <div class="invalid-feedback">{{ $errors->first("lines.{$key}.satuan") }}</div>
    </td>
    <td style="min-width: 6.5rem">
        <input type="number" step="0.01" min="0" name="lines[{{ $key }}][harga]" value="{{ $row['harga'] ?? '' }}" @class(['form-control', 'form-control-sm', ...$invalid('harga')]) aria-label="Harga" data-price required>
        <div class="invalid-feedback">{{ $errors->first("lines.{$key}.harga") }}</div>
    </td>
    <td style="min-width: 6.5rem"><input class="form-control form-control-sm text-end" aria-label="Total" data-total readonly tabindex="-1"></td>
    <td style="min-width: 8.5rem">
        <input type="date" name="lines[{{ $key }}][tglexpired]" value="{{ $row['tglexpired'] ?? '' }}" @class(['form-control', 'form-control-sm', ...$invalid('tglexpired')]) aria-label="Tgl expired" data-expired @required($itemChoices[$item]['stockable'] ?? false)>
        <div class="invalid-feedback">{{ $errors->first("lines.{$key}.tglexpired") }}</div>
    </td>
    <td style="min-width: 8rem">
        <div class="position-relative">
            <select name="lines[{{ $key }}][namapabrik]" @class(['form-select', 'form-select-sm', ...$invalid('namapabrik')]) aria-label="Pabrik" tabindex="-1">
                <option value="">(tanpa pabrik)</option>
                @foreach ($manufacturers as $name)
                    <option value="{{ $name }}" @selected(($row['namapabrik'] ?? '') === $name)>{{ $name }}</option>
                @endforeach
            </select>
            <button type="button" class="btn position-absolute top-0 start-0 w-100 h-100" data-pick aria-label="Cari pabrik"></button>
        </div>
        <div class="text-danger small">{{ $errors->first("lines.{$key}.namapabrik") }}</div>
    </td>
    <td style="min-width: 11rem">
        <div class="position-relative">
            <select name="lines[{{ $key }}][noakundistribusi]" @class(['form-select', 'form-select-sm', ...$invalid('noakundistribusi')]) aria-label="Akun distribusi" tabindex="-1" data-account required>
                <option value="">(pilih akun)</option>
                @foreach ($distributionAccounts as $number => $label)
                    <option value="{{ $number }}" @selected((string) ($row['noakundistribusi'] ?? '') === (string) $number)>{{ $label }}</option>
                @endforeach
            </select>
            <button type="button" class="btn position-absolute top-0 start-0 w-100 h-100" data-pick aria-label="Cari akun distribusi"></button>
        </div>
        <div class="text-danger small">{{ $errors->first("lines.{$key}.noakundistribusi") }}</div>
    </td>
    <td style="min-width: 8rem">
        <input name="lines[{{ $key }}][keterangan]" value="{{ $row['keterangan'] ?? '' }}" maxlength="255" @class(['form-control', 'form-control-sm', 'text-uppercase', ...$invalid('keterangan')]) aria-label="Keterangan">
        <div class="invalid-feedback">{{ $errors->first("lines.{$key}.keterangan") }}</div>
    </td>
    @unless ($readonly)
        <td><button type="button" class="btn btn-sm btn-outline-danger" data-remove aria-label="Hapus barang"><i class="bi bi-trash"></i></button></td>
    @endunless
</tr>
