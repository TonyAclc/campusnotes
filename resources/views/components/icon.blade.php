@props(['name'])

<svg {{ $attributes->merge(['class' => 'icon']) }} viewBox="0 0 24 24" aria-hidden="true" focusable="false">
    <use href="/icons/{{ $name }}.svg#icon"></use>
</svg>
