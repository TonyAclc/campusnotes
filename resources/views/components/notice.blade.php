@props(['tone' => 'info'])

@php($icon = match ($tone) {
    'error' => 'alert-circle',
    'success' => 'check',
    default => 'info',
})

<div {{ $attributes->class(['notice', 'notice--'.$tone]) }}>
    <x-icon :name="$icon" />
    <p>{{ $slot }}</p>
</div>
