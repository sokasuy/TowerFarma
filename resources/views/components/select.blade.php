@props(['name', 'label', 'options', 'value' => null, 'empty' => '(pilih)', 'keyed' => false])

<div class="mb-3">
    <label for="{{ $name }}" class="form-label">{{ $label }}</label>
    <select id="{{ $name }}" name="{{ $name }}" {{ $attributes->class(['form-select', 'is-invalid' => $errors->has($name)]) }}>
        <option value="">{{ $empty }}</option>
        @foreach ($options as $key => $text)
            @php($optionValue = ! $keyed && array_is_list($options) ? $text : $key)
            <option value="{{ $optionValue }}" @selected((string) old($name, $value) === (string) $optionValue)>{{ $text }}</option>
        @endforeach
    </select>
    <div class="invalid-feedback">{{ $errors->first($name) }}</div>
</div>
