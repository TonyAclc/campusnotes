@props([
    'href' => null,
    'type' => 'button',
    'variant' => 'primary',
    'size' => null,
    'icon' => null,
    'iconEnd' => null,
])

@php($tag = $href ? 'a' : 'button')

<{{ $tag }}
    @if ($href) href="{{ $href }}" @else type="{{ $type }}" @endif
    {{ $attributes->class(['btn', 'btn--'.$variant, 'btn--'.$size => $size]) }}
>
    @if ($icon)
        <x-icon :name="$icon" />
    @endif
    {{ $slot }}
    @if ($iconEnd)
        <x-icon :name="$iconEnd" />
    @endif
</{{ $tag }}>
