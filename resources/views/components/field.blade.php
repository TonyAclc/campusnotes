@props([
    'label',
    'for',
    'hint' => null,
    'error' => null,
    'controlClass' => null,
])

{{-- The error slot is always rendered (and stays :empty) so scripts can fill it in place. --}}
<div {{ $attributes->merge(['class' => 'field']) }}>
    <label class="field__label" for="{{ $for }}">{{ $label }}</label>

    <div @class(['field__control', $controlClass])>
        {{ $slot }}
    </div>

    @if ($hint)
        <p class="field__hint" id="{{ $for }}-hint">{{ $hint }}</p>
    @endif

    <p class="field__error" id="{{ $for }}-error">{{ $error }}</p>
</div>
