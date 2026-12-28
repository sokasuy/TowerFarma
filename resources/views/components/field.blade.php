@props(['name', 'label', 'type' => 'text', 'value' => null, 'bag' => 'default'])

<div class="mb-3">
    <label for="{{ $name }}" class="form-label">{{ $label }}</label>
    <input
        id="{{ $name }}"
        name="{{ $name }}"
        type="{{ $type }}"
        @if ($type !== 'password') value="{{ old($name, $value) }}" @endif
        {{ $attributes->class(['form-control', 'is-invalid' => $errors->getBag($bag)->has($name)]) }}
    >
    <div class="invalid-feedback">{{ $errors->getBag($bag)->first($name) }}</div>
</div>
